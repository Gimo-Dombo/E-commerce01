<?php
// includes/cache.php

class CacheSystem {
    private $cache_dir = 'cache/';
    private $default_ttl = 3600; // 1 hora
    private $enabled = true;
    
    public function __construct($config = null) {
        if ($config) {
            foreach ($config as $key => $value) {
                if (property_exists($this, $key)) {
                    $this->$key = $value;
                }
            }
        }
        
        // Criar diretório de cache se não existir
        if (!file_exists($this->cache_dir)) {
            mkdir($this->cache_dir, 0777, true);
        }
    }
    
    // Gerar chave de cache
    private function generateKey($key) {
        return md5($key);
    }
    
    // Obter caminho do arquivo de cache
    private function getCachePath($key) {
        $hashed_key = $this->generateKey($key);
        return $this->cache_dir . $hashed_key . '.cache';
    }
    
    // Armazenar em cache
    public function set($key, $data, $ttl = null) {
        if (!$this->enabled) {
            return false;
        }
        
        $cache_path = $this->getCachePath($key);
        $ttl = $ttl ?? $this->default_ttl;
        
        $cache_data = [
            'data' => $data,
            'expires_at' => time() + $ttl,
            'created_at' => time()
        ];
        
        $serialized = serialize($cache_data);
        
        // Usar locks para evitar corrupção
        $fp = fopen($cache_path, 'w');
        if (flock($fp, LOCK_EX)) {
            fwrite($fp, $serialized);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
        
        return true;
    }
    
    // Obter do cache
    public function get($key) {
        if (!$this->enabled) {
            return null;
        }
        
        $cache_path = $this->getCachePath($key);
        
        if (!file_exists($cache_path)) {
            return null;
        }
        
        $content = file_get_contents($cache_path);
        $cache_data = unserialize($content);
        
        if (!$cache_data || !isset($cache_data['expires_at'])) {
            return null;
        }
        
        // Verificar se expirou
        if (time() > $cache_data['expires_at']) {
            unlink($cache_path);
            return null;
        }
        
        return $cache_data['data'];
    }
    
    // Verificar se existe no cache
    public function has($key) {
        if (!$this->enabled) {
            return false;
        }
        
        $cache_path = $this->getCachePath($key);
        
        if (!file_exists($cache_path)) {
            return false;
        }
        
        $content = file_get_contents($cache_path);
        $cache_data = unserialize($content);
        
        if (!$cache_data || !isset($cache_data['expires_at'])) {
            return false;
        }
        
        return time() <= $cache_data['expires_at'];
    }
    
    // Excluir do cache
    public function delete($key) {
        $cache_path = $this->getCachePath($key);
        
        if (file_exists($cache_path)) {
            return unlink($cache_path);
        }
        
        return true;
    }
    
    // Limpar cache por prefixo
    public function clearByPrefix($prefix) {
        $files = glob($this->cache_dir . '*');
        $deleted = 0;
        
        foreach ($files as $file) {
            // Ler conteúdo para verificar chave original
            $content = file_get_contents($file);
            $cache_data = unserialize($content);
            
            if ($cache_data && isset($cache_data['data']['_cache_key'])) {
                if (strpos($cache_data['data']['_cache_key'], $prefix) === 0) {
                    unlink($file);
                    $deleted++;
                }
            }
        }
        
        return $deleted;
    }
    
    // Limpar todo o cache
    public function clearAll() {
        $files = glob($this->cache_dir . '*');
        $deleted = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $deleted++;
            }
        }
        
        return $deleted;
    }
    
    // Limpar cache expirado
    public function cleanupExpired() {
        $files = glob($this->cache_dir . '*.cache');
        $deleted = 0;
        
        foreach ($files as $file) {
            $content = file_get_contents($file);
            $cache_data = unserialize($content);
            
            if (!$cache_data || !isset($cache_data['expires_at'])) {
                unlink($file);
                $deleted++;
            } elseif (time() > $cache_data['expires_at']) {
                unlink($file);
                $deleted++;
            }
        }
        
        return $deleted;
    }
    
    // Obter estatísticas do cache
    public function getStats() {
        $files = glob($this->cache_dir . '*.cache');
        $total = count($files);
        $expired = 0;
        $total_size = 0;
        
        foreach ($files as $file) {
            $total_size += filesize($file);
            
            $content = file_get_contents($file);
            $cache_data = unserialize($content);
            
            if ($cache_data && isset($cache_data['expires_at'])) {
                if (time() > $cache_data['expires_at']) {
                    $expired++;
                }
            } else {
                $expired++;
            }
        }
        
        return [
            'total_files' => $total,
            'expired_files' => $expired,
            'active_files' => $total - $expired,
            'total_size' => $total_size,
            'avg_size' => $total > 0 ? $total_size / $total : 0
        ];
    }
}

// Cache de banco de dados
class DatabaseCache {
    private $cache;
    private $db;
    
    public function __construct() {
        $this->cache = new CacheSystem();
        
        require_once 'config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    // Cache de produtos
    public function getProducts($filters = [], $force_refresh = false) {
        $cache_key = 'products_' . md5(serialize($filters));
        
        if (!$force_refresh && $this->cache->has($cache_key)) {
            return $this->cache->get($cache_key);
        }
        
        try {
            $where = ["status = 'ativo'"];
            $params = [];
            
            if (isset($filters['category_id']) && $filters['category_id']) {
                $where[] = "categoria_id = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }
            
            if (isset($filters['seller_id']) && $filters['seller_id']) {
                $where[] = "vendedor_id = :seller_id";
                $params[':seller_id'] = $filters['seller_id'];
            }
            
            if (isset($filters['featured']) && $filters['featured']) {
                $where[] = "em_destaque = TRUE";
            }
            
            if (isset($filters['flash_deal']) && $filters['flash_deal']) {
                $where[] = "promocao_relampago = TRUE AND fim_promocao > NOW()";
            }
            
            if (isset($filters['search']) && $filters['search']) {
                $where[] = "(nome LIKE :search OR descricao LIKE :search)";
                $params[':search'] = '%' . $filters['search'] . '%';
            }
            
            $where_clause = 'WHERE ' . implode(' AND ', $where);
            
            $query = "SELECT p.*, 
                             c.nome as categoria_nome,
                             (SELECT imagem_url FROM produto_imagens 
                              WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                      FROM produtos p
                      LEFT JOIN categorias c ON p.categoria_id = c.id
                      $where_clause
                      ORDER BY p.criado_em DESC
                      LIMIT 100";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Adicionar chave de cache aos dados
            $products['_cache_key'] = $cache_key;
            
            // Armazenar em cache (1 hora)
            $this->cache->set($cache_key, $products, 3600);
            
            return $products;
            
        } catch (PDOException $e) {
            error_log("Erro ao buscar produtos: " . $e->getMessage());
            return [];
        }
    }
    
    // Cache de categorias
    public function getCategories($force_refresh = false) {
        $cache_key = 'categories_all';
        
        if (!$force_refresh && $this->cache->has($cache_key)) {
            return $this->cache->get($cache_key);
        }
        
        try {
            $query = "SELECT * FROM categorias 
                     WHERE ativo = TRUE 
                     ORDER BY ordem_exibicao";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Adicionar chave de cache
            $categories['_cache_key'] = $cache_key;
            
            // Armazenar em cache (6 horas)
            $this->cache->set($cache_key, $categories, 21600);
            
            return $categories;
            
        } catch (PDOException $e) {
            error_log("Erro ao buscar categorias: " . $e->getMessage());
            return [];
        }
    }
    
    // Cache de produto individual
    public function getProduct($product_id, $force_refresh = false) {
        $cache_key = 'product_' . $product_id;
        
        if (!$force_refresh && $this->cache->has($cache_key)) {
            return $this->cache->get($cache_key);
        }
        
        try {
            $query = "SELECT p.*, 
                             c.nome as categoria_nome,
                             u.nome_completo as vendedor_nome,
                             l.nome_loja
                      FROM produtos p
                      LEFT JOIN categorias c ON p.categoria_id = c.id
                      LEFT JOIN usuarios u ON p.vendedor_id = u.id
                      LEFT JOIN lojas l ON p.vendedor_id = l.vendedor_id
                      WHERE p.id = :product_id AND p.status = 'ativo'";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($product) {
                // Obter imagens
                $query = "SELECT * FROM produto_imagens 
                         WHERE produto_id = :product_id 
                         ORDER BY principal DESC";
                
                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':product_id', $product_id);
                $stmt->execute();
                $product['images'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Adicionar chave de cache
                $product['_cache_key'] = $cache_key;
                
                // Armazenar em cache (30 minutos)
                $this->cache->set($cache_key, $product, 1800);
            }
            
            return $product;
            
        } catch (PDOException $e) {
            error_log("Erro ao buscar produto: " . $e->getMessage());
            return null;
        }
    }
    
    // Invalidar cache de produto
    public function invalidateProductCache($product_id) {
        $keys = [
            'product_' . $product_id,
            'products_featured',
            'products_flash_deals'
        ];
        
        foreach ($keys as $key) {
            $this->cache->delete($key);
        }
        
        // Limpar por prefixo
        $this->cache->clearByPrefix('products_');
    }
    
    // Invalidar cache de categorias
    public function invalidateCategoryCache($category_id = null) {
        $this->cache->delete('categories_all');
        
        if ($category_id) {
            $this->cache->clearByPrefix('products_category_' . $category_id);
        }
    }
}

// Sistema de minificação
class MinificationSystem {
    private $minify_css = true;
    private $minify_js = true;
    private $minify_html = true;
    private $cache_dir = 'cache/minified/';
    
    public function __construct($config = null) {
        if ($config) {
            foreach ($config as $key => $value) {
                if (property_exists($this, $key)) {
                    $this->$key = $value;
                }
            }
        }
        
        // Criar diretório de cache
        if (!file_exists($this->cache_dir)) {
            mkdir($this->cache_dir, 0777, true);
        }
    }
    
    // Minificar CSS
    public function minifyCSS($css) {
        if (!$this->minify_css) {
            return $css;
        }
        
        $cache_key = md5($css);
        $cache_file = $this->cache_dir . 'css_' . $cache_key . '.css';
        
        // Verificar cache
        if (file_exists($cache_file) && filemtime($cache_file) > time() - 86400) {
            return file_get_contents($cache_file);
        }
        
        // Remover comentários
        $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css);
        
        // Remover espaços desnecessários
        $css = str_replace(["\r\n", "\r", "\n", "\t", '  ', '    ', '    '], '', $css);
        
        // Remover espaços antes e depois de certos caracteres
        $css = str_replace([' {', ': ', ', ', '; ', ' !', ') '], ['{', ':', ',', ';', '!', ')'], $css);
        $css = str_replace(['{ ', ';  ', ',  ', '! ', '( '], ['{', ';', ',', '!', '(', '('], $css);
        
        // Salvar em cache
        file_put_contents($cache_file, $css);
        
        return $css;
    }
    
    // Minificar JavaScript
    public function minifyJS($js) {
        if (!$this->minify_js) {
            return $js;
        }
        
        $cache_key = md5($js);
        $cache_file = $this->cache_dir . 'js_' . $cache_key . '.js';
        
        // Verificar cache
        if (file_exists($cache_file) && filemtime($cache_file) > time() - 86400) {
            return file_get_contents($cache_file);
        }
        
        // Remover comentários de linha
        $js = preg_replace('!/\*.*?\*/!s', '', $js);
        $js = preg_replace('!//.*?\n!', "\n", $js);
        
        // Remover espaços desnecessários
        $js = preg_replace('/\s+/', ' ', $js);
        
        // Remover espaços específicos
        $js = preg_replace('/\s*([=+\-*\/%&|^,;:{}\[\]()])\s*/', '$1', $js);
        
        // Salvar em cache
        file_put_contents($cache_file, $js);
        
        return $js;
    }
    
    // Minificar HTML
    public function minifyHTML($html) {
        if (!$this->minify_html) {
            return $html;
        }
        
        $cache_key = md5($html);
        $cache_file = $this->cache_dir . 'html_' . $cache_key . '.html';
        
        // Verificar cache
        if (file_exists($cache_file) && filemtime($cache_file) > time() - 86400) {
            return file_get_contents($cache_file);
        }
        
        $search = [
            '/\>[^\S ]+/s',      // remover espaços depois de tags
            '/[^\S ]+\</s',      // remover espaços antes de tags
            '/(\s)+/s',          // remover múltiplos espaços
            '/<!--(.|\s)*?-->/'  // remover comentários HTML
        ];
        
        $replace = [
            '>',
            '<',
            '\\1',
            ''
        ];
        
        $html = preg_replace($search, $replace, $html);
        
        // Salvar em cache
        file_put_contents($cache_file, $html);
        
        return $html;
    }
    
    // Combinar e minificar arquivos CSS
    public function combineAndMinifyCSS($files, $output_file) {
        $combined = '';
        
        foreach ($files as $file) {
            if (file_exists($file)) {
                $combined .= file_get_contents($file) . "\n";
            }
        }
        
        $minified = $this->minifyCSS($combined);
        file_put_contents($output_file, $minified);
        
        return $output_file;
    }
    
    // Combinar e minificar arquivos JS
    public function combineAndMinifyJS($files, $output_file) {
        $combined = '';
        
        foreach ($files as $file) {
            if (file_exists($file)) {
                $combined .= file_get_contents($file) . ";\n";
            }
        }
        
        $minified = $this->minifyJS($combined);
        file_put_contents($output_file, $minified);
        
        return $output_file;
    }
}

// Sistema de otimização de imagens
class ImageOptimizer {
    private $quality_jpg = 85;
    private $quality_png = 8;
    private $max_width = 1920;
    private $max_height = 1080;
    
    public function optimizeImage($source_path, $destination_path = null) {
        if (!$destination_path) {
            $destination_path = $source_path;
        }
        
        $image_info = getimagesize($source_path);
        if (!$image_info) {
            return false;
        }
        
        list($width, $height, $type) = $image_info;
        
        // Verificar se precisa redimensionar
        if ($width > $this->max_width || $height > $this->max_height) {
            $ratio = $width / $height;
            
            if ($this->max_width / $this->max_height > $ratio) {
                $new_width = $this->max_height * $ratio;
                $new_height = $this->max_height;
            } else {
                $new_width = $this->max_width;
                $new_height = $this->max_width / $ratio;
            }
            
            $image = $this->createImageFromType($source_path, $type);
            $new_image = imagecreatetruecolor($new_width, $new_height);
            
            // Preservar transparência para PNG
            if ($type == IMAGETYPE_PNG) {
                imagealphablending($new_image, false);
                imagesavealpha($new_image, true);
                $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
                imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
            }
            
            // Preservar transparência para GIF
            if ($type == IMAGETYPE_GIF) {
                $transparency_index = imagecolortransparent($image);
                if ($transparency_index >= 0) {
                    $transparent_color = imagecolorsforindex($image, $transparency_index);
                    $transparency_index = imagecolorallocate($new_image, 
                        $transparent_color['red'], 
                        $transparent_color['green'], 
                        $transparent_color['blue']);
                    imagefill($new_image, 0, 0, $transparency_index);
                    imagecolortransparent($new_image, $transparency_index);
                }
            }
            
            imagecopyresampled($new_image, $image, 0, 0, 0, 0, 
                              $new_width, $new_height, $width, $height);
            
            $this->saveImageByType($new_image, $destination_path, $type);
            
            imagedestroy($image);
            imagedestroy($new_image);
            
        } else {
            // Apenas comprimir
            $image = $this->createImageFromType($source_path, $type);
            $this->saveImageByType($image, $destination_path, $type);
            imagedestroy($image);
        }
        
        return true;
    }
    
    private function createImageFromType($path, $type) {
        switch ($type) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($path);
            case IMAGETYPE_PNG:
                return imagecreatefrompng($path);
            case IMAGETYPE_GIF:
                return imagecreatefromgif($path);
            case IMAGETYPE_WEBP:
                return imagecreatefromwebp($path);
            default:
                return imagecreatefromjpeg($path);
        }
    }
    
    private function saveImageByType($image, $path, $type) {
        switch ($type) {
            case IMAGETYPE_JPEG:
                return imagejpeg($image, $path, $this->quality_jpg);
            case IMAGETYPE_PNG:
                return imagepng($image, $path, $this->quality_png);
            case IMAGETYPE_GIF:
                return imagegif($image, $path);
            case IMAGETYPE_WEBP:
                return imagewebp($image, $path, $this->quality_jpg);
            default:
                return imagejpeg($image, $path, $this->quality_jpg);
        }
    }
}

// Sistema de compressão Gzip
class CompressionSystem {
    private $enable_gzip = true;
    private $compression_level = 6;
    
    public function startCompression() {
        if ($this->enable_gzip && extension_loaded('zlib')) {
            ob_start(function($buffer) {
                // Verificar se o cliente suporta gzip
                $encoding = isset($_SERVER['HTTP_ACCEPT_ENCODING']) ? $_SERVER['HTTP_ACCEPT_ENCODING'] : '';
                
                if (strpos($encoding, 'gzip') !== false) {
                    $compressed = gzencode($buffer, $this->compression_level);
                    
                    // Apenas enviar comprimido se for menor
                    if (strlen($compressed) < strlen($buffer)) {
                        header('Content-Encoding: gzip');
                        header('Vary: Accept-Encoding');
                        header('Content-Length: ' . strlen($compressed));
                        return $compressed;
                    }
                }
                
                return $buffer;
            });
        }
    }
    
    public function endCompression() {
        if (ob_get_length() > 0) {
            ob_end_flush();
        }
    }
}

// Inicializar sistemas de cache e otimização
$cache_system = new CacheSystem();
$database_cache = new DatabaseCache();
$minification_system = new MinificationSystem();
$image_optimizer = new ImageOptimizer();
$compression_system = new CompressionSystem();

// Iniciar compressão automaticamente
$compression_system->startCompression();

// Registrar shutdown function para limpar cache
register_shutdown_function(function() use ($compression_system) {
    $compression_system->endCompression();
});

// Helper functions
function getCachedProducts($filters = []) {
    global $database_cache;
    return $database_cache->getProducts($filters);
}

function getCachedCategories() {
    global $database_cache;
    return $database_cache->getCategories();
}

function getCachedProduct($product_id) {
    global $database_cache;
    return $database_cache->getProduct($product_id);
}

function invalidateProductCache($product_id) {
    global $database_cache;
    return $database_cache->invalidateProductCache($product_id);
}

function minifyCSS($css) {
    global $minification_system;
    return $minification_system->minifyCSS($css);
}

function minifyJS($js) {
    global $minification_system;
    return $minification_system->minifyJS($js);
}

function minifyHTML($html) {
    global $minification_system;
    return $minification_system->minifyHTML($html);
}
?>