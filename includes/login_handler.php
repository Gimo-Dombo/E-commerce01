<?php
// includes/login_handler.php - Manipulador de login seguro
session_start();

// Configurar headers de segurança
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    $_SESSION['login_error'] = 'Método não permitido';
    header('Location: ../login.php');
    exit;
}

// Verificar se o usuário já está logado
if (isset($_SESSION['user_id']) && $_SESSION['logged_in'] === true) {
    $redirect = isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin' 
        ? 'admin/dashboard.php' 
        : 'dashboard.php';
    header('Location: ../' . $redirect);
    exit;
}

// Carregar arquivo de autenticação com tratamento de erro
$auth_file = __DIR__ . '/auth.php';
if (!file_exists($auth_file)) {
    error_log("Arquivo auth.php não encontrado em: " . $auth_file);
    $_SESSION['login_error'] = 'Sistema temporariamente indisponível';
    header('Location: ../login.php?error=system');
    exit;
}

require_once $auth_file;

// Verificar se o objeto auth foi criado
if (!isset($auth) || $auth === null) {
    $_SESSION['login_error'] = 'Erro no sistema de autenticação';
    header('Location: ../login.php?error=auth');
    exit;
}

// Inicializar array para dados do formulário
$form_data = [];

// Obter dados do formulário com sanitização
$form_data['email'] = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$form_data['senha'] = $_POST['senha'] ?? '';
$form_data['remember'] = isset($_POST['remember']) && $_POST['remember'] == '1';
$form_data['two_factor_code'] = $_POST['two_factor_code'] ?? null;
$form_data['redirect'] = $_POST['redirect'] ?? 'dashboard.php';

// Preservar email antigo para o formulário em caso de erro
$_SESSION['old_email'] = $form_data['email'];

// Validar dados
if (empty($form_data['email']) || empty($form_data['senha'])) {
    $_SESSION['login_error'] = 'Por favor, preencha todos os campos obrigatórios.';
    header('Location: ../login.php?error=empty');
    exit;
}

// Validar formato de email
if (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
    $_SESSION['login_error'] = 'Por favor, insira um endereço de email válido.';
    header('Location: ../login.php?error=invalid_email');
    exit;
}

// Verificar se é uma tentativa de login 2FA
$is_2fa_attempt = isset($_SESSION['pending_2fa_user']) && !empty($form_data['two_factor_code']);

if ($is_2fa_attempt) {
    handleTwoFactorLogin($auth, $_SESSION['pending_2fa_user'], $form_data);
} else {
    handleNormalLogin($auth, $form_data);
}

/**
 * Manipular login normal (sem 2FA)
 */
function handleNormalLogin($auth, $form_data) {
    try {
        // Preparar credenciais para login
        $credentials = [
            'email' => $form_data['email'],
            'senha' => $form_data['senha'],
            'remember' => $form_data['remember']
        ];
        
        // Tentar login
        $result = $auth->login($credentials);
        
        if ($result['success']) {
            // Login bem-sucedido
            
            // Verificar se requer 2FA
            if (isset($result['requires_2fa']) && $result['requires_2fa']) {
                // Configurar sessão para 2FA
                $_SESSION['pending_2fa_user'] = $result['user']['id'] ?? null;
                $_SESSION['pending_2fa_time'] = time();
                
                // Redirecionar de volta para página de login com indicador 2FA
                header('Location: ../login.php?2fa=required&email=' . urlencode($form_data['email']));
                exit;
            }
            
            // Login completo - limpar dados temporários
            unset($_SESSION['old_email']);
            
            // Configurar redirecionamento
            $redirect_url = determineRedirectUrl($result, $form_data['redirect']);
            
            // Registrar login bem-sucedido
            logSecurityEvent('login_success', [
                'user_id' => $_SESSION['user_id'] ?? null,
                'email' => $form_data['email'],
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
            ]);
            
            // Redirecionar
            header('Location: ../' . $redirect_url);
            exit;
            
        } else {
            // Login falhou
            handleLoginFailure($result, $form_data['email']);
        }
        
    } catch (Exception $e) {
        error_log("Erro no login_handler: " . $e->getMessage());
        $_SESSION['login_error'] = 'Erro interno do sistema. Tente novamente mais tarde.';
        header('Location: ../login.php?error=system');
        exit;
    }
}

/**
 * Manipular login com verificação 2FA
 */
