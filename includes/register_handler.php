<?php
// includes/register_handler.php
session_start();
//require_once 'config/database.php';
require_once __DIR__ . '/../config/database.php';
require_once 'includes/auth.php';

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    exit;
}

// Obter dados do formulário
$nome_completo = filter_input(INPUT_POST, 'nome_completo', FILTER_SANITIZE_STRING);
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$senha = $_POST['senha'] ?? '';
$confirmar_senha = $_POST['confirmar_senha'] ?? '';
$telefone = filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_STRING);
$endereco = filter_input(INPUT_POST, 'endereco', FILTER_SANITIZE_STRING);
$cidade = filter_input(INPUT_POST, 'cidade', FILTER_SANITIZE_STRING);
$provincia = filter_input(INPUT_POST, 'provincia', FILTER_SANITIZE_STRING);
$tipo_usuario = filter_input(INPUT_POST, 'tipo_usuario', FILTER_SANITIZE_STRING) ?: 'cliente';

// Validar dados
$errors = [];

if (empty($nome_completo)) {
    $errors[] = 'O nome completo é obrigatório.';
}

if (!$email) {
    $errors[] = 'Email inválido.';
}

if (strlen($senha) < 6) {
    $errors[] = 'A senha deve ter pelo menos 6 caracteres.';
}

if ($senha !== $confirmar_senha) {
    $errors[] = 'As senhas não coincidem.';
}

if (!empty($errors)) {
    $_SESSION['register_errors'] = $errors;
    $_SESSION['old_data'] = $_POST;
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'registro.php'));
    exit;
}

// Inicializar autenticação
$auth = new Auth();

// Tentar registro
$result = $auth->register(
    $nome_completo,
    $email,
    $senha,
    $telefone,
    $tipo_usuario
);

if ($result['success']) {
    // Se for vendedor, salvar informações adicionais da loja
    if ($tipo_usuario === 'vendedor') {
        $nome_loja = filter_input(INPUT_POST, 'nome_loja', FILTER_SANITIZE_STRING);
        $descricao_loja = filter_input(INPUT_POST, 'descricao_loja', FILTER_SANITIZE_STRING);
        $categoria_loja = filter_input(INPUT_POST, 'categoria_loja', FILTER_VALIDATE_INT);
        
        if ($nome_loja) {
            $db = new Database();
            $conn = $db->getConnection();
            
            if ($conn) {
                try {
                    // Atualizar informações da loja
                    $query = "UPDATE lojas 
                             SET nome_loja = :nome_loja, 
                                 descricao = :descricao,
                                 categoria_principal = :categoria
                             WHERE vendedor_id = :vendedor_id";
                    
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':nome_loja', $nome_loja);
                    $stmt->bindParam(':descricao', $descricao_loja);
                    $stmt->bindParam(':categoria', $categoria_loja);
                    $stmt->bindParam(':vendedor_id', $result['user_id']);
                    $stmt->execute();
                } catch(PDOException $e) {
                    error_log("Erro ao atualizar loja: " . $e->getMessage());
                }
            }
        }
    }
    
    // Registrar endereço se fornecido
    if ($endereco || $cidade || $provincia) {
        $db = new Database();
        $conn = $db->getConnection();
        
        if ($conn) {
            try {
                $query = "UPDATE usuarios 
                         SET endereco = :endereco, 
                             cidade = :cidade,
                             provincia = :provincia
                         WHERE id = :id";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':endereco', $endereco);
                $stmt->bindParam(':cidade', $cidade);
                $stmt->bindParam(':provincia', $provincia);
                $stmt->bindParam(':id', $result['user_id']);
                $stmt->execute();
            } catch(PDOException $e) {
                error_log("Erro ao atualizar endereço: " . $e->getMessage());
            }
        }
    }
    
    $_SESSION['register_success'] = $result['message'];
    header('Location: login.php?registered=1');
} else {
    $_SESSION['register_errors'] = [$result['message']];
    $_SESSION['old_data'] = $_POST;
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'registro.php'));
}

exit;