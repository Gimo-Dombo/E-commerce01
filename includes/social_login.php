<?php
// social_login.php - Sistema de Login Social Avançado
//session_start();
//require_once 'config/database.php';
require_once __DIR__ . '/../config/database.php';
require_once 'auth.php';

class SocialLogin {
    private $db;
    private $auth;
    private $config;
    
    public function __construct() {
        $this->db = new Database();
        $this->auth = new Auth();
        $this->loadConfig();
        $this->validateRequest();
    }
    
    private function loadConfig() {
        $this->config = [
            'google' => [
                'client_id' => $_ENV['GOOGLE_CLIENT_ID'] ?? '',
                'client_secret' => $_ENV['GOOGLE_CLIENT_SECRET'] ?? '',
                'redirect_uri' => $this->getBaseUrl() . '/includes/social_login.php?provider=google',
                'auth_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
                'token_url' => 'https://oauth2.googleapis.com/token',
                'userinfo_url' => 'https://www.googleapis.com/oauth2/v3/userinfo',
                'scope' => 'email profile'
            ],
            'facebook' => [
                'client_id' => $_ENV['FACEBOOK_APP_ID'] ?? '',
                'client_secret' => $_ENV['FACEBOOK_APP_SECRET'] ?? '',
                'redirect_uri' => $this->getBaseUrl() . '/includes/social_login.php?provider=facebook',
                'auth_url' => 'https://www.facebook.com/v13.0/dialog/oauth',
                'token_url' => 'https://graph.facebook.com/v13.0/oauth/access_token',
                'userinfo_url' => 'https://graph.facebook.com/v13.0/me',
                'scope' => 'email public_profile'
            ],
            'apple' => [
                'client_id' => $_ENV['APPLE_CLIENT_ID'] ?? '',
                'team_id' => $_ENV['APPLE_TEAM_ID'] ?? '',
                'key_id' => $_ENV['APPLE_KEY_ID'] ?? '',
                'private_key' => $_ENV['APPLE_PRIVATE_KEY'] ?? '',
                'redirect_uri' => $this->getBaseUrl() . '/includes/social_login.php?provider=apple',
                'auth_url' => 'https://appleid.apple.com/auth/authorize',
                'token_url' => 'https://appleid.apple.com/auth/token',
                'scope' => 'email name'
            ],
            'microsoft' => [
                'client_id' => $_ENV['MICROSOFT_CLIENT_ID'] ?? '',
                'client_secret' => $_ENV['MICROSOFT_CLIENT_SECRET'] ?? '',
                'redirect_uri' => $this->getBaseUrl() . '/includes/social_login.php?provider=microsoft',
                'auth_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
                'token_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
                'userinfo_url' => 'https://graph.microsoft.com/v1.0/me',
                'scope' => 'User.Read email profile openid'
            ]
        ];
    }
    