function handleTwoFactorLogin($auth, $user_id, $form_data) {
    try {
        // Verificar se o tempo de 2FA ainda é válido (10 minutos)
        if (!isset($_SESSION['pending_2fa_time']) || 
            (time() - $_SESSION['pending_2fa_time']) > 600) {
            
            unset($_SESSION['pending_2fa_user']);
            unset($_SESSION['pending_2fa_time']);
            $_SESSION['login_error'] = 'Tempo de verificação expirado. Faça login novamente.';
            header('Location: ../login.php');
            exit;
        }
        
        // Verificar código 2FA
        $two_factor_result = verifyTwoFactorCode($auth, $user_id, $form_data['two_factor_code']);
        
        if ($two_factor_result['success']) {
            // 2FA bem-sucedido - completar login
            completeTwoFactorLogin($user_id, $form_data);
        } else {
            // 2FA falhou
            $_SESSION['login_error'] = $two_factor_result['message'] ?? 'Código de verificação inválido.';
            $_SESSION['old_email'] = $form_data['email'];
            header('Location: ../login.php?2fa=required&error=1');
            exit;
        }
        
    } catch (Exception $e) {
        error_log("Erro na verificação 2FA: " . $e->getMessage());
        $_SESSION['login_error'] = 'Erro na verificação.';
        header('Location: ../login.php?2fa=required&error=system');
        exit;
    }
}

/**
 * Completar login após 2FA bem-sucedido
 */
function completeTwoFactorLogin($user_id, $form_data) {
    // Limpar dados 2FA da sessão
    unset($_SESSION['pending_2fa_user']);
    unset($_SESSION['pending_2fa_time']);
    unset($_SESSION['old_email']);
    
    // Buscar informações do usuário (pode ser necessário ajustar conforme sua implementação)
    $user_info = getUserInfo($user_id);
    
    if (!$user_info) {
        $_SESSION['login_error'] = 'Erro ao recuperar informações do usuário.';
        header('Location: ../login.php');
        exit;
    }
    
    // Configurar sessão do usuário
    $_SESSION['user_id'] = $user_info['id'];
    $_SESSION['user_name'] = $user_info['nome_completo'];
    $_SESSION['user_email'] = $user_info['email'];
    $_SESSION['user_type'] = $user_info['tipo_usuario'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    $_SESSION['session_token'] = bin2hex(random_bytes(32));
    
    // Configurar cookie "Lembrar-me" se solicitado
    if ($form_data['remember']) {
        setRememberMeCookie($user_info['id']);
    }
    
    // Registrar evento de segurança
    logSecurityEvent('login_2fa_success', [
        'user_id' => $user_info['id'],
        'email' => $user_info['email'],
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
    ]);
    
    // Determinar URL de redirecionamento
    $redirect_url = determineUserRedirect($user_info['tipo_usuario'], $form_data['redirect']);
    
    // Redirecionar
    header('Location: ../' . $redirect_url);
    exit;
}

/**
 * Verificar código 2FA
 */
function verifyTwoFactorCode($auth, $user_id, $code) {
    // Se o objeto auth tiver método para verificar 2FA, use-o
    if (method_exists($auth, 'verifyTwoFactor')) {
        return $auth->verifyTwoFactor($user_id, $code);
    }
    
    // Implementação básica se não existir método específico
    try {
        // Conectar ao banco de dados
        require_once __DIR__ . '/../config/database.php';
        $database = new Database();
        $conn = $database->getConnection();
        
        // Verificar código 2FA no banco
        $query = "SELECT code, expires_at FROM two_factor_codes 
                 WHERE user_id = :user_id AND used = 0 
                 AND expires_at > NOW() 
                 ORDER BY created_at DESC LIMIT 1";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([':user_id' => $user_id]);
        
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['code'] === $code) {
                // Marcar código como usado
                $update = "UPDATE two_factor_codes SET used = 1 WHERE user_id = :user_id AND code = :code";
                $stmt2 = $conn->prepare($update);
                $stmt2->execute([':user_id' => $user_id, ':code' => $code]);
                
                return ['success' => true, 'message' => 'Verificação bem-sucedida'];
            }
        }
        
        return ['success' => false, 'message' => 'Código inválido ou expirado'];
        
    } catch (Exception $e) {
        error_log("Erro na verificação 2FA: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erro na verificação'];
    }
}

/**
 * Manipular falha no login
 */
function handleLoginFailure($result, $email) {
    $_SESSION['login_error'] = $result['message'] ?? 'Credenciais inválidas.';
    $_SESSION['old_email'] = $email;
    
    // Registrar tentativa falhada
    logSecurityEvent('login_failed', [
        'email' => $email,
        'reason' => $result['message'] ?? 'unknown',
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
    ]);
    
    // Verificar tipo de erro para redirecionamento específico
    $error_param = '1'; // Erro genérico
    
    if (isset($result['requires_verification'])) {
        $error_param = 'verify';
        $_SESSION['unverified_email'] = $email;
    } elseif (isset($result['blocked'])) {
        $error_param = 'blocked';
    }
    
    header('Location: ../login.php?error=' . $error_param);
    exit;
}

/**
 * Determinar URL de redirecionamento
 */
