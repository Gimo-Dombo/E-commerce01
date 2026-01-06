<?php
// includes/auth.php
//session_start();
//require_once './config/database.php';
require_once __DIR__ . '/../config/database.php';

class Auth {
    private $conn;
    private $table = 'usuarios';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Registrar novo usuário
    public function register($nome_completo, $email, $senha, $telefone = '', $tipo_usuario = 'cliente') {
        try {
            // Verificar se email já existe
            $query = "SELECT id FROM " . $this->table . " WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email já registrado'];
            }

            // Hash da senha
            $senha_hash = password_hash($senha, PASSWORD_BCRYPT);
            $token_verificacao = bin2hex(random_bytes(50));

            // Inserir usuário
            $query = "INSERT INTO " . $this->table . " 
                     (nome_completo, email, senha, telefone, tipo_usuario, token_verificacao) 
                     VALUES (:nome_completo, :email, :senha, :telefone, :tipo_usuario, :token_verificacao)";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':nome_completo', $nome_completo);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':senha', $senha_hash);
            $stmt->bindParam(':telefone', $telefone);
            $stmt->bindParam(':tipo_usuario', $tipo_usuario);
            $stmt->bindParam(':token_verificacao', $token_verificacao);

            if ($stmt->execute()) {
                $usuario_id = $this->conn->lastInsertId();
                
                // Se for vendedor, criar loja
                if ($tipo_usuario == 'vendedor') {
                    $this->criarLoja($usuario_id, $nome_completo);
                }

                return [
                    'success' => true,
                    'message' => 'Registro realizado com sucesso!',
                    'user_id' => $usuario_id
                ];
            }

            return ['success' => false, 'message' => 'Erro ao registrar'];
        } catch(PDOException $e) {
            error_log("Erro no registro: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor'];
        }
    }

    // Login de usuário
    public function login($email, $senha) {
        try {
            $query = "SELECT id, nome_completo, email, senha, tipo_usuario, verificado, imagem_perfil 
                     FROM " . $this->table . " WHERE email = :email";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($senha, $row['senha'])) {
                    if (!$row['verificado']) {
                        return ['success' => false, 'message' => 'Por favor verifique seu email'];
                    }

                    // Criar sessão
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['user_name'] = $row['nome_completo'];
                    $_SESSION['user_email'] = $row['email'];
                    $_SESSION['user_type'] = $row['tipo_usuario'];
                    $_SESSION['user_image'] = $row['imagem_perfil'];
                    $_SESSION['logged_in'] = true;

                    // Atualizar último login
                    $this->updateLastLogin($row['id']);

                    return ['success' => true, 'message' => 'Login realizado com sucesso'];
                }
            }

            return ['success' => false, 'message' => 'Email ou senha incorretos'];
        } catch(PDOException $e) {
            error_log("Erro no login: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor'];
        }
    }

    // Verificar se usuário está logado
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    // Logout
    public function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Logout realizado'];
    }

    // Criar loja para vendedor
    private function criarLoja($vendedor_id, $nome_completo) {
        try {
            $slug = $this->gerarSlug($nome_completo . ' Loja');
            
            $query = "INSERT INTO lojas (vendedor_id, nome_loja, slug_loja, status) 
                     VALUES (:vendedor_id, :nome_loja, :slug_loja, 'pendente')";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':vendedor_id', $vendedor_id);
            $stmt->bindParam(':nome_loja', $nome_completo);
            $stmt->bindParam(':slug_loja', $slug);
            $stmt->execute();
        } catch(PDOException $e) {
            error_log("Erro ao criar loja: " . $e->getMessage());
        }
    }

    // Gerar slug único
    private function gerarSlug($texto) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $texto)));
        return $slug . '-' . uniqid();
    }

    // Atualizar último login
    private function updateLastLogin($user_id) {
        $query = "UPDATE usuarios SET atualizado_em = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
    }
}

// Inicializar autenticação
$auth = new Auth();
?>