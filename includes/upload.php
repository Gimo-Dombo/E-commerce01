<?php
// includes/upload.php

class ImageUploader {
    private $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private $max_size = 5 * 1024 * 1024; // 5MB
    private $upload_path = 'uploads/';
    
    public function __construct($upload_path = null) {
        if ($upload_path) {
            $this->upload_path = $upload_path;
        }
        
        // Criar diretório se não existir
        if (!file_exists($this->upload_path)) {
            mkdir($this->upload_path, 0777, true);
        }
    }
    
    // Upload de imagem única
    public function uploadSingle($file, $prefix = 'img') {
        try {
            // Validar arquivo
            $validation = $this->validateFile($file);
            if (!$validation['success']) {
                return $validation;
            }
            
            // Gerar nome único
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $extension;
            $filepath = $this->upload_path . $filename;
            
            // Mover arquivo
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Criar versões otimizadas
                $this->createOptimizedVersions($filepath);
                
                return [
                    'success' => true,
                    'filename' => $filename,
                    'filepath' => $filepath,
                    'url' => $this->getUrl($filename),
                    'size' => filesize($filepath)
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Erro ao mover arquivo'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Erro no upload: ' . $e->getMessage()
            ];
        }
    }
    
    // Upload múltiplo
    public function uploadMultiple($files, $prefix = 'img') {
        $results = [];
        
        foreach ($files['tmp_name'] as $key => $tmp_name) {
            $file = [
                'name' => $files['name'][$key],
                'type' => $files['type'][$key],
                'tmp_name' => $tmp_name,
                'error' => $files['error'][$key],
                'size' => $files['size'][$key]
            ];
            
            $result = $this->uploadSingle($file, $prefix);
            $results[] = $result;
        }
        
        return $results;
    }
    
    // Upload de imagem para produto
    public function uploadProductImage($file, $product_id, $is_primary = false) {
        require_once 'config/database.php';
        
        $result = $this->uploadSingle($file, 'product_' . $product_id);
        
        if ($result['success']) {
            // Salvar no banco de dados
            $db = new Database();
            $conn = $db->getConnection();
            
            if ($conn) {
                try {
                    // Se for imagem principal, remover flag principal de outras
                    if ($is_primary) {
                        $query = "UPDATE produto_imagens SET principal = FALSE 
                                 WHERE produto_id = :produto_id";
                        $stmt = $conn->prepare($query);
                        $stmt->bindParam(':produto_id', $product_id);
                        $stmt->execute();
                    }
                    
                    // Inserir nova imagem
                    $query = "INSERT INTO produto_imagens 
                             (produto_id, imagem_url, principal) 
                             VALUES (:produto_id, :imagem_url, :principal)";
                    
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':produto_id', $product_id);
                    $stmt->bindParam(':imagem_url', $result['url']);
                    $stmt->bindParam(':principal', $is_primary, PDO::PARAM_BOOL);
                    $stmt->execute();
                    
                    $image_id = $conn->lastInsertId();
                    
                    $result['image_id'] = $image_id;
                    
                } catch (PDOException $e) {
                    error_log("Erro ao salvar imagem no banco: " . $e->getMessage());
                }
            }
        }
        