function determineRedirectUrl($login_result, $default_redirect) {
    // Prioridade: resultado do login > sessão > padrão
    if (isset($login_result['redirect']) && !empty($login_result['redirect'])) {
        return $login_result['redirect'];
    }
    
    if (isset($_SESSION['redirect_to']) && !empty($_SESSION['redirect_to'])) {
        $redirect = $_SESSION['redirect_to'];
        unset($_SESSION['redirect_to']);
        return $redirect;
    }
    
    return $default_redirect;
}

/**
 * Determinar redirecionamento baseado no tipo de usuário
 */
function determineUserRedirect($user_type, $requested_redirect) {
    // Mapeamento de redirecionamentos por tipo de usuário
    $type_redirects = [
        'admin' => 'admin/dashboard.php',
        'vendedor' => 'vendor/dashboard.php',
        'fornecedor' => 'supplier/dashboard.php',
        'cliente' => 'dashboard.php'
    ];
    
    // Se o usuário solicitou um redirecionamento específico e é permitido
    if ($requested_redirect !== 'dashboard.php' && 
        !str_contains($requested_redirect, 'admin/') && 
        !str_contains($requested_redirect, 'vendor/') && 
        !str_contains($requested_redirect, 'supplier/')) {
        return $requested_redirect;
    }
    
    // Redirecionamento baseado no tipo de usuário
    return $type_redirects[$user_type] ?? 'dashboard.php';
}

/**
 * Configurar cookie "Lembrar-me"
 */
function setRememberMeCookie($user_id) {
    try {
        // Gerar tokens
        $token = bin2hex(random_bytes(32));
        $selector = bin2hex(random_bytes(16));
        $expires = time() + (30 * 24 * 60 * 60); // 30 dias
        
        // Conectar ao banco
        require_once __DIR__ . '/../config/database.php';
        $database = new Database();
        $conn = $database->getConnection();
        
        // Salvar token no banco
        $query = "INSERT INTO remember_tokens 
                 (user_id, selector, token_hash, expires_at, created_at) 
                 VALUES (:user_id, :selector, :token_hash, :expires, NOW()) 
                 ON DUPLICATE KEY UPDATE 
                 token_hash = VALUES(token_hash), 
                 expires_at = VALUES(expires_at)";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':user_id' => $user_id,
            ':selector' => $selector,
            ':token_hash' => hash('sha256', $token),
            ':expires' => date('Y-m-d H:i:s', $expires)
        ]);
        
        // Definir cookie seguro
        setcookie('remember_me', $selector . ':' . $token, [
            'expires' => $expires,
            'path' => '/',
            'domain' => $_SERVER['HTTP_HOST'] ?? '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        
    } catch (Exception $e) {
        error_log("Erro ao configurar cookie remember me: " . $e->getMessage());
        // Não interromper o fluxo principal se houver erro no cookie
    }
}

/**
 * Obter informações do usuário
 */
function getUserInfo($user_id) {
    try {
        require_once __DIR__ . '/../config/database.php';
        $database = new Database();
        $conn = $database->getConnection();
        
        $query = "SELECT id, nome_completo, email, tipo_usuario 
                 FROM usuarios 
                 WHERE id = :id AND status = 'ativo'";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([':id' => $user_id]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Erro ao obter informações do usuário: " . $e->getMessage());
        return false;
    }
}

/**
 * Registrar evento de segurança
 */
function logSecurityEvent($event, $data = []) {
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'data' => $data
    ];
    
    $log_file = __DIR__ . '/../logs/security.log';
    $log_dir = dirname($log_file);
    
    // Criar diretório de logs se não existir
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    // Escrever log
    file_put_contents($log_file, json_encode($log_entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/**
 * Função para verificar se é uma requisição AJAX
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// Se for uma requisição AJAX, enviar resposta JSON
if (isAjaxRequest()) {
    // O processamento AJAX seria feito de forma diferente
    // Esta é uma implementação básica
    try {
        $credentials = [
            'email' => $form_data['email'],
            'senha' => $form_data['senha'],
            'remember' => $form_data['remember']
        ];
        
        $result = $auth->login($credentials);
        
        header('Content-Type: application/json');
        
        if ($result['success']) {
            if (isset($result['requires_2fa']) && $result['requires_2fa']) {
                $_SESSION['pending_2fa_user'] = $result['user']['id'] ?? null;
                $_SESSION['pending_2fa_time'] = time();
                
                echo json_encode([
                    'success' => true,
                    'requires_2fa' => true,
                    'message' => 'Código de verificação necessário'
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'message' => $result['message'] ?? 'Login realizado',
                    'redirect' => determineRedirectUrl($result, $form_data['redirect'])
                ]);
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => $result['message'] ?? 'Credenciais inválidas'
            ]);
        }
        
    } catch (Exception $e) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Erro interno do sistema'
        ]);
    }
    
    exit;
}

exit;
?>