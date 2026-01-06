<?php
// includes/login.php - Manipulador de login seguro
session_start();

// Incluir arquivo de configuração de banco de dados se necessário
$db_config = __DIR__ . '/../config/database.php';
if (file_exists($db_config)) {
    require_once $db_config;
}

/**
 * Classe LoginHandler para processamento de login
 */
class LoginHandler {
    private static $conn = null;
    
    /**
     * Inicializar conexão com banco de dados
     */
    public static function initConnection() {
        if (self::$conn === null) {
            try {
                $database = new Database();
                self::$conn = $database->getConnection();
            } catch (Exception $e) {
                error_log("Erro na conexão: " . $e->getMessage());
                self::$conn = null;
            }
        }
    }
    
    /**
     * Processar requisição de login
     */
    public static function processLogin() {
        // Configurações de segurança
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: DENY");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        
        // Verificar se é uma requisição POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::logSecurityEvent('invalid_method', ['method' => $_SERVER['REQUEST_METHOD']]);
            self::sendErrorResponse('Método não permitido', 405);
        }
        
        // Proteção contra ataques CSRF (opcional)
        if (isset($_POST['csrf_token']) && isset($_SESSION['csrf_token'])) {
            if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                self::logSecurityEvent('invalid_csrf_token');
                self::sendErrorResponse('Token de segurança inválido', 403);
            }
        }
        
        // Limite de taxa (rate limiting)
        if (!self::checkRateLimit()) {
            self::sendErrorResponse('Muitas tentativas. Tente novamente mais tarde.', 429);
        }
        
        // Carregar arquivo de autenticação
        $auth_file = __DIR__ . '/auth.php';
        if (!file_exists($auth_file)) {
            error_log("Arquivo auth.php não encontrado em: " . $auth_file);
            self::sendErrorResponse('Erro no sistema de autenticação', 500);
        }
        
        require_once $auth_file;
        
        // Verificar se o objeto auth foi criado
        if (!isset($auth) || $auth === null) {
            self::sendErrorResponse('Erro no sistema de autenticação', 500);
        }
        
        // Sanitizar e validar entrada
        $input = self::sanitizeInput($_POST);
        
        // Campos obrigatórios
        $required_fields = ['email', 'senha'];
        foreach ($required_fields as $field) {
            if (empty($input[$field])) {
                self::sendErrorResponse('Por favor, preencha todos os campos', 400, ['field' => $field]);
            }
        }
        
        // Validar formato de email
        $email = filter_var(trim($input['email']), FILTER_SANITIZE_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // Tentar tratar como nome de usuário
            $username = self::sanitizeUsername($input['email']);
            $email_from_username = self::getEmailFromUsername($username);
            
            if (!$email_from_username) {
                self::logFailedAttempt($email);
                self::sendErrorResponse('Email ou nome de usuário inválido', 400, ['field' => 'email']);
            }
            $email = $email_from_username;
        }
        
        // Preparar credenciais
        $credentials = [
            'email' => $email,
            'senha' => $input['senha'],
            'remember' => isset($input['remember']) && $input['remember'] == '1',
            'two_factor_code' => $input['two_factor_code'] ?? null,
            'redirect' => $input['redirect'] ?? 'dashboard.php'
        ];
        
        // Tentar login
        self::handleLogin($auth, $credentials);
    }
    
    /**
     * Função principal de login
     */
    private static function handleLogin($auth, $credentials) {
        try {
            $result = $auth->login($credentials);
            
            if ($result['success']) {
                // Login bem-sucedido
                if (isset($result['requires_2fa']) && $result['requires_2fa']) {
                    // Requer verificação 2FA
                    $_SESSION['pending_2fa_user'] = $result['user']['id'] ?? null;
                    $_SESSION['pending_2fa_time'] = time();
                    
                    self::sendSuccessResponse([
                        'requires_2fa' => true,
                        'message' => $result['message'] ?? 'Código de verificação necessário'
                    ]);
                } else {
                    // Login completo bem-sucedido
                    self::clearLoginAttempts();
                    
                    // Registrar login bem-sucedido
                    self::logSecurityEvent('login_success', [
                        'user_id' => $result['user']['id'] ?? null,
                        'email' => $credentials['email']
                    ]);
                    
                    self::sendSuccessResponse([
                        'message' => $result['message'] ?? 'Login realizado com sucesso',
                        'redirect' => $result['redirect'] ?? $credentials['redirect'],
                        'user' => $result['user'] ?? []
                    ]);
                }
            } else {
                // Login falhou
                self::logFailedAttempt($credentials['email']);
                
                if (isset($result['requires_verification'])) {
                    // Email não verificado
                    $_SESSION['unverified_email'] = $credentials['email'];
                    self::sendErrorResponse($result['message'], 403, [
                        'requires_verification' => true,
                        'email' => $credentials['email']
                    ]);
                } elseif (isset($result['blocked'])) {
                    // Conta bloqueada temporariamente
                    self::sendErrorResponse($result['message'], 423, ['blocked' => true]);
                } else {
                    // Outros erros
                    self::sendErrorResponse($result['message'], 401, [
                        'remaining_attempts' => self::getRemainingAttempts()
                    ]);
                }
            }
            
        } catch (Exception $e) {
            error_log("Erro no login_handler: " . $e->getMessage());
            self::logSecurityEvent('login_exception', ['error' => $e->getMessage()]);
            self::sendErrorResponse('Erro interno do sistema', 500);
        }
    }
    
    /**
     * Funções auxiliares
     */
    
    private static function sanitizeInput($data) {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeInput($value);
            } else {
                // Remover espaços extras
                $value = trim($value);
                
                // Sanitizar baseado no tipo de campo
                switch ($key) {
                    case 'email':
                        $sanitized[$key] = filter_var($value, FILTER_SANITIZE_EMAIL);
                        break;
                    case 'senha':
                    case 'two_factor_code':
                        // Não sanitizar senhas ou códigos
                        $sanitized[$key] = $value;
                        break;
                    case 'redirect':
                        $sanitized[$key] = filter_var($value, FILTER_SANITIZE_URL);
                        break;
                    default:
                        $sanitized[$key] = filter_var($value, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW);
                        break;
                }
            }
        }
        
        return $sanitized;
    }
    
    private static function sanitizeUsername($username) {
        $username = trim($username);
        $username = preg_replace('/[^a-zA-Z0-9._-]/', '', $username);
        return substr($username, 0, 50);
    }
    
    private static function getEmailFromUsername($username) {
        self::initConnection();
        
        if (self::$conn === null) {
            return false;
        }
        
        try {
            $query = "SELECT email FROM usuarios WHERE username = :username OR email = :username LIMIT 1";
            $stmt = self::$conn->prepare($query);
            $stmt->execute([':username' => $username]);
            
            if ($result = $stmt->fetch(PDO::FETCH_ASSOC)) {
                return $result['email'];
            }
        } catch (Exception $e) {
            error_log("Erro ao buscar email por username: " . $e->getMessage());
        }
        
        return false;
    }
    
    private static function checkRateLimit() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $key = 'rate_limit_' . $ip;
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'attempts' => 0,
                'first_attempt' => time(),
                'last_attempt' => time()
            ];
        }
        
        $rate_limit = &$_SESSION[$key];
        
        // Limite: 10 tentativas por 15 minutos
        $max_attempts = 10;
        $time_window = 900; // 15 minutos em segundos
        
        // Resetar contador se passou o tempo da janela
        if (time() - $rate_limit['first_attempt'] > $time_window) {
            $rate_limit = [
                'attempts' => 0,
                'first_attempt' => time(),
                'last_attempt' => time()
            ];
        }
        
        // Verificar se excedeu o limite
        if ($rate_limit['attempts'] >= $max_attempts) {
            return false;
        }
        
        $rate_limit['attempts']++;
        $rate_limit['last_attempt'] = time();
        
        return true;
    }
    
    private static function logFailedAttempt($email) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $key = 'failed_attempts_' . md5($email . $ip);
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'count' => 0,
                'last_attempt' => time(),
                'blocked_until' => 0
            ];
        }
        
        $attempts = &$_SESSION[$key];
        $attempts['count']++;
        $attempts['last_attempt'] = time();
        
        // Bloquear após 5 tentativas falhadas
        if ($attempts['count'] >= 5) {
            $attempts['blocked_until'] = time() + 900; // 15 minutos
        }
        
        // Log de segurança
        self::logSecurityEvent('login_failed', [
            'email' => $email,
            'ip' => $ip,
            'attempt_count' => $attempts['count'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    private static function clearLoginAttempts() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $email = $_POST['email'] ?? '';
        $keys_to_clear = [
            'rate_limit_' . $ip,
            'failed_attempts_' . md5($email . $ip)
        ];
        
        foreach ($keys_to_clear as $key) {
            if (isset($_SESSION[$key])) {
                unset($_SESSION[$key]);
            }
        }
    }
    
    private static function getRemainingAttempts() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $email = $_POST['email'] ?? '';
        $key = 'failed_attempts_' . md5($email . $ip);
        
        if (!isset($_SESSION[$key])) {
            return 5;
        }
        
        $attempts = $_SESSION[$key];
        return max(0, 5 - $attempts['count']);
    }
    
    private static function logSecurityEvent($event, $data = []) {
        $log_entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'data' => $data
        ];
        
        $log_file = __DIR__ . '/../logs/security.log';
        $log_dir = dirname($log_file);
        
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        file_put_contents($log_file, json_encode($log_entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
    
    private static function sendSuccessResponse($data) {
        if (self::isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode(array_merge(['success' => true], $data));
            exit;
        } else {
            // Redirecionamento normal
            if (isset($data['redirect'])) {
                header('Location: ' . $data['redirect']);
                exit;
            }
            header('Location: ../dashboard.php');
            exit;
        }
    }
    
    private static function sendErrorResponse($message, $http_code = 400, $data = []) {
        http_response_code($http_code);
        
        if (self::isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode(array_merge([
                'success' => false,
                'message' => $message
            ], $data));
            exit;
        } else {
            // Para requisições normais, armazenar erro na sessão
            $_SESSION['login_error'] = $message;
            $_SESSION['old_email'] = $_POST['email'] ?? '';
            
            // Adicionar dados extras à sessão se necessário
            if (!empty($data)) {
                $_SESSION['login_error_data'] = $data;
            }
            
            header('Location: ../login.php?error=' . urlencode($message));
            exit;
        }
    }
    
    private static function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Processar verificação 2FA (método auxiliar)
     */
    public static function processTwoFactorVerification($auth, $user_id, $code) {
        try {
            // Verificar se o método verifyTwoFactor existe no objeto auth
            if (method_exists($auth, 'verifyTwoFactor')) {
                $result = $auth->verifyTwoFactor($user_id, $code);
            } else {
                // Implementação básica se o método não existir
                $result = self::basicTwoFactorVerification($user_id, $code);
            }
            
            if ($result['success']) {
                return [
                    'success' => true,
                    'message' => 'Verificação bem-sucedida'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $result['message'] ?? 'Código inválido'
                ];
            }
            
        } catch (Exception $e) {
            error_log("Erro na verificação 2FA: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erro na verificação'
            ];
        }
    }
    
    private static function basicTwoFactorVerification($user_id, $code) {
        self::initConnection();
        
        if (self::$conn === null) {
            return ['success' => false, 'message' => 'Erro de conexão'];
        }
        
        try {
            $query = "SELECT code, expires_at FROM two_factor_codes 
                     WHERE user_id = :user_id AND used = 0 
                     AND expires_at > NOW() 
                     ORDER BY created_at DESC LIMIT 1";
            
            $stmt = self::$conn->prepare($query);
            $stmt->execute([':user_id' => $user_id]);
            
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if ($row['code'] == $code) {
                    // Marcar código como usado
                    $update = "UPDATE two_factor_codes SET used = 1 WHERE user_id = :user_id AND code = :code";
                    $stmt2 = self::$conn->prepare($update);
                    $stmt2->execute([':user_id' => $user_id, ':code' => $code]);
                    
                    return ['success' => true];
                }
            }
            
            return ['success' => false, 'message' => 'Código inválido ou expirado'];
            
        } catch (Exception $e) {
            error_log("Erro na verificação básica 2FA: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro na verificação'];
        }
    }
}

// Processar login se for uma requisição POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    LoginHandler::processLogin();
} else {
    // Se não for POST, redirecionar para a página de login
    header('Location: ../login.php');
    exit;
}

// Versão de fallback se a classe não for usada
function simpleLoginHandler() {
    session_start();
    
    // Verificar método POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../login.php?error=method');
        exit;
    }
    
    // Validar entrada básica
    if (empty($_POST['email']) || empty($_POST['senha'])) {
        $_SESSION['login_error'] = 'Preencha email e senha';
        $_SESSION['old_email'] = $_POST['email'] ?? '';
        header('Location: ../login.php?error=empty');
        exit;
    }
    
    // Carregar auth.php
    $auth_file = __DIR__ . '/auth.php';
    if (!file_exists($auth_file)) {
        $_SESSION['login_error'] = 'Erro no sistema';
        header('Location: ../login.php?error=system');
        exit;
    }
    
    require_once $auth_file;
    
    // Verificar se auth existe
    if (!isset($auth)) {
        $_SESSION['login_error'] = 'Erro de autenticação';
        header('Location: ../login.php?error=auth');
        exit;
    }
    
    // Preparar credenciais
    $credentials = [
        'email' => filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL),
        'senha' => $_POST['senha'],
        'remember' => isset($_POST['remember']) && $_POST['remember'] == '1',
        'redirect' => $_POST['redirect'] ?? 'dashboard.php'
    ];
    
    // Tentar login
    try {
        $result = $auth->login($credentials);
        
        if ($result['success']) {
            // Redirecionar
            $redirect = $result['redirect'] ?? $credentials['redirect'];
            header('Location: ../' . $redirect);
            exit;
        } else {
            $_SESSION['login_error'] = $result['message'];
            $_SESSION['old_email'] = $credentials['email'];
            header('Location: ../login.php?error=1');
            exit;
        }
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        $_SESSION['login_error'] = 'Erro no sistema';
        header('Location: ../login.php?error=system');
        exit;
    }
}

