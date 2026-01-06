<?php
// includes/login_handler.php
session_start();
require_once 'auth.php';

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    exit;
}

// Obter dados do formulário
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$senha = $_POST['senha'] ?? '';
$remember = isset($_POST['remember']);

// Validar dados
if (!$email || empty($senha)) {
    $_SESSION['login_error'] = 'Por favor, preencha todos os campos.';
    $_SESSION['old_email'] = $_POST['email'] ?? '';
    header('Location: login.php');
    exit;
}

// Inicializar autenticação
$auth = new Auth();

// Tentar login
$result = $auth->login($email, $senha);

if ($result['success']) {
    // Se "lembrar-me" estiver marcado, criar cookie
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        
        // Salvar token no banco de dados
        $db = new Database();
        $conn = $db->getConnection();
        
        if ($conn) {
            try {
                $query = "UPDATE usuarios SET remember_token = :token WHERE email = :email";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':token', $token);
                $stmt->bindParam(':email', $email);
                $stmt->execute();
                
                // Definir cookie por 30 dias
                setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
            } catch(PDOException $e) {
                error_log("Erro ao salvar token: " . $e->getMessage());
            }
        }
    }
    
    // Redirecionar com base no tipo de usuário
    $redirect_url = 'dashboard.php';
    
    if (isset($_SESSION['redirect_to'])) {
        $redirect_url = $_SESSION['redirect_to'];
        unset($_SESSION['redirect_to']);
    }
    
    header('Location: ' . $redirect_url);
} else {
    $_SESSION['login_error'] = $result['message'];
    $_SESSION['old_email'] = $email;
    header('Location: login.php');
}

exit;