<?php
// includes/auth.php - Sistema de autenticação completo com login social
//session_start();
//require_once './config/database.php';
require_once __DIR__ . '/../config/database.php';

class Auth {
    private $conn;
    private $table = 'usuarios';
    private $config;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->loadConfig();
        
        // Inicializar sessão se não existir
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function loadConfig() {
        $this->config = [
            'jwt_secret' => $_ENV['JWT_SECRET'] ?? 'xhalunga-secret-key-2024',
            'jwt_expiry' => $_ENV['JWT_EXPIRY'] ?? 86400, // 24 horas
            'remember_me_days' => $_ENV['REMEMBER_ME_DAYS'] ?? 30,
            'max_login_attempts' => $_ENV['MAX_LOGIN_ATTEMPTS'] ?? 5,
            'lockout_time' => $_ENV['LOCKOUT_TIME'] ?? 900, // 15 minutos
            'password_min_length' => $_ENV['PASSWORD_MIN_LENGTH'] ?? 8,
            'require_email_verification' => $_ENV['REQUIRE_EMAIL_VERIFICATION'] ?? true
        ];
    }

    // ============================================
    // REGISTRO DE USUÁRIO
    // ============================================

    public function register($data) {
        try {
            // Validar dados
            $validation = $this->validateRegistrationData($data);
            if (!$validation['valid']) {
                return $validation;
            }

            // Verificar se email já existe
            if ($this->emailExists($data['email'])) {
                return ['success' => false, 'message' => 'Email já registrado', 'field' => 'email'];
            }

            // Verificar disponibilidade de username
            if (isset($data['username']) && $this->usernameExists($data['username'])) {
                return ['success' => false, 'message' => 'Nome de usuário já em uso', 'field' => 'username'];
            }

            // Gerar hash da senha
            $senha_hash = $this->hashPassword($data['senha']);

            // Gerar tokens
            $token_verificacao = $this->generateVerificationToken();
            $referral_code = $this->generateReferralCode();

            // Iniciar transação
            $this->conn->beginTransaction();

            // Inserir usuário
            $user_id = $this->insertUser($data, $senha_hash, $token_verificacao, $referral_code);
            
            if (!$user_id) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Erro ao criar conta'];
            }

            // Processar tipo específico de usuário
            $this->processUserType($user_id, $data);

            // Processar código de afiliado
            if (isset($data['codigo_afiliado']) && !empty($data['codigo_afiliado'])) {
                $this->processAffiliate($user_id, $data['codigo_afiliado']);
            }

            // Criar perfil do usuário
            $this->createUserProfile($user_id, $data);

            // Enviar email de verificação
            if ($this->config['require_email_verification']) {
                $this->sendVerificationEmail($data['email'], $token_verificacao, $data['nome_completo']);
            }

            // Registrar atividade
            $this->logActivity($user_id, 'register', [
                'tipo_usuario' => $data['tipo_usuario'] ?? 'cliente',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
            ]);

            $this->conn->commit();

            return [
                'success' => true,
                'message' => 'Conta criada com sucesso! ' . 
                           ($this->config['require_email_verification'] ? 'Verifique seu email.' : ''),
                'user_id' => $user_id,
                'requires_verification' => $this->config['require_email_verification']
            ];

        } catch(PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Erro no registro: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor. Tente novamente.'];
        } catch(Exception $e) {
            error_log("Erro geral no registro: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no sistema.'];
        }
    }

    private function validateRegistrationData($data) {
        $errors = [];
        
        // Campos obrigatórios
        $required = ['nome_completo', 'email', 'senha', 'confirmar_senha', 'tipo_usuario'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $errors[$field] = 'Este campo é obrigatório';
            }
        }

        // Validação de email
        if (isset($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email inválido';
        }

        // Validação de senha
        if (isset($data['senha'])) {
            $passwordValidation = $this->validatePassword($data['senha']);
            if (!$passwordValidation['valid']) {
                $errors['senha'] = $passwordValidation['message'];
            }
        }

        // Confirmação de senha
        if (isset($data['senha']) && isset($data['confirmar_senha']) && 
            $data['senha'] !== $data['confirmar_senha']) {
            $errors['confirmar_senha'] = 'As senhas não coincidem';
        }

        // Validação de telefone
        if (isset($data['telefone']) && !empty($data['telefone']) && 
            !preg_match('/^[0-9]{9}$/', preg_replace('/\D/', '', $data['telefone']))) {
            $errors['telefone'] = 'Número de telefone inválido';
        }

        // Aceitação dos termos
        if (!isset($data['termos']) || $data['termos'] !== 'on') {
            $errors['termos'] = 'Você deve aceitar os termos e condições';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'valid' => false,
                'message' => 'Por favor, corrija os erros abaixo',
                'errors' => $errors
            ];
        }