    private function getBaseUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        return $protocol . '://' . $_SERVER['HTTP_HOST'];
    }
    
    private function validateRequest() {
        // Verificar CSRF token
        if (isset($_GET['state'])) {
            if (!isset($_SESSION['oauth2_state']) || $_GET['state'] !== $_SESSION['oauth2_state']) {
                $this->redirectWithError('Token de segurança inválido');
            }
            unset($_SESSION['oauth2_state']);
        }
        
        // Verificar provider
        $provider = $_GET['provider'] ?? '';
        if (!isset($this->config[$provider])) {
            $this->redirectWithError('Provedor de login social não suportado');
        }
        
        // Verificar ação
        $action = $_GET['action'] ?? ($_GET['code'] ? 'callback' : 'login');
        $this->handleAction($action, $provider);
    }
    
    private function handleAction($action, $provider) {
        switch ($action) {
            case 'login':
                $this->initiateLogin($provider);
                break;
            case 'callback':
                $this->handleCallback($provider);
                break;
            case 'connect':
                $this->connectAccount($provider);
                break;
            case 'disconnect':
                $this->disconnectAccount($provider);
                break;
            default:
                $this->redirectWithError('Ação inválida');
        }
    }
    
    public function initiateLogin($provider) {
        $config = $this->config[$provider];
        
        // Gerar state para proteção CSRF
        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth2_state'] = $state;
        $_SESSION['oauth2_provider'] = $provider;
        $_SESSION['oauth2_action'] = $_GET['action'] ?? 'login';
        $_SESSION['oauth2_redirect'] = $_GET['redirect'] ?? '';
        
        // Parâmetros para o OAuth
        $params = [
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['redirect_uri'],
            'response_type' => 'code',
            'scope' => $config['scope'],
            'state' => $state,
            'access_type' => 'online'
        ];
        
        // Parâmetros específicos por provider
        switch ($provider) {
            case 'facebook':
                $params['display'] = 'popup';
                break;
            case 'apple':
                $params['response_mode'] = 'form_post';
                break;
            case 'microsoft':
                $params['response_mode'] = 'query';
                break;
        }
        
        $authUrl = $config['auth_url'] . '?' . http_build_query($params);
        header('Location: ' . $authUrl);
        exit;
    }
    
    public function handleCallback($provider) {
        $code = $_GET['code'] ?? $_POST['code'] ?? '';
        
        if (!$code) {
            $this->redirectWithError('Código de autorização não recebido');
        }
        
        // Obter token de acesso
        $token = $this->getAccessToken($provider, $code);
        if (!$token) {
            $this->redirectWithError('Falha ao obter token de acesso');
        }
        
        // Obter informações do usuário
        $userInfo = $this->getUserInfo($provider, $token);
        if (!$userInfo) {
            $this->redirectWithError('Falha ao obter informações do usuário');
        }
        
        // Processar usuário
        $action = $_SESSION['oauth2_action'] ?? 'login';
        
        switch ($action) {
            case 'login':
                $this->processLogin($provider, $userInfo);
                break;
            case 'connect':
                $this->processConnection($provider, $userInfo);
                break;
            default:
                $this->processRegistration($provider, $userInfo);
        }
    }
    
    private function getAccessToken($provider, $code) {
        $config = $this->config[$provider];
        
        $params = [
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri' => $config['redirect_uri'],
            'code' => $code,
            'grant_type' => 'authorization_code'
        ];
        
        // Headers específicos para Apple
        $headers = [];
        if ($provider === 'apple') {
            $params['client_secret'] = $this->generateAppleClientSecret();
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        
        $response = $this->makeHttpRequest($config['token_url'], 'POST', $params, $headers);
        
        if ($response && isset($response['access_token'])) {
            return $response['access_token'];
        }
        
        return null;
    }
    
    private function generateAppleClientSecret() {
        $config = $this->config['apple'];
        
        $header = json_encode([
            'alg' => 'ES256',
            'kid' => $config['key_id']
        ]);
        
        $claims = json_encode([
            'iss' => $config['team_id'],
            'iat' => time(),
            'exp' => time() + 86400 * 180, // 180 dias
            'aud' => 'https://appleid.apple.com',
            'sub' => $config['client_id']
        ]);
        
        $payload = $this->base64UrlEncode($header) . '.' . $this->base64UrlEncode($claims);
        
        openssl_sign($payload, $signature, $config['private_key'], OPENSSL_ALGO_SHA256);
        
        return $payload . '.' . $this->base64UrlEncode($signature);
    }
    
    private function getUserInfo($provider, $accessToken) {
        $config = $this->config[$provider];
        $url = $config['userinfo_url'];
        
        $headers = [
            'Authorization: Bearer ' . $accessToken,
            'Accept: application/json'
        ];
        
        // Parâmetros específicos por provider
        $params = [];
        if ($provider === 'facebook') {
            $params['fields'] = 'id,name,email,picture.width(400).height(400)';
        }
        
        if ($provider === 'microsoft') {
            $params = [];
            $headers[] = 'Content-Type: application/json';
        }
        
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        $response = $this->makeHttpRequest($url, 'GET', null, $headers);
        
        if ($response) {
            return $this->normalizeUserInfo($provider, $response);
        }
        
        return null;
    }
    
    private function normalizeUserInfo($provider, $data) {
        $normalized = [
            'provider' => $provider,
            'provider_id' => $data['id'] ?? $data['sub'] ?? '',
            'email' => $data['email'] ?? '',
            'verified_email' => $data['email_verified'] ?? $data['verified_email'] ?? false,
            'name' => $data['name'] ?? '',
            'first_name' => $data['given_name'] ?? $data['first_name'] ?? '',
            'last_name' => $data['family_name'] ?? $data['last_name'] ?? '',
            'picture' => '',
            'locale' => $data['locale'] ?? 'pt_MZ'
        ];
        
        // Processar foto de perfil
        switch ($provider) {
            case 'google':
                $normalized['picture'] = $data['picture'] ?? '';
                break;
            case 'facebook':
                if (isset($data['picture']['data']['url'])) {
                    $normalized['picture'] = $data['picture']['data']['url'];
                }
                break;
            case 'apple':
                if (isset($_POST['user'])) {
                    $userData = json_decode($_POST['user'], true);
                    if (isset($userData['name'])) {
                        $normalized['name'] = $userData['name']['firstName'] . ' ' . $userData['name']['lastName'];
                        $normalized['first_name'] = $userData['name']['firstName'];
                        $normalized['last_name'] = $userData['name']['lastName'];
                    }
                }
                break;
            case 'microsoft':
                $normalized['picture'] = 'https://graph.microsoft.com/v1.0/me/photo/$value';
                break;
        }
        
        // Garantir que email esteja presente
        if (empty($normalized['email']) && $provider === 'apple') {
            // Apple pode não fornecer email no primeiro login
            $normalized['email'] = $normalized['provider_id'] . '@apple.private';
        }
        
        return $normalized;
    }
    
    private function processLogin($provider, $userInfo) {
        $conn = $this->db->getConnection();
        
        try {
            // Verificar se usuário existe
            $query = "SELECT u.*, s.provider_id 
                      FROM usuarios u 
                      LEFT JOIN social_logins s ON u.id = s.user_id AND s.provider = :provider
                      WHERE u.email = :email OR s.provider_id = :provider_id";
            
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':email' => $userInfo['email'],
                ':provider' => $provider,
                ':provider_id' => $userInfo['provider_id']
            ]);
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Atualizar último login
                $this->updateLastLogin($user['id']);
                
                // Verificar se precisa vincular conta social
                if (!$user['provider_id']) {
                    $this->linkSocialAccount($user['id'], $provider, $userInfo);
                }
                
                // Logar usuário
                $this->auth->login($user['id']);
                
                // Registrar atividade
                $this->logActivity($user['id'], 'login_social', [
                    'provider' => $provider,
                    'ip' => $_SERVER['REMOTE_ADDR'],
                    'user_agent' => $_SERVER['HTTP_USER_AGENT']
                ]);
                
                // Redirecionar
                $redirect = $_SESSION['oauth2_redirect'] ?? 'dashboard.php';
                $this->redirectWithSuccess('Login realizado com sucesso!', $redirect);
                
            } else {
                // Usuário não existe, redirecionar para registro
                $_SESSION['social_data'] = $userInfo;
                $this->redirectWithMessage('social_registration', 'Por favor, complete seu registro', 'registro.php');
            }
            
        } catch (PDOException $e) {
            $this->redirectWithError('Erro no banco de dados: ' . $e->getMessage());
        }
    }
    
    private function processRegistration($provider, $userInfo) {
        // Salvar dados do social no session para registro
        $_SESSION['social_data'] = $userInfo;
        
        // Redirecionar para página de registro
        $type = $_SESSION['user_type'] ?? 'cliente';
        $this->redirectWithMessage('social_registration', 'Complete seu cadastro', "registro.php?tipo=$type");
    }
    
    private function processConnection($provider, $userInfo) {
        if (!isset($_SESSION['user_id'])) {
            $this->redirectWithError('Você precisa estar logado para vincular contas sociais');
        }
        
        $userId = $_SESSION['user_id'];
        $this->linkSocialAccount($userId, $provider, $userInfo);
        
        $this->redirectWithSuccess(
            "Conta $provider vinculada com sucesso!",
            'perfil.php?tab=social'
        );
    }
    
    private function linkSocialAccount($userId, $provider, $userInfo) {
        $conn = $this->db->getConnection();
        
        try {
            // Verificar se já existe vinculação
            $checkQuery = "SELECT id FROM social_logins 
                          WHERE user_id = :user_id AND provider = :provider";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->execute([
                ':user_id' => $userId,
                ':provider' => $provider
            ]);
            
            if ($checkStmt->fetch()) {
                // Atualizar existente
                $query = "UPDATE social_logins SET 
                         provider_id = :provider_id,
                         email = :email,
                         name = :name,
                         picture = :picture,
                         updated_at = NOW(),
                         last_used = NOW()
                         WHERE user_id = :user_id AND provider = :provider";
            } else {
                // Criar novo
                $query = "INSERT INTO social_logins 
                         (user_id, provider, provider_id, email, name, picture, created_at, last_used)
                         VALUES (:user_id, :provider, :provider_id, :email, :name, :picture, NOW(), NOW())";
            }
            
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':user_id' => $userId,
                ':provider' => $provider,
                ':provider_id' => $userInfo['provider_id'],
                ':email' => $userInfo['email'],
                ':name' => $userInfo['name'],
                ':picture' => $userInfo['picture']
            ]);
            
            // Atualizar foto de perfil se não tiver
            $this->updateProfilePicture($userId, $userInfo['picture']);
            
            return true;
            
        } catch (PDOException $e) {
            error_log("Erro ao vincular conta social: " . $e->getMessage());
            return false;
        }
    }
    
    private function updateProfilePicture($userId, $pictureUrl) {
        if (empty($pictureUrl)) return;
        
        $conn = $this->db->getConnection();
        
        try {
            // Verificar se usuário já tem foto
            $checkQuery = "SELECT foto_perfil FROM usuarios WHERE id = :id";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->execute([':id' => $userId]);
            $user = $checkStmt->fetch();
            
            if (empty($user['foto_perfil'])) {
                // Baixar e salvar imagem
                $imageData = $this->downloadImage($pictureUrl);
                if ($imageData) {
                    $filename = 'profile_' . $userId . '_' . time() . '.jpg';
                    $filepath = 'uploads/profiles/' . $filename;
                    
                    if (file_put_contents($filepath, $imageData)) {
                        $updateQuery = "UPDATE usuarios SET foto_perfil = :foto WHERE id = :id";
                        $updateStmt = $conn->prepare($updateQuery);
                        $updateStmt->execute([
                            ':foto' => $filepath,
                            ':id' => $userId
                        ]);
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Erro ao atualizar foto de perfil: " . $e->getMessage());
        }
    }
    
    private function downloadImage($url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $data = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            return $data;
        }
        
        return null;
    }
    
    private function disconnectAccount($provider) {
        if (!isset($_SESSION['user_id'])) {
            $this->redirectWithError('Acesso negado');
        }
        
        $userId = $_SESSION['user_id'];
        $conn = $this->db->getConnection();
        
        try {
            // Verificar se é o único método de login
            $query = "SELECT COUNT(*) as total FROM social_logins WHERE user_id = :user_id";
            $stmt = $conn->prepare($query);
            $stmt->execute([':user_id' => $userId]);
            $result = $stmt->fetch();
            
            $query2 = "SELECT senha FROM usuarios WHERE id = :user_id";
            $stmt2 = $conn->prepare($query2);
            $stmt2->execute([':user_id' => $userId]);
            $user = $stmt2->fetch();
            
            if ($result['total'] <= 1 && empty($user['senha'])) {
                $this->redirectWithError(
                    'Não é possível desvincular esta conta. Configure uma senha primeiro.',
                    'perfil.php?tab=security'
                );
            }
            
            // Remover vinculação
            $deleteQuery = "DELETE FROM social_logins 
                           WHERE user_id = :user_id AND provider = :provider";
            $deleteStmt = $conn->prepare($deleteQuery);
            $deleteStmt->execute([
                ':user_id' => $userId,
                ':provider' => $provider
            ]);
            
            // Registrar atividade
            $this->logActivity($userId, 'disconnect_social', ['provider' => $provider]);
            
            $this->redirectWithSuccess(
                "Conta $provider desvinculada com sucesso!",
                'perfil.php?tab=social'
            );
            
        } catch (PDOException $e) {
            $this->redirectWithError('Erro ao desvincular conta: ' . $e->getMessage());
        }
    }
    
    private function updateLastLogin($userId) {
        $conn = $this->db->getConnection();
        
        try {
            $query = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->execute([':id' => $userId]);
        } catch (PDOException $e) {
            error_log("Erro ao atualizar último login: " . $e->getMessage());
        }
    }
    
    private function logActivity($userId, $action, $data = []) {
        $conn = $this->db->getConnection();
        
        try {
            $query = "INSERT INTO user_activity 
                     (user_id, action, data, ip_address, user_agent, created_at)
                     VALUES (:user_id, :action, :data, :ip, :ua, NOW())";
            
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':data' => json_encode($data),
                ':ip' => $_SERVER['REMOTE_ADDR'],
                ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
        } catch (PDOException $e) {
            error_log("Erro ao registrar atividade: " . $e->getMessage());
        }
    }
    
    private function makeHttpRequest($url, $method = 'GET', $params = null, $headers = []) {
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($params) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
            }
        }
        
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode >= 200 && $httpCode < 300) {
            return json_decode($response, true);
        } else {
            error_log("HTTP Request failed: $httpCode - $error - URL: $url");
            return null;
        }
    }
    
    private function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    private function redirectWithError($message, $url = 'login.php') {
        $_SESSION['social_error'] = $message;
        header('Location: ' . $url);
        exit;
    }
    
    private function redirectWithSuccess($message, $url = 'dashboard.php') {
        $_SESSION['social_success'] = $message;
        header('Location: ' . $url);
        exit;
    }
    
    private function redirectWithMessage($type, $message, $url) {
        $_SESSION[$type] = $message;
        header('Location: ' . $url);
        exit;
    }
    
    public static function getSocialButtons($action = 'login') {
        $providers = ['google', 'facebook', 'apple', 'microsoft'];
        $buttons = '';
        
        foreach ($providers as $provider) {
            $icon = self::getProviderIcon($provider);
            $name = self::getProviderName($provider);
            $color = self::getProviderColor($provider);
            
            $buttons .= "
                <a href='includes/social_login.php?provider=$provider&action=$action' 
                   class='social-btn social-$provider'
                   style='background: $color'>
                    $icon
                    <span>Continuar com $name</span>
                </a>
            ";
        }
        
        return $buttons;
    }
    
    public static function getConnectedAccounts($userId) {
        // Implementar para mostrar contas conectadas no perfil
        return [];
    }
    
    private static function getProviderIcon($provider) {
        $icons = [
            'google' => '<i class="fab fa-google"></i>',
            'facebook' => '<i class="fab fa-facebook-f"></i>',
            'apple' => '<i class="fab fa-apple"></i>',
            'microsoft' => '<i class="fab fa-microsoft"></i>'
        ];
        
        return $icons[$provider] ?? '<i class="fas fa-user"></i>';
    }
    
    private static function getProviderName($provider) {
        $names = [
            'google' => 'Google',
            'facebook' => 'Facebook',
            'apple' => 'Apple',
            'microsoft' => 'Microsoft'
        ];
        
        return $names[$provider] ?? ucfirst($provider);
    }
    
    private static function getProviderColor($provider) {
        $colors = [
            'google' => '#4285F4',
            'facebook' => '#1877F2',
            'apple' => '#000000',
            'microsoft' => '#0078D4'
        ];
        
        return $colors[$provider] ?? '#667eea';
    }
}

// Inicializar se chamado diretamente
if (basename($_SERVER['PHP_SELF']) === 'social_login.php') {
    $socialLogin = new SocialLogin();
}
?>

<?php
// Interface HTML para login social
if (!isset($socialLogin)) {
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Social - Xhalunga Inc.</title>
    <link rel="stylesheet" href="../css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .social-login-container {
            max-width: 500px;
            margin: 100px auto;
            padding: 40px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .social-login-header {
            margin-bottom: 40px;
        }
        
        .social-login-header h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .social-login-header p {
            color: #666;
            font-size: 1.1rem;
        }
        
        .social-buttons {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .social-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            padding: 16px 24px;
            border-radius: 12px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .social-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .social-btn i {
            font-size: 1.2rem;
        }
        
        .social-btn span {
            flex: 1;
            text-align: center;
        }
        
        .social-google { background: #4285F4; }
        .social-facebook { background: #1877F2; }
        .social-apple { background: #000000; }
        .social-microsoft { background: #0078D4; }
        
        .separator {
            display: flex;
            align-items: center;
            margin: 30px 0;
            color: #999;
        }
        
        .separator::before,
        .separator::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #eee;
        }
        
        .separator span {
            padding: 0 20px;
            font-size: 0.9rem;
        }
        
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .security-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
            text-align: left;
        }
        
        .security-info h3 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1rem;
        }
        
        .security-info ul {
            padding-left: 20px;
            color: #666;
            font-size: 0.9rem;
        }
        
        .security-info li {
            margin-bottom: 8px;
        }
        
        @media (max-width: 600px) {
            .social-login-container {
                margin: 50px 20px;
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="social-login-container">
        <div class="social-login-header">
            <h1><i class="fas fa-shield-alt"></i> Login Seguro</h1>
            <p>Escolha uma forma rápida e segura de acessar sua conta</p>
        </div>
        
        <div class="social-buttons">
            <?php echo SocialLogin::getSocialButtons('login'); ?>
        </div>
        
        <div class="separator">
            <span>ou</span>
        </div>
        
        <a href="../login.php" class="social-btn" style="background: #6c757d;">
            <i class="fas fa-envelope"></i>
            <span>Continuar com Email</span>
        </a>
        
        <a href="../index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Voltar para página inicial
        </a>
        
        <div class="security-info">
            <h3><i class="fas fa-lock"></i> Sua segurança é importante:</h3>
            <ul>
                <li>Nunca solicitamos sua senha das redes sociais</li>
                <li>Seus dados são protegidos com criptografia</li>
                <li>Você pode desvincular a qualquer momento</li>
                <li>Apenas informações básicas são compartilhadas</li>
            </ul>
        </div>
    </div>
    
    <script>
        // Armazenar informações do dispositivo
        localStorage.setItem('login_device', JSON.stringify({
            userAgent: navigator.userAgent,
            platform: navigator.platform,
            language: navigator.language,
            timestamp: new Date().toISOString()
        }));
        
        // Verificar compatibilidade
        function checkCompatibility() {
            const ua = navigator.userAgent;
            const isIE = ua.indexOf('MSIE') !== -1 || ua.indexOf('Trident') !== -1;
            
            if (isIE) {
                alert('Este navegador não suporta login social. Use Chrome, Firefox ou Safari.');
                return false;
            }
            
            return true;
        }
        
        // Redirecionamento suave
        document.querySelectorAll('.social-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!checkCompatibility()) {
                    e.preventDefault();
                    return;
                }
                
                // Mostrar loading
                const originalHTML = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Conectando...</span>';
                this.disabled = true;
                
                // Restaurar após 3 segundos se houver erro
                setTimeout(() => {
                    this.innerHTML = originalHTML;
                    this.disabled = false;
                }, 3000);
            });
        });
    </script>
</body>
</html>
<?php } ?>