// Para usar a versão simples, descomente a linha abaixo:
// simpleLoginHandler();


?>


// Adicione isso ao seu arquivo JavaScript ou no final do login.php
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    
    if (loginForm) {
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Desabilitar botão de submit
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Entrando...';
            submitBtn.disabled = true;
            
            // Coletar dados do formulário
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            
            try {
                // Enviar requisição
                const response = await fetch('includes/login_handler.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data),
                    credentials: 'same-origin'
                });
                
                const result = await response.json();
                
                if (result.success) {
                    if (result.requires_2fa) {
                        // Mostrar seção 2FA
                        document.getElementById('twoFactorSection').classList.remove('hidden');
                        document.getElementById('twoFactorCode').focus();
                        showNotification('Insira o código de verificação enviado para seu email/telefone', 'info');
                    } else {
                        // Redirecionar para dashboard
                        showNotification(result.message, 'success');
                        setTimeout(() => {
                            window.location.href = result.redirect;
                        }, 1000);
                    }
                } else {
                    // Mostrar erro
                    showNotification(result.message, 'error');
                    
                    // Se for erro de verificação, mostrar link para reenviar email
                    if (result.requires_verification) {
                        showNotification('Clique aqui para reenviar email de verificação', 'warning', true);
                    }
                }
                
            } catch (error) {
                console.error('Erro:', error);
                showNotification('Erro de conexão. Tente novamente.', 'error');
                
                // Fallback: enviar formulário da maneira tradicional
                console.log('Usando fallback de formulário tradicional');
                this.submit();
            } finally {
                // Reabilitar botão
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    }
    
    // Função para mostrar notificações
    function showNotification(message, type = 'info', isActionable = false) {
        // Criar elemento de notificação
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${getIconByType(type)}"></i>
                <span>${message}</span>
                ${isActionable ? '<button class="notification-action" onclick="resendVerificationEmail()">Reenviar</button>' : ''}
            </div>
            <button class="notification-close" onclick="this.parentElement.remove()">&times;</button>
        `;
        
        // Adicionar ao corpo
        document.body.appendChild(notification);
        
        // Remover automaticamente após 5 segundos
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
    
    function getIconByType(type) {
        switch(type) {
            case 'success': return 'check-circle';
            case 'error': return 'exclamation-circle';
            case 'warning': return 'exclamation-triangle';
            default: return 'info-circle';
        }
    }
    
    // Função global para reenviar email de verificação
    window.resendVerificationEmail = function() {
        const email = document.getElementById('email').value;
        if (email) {
            fetch('includes/resend_verification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email: email })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Email de verificação reenviado!', 'success');
                } else {
                    showNotification('Erro ao reenviar email: ' + data.message, 'error');
                }
            })
            .catch(error => {
                showNotification('Erro de conexão', 'error');
            });
        }
    };
});