        return ['valid' => true];
    }

    private function validatePassword($password) {
        if (strlen($password) < $this->config['password_min_length']) {
            return [
                'valid' => false,
                'message' => 'A senha deve ter pelo menos ' . $this->config['password_min_length'] . ' caracteres'
            ];
        }

        if (!preg_match('/[A-Z]/', $password)) {
            return [
                'valid' => false,
                'message' => 'A senha deve conter pelo menos uma letra maiúscula'
            ];
        }

        if (!preg_match('/[a-z]/', $password)) {
            return [
                'valid' => false,
                'message' => 'A senha deve conter pelo menos uma letra minúscula'
            ];
        }

        if (!preg_match('/[0-9]/', $password)) {
            return [
                'valid' => false,
                'message' => 'A senha deve conter pelo menos um número'
            ];
        }

        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            return [
                'valid' => false,
                'message' => 'A senha deve conter pelo menos um caractere especial'
            ];
        }

        return ['valid' => true];
    }

    private function insertUser($data, $senha_hash, $token_verificacao, $referral_code) {
        $query = "INSERT INTO usuarios (
                    nome_completo, email, senha, telefone, tipo_usuario, 
                    token_verificacao, codigo_indicacao, data_nascimento, genero,
                    endereco, cidade, provincia, codigo_pais, status,
                    email_verificado, aceita_marketing, aceita_newsletter,
                    criado_em, atualizado_em
                ) VALUES (
                    :nome_completo, :email, :senha, :telefone, :tipo_usuario,
                    :token_verificacao, :codigo_indicacao, :data_nascimento, :genero,
                    :endereco, :cidade, :provincia, :codigo_pais, 'ativo',
                    :email_verificado, :aceita_marketing, :aceita_newsletter,
                    NOW(), NOW()
                )";

        $stmt = $this->conn->prepare($query);
        
        // Valores padrão
        $email_verificado = $this->config['require_email_verification'] ? false : true;
        $aceita_marketing = isset($data['marketing']) && $data['marketing'] === 'on';
        $aceita_newsletter = isset($data['newsletter']) && $data['newsletter'] === 'on';

        $stmt->execute([
            ':nome_completo' => $data['nome_completo'],
            ':email' => $data['email'],
            ':senha' => $senha_hash,
            ':telefone' => $data['telefone'] ?? null,
            ':tipo_usuario' => $data['tipo_usuario'],
            ':token_verificacao' => $token_verificacao,
            ':codigo_indicacao' => $referral_code,
            ':data_nascimento' => isset($data['data_nascimento']) && !empty($data['data_nascimento']) ? $data['data_nascimento'] : null,
            ':genero' => $data['genero'] ?? null,
            ':endereco' => $data['endereco'] ?? null,
            ':cidade' => $data['cidade'] ?? null,
            ':provincia' => $data['provincia'] ?? null,
            ':codigo_pais' => $data['codigo_pais'] ?? '258',
            ':email_verificado' => $email_verificado,
            ':aceita_marketing' => $aceita_marketing,
            ':aceita_newsletter' => $aceita_newsletter
        ]);

        return $this->conn->lastInsertId();
    }

    private function processUserType($user_id, $data) {
        switch ($data['tipo_usuario']) {
            case 'vendedor':
                $this->createSellerAccount($user_id, $data);
                break;
            case 'fornecedor':
                $this->createSupplierAccount($user_id, $data);
                break;
            case 'cliente':
            default:
                $this->createCustomerAccount($user_id, $data);
                break;
        }
    }

    private function createSellerAccount($user_id, $data) {
        $slug = $this->generateSlug($data['nome_loja'] ?? $data['nome_completo'] . ' Loja');
        
        $query = "INSERT INTO lojas (
                    vendedor_id, nome_loja, slug_loja, descricao, 
                    categoria_id, website, status, criado_em
                ) VALUES (
                    :vendedor_id, :nome_loja, :slug_loja, :descricao,
                    :categoria_id, :website, 'pendente', NOW()
                )";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':vendedor_id' => $user_id,
            ':nome_loja' => $data['nome_loja'] ?? $data['nome_completo'] . ' Loja',
            ':slug_loja' => $slug,
            ':descricao' => $data['descricao_loja'] ?? null,
            ':categoria_id' => $data['categoria_loja'] ?? null,
            ':website' => $data['website_loja'] ?? null
        ]);

        // Upload do logo se existir
        if (isset($_FILES['logo_loja']) && $_FILES['logo_loja']['error'] === UPLOAD_ERR_OK) {
            $this->uploadStoreLogo($user_id, $_FILES['logo_loja']);
        }
    }

    private function createSupplierAccount($user_id, $data) {
        $query = "INSERT INTO fornecedores (
                    usuario_id, nome_empresa, nuit, tipo_fornecedor,
                    documento_fiscal, endereco_comercial, status, criado_em
                ) VALUES (
                    :usuario_id, :nome_empresa, :nuit, :tipo_fornecedor,
                    :documento_fiscal, :endereco_comercial, 'ativo', NOW()
                )";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':usuario_id' => $user_id,
            ':nome_empresa' => $data['nome_empresa'] ?? '',
            ':nuit' => $data['nuit'] ?? '',
            ':tipo_fornecedor' => $data['tipo_fornecedor'] ?? 'distribuidor',
            ':documento_fiscal' => $data['documento_fiscal'] ?? null,
            ':endereco_comercial' => $data['endereco_comercial'] ?? ($data['endereco'] ?? null)
        ]);
    }

    private function createCustomerAccount($user_id, $data) {
        // Nada especial para clientes por enquanto
        return true;
    }

    private function processAffiliate($new_user_id, $affiliate_code) {
        $query = "SELECT id FROM usuarios WHERE codigo_indicacao = :codigo";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':codigo' => $affiliate_code]);
        
        if ($affiliate = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $query = "INSERT INTO indicacoes 
                     (indicador_id, indicado_id, status, criado_em)
                     VALUES (:indicador_id, :indicado_id, 'pendente', NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':indicador_id' => $affiliate['id'],
                ':indicado_id' => $new_user_id
            ]);
        }
    }

    // ============================================
    // LOGIN E AUTENTICAÇÃO
    // ============================================

    /**
     * Método login - agora aceita tanto array quanto parâmetros separados
     */
    public function login($credentials, $password = null) {
        try {
            // Se $credentials for string (email) e $password não for nulo
            if (is_string($credentials) && $password !== null) {
                $credentials = [
                    'email' => $credentials,
                    'senha' => $password
                ];
            }
            
            // Verificar se é array
            if (!is_array($credentials)) {
                error_log("Login: credenciais não são array. Tipo: " . gettype($credentials));
                return ['success' => false, 'message' => 'Credenciais inválidas'];
            }

            // Validar entrada
            if (empty($credentials['email']) || empty($credentials['senha'])) {
                return ['success' => false, 'message' => 'Email e senha são obrigatórios'];
            }

            // Verificar bloqueio por tentativas
            $blocked = $this->checkLoginBlock();
            if ($blocked['blocked']) {
                return [
                    'success' => false,
                    'message' => 'Muitas tentativas. Tente novamente em ' . $blocked['remaining'] . ' minutos',
                    'blocked' => true
                ];
            }

            // Buscar usuário
            $user = $this->getUserByEmail($credentials['email']);
            
            if (!$user) {
                $this->recordFailedAttempt();
                return ['success' => false, 'message' => 'Email ou senha incorretos'];
            }

            // Verificar status da conta
            $statusCheck = $this->checkAccountStatus($user);
            if (!$statusCheck['valid']) {
                return $statusCheck;
            }

            // Verificar senha
            if (!password_verify($credentials['senha'], $user['senha'])) {
                $this->recordFailedAttempt();
                return ['success' => false, 'message' => 'Email ou senha incorretos'];
            }

            // Verificar se precisa de 2FA
            if ($this->requiresTwoFactor($user)) {
                return $this->initiateTwoFactor($user);
            }

            // Login bem-sucedido
            $remember = isset($credentials['remember']) ? $credentials['remember'] : false;
            $this->loginUser($user, ['remember' => $remember]);

            return [
                'success' => true,
                'message' => 'Login realizado com sucesso',
                'redirect' => $this->getRedirectUrl($user),
                'user' => $this->sanitizeUserData($user)
            ];

        } catch(PDOException $e) {
            error_log("Erro no login: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor'];
        } catch(Exception $e) {
            error_log("Erro geral no login: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no sistema'];
        }
    }

    public function loginWithSocial($provider, $provider_id, $email = null) {
        try {
            // Verificar se existe vinculação social
            $user = $this->getUserBySocial($provider, $provider_id);
            
            if (!$user && $email) {
                // Tentar encontrar por email
                $user = $this->getUserByEmail($email);
                
                if ($user) {
                    // Vincular conta social
                    $this->linkSocialAccount($user['id'], $provider, $provider_id, $email);
                }
            }

            if (!$user) {
                return [
                    'success' => false, 
                    'message' => 'Conta não encontrada',
                    'requires_registration' => true
                ];
            }

            // Verificar status da conta
            $statusCheck = $this->checkAccountStatus($user);
            if (!$statusCheck['valid']) {
                return $statusCheck;
            }

            // Login bem-sucedido
            $this->loginUser($user, ['remember' => true]);

            return [
                'success' => true,
                'message' => 'Login social realizado com sucesso',
                'redirect' => $this->getRedirectUrl($user),
                'user' => $this->sanitizeUserData($user)
            ];

        } catch(PDOException $e) {
            error_log("Erro no login social: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor'];
        }
    }

    private function getUserBySocial($provider, $provider_id) {
        $query = "SELECT u.* FROM usuarios u
                 INNER JOIN social_logins s ON u.id = s.user_id
                 WHERE s.provider = :provider AND s.provider_id = :provider_id
                 AND u.status = 'ativo'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':provider' => $provider,
            ':provider_id' => $provider_id
        ]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function checkAccountStatus($user) {
        if ($user['status'] !== 'ativo') {
            switch ($user['status']) {
                case 'suspenso':
                    return ['success' => false, 'message' => 'Conta suspensa. Entre em contato com o suporte.'];
                case 'bloqueado':
                    return ['success' => false, 'message' => 'Conta bloqueada por violação dos termos.'];
                case 'inativo':
                    return ['success' => false, 'message' => 'Conta inativa. Verifique seu email.'];
                default:
                    return ['success' => false, 'message' => 'Conta não ativa.'];
            }
        }

        if ($this->config['require_email_verification'] && !$user['email_verificado']) {
            return [
                'success' => false, 
                'message' => 'Email não verificado. Verifique sua caixa de entrada.',
                'requires_verification' => true
            ];
        }

        return ['valid' => true];
    }

    private function loginUser($user, $credentials = []) {
        // Criar sessão
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nome_completo'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_type'] = $user['tipo_usuario'];
        $_SESSION['user_image'] = $user['imagem_perfil'] ?? '';
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['login_ip'] = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $_SESSION['session_token'] = bin2hex(random_bytes(32));

        // Definir cookie de lembrar-me
        if (isset($credentials['remember']) && $credentials['remember']) {
            $this->setRememberMeCookie($user['id']);
        }

        // Limpar tentativas falhadas
        $this->clearFailedAttempts();

        // Atualizar último login
        $this->updateLastLogin($user['id']);

        // Registrar atividade
        $this->logActivity($user['id'], 'login', [
            'method' => isset($credentials['provider']) ? 'social_' . $credentials['provider'] : 'email',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        // Gerar JWT para APIs
        $jwt = $this->generateJWT($user);
        $_SESSION['jwt_token'] = $jwt;
    }

    // ============================================
    // VERIFICAÇÃO DE EMAIL
    // ============================================

    public function verifyEmail($token) {
        try {
            $query = "SELECT id, email, email_verificado FROM usuarios 
                     WHERE token_verificacao = :token AND status = 'ativo'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':token' => $token]);
            
            if ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if ($user['email_verificado']) {
                    return ['success' => false, 'message' => 'Email já verificado'];
                }

                // Atualizar como verificado
                $query = "UPDATE usuarios SET 
                         email_verificado = TRUE,
                         token_verificacao = NULL,
                         atualizado_em = NOW()
                         WHERE id = :id";
                
                $stmt = $this->conn->prepare($query);
                $stmt->execute([':id' => $user['id']]);

                // Registrar atividade
                $this->logActivity($user['id'], 'email_verified');

                return [
                    'success' => true,
                    'message' => 'Email verificado com sucesso!'
                ];
            }

            return ['success' => false, 'message' => 'Token inválido ou expirado'];

        } catch(PDOException $e) {
            error_log("Erro na verificação de email: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor'];
        }
    }

    public function resendVerificationEmail($email) {
        try {
            $user = $this->getUserByEmail($email);
            
            if (!$user) {
                return ['success' => false, 'message' => 'Email não encontrado'];
            }

            if ($user['email_verificado']) {
                return ['success' => false, 'message' => 'Email já verificado'];
            }

            // Gerar novo token
            $new_token = $this->generateVerificationToken();
            
            $query = "UPDATE usuarios SET 
                     token_verificacao = :token,
                     atualizado_em = NOW()
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':token' => $new_token,
                ':id' => $user['id']
            ]);

            // Enviar email
            $this->sendVerificationEmail($user['email'], $new_token, $user['nome_completo']);

            return [
                'success' => true,
                'message' => 'Email de verificação reenviado'
            ];

        } catch(PDOException $e) {
            error_log("Erro ao reenviar email: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor'];
        }
    }

    // ============================================
    // RECUPERAÇÃO DE SENHA
    // ============================================

    public function requestPasswordReset($email) {
        try {
            $user = $this->getUserByEmail($email);
            
            if (!$user) {
                // Por segurança, não revelar se email existe ou não
                return [
                    'success' => true,
                    'message' => 'Se o email existir, enviaremos instruções de recuperação'
                ];
            }

            // Gerar token de reset
            $reset_token = $this->generateResetToken();
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $query = "UPDATE usuarios SET 
                     reset_token = :token,
                     reset_expires = :expires,
                     atualizado_em = NOW()
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':token' => $reset_token,
                ':expires' => $expires_at,
                ':id' => $user['id']
            ]);

            // Enviar email de recuperação
            $this->sendPasswordResetEmail($user['email'], $reset_token, $user['nome_completo']);

            return [
                'success' => true,
                'message' => 'Instruções de recuperação enviadas para seu email'
            ];

        } catch(PDOException $e) {
            error_log("Erro na recuperação de senha: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor'];
        }
    }

    public function resetPassword($token, $new_password) {
        try {
            $query = "SELECT id FROM usuarios 
                     WHERE reset_token = :token 
                     AND reset_expires > NOW()
                     AND status = 'ativo'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':token' => $token]);
            
            if ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
                // Validar nova senha
                $validation = $this->validatePassword($new_password);
                if (!$validation['valid']) {
                    return ['success' => false, 'message' => $validation['message']];
                }

                // Atualizar senha
                $senha_hash = $this->hashPassword($new_password);
                
                $query = "UPDATE usuarios SET 
                         senha = :senha,
                         reset_token = NULL,
                         reset_expires = NULL,
                         atualizado_em = NOW()
                         WHERE id = :id";
                
                $stmt = $this->conn->prepare($query);
                $stmt->execute([
                    ':senha' => $senha_hash,
                    ':id' => $user['id']
                ]);

                // Invalidar todas as sessões ativas
                $this->invalidateUserSessions($user['id']);

                // Registrar atividade
                $this->logActivity($user['id'], 'password_reset');

                return [
                    'success' => true,
                    'message' => 'Senha alterada com sucesso!'
                ];
            }

            return ['success' => false, 'message' => 'Token inválido ou expirado'];

        } catch(PDOException $e) {
            error_log("Erro ao resetar senha: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor'];
        }
    }

    // ============================================
    // SEGURANÇA E SESSÕES
    // ============================================

    public function isLoggedIn() {
        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            // Verificar cookie de lembrar-me
            if ($this->checkRememberMeCookie()) {
                return true;
            }
            return false;
        }

        // Verificar tempo da sessão (8 horas)
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 28800)) {
            $this->logout();
            return false;
        }

        // Verificar se IP mudou
        if (isset($_SESSION['login_ip']) && isset($_SERVER['REMOTE_ADDR']) && 
            $_SESSION['login_ip'] !== $_SERVER['REMOTE_ADDR']) {
            // Para segurança extra, podemos exigir relogin ou apenas logar
            $this->logout();
            return false;
        }

        return true;
    }

    public function logout() {
        // Limpar cookie de lembrar-me
        $this->clearRememberMeCookie();

        // Limpar sessão
        session_unset();
        session_destroy();
        session_write_close();

        return ['success' => true, 'message' => 'Logout realizado'];
    }

    public function changePassword($user_id, $current_password, $new_password) {
        try {
            // Verificar senha atual
            $query = "SELECT senha FROM usuarios WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':id' => $user_id]);
            
            if ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (!password_verify($current_password, $user['senha'])) {
                    return ['success' => false, 'message' => 'Senha atual incorreta'];
                }

                // Validar nova senha
                $validation = $this->validatePassword($new_password);
                if (!$validation['valid']) {
                    return ['success' => false, 'message' => $validation['message']];
                }

                // Atualizar senha
                $senha_hash = $this->hashPassword($new_password);
                
                $query = "UPDATE usuarios SET 
                         senha = :senha,
                         atualizado_em = NOW()
                         WHERE id = :id";
                
                $stmt = $this->conn->prepare($query);
                $stmt->execute([
                    ':senha' => $senha_hash,
                    ':id' => $user_id
                ]);

                // Invalidar outras sessões
                $this->invalidateUserSessions($user_id, true);

                // Registrar atividade
                $this->logActivity($user_id, 'password_changed');

                return [
                    'success' => true,
                    'message' => 'Senha alterada com sucesso!'
                ];
            }

            return ['success' => false, 'message' => 'Usuário não encontrado'];

        } catch(PDOException $e) {
            error_log("Erro ao alterar senha: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro no servidor'];
        }
    }

    // ============================================
    // MÉTODOS AUXILIARES
    // ============================================

    private function generateVerificationToken() {
        return bin2hex(random_bytes(50));
    }

    private function generateResetToken() {
        return bin2hex(random_bytes(32));
    }

    private function generateReferralCode() {
        return strtoupper(substr(md5(uniqid()), 0, 8));
    }

    private function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    private function getUserByEmail($email) {
        $query = "SELECT * FROM usuarios WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function emailExists($email) {
        $query = "SELECT id FROM usuarios WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':email' => $email]);
        return $stmt->rowCount() > 0;
    }

    private function usernameExists($username) {
        $query = "SELECT id FROM usuarios WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':username' => $username]);
        return $stmt->rowCount() > 0;
    }

    private function updateLastLogin($user_id) {
        $query = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $user_id]);
    }

    private function generateSlug($text) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $text)));
        return $slug . '-' . uniqid();
    }

    private function sendVerificationEmail($email, $token, $name) {
        try {
            $verification_url = $this->getBaseUrl() . "/verify.php?token=" . urlencode($token);
            
            // Exemplo básico - implemente com sua biblioteca de email preferida
            $subject = "Verifique seu email - Xhalunga Inc.";
            $message = "Olá $name,\n\n";
            $message .= "Clique no link abaixo para verificar seu email:\n";
            $message .= $verification_url . "\n\n";
            $message .= "Este link expira em 24 horas.\n\n";
            $message .= "Atenciosamente,\nEquipe Xhalunga Inc.";
            
            $headers = "From: no-reply@" . $_SERVER['HTTP_HOST'] . "\r\n";
            $headers .= "Reply-To: suporte@" . $_SERVER['HTTP_HOST'] . "\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            return mail($email, $subject, $message, $headers);
            
        } catch(Exception $e) {
            error_log("Erro ao enviar email de verificação: " . $e->getMessage());
            return false;
        }
    }

    private function sendPasswordResetEmail($email, $token, $name) {
        try {
            $reset_url = $this->getBaseUrl() . "/reset-password.php?token=" . urlencode($token);
            
            $subject = "Redefinição de senha - Xhalunga Inc.";
            $message = "Olá $name,\n\n";
            $message .= "Recebemos uma solicitação para redefinir sua senha.\n";
            $message .= "Clique no link abaixo para criar uma nova senha:\n";
            $message .= $reset_url . "\n\n";
            $message .= "Este link expira em 1 hora.\n";
            $message .= "Se você não solicitou esta redefinição, ignore este email.\n\n";
            $message .= "Atenciosamente,\nEquipe Xhalunga Inc.";
            
            $headers = "From: no-reply@" . $_SERVER['HTTP_HOST'] . "\r\n";
            $headers .= "Reply-To: suporte@" . $_SERVER['HTTP_HOST'] . "\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            return mail($email, $subject, $message, $headers);
            
        } catch(Exception $e) {
            error_log("Erro ao enviar email de recuperação: " . $e->getMessage());
            return false;
        }
    }

    private function getBaseUrl() {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host;
    }

    private function getRedirectUrl($user) {
        switch ($user['tipo_usuario']) {
            case 'admin':
                return 'admin/dashboard.php';
            case 'vendedor':
                return 'vendor/dashboard.php';
            case 'fornecedor':
                return 'supplier/dashboard.php';
            default:
                return 'dashboard.php';
        }
    }

    private function sanitizeUserData($user) {
        unset($user['senha']);
        unset($user['token_verificacao']);
        unset($user['reset_token']);
        unset($user['reset_expires']);
        return $user;
    }

    private function logActivity($user_id, $action, $data = []) {
        try {
            $query = "INSERT INTO user_activity 
                     (user_id, action, data, ip_address, user_agent, created_at)
                     VALUES (:user_id, :action, :data, :ip, :ua, NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':user_id' => $user_id,
                ':action' => $action,
                ':data' => json_encode($data),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
        } catch(PDOException $e) {
            error_log("Erro ao registrar atividade: " . $e->getMessage());
        }
    }

    private function checkLoginBlock() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $key = "login_attempts_{$ip}";
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'count' => 0,
                'last_attempt' => 0,
                'blocked_until' => 0
            ];
        }

        $attempts = $_SESSION[$key];
        
        // Verificar se está bloqueado
        if ($attempts['blocked_until'] > time()) {
            $remaining = ceil(($attempts['blocked_until'] - time()) / 60);
            return ['blocked' => true, 'remaining' => $remaining];
        }

        return ['blocked' => false];
    }

    private function recordFailedAttempt() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $key = "login_attempts_{$ip}";
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'count' => 0,
                'last_attempt' => 0,
                'blocked_until' => 0
            ];
        }

        $attempts = &$_SESSION[$key];
        $attempts['count']++;
        $attempts['last_attempt'] = time();

        // Bloquear após muitas tentativas
        if ($attempts['count'] >= $this->config['max_login_attempts']) {
            $attempts['blocked_until'] = time() + $this->config['lockout_time'];
        }
    }

    private function clearFailedAttempts() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $key = "login_attempts_{$ip}";
        unset($_SESSION[$key]);
    }

    private function setRememberMeCookie($user_id) {
        $token = bin2hex(random_bytes(32));
        $selector = bin2hex(random_bytes(16));
        
        $expires = time() + (86400 * $this->config['remember_me_days']);
        
        try {
            // Salvar no banco de dados
            $query = "INSERT INTO remember_tokens 
                     (user_id, selector, token_hash, expires_at)
                     VALUES (:user_id, :selector, :token_hash, :expires)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':user_id' => $user_id,
                ':selector' => $selector,
                ':token_hash' => hash('sha256', $token),
                ':expires' => date('Y-m-d H:i:s', $expires)
            ]);

            // Definir cookie
            setcookie('remember_me', $selector . ':' . $token, [
                'expires' => $expires,
                'path' => '/',
                'domain' => '',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);

            return true;

        } catch(Exception $e) {
            error_log("Erro ao definir cookie remember me: " . $e->getMessage());
            return false;
        }
    }

    private function checkRememberMeCookie() {
        if (!isset($_COOKIE['remember_me'])) {
            return false;
        }

        list($selector, $token) = explode(':', $_COOKIE['remember_me']);
        
        try {
            $query = "SELECT rt.*, u.* FROM remember_tokens rt
                     INNER JOIN usuarios u ON rt.user_id = u.id
                     WHERE rt.selector = :selector 
                     AND rt.expires_at > NOW()
                     AND u.status = 'ativo'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':selector' => $selector]);
            
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (hash_equals($row['token_hash'], hash('sha256', $token))) {
                    // Login automático
                    $this->loginUser($row);
                    
                    // Renovar token
                    $this->setRememberMeCookie($row['user_id']);
                    
                    return true;
                }
            }

            // Token inválido, limpar cookie
            setcookie('remember_me', '', time() - 3600, '/');
            return false;

        } catch(Exception $e) {
            error_log("Erro ao verificar cookie remember me: " . $e->getMessage());
            setcookie('remember_me', '', time() - 3600, '/');
            return false;
        }
    }

    private function clearRememberMeCookie() {
        setcookie('remember_me', '', time() - 3600, '/');
    }

    private function invalidateUserSessions($user_id, $keep_current = false) {
        try {
            // Remover tokens de lembrar-me
            $query = "DELETE FROM remember_tokens WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':user_id' => $user_id]);

            // Se não for para manter a sessão atual, limpar session_token
            if (!$keep_current && isset($_SESSION['user_id']) && $_SESSION['user_id'] == $user_id) {
                unset($_SESSION['session_token']);
            }

            return true;

        } catch(Exception $e) {
            error_log("Erro ao invalidar sessões: " . $e->getMessage());
            return false;
        }
    }

    private function generateJWT($user) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'type' => $user['tipo_usuario'],
            'iat' => time(),
            'exp' => time() + $this->config['jwt_expiry']
        ]);

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->config['jwt_secret'], true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    private function requiresTwoFactor($user) {
        try {
            // Verificar se usuário ativou 2FA
            $query = "SELECT enabled FROM two_factor_auth WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':user_id' => $user['id']]);
            
            $result = $stmt->fetchColumn();
            return $result ? true : false;

        } catch(Exception $e) {
            error_log("Erro ao verificar 2FA: " . $e->getMessage());
            return false;
        }
    }

    private function initiateTwoFactor($user) {
        try {
            // Gerar código 2FA
            $code = random_int(100000, 999999);
            $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            // Salvar código
            $query = "INSERT INTO two_factor_codes 
                     (user_id, code, expires_at, used)
                     VALUES (:user_id, :code, :expires, FALSE)
                     ON DUPLICATE KEY UPDATE 
                     code = VALUES(code),
                     expires_at = VALUES(expires_at),
                     used = FALSE";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':user_id' => $user['id'],
                ':code' => $code,
                ':expires' => $expires_at
            ]);

            // Enviar código (SMS, email, app authenticator)
            // Implementar de acordo com seu sistema

            // Salvar estado de login pendente
            $_SESSION['pending_2fa_user'] = $user['id'];
            $_SESSION['pending_2fa_time'] = time();

            return [
                'success' => true,
                'requires_2fa' => true,
                'message' => 'Código de verificação enviado'
            ];

        } catch(Exception $e) {
            error_log("Erro ao iniciar 2FA: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erro ao iniciar verificação em duas etapas'
            ];
        }
    }

    private function createUserProfile($user_id, $data) {
        try {
            $query = "INSERT INTO user_profiles 
                     (user_id, bio, website, social_links, preferences, created_at)
                     VALUES (:user_id, :bio, :website, :social_links, :preferences, NOW())";
            
            $preferences = json_encode([
                'theme' => 'light',
                'language' => 'pt',
                'notifications' => true
            ]);

            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':user_id' => $user_id,
                ':bio' => $data['bio'] ?? null,
                ':website' => $data['website'] ?? null,
                ':social_links' => json_encode([]),
                ':preferences' => $preferences
            ]);

            return true;

        } catch(Exception $e) {
            error_log("Erro ao criar perfil: " . $e->getMessage());
            return false;
        }
    }

    private function uploadStoreLogo($user_id, $file) {
        $upload_dir = '../uploads/lojas/';
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 2 * 1024 * 1024; // 2MB

        if (!in_array($file['type'], $allowed_types)) {
            return false;
        }

        if ($file['size'] > $max_size) {
            return false;
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'logo_' . $user_id . '_' . time() . '.' . $extension;
        $filepath = $upload_dir . $filename;

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Atualizar banco de dados
            $query = "UPDATE lojas SET logo = :logo WHERE vendedor_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':logo' => $filename,
                ':user_id' => $user_id
            ]);
            return true;
        }

        return false;
    }

    public function linkSocialAccount($user_id, $provider, $provider_id, $email) {
        try {
            $query = "INSERT INTO social_logins 
                     (user_id, provider, provider_id, email, created_at, last_used)
                     VALUES (:user_id, :provider, :provider_id, :email, NOW(), NOW())
                     ON DUPLICATE KEY UPDATE 
                     email = VALUES(email),
                     last_used = NOW()";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':user_id' => $user_id,
                ':provider' => $provider,
                ':provider_id' => $provider_id,
                ':email' => $email
            ]);

            return true;

        } catch(PDOException $e) {
            error_log("Erro ao vincular conta social: " . $e->getMessage());
            return false;
        }
    }

    // Método para obter informações do usuário atual
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $user_id = $_SESSION['user_id'];
        
        try {
            $query = "SELECT u.*, p.bio, p.website, p.preferences 
                     FROM usuarios u
                     LEFT JOIN user_profiles p ON u.id = p.user_id
                     WHERE u.id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':id' => $user_id]);
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Decodificar preferências
                if ($user['preferences']) {
                    $user['preferences'] = json_decode($user['preferences'], true);
                }
                return $this->sanitizeUserData($user);
            }

            return null;

        } catch(Exception $e) {
            error_log("Erro ao obter usuário atual: " . $e->getMessage());
            return null;
        }
    }

    // Método para verificar permissões
    public function hasPermission($permission) {
        $user = $this->getCurrentUser();
        
        if (!$user) {
            return false;
        }

        // Lógica de permissões baseada no tipo de usuário
        $permissions = [
            'admin' => ['*'],
            'vendedor' => ['manage_products', 'view_sales', 'manage_store'],
            'fornecedor' => ['view_orders', 'manage_inventory'],
            'cliente' => ['purchase', 'view_orders']
        ];

        $user_permissions = $permissions[$user['tipo_usuario']] ?? [];
        
        return in_array($permission, $user_permissions) || 
               in_array('*', $user_permissions) ||
               ($user['tipo_usuario'] === 'admin');
    }

    // Método para atualizar perfil
    public function updateProfile($user_id, $data) {
        try {
            $allowed_fields = [
                'nome_completo', 'telefone', 'data_nascimento', 'genero',
                'endereco', 'cidade', 'provincia', 'codigo_pais',
                'bio', 'website'
            ];

            $updates = [];
            $params = [':id' => $user_id];

            foreach ($data as $key => $value) {
                if (in_array($key, $allowed_fields) && $value !== null) {
                    if ($key === 'bio' || $key === 'website') {
                        // Atualizar user_profiles
                        $this->updateUserProfile($user_id, $key, $value);
                    } else {
                        // Atualizar usuarios
                        $updates[] = "$key = :$key";
                        $params[":$key"] = $value;
                    }
                }
            }

            if (!empty($updates)) {
                $updates[] = "atualizado_em = NOW()";
                $query = "UPDATE usuarios SET " . implode(', ', $updates) . " WHERE id = :id";
                
                $stmt = $this->conn->prepare($query);
                $stmt->execute($params);

                // Atualizar sessão se nome mudou
                if (isset($data['nome_completo'])) {
                    $_SESSION['user_name'] = $data['nome_completo'];
                }
            }

            return ['success' => true, 'message' => 'Perfil atualizado com sucesso'];

        } catch(PDOException $e) {
            error_log("Erro ao atualizar perfil: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao atualizar perfil'];
        }
    }

    private function updateUserProfile($user_id, $field, $value) {
        try {
            // Verificar se perfil existe
            $query = "SELECT id FROM user_profiles WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':user_id' => $user_id]);
            
            if ($stmt->fetch()) {
                // Atualizar
                $query = "UPDATE user_profiles SET $field = :value, updated_at = NOW() WHERE user_id = :user_id";
            } else {
                // Inserir
                $query = "INSERT INTO user_profiles (user_id, $field, created_at) VALUES (:user_id, :value, NOW())";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':user_id' => $user_id,
                ':value' => $value
            ]);

            return true;

        } catch(PDOException $e) {
            error_log("Erro ao atualizar user_profile: " . $e->getMessage());
            return false;
        }
    }

    // Método auxiliar para debug
    public function debug($data) {
        error_log("Auth Debug: " . print_r($data, true));
    }
}

// Inicializar autenticação globalmente
try {
    $auth = new Auth();
} catch(Exception $e) {
    error_log("Erro ao inicializar Auth: " . $e->getMessage());
    // Criar um objeto Auth vazio para evitar erros fatais
    $auth = null;
}
?>