        return $result;
    }
    
    // Upload de logo da loja
    public function uploadStoreLogo($file, $store_id) {
        require_once 'config/database.php';
        
        $result = $this->uploadSingle($file, 'store_' . $store_id . '_logo');
        
        if ($result['success']) {
            // Atualizar banco de dados
            $db = new Database();
            $conn = $db->getConnection();
            
            if ($conn) {
                try {
                    $query = "UPDATE lojas SET logo = :logo WHERE id = :store_id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':logo', $result['url']);
                    $stmt->bindParam(':store_id', $store_id);
                    $stmt->execute();
                    
                } catch (PDOException $e) {
                    error_log("Erro ao atualizar logo da loja: " . $e->getMessage());
                }
            }
        }
        
        return $result;
    }
    
    // Validar arquivo
    private function validateFile($file) {
        // Verificar erros do upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error_messages = [
                UPLOAD_ERR_INI_SIZE => 'Arquivo muito grande',
                UPLOAD_ERR_FORM_SIZE => 'Arquivo muito grande',
                UPLOAD_ERR_PARTIAL => 'Upload parcial',
                UPLOAD_ERR_NO_FILE => 'Nenhum arquivo enviado',
                UPLOAD_ERR_NO_TMP_DIR => 'Diretório temporário não encontrado',
                UPLOAD_ERR_CANT_WRITE => 'Erro ao escrever no disco',
                UPLOAD_ERR_EXTENSION => 'Extensão não permitida'
            ];
            
            return [
                'success' => false,
                'message' => $error_messages[$file['error']] ?? 'Erro desconhecido'
            ];
        }
        
        // Verificar tamanho
        if ($file['size'] > $this->max_size) {
            return [
                'success' => false,
                'message' => 'Arquivo muito grande. Máximo: ' . ($this->max_size / 1024 / 1024) . 'MB'
            ];
        }
        
        // Verificar tipo
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowed_types)) {
            return [
                'success' => false,
                'message' => 'Tipo de arquivo não permitido. Permitidos: ' . implode(', ', $this->allowed_types)
            ];
        }
        
        // Verificar se é realmente uma imagem
        $image_info = getimagesize($file['tmp_name']);
        if (!$image_info) {
            return [
                'success' => false,
                'message' => 'Arquivo não é uma imagem válida'
            ];
        }
        
        return ['success' => true];
    }
    
    // Criar versões otimizadas
    private function createOptimizedVersions($original_path) {
        try {
            $extension = strtolower(pathinfo($original_path, PATHINFO_EXTENSION));
            
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
                // Versão thumbnail (150x150)
                $this->createResizedVersion($original_path, 'thumb_', 150, 150);
                
                // Versão média (500x500)
                $this->createResizedVersion($original_path, 'medium_', 500, 500);
                
                // Versão grande (1200x1200)
                $this->createResizedVersion($original_path, 'large_', 1200, 1200);
                
                // Comprimir imagem original
                $this->compressImage($original_path);
            }
            
        } catch (Exception $e) {
            error_log("Erro ao criar versões otimizadas: " . $e->getMessage());
        }
    }
    
    // Criar versão redimensionada
    private function createResizedVersion($original_path, $prefix, $max_width, $max_height) {
        $directory = dirname($original_path);
        $filename = basename($original_path);
        $new_filename = $prefix . $filename;
        $new_path = $directory . '/' . $new_filename;
        
        // Obter dimensões originais
        list($orig_width, $orig_height, $type) = getimagesize($original_path);
        
        // Calcular novas dimensões mantendo proporção
        $ratio = $orig_width / $orig_height;
        
        if ($max_width / $max_height > $ratio) {
            $new_width = $max_height * $ratio;
            $new_height = $max_height;
        } else {
            $new_width = $max_width;
            $new_height = $max_width / $ratio;
        }
        
        // Criar imagem redimensionada
        $new_image = imagecreatetruecolor($new_width, $new_height);
        
        // Carregar imagem original baseada no tipo
        switch ($type) {
            case IMAGETYPE_JPEG:
                $original_image = imagecreatefromjpeg($original_path);
                break;
            case IMAGETYPE_PNG:
                $original_image = imagecreatefrompng($original_path);
                // Preservar transparência
                imagealphablending($new_image, false);
                imagesavealpha($new_image, true);
                $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
                imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
                break;
            case IMAGETYPE_GIF:
                $original_image = imagecreatefromgif($original_path);
                // Preservar transparência
                $transparency_index = imagecolortransparent($original_image);
                if ($transparency_index >= 0) {
                    $transparent_color = imagecolorsforindex($original_image, $transparency_index);
                    $transparency_index = imagecolorallocate($new_image, 
                        $transparent_color['red'], 
                        $transparent_color['green'], 
                        $transparent_color['blue']);
                    imagefill($new_image, 0, 0, $transparency_index);
                    imagecolortransparent($new_image, $transparency_index);
                }
                break;
            default:
                return false;
        }
        
        // Redimensionar
        imagecopyresampled($new_image, $original_image, 0, 0, 0, 0, 
                          $new_width, $new_height, $orig_width, $orig_height);
        
        // Salvar imagem
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($new_image, $new_path, 85);
                break;
            case IMAGETYPE_PNG:
                imagepng($new_image, $new_path, 8);
                break;
            case IMAGETYPE_GIF:
                imagegif($new_image, $new_path);
                break;
        }
        
        // Liberar memória
        imagedestroy($original_image);
        imagedestroy($new_image);
        
        return true;
    }
    
    // Comprimir imagem
    private function compressImage($image_path) {
        $extension = strtolower(pathinfo($image_path, PATHINFO_EXTENSION));
        
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                $image = imagecreatefromjpeg($image_path);
                imagejpeg($image, $image_path, 85);
                imagedestroy($image);
                break;
                
            case 'png':
                $image = imagecreatefrompng($image_path);
                imagepng($image, $image_path, 8);
                imagedestroy($image);
                break;
        }
    }
    
    // Obter URL pública
    private function getUrl($filename) {
        $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") 
                    . "://" . $_SERVER['HTTP_HOST'];
        $path = str_replace($_SERVER['DOCUMENT_ROOT'], '', $this->upload_path . $filename);
        return $base_url . $path;
    }
    
    // Excluir imagem
    public function deleteImage($filename) {
        $filepath = $this->upload_path . $filename;
        
        if (file_exists($filepath)) {
            // Excluir versões otimizadas
            $versions = ['thumb_', 'medium_', 'large_'];
            foreach ($versions as $prefix) {
                $version_path = $this->upload_path . $prefix . $filename;
                if (file_exists($version_path)) {
                    unlink($version_path);
                }
            }
            
            // Excluir arquivo original
            return unlink($filepath);
        }
        
        return false;
    }
    
    // Limpar imagens antigas
    public function cleanupOldImages($days = 30) {
        $files = glob($this->upload_path . '*');
        $cutoff_time = time() - ($days * 24 * 60 * 60);
        $deleted_count = 0;
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoff_time) {
                if (unlink($file)) {
                    $deleted_count++;
                }
            }
        }
        
        return $deleted_count;
    }
}

// Helper functions para uso global
function handleImageUpload($file, $type = 'product') {
    $uploader = new ImageUploader();
    
    switch ($type) {
        case 'product':
            return $uploader->uploadSingle($file, 'product');
        case 'store_logo':
            return $uploader->uploadSingle($file, 'store_logo');
        case 'user_avatar':
            return $uploader->uploadSingle($file, 'avatar');
        default:
            return $uploader->uploadSingle($file);
    }
}

// Exemplo de uso:
/*
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $uploader = new ImageUploader();
    $result = $uploader->uploadProductImage($_FILES['image'], $product_id, true);
    
    if ($result['success']) {
        echo "Imagem enviada com sucesso!";
    } else {
        echo "Erro: " . $result['message'];
    }
}
*/
?>