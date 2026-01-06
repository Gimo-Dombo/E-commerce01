<?php
// login.php - Versão avançada (Corrigida e Otimizada)
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirecionar se já estiver logado
if (isset($_SESSION['user_id'])) {
    $redirect = isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin' ? 'admin/dashboard.php' : 'dashboard.php';
    header('Location: ' . $redirect);
    exit;
}

// Inicializar array de tentativas se não existir
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = [];
}

// Obter dados da URL com validação
$registered = isset($_GET['registered']) && $_GET['registered'] == '1';
$verified = isset($_GET['verified']) && $_GET['verified'] == '1';
$reset = isset($_GET['reset']) && $_GET['reset'] == '1';
$type = isset($_GET['type']) ? htmlspecialchars($_GET['type']) : '';
$redirect = isset($_GET['redirect']) ? urldecode(htmlspecialchars($_GET['redirect'])) : 'dashboard.php';

// Verificar bloqueio de tentativas
$blocked = false;
$remaining = 0;
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

if (isset($_SESSION['login_attempts'][$ip])) {
    $attempts = $_SESSION['login_attempts'][$ip];
    if ($attempts['count'] >= 5 && time() - $attempts['last_attempt'] < 900) {
        $blocked = true;
        $remaining = 900 - (time() - $attempts['last_attempt']);
    }
}

// Obter configurações do site
$site_name = "Xhalunga Inc.";
$welcome_message = "Bem-vindo de volta! Faça login para continuar sua jornada.";

// Headers de segurança
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
?>

<!DOCTYPE html>
<html lang="pt-MZ" class="modern-theme">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Login - <?php echo htmlspecialchars($site_name); ?></title>
    
    <!-- SEO -->
    <meta name="description" content="Faça login na sua conta <?php echo htmlspecialchars($site_name); ?>">
    <meta name="robots" content="noindex, follow">
    
    <!-- Segurança -->
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://unpkg.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; script-src 'self' https://cdn.jsdelivr.net; connect-src 'self'">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="css/global.css">
    <link rel="stylesheet" href="css/auth1.css?v=4.0">
    <link rel="stylesheet" href="css/animations.css">
    
    <style>
        /* Estilos de fallback caso os arquivos CSS falhem */
        .hidden { display: none !important; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 20px; border-radius: 10px; max-width: 500px; width: 90%; }
        .error-message { color: #dc3545; font-size: 0.875rem; margin-top: 5px; }
        .input.error { border-color: #dc3545 !important; }
    </style>
</head>
<body>
    <!-- Background Effects -->
    <div class="login-background">
        <div class="background-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
            <div class="shape shape-4"></div>
        </div>
        <canvas id="loginCanvas"></canvas>
    </div>
    
    <!-- Auth Container -->
    <div class="auth-container">
        <div class="auth-card login-card">
            <!-- Header -->
            <div class="auth-header">
                <a href="index.php" class="logo animated-fade-in">
                    <div class="logo-icon gradient-bg">
                        <i class="fas fa-store-alt"></i>
                    </div>
                    <div class="logo-text">
                        <h1><?php echo htmlspecialchars($site_name); ?></h1>
                        <p>Marketplace Moçambicano</p>
                    </div>
                </a>
                
                <h1 class="animated-fade-in" data-delay="100">Bem-vindo de volta!</h1>
                <p class="animated-fade-in" data-delay="200"><?php echo htmlspecialchars($welcome_message); ?></p>
            </div>

            <!-- Alertas -->
            <div class="alerts-container">
                <?php if ($registered): ?>
                    <div class="alert alert-success animated-slide-down">
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <strong>Conta criada com sucesso!</strong>
                            <p>Por favor, faça login para ativar sua conta.</p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($verified): ?>
                    <div class="alert alert-success animated-slide-down">
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <strong>Email verificado!</strong>
                            <p>Sua conta foi ativada com sucesso.</p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($reset): ?>
                    <div class="alert alert-success animated-slide-down">
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <strong>Senha redefinida!</strong>
                            <p>Sua senha foi alterada com sucesso.</p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['login_error'])): ?>
                    <div class="alert alert-danger animated-slide-down">
                        <i class="fas fa-exclamation-circle"></i>
                        <div>
                            <strong>Erro no login!</strong>
                            <p><?php echo htmlspecialchars($_SESSION['login_error']); ?></p>
                        </div>
                    </div>
                    <?php unset($_SESSION['login_error']); ?>
                <?php endif; ?>
                
                <?php if ($blocked): ?>
                    <div class="alert alert-warning animated-slide-down">
                        <i class="fas fa-lock"></i>
                        <div>
                            <strong>Acesso bloqueado temporariamente!</strong>
                            <p>Muitas tentativas de login. Tente novamente em <?php echo ceil($remaining / 60); ?> minutos.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Formulário de Login -->
            <form method="POST" action="includes/login_handler.php" class="auth-form" id="loginForm" 
                  <?php echo $blocked ? 'onsubmit="event.preventDefault(); return false;"' : ''; ?> novalidate>
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo bin2hex(random_bytes(32)); ?>">
                
                <div class="form-group animated-fade-in" data-delay="300">
                    <label for="email" class="required">
                        <i class="fas fa-envelope"></i> Email ou Nome de Usuário
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" id="email" name="email" 
                               value="<?php echo isset($_SESSION['old_email']) ? htmlspecialchars($_SESSION['old_email']) : ''; ?>"
                               required 
                               <?php echo $blocked ? 'disabled' : ''; ?>
                               autocomplete="email username"
                               pattern="^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$|^[a-zA-Z0-9_]{3,}$"
                               title="Digite um email válido ou nome de usuário (mínimo 3 caracteres)">
                        <?php if (!$blocked): ?>
                            <button type="button" class="input-action" onclick="fillDemoAccount('client')" title="Conta demo cliente">
                                <i class="fas fa-magic"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php 
                    if (isset($_SESSION['old_email'])) {
                        unset($_SESSION['old_email']);
                    }
                    ?>
                </div>

                <div class="form-group animated-fade-in" data-delay="400">
                    <label for="password" class="required">
                        <i class="fas fa-lock"></i> Senha
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-key"></i>
                        <input type="password" id="password" name="senha" 
                               required <?php echo $blocked ? 'disabled' : ''; ?>
                               autocomplete="current-password"
                               minlength="6">
                        <button type="button" class="toggle-password" id="togglePassword" aria-label="Mostrar/ocultar senha">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-options">
                        <div class="password-strength-indicator hidden" id="passwordStrength">
                            <div class="strength-bar"></div>
                        </div>
                    </div>
                </div>

                <div class="form-options animated-fade-in" data-delay="500">
                    <label class="checkbox remember-me">
                        <input type="checkbox" name="remember" id="remember" value="1"
                               <?php echo $blocked ? 'disabled' : ''; ?>>
                        <span class="checkbox-custom"></span>
                        <span>Lembrar-me por 30 dias</span>
                    </label>
                    <a href="esqueci-senha.php" class="forgot-password">
                        <i class="fas fa-question-circle"></i> Esqueci a senha
                    </a>
                </div>

                <div class="form-group animated-fade-in" data-delay="600">
                    <button type="submit" class="btn-primary btn-block btn-login" 
                            id="loginBtn" <?php echo $blocked ? 'disabled' : ''; ?>>
                        <i class="fas fa-sign-in-alt"></i>
                        <span id="loginBtnText">Entrar na Conta</span>
                        <div class="spinner hidden" id="loginSpinner"></div>
                    </button>
                    
                    <?php if (!$blocked): ?>
                        <button type="button" class="btn-secondary btn-block btn-demo" 
                                onclick="showDemoAccounts()">
                            <i class="fas fa-user-secret"></i> Acessar Contas Demo
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Verificação 2FA (oculta inicialmente) -->
                <div class="two-factor-section hidden" id="twoFactorSection">
                    <div class="form-group">
                        <label for="twoFactorCode" class="required">
                            <i class="fas fa-shield-alt"></i> Código de Verificação
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-mobile-alt"></i>
                            <input type="text" id="twoFactorCode" name="two_factor_code" 
                                   placeholder="000000" maxlength="6" pattern="[0-9]{6}"
                                   inputmode="numeric">
                        </div>
                        <small class="form-text">
                            Digite o código de 6 dígitos do seu aplicativo autenticador
                        </small>
                    </div>
                    
                    <div class="two-factor-options">
                        <button type="button" class="btn-text" onclick="resendTwoFactorCode()">
                            <i class="fas fa-redo"></i> Reenviar código
                        </button>
                        <button type="button" class="btn-text" onclick="useBackupCode()">
                            <i class="fas fa-key"></i> Usar código de backup
                        </button>
                    </div>
                </div>
            </form>

            <!-- Login Social -->
            <div class="social-login-section animated-fade-in" data-delay="700">
                <div class="divider">
                    <span>ou entre com</span>
                </div>
                
                <div class="social-login-grid">
                    <button type="button" class="btn-social btn-google" 
                            onclick="socialLogin('google')" <?php echo $blocked ? 'disabled' : ''; ?>>
                        <i class="fab fa-google"></i>
                        <span>Google</span>
                    </button>
                    <button type="button" class="btn-social btn-facebook" 
                            onclick="socialLogin('facebook')" <?php echo $blocked ? 'disabled' : ''; ?>>
                        <i class="fab fa-facebook-f"></i>
                        <span>Facebook</span>
                    </button>
                    <button type="button" class="btn-social btn-apple" 
                            onclick="socialLogin('apple')" <?php echo $blocked ? 'disabled' : ''; ?>>
                        <i class="fab fa-apple"></i>
                        <span>Apple</span>
                    </button>
                    <button type="button" class="btn-social btn-microsoft" 
                            onclick="socialLogin('microsoft')" <?php echo $blocked ? 'disabled' : ''; ?>>
                        <i class="fab fa-microsoft"></i>
                        <span>Microsoft</span>
                    </button>
                </div>
                
                <div class="biometric-login">
                    <button type="button" class="btn-biometric hidden" id="biometricBtn" 
                            onclick="authenticateBiometric()">
                        <i class="fas fa-fingerprint"></i>
                        <span>Login Biométrico</span>
                    </button>
                </div>
            </div>

            <!-- Footer -->
            <div class="auth-footer animated-fade-in" data-delay="800">
                <div class="login-links">
                    <p>Novo por aqui? 
                        <a href="registro.php<?php echo $type ? '?type=' . htmlspecialchars($type) : ''; ?>" 
                           class="animated-link">Crie sua conta</a>
                    </p>
                    
                    <div class="quick-links">
                        <a href="registro.php?tipo=vendedor">
                            <i class="fas fa-store"></i> Tornar-se vendedor
                        </a>
                        <a href="registro.php?tipo=fornecedor">
                            <i class="fas fa-truck"></i> Fornecedor
                        </a>
                        <a href="sobre.php">
                            <i class="fas fa-info-circle"></i> Sobre nós
                        </a>
                        <a href="suporte.php">
                            <i class="fas fa-headset"></i> Suporte
                        </a>
                    </div>
                </div>
                
                <div class="security-info">
                    <i class="fas fa-shield-alt"></i>
                    <span>Seu login é seguro e criptografado</span>
                </div>
                
                <p class="copyright">
                    © <?php echo date('Y'); ?> <?php echo htmlspecialchars($site_name); ?>. 
                    <a href="privacidade.php">Privacidade</a> • 
                    <a href="termos.php">Termos</a>
                </p>
            </div>

            <!-- Modal de Contas Demo -->
            <div class="modal" id="demoModal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Contas de Demonstração</h3>
                        <button class="close-modal" onclick="closeModal('demoModal')" aria-label="Fechar">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="demo-accounts">
                            <div class="demo-account" onclick="fillDemoAccount('client')" role="button" tabindex="0">
                                <div class="demo-icon client">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="demo-info">
                                    <h4>Cliente</h4>
                                    <p>Acesse como cliente para explorar produtos</p>
                                    <code>cliente@demo.com / Demo@123</code>
                                </div>
                            </div>
                            
                            <div class="demo-account" onclick="fillDemoAccount('seller')" role="button" tabindex="0">
                                <div class="demo-icon seller">
                                    <i class="fas fa-store"></i>
                                </div>
                                <div class="demo-info">
                                    <h4>Vendedor</h4>
                                    <p>Gerencie sua loja e produtos</p>
                                    <code>vendedor@demo.com / Demo@123</code>
                                </div>
                            </div>
                            
                            <div class="demo-account" onclick="fillDemoAccount('supplier')" role="button" tabindex="0">
                                <div class="demo-icon supplier">
                                    <i class="fas fa-truck"></i>
                                </div>
                                <div class="demo-info">
                                    <h4>Fornecedor</h4>
                                    <p>Forneça produtos para a plataforma</p>
                                    <code>fornecedor@demo.com / Demo@123</code>
                                </div>
                            </div>
                            
                            <div class="demo-account" onclick="fillDemoAccount('admin')" role="button" tabindex="0">
                                <div class="demo-icon admin">
                                    <i class="fas fa-cogs"></i>
                                </div>
                                <div class="demo-info">
                                    <h4>Administrador</h4>
                                    <p>Acesse o painel administrativo</p>
                                    <code>admin@demo.com / Admin@123</code>
                                </div>
                            </div>
                        </div>
                        
                        <div class="demo-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <p>As contas demo são reiniciadas a cada 24 horas. Não insira dados pessoais.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="js/auth.js?v=4.0" defer></script>
    <script src="js/animations.js" defer></script>
    <script src="js/canvas-effects.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/web-credentials-polyfill@1.0.0/dist/web-credentials-polyfill.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    
    <script>
        // Configurações
        let loginAttempts = 0;
        let twoFactorRequired = false;
        let isSubmitting = false;
        
        // Inicializar quando o DOM estiver pronto
        document.addEventListener('DOMContentLoaded', function() {
            initLoginPage();
        });
        
        function initLoginPage() {
            // Iniciar animações se o arquivo existir
            if (typeof initAnimations === 'function') {
                initAnimations();
            }
            
            // Iniciar canvas se o arquivo existir
            if (typeof initCanvasEffects === 'function') {
                initCanvasEffects();
            }
            
            // Verificar suporte a WebAuthn
            if (window.PublicKeyCredential) {
                checkBiometricSupport();
            }
            
            // Configurar validação de formulário
            const form = document.getElementById('loginForm');
            if (form) {
                form.addEventListener('submit', handleLoginSubmit);
                
                // Configurar validação em tempo real
                const emailInput = document.getElementById('email');
                const passwordInput = document.getElementById('password');
                
                if (emailInput) emailInput.addEventListener('input', validateEmail);
                if (passwordInput) passwordInput.addEventListener('input', validatePassword);
            }
            
            // Carregar dados lembrados
            loadRememberedData();
            
            // Configurar event listeners
            setupEventListeners();
        }
        
        // Manipular submit do login
        async function handleLoginSubmit(e) {
            e.preventDefault();
            
            if (isSubmitting) return;
            
            if (!validateLoginForm()) {
                return;
            }
            
            isSubmitting = true;
            showLoginLoading(true);
            
            try {
                const formData = new FormData(e.target);
                
                const response = await fetch('includes/login_handler.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const data = await response.json();
                
                showLoginLoading(false);
                isSubmitting = false;
                
                if (data.success) {
                    if (data.two_factor_required) {
                        showTwoFactorSection();
                    } else {
                        onLoginSuccess(data);
                    }
                } else {
                    onLoginError(data.message || 'Erro no login');
                }
            } catch (error) {
                console.error('Erro:', error);
                showLoginLoading(false);
                isSubmitting = false;
                onLoginError('Erro de conexão. Tente novamente.');
            }
        }
        
        // Mostrar/ocultar seção de 2FA
        function showTwoFactorSection() {
            twoFactorRequired = true;
            const twoFactorSection = document.getElementById('twoFactorSection');
            if (twoFactorSection) {
                twoFactorSection.classList.remove('hidden');
                const codeInput = document.getElementById('twoFactorCode');
                if (codeInput) codeInput.focus();
            }
        }
        
        // Preencher conta demo
        function fillDemoAccount(type) {
            const accounts = {
                'client': { email: 'cliente@demo.com', password: 'Demo@123' },
                'seller': { email: 'vendedor@demo.com', password: 'Demo@123' },
                'supplier': { email: 'fornecedor@demo.com', password: 'Demo@123' },
                'admin': { email: 'admin@demo.com', password: 'Admin@123' }
            };
            
            const account = accounts[type];
            if (account) {
                const emailInput = document.getElementById('email');
                const passwordInput = document.getElementById('password');
                
                if (emailInput) emailInput.value = account.email;
                if (passwordInput) passwordInput.value = account.password;
                
                // Mostrar notificação
                showNotification(`Conta ${type} preenchida`, 'info');
                
                // Focar no botão de login
                const loginBtn = document.getElementById('loginBtn');
                if (loginBtn) loginBtn.focus();
                
                // Fechar modal se aberto
                closeModal('demoModal');
            }
        }
        
        // Mostrar modal de contas demo
        function showDemoAccounts() {
            showModal('demoModal');
        }
        
        // Login social
        function socialLogin(provider) {
            if (isSubmitting) return;
            
            showLoginLoading(true);
            isSubmitting = true;
            
            // Redirecionar para endpoint de login social
            window.location.href = `includes/social_login.php?provider=${encodeURIComponent(provider)}&action=login`;
        }
        
        // Autenticação biométrica
        async function authenticateBiometric() {
            if (!window.PublicKeyCredential) {
                showNotification('Biometria não suportada no seu navegador', 'error');
                return;
            }
            
            try {
                // Gerar challenge aleatório
                const array = new Uint8Array(32);
                window.crypto.getRandomValues(array);
                
                const credential = await navigator.credentials.get({
                    publicKey: {
                        challenge: array,
                        allowCredentials: [],
                        userVerification: "required",
                        timeout: 60000
                    }
                });
                
                if (credential) {
                    // Enviar credential para o servidor
                    const response = await fetch('includes/webauthn_verify.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ credential: credential })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showNotification('Autenticação biométrica bem-sucedida!', 'success');
                        window.location.href = data.redirect || 'dashboard.php';
                    } else {
                        showNotification('Falha na verificação', 'error');
                    }
                }
            } catch (error) {
                console.error('Erro na autenticação biométrica:', error);
                showNotification('Falha na autenticação biométrica', 'error');
            }
        }
        
        // Verificar suporte a biometria
        async function checkBiometricSupport() {
            if (window.PublicKeyCredential) {
                try {
                    const available = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
                    const biometricBtn = document.getElementById('biometricBtn');
                    if (available && biometricBtn) {
                        biometricBtn.classList.remove('hidden');
                    }
                } catch (error) {
                    console.error('Erro ao verificar biometria:', error);
                }
            }
        }
        
        // Funções de validação
        function validateLoginForm() {
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            
            if (!emailInput || !passwordInput) {
                showNotification('Erro no formulário. Recarregue a página.', 'error');
                return false;
            }
            
            const email = emailInput.value.trim();
            const password = passwordInput.value;
            
            if (!email) {
                showValidationError('email', 'Por favor, insira seu email ou nome de usuário');
                emailInput.focus();
                return false;
            }
            
            // Validar formato de email ou nome de usuário
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const usernameRegex = /^[a-zA-Z0-9_]{3,}$/;
            
            if (!emailRegex.test(email) && !usernameRegex.test(email)) {
                showValidationError('email', 'Digite um email válido ou nome de usuário (mínimo 3 caracteres)');
                emailInput.focus();
                return false;
            }
            
            if (!password) {
                showValidationError('password', 'Por favor, insira sua senha');
                passwordInput.focus();
                return false;
            }
            
            if (password.length < 6) {
                showValidationError('password', 'A senha deve ter pelo menos 6 caracteres');
                passwordInput.focus();
                return false;
            }
            
            return true;
        }
        
        function validateEmail() {
            const emailInput = document.getElementById('email');
            if (!emailInput) return false;
            
            const email = emailInput.value.trim();
            
            if (email) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                const usernameRegex = /^[a-zA-Z0-9_]{3,}$/;
                
                if (!emailRegex.test(email) && !usernameRegex.test(email)) {
                    showValidationError('email', 'Formato inválido');
                    return false;
                }
            }
            
            clearValidationError('email');
            return true;
        }
        
        function validatePassword() {
            const passwordInput = document.getElementById('password');
            const strengthIndicator = document.getElementById('passwordStrength');
            
            if (!passwordInput) return false;
            
            const password = passwordInput.value;
            
            if (password) {
                if (strengthIndicator) {
                    strengthIndicator.classList.remove('hidden');
                    const strength = calculatePasswordStrength(password);
                    updatePasswordStrength(strength);
                }
            } else {
                if (strengthIndicator) {
                    strengthIndicator.classList.add('hidden');
                }
            }
            
            clearValidationError('password');
            return true;
        }
        
        // Calcular força da senha
        function calculatePasswordStrength(password) {
            if (!password) return 0;
            
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            return Math.min(strength, 5); // Máximo de 5
        }
        
        function updatePasswordStrength(strength) {
            const bar = document.querySelector('#passwordStrength .strength-bar');
            if (bar) {
                bar.className = 'strength-bar strength-' + strength;
            }
        }
        
        // Funções de UI
        function showLoginLoading(show) {
            const btn = document.getElementById('loginBtn');
            const text = document.getElementById('loginBtnText');
            const spinner = document.getElementById('loginSpinner');
            
            if (!btn || !text || !spinner) return;
            
            if (show) {
                btn.disabled = true;
                text.textContent = 'Entrando...';
                spinner.classList.remove('hidden');
            } else {
                btn.disabled = false;
                text.textContent = 'Entrar na Conta';
                spinner.classList.add('hidden');
            }
        }
        
        function showValidationError(fieldId, message) {
            const field = document.getElementById(fieldId);
            if (!field) return;
            
            field.classList.add('error');
            
            let errorDiv = field.parentElement.querySelector('.error-message');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.setAttribute('role', 'alert');
                errorDiv.setAttribute('aria-live', 'polite');
                field.parentElement.appendChild(errorDiv);
            }
            errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        }
        
        function clearValidationError(fieldId) {
            const field = document.getElementById(fieldId);
            if (!field) return;
            
            field.classList.remove('error');
            
            const errorDiv = field.parentElement.querySelector('.error-message');
            if (errorDiv) {
                errorDiv.remove();
            }
        }
        
        function showNotification(message, type = 'info') {
            // Verificar se já existe um sistema de notificações
            if (typeof window.showToast === 'function') {
                window.showToast(message, type);
                return;
            }
            
            // Implementação fallback
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.setAttribute('role', 'alert');
            notification.setAttribute('aria-live', 'assertive');
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            // Animar entrada
            setTimeout(() => notification.classList.add('show'), 10);
            
            // Remover após 5 segundos
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 5000);
        }
        
        function showModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                modal.setAttribute('aria-hidden', 'false');
            }
        }
        
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                modal.setAttribute('aria-hidden', 'true');
            }
        }
        
        // Callbacks
        function onLoginSuccess(data) {
            const authCard = document.querySelector('.auth-card');
            if (authCard) {
                authCard.classList.add('login-success');
            }
            
            // Redirecionar após delay
            setTimeout(() => {
                window.location.href = data.redirect || 'dashboard.php';
            }, 1000);
        }
        
        function onLoginError(message) {
            loginAttempts++;
            
            // Mostrar erro
            showNotification(message, 'error');
            
            // Atualizar contador de tentativas
            if (loginAttempts >= 3) {
                showNotification(`Tentativa ${loginAttempts}/5. Muitas tentativas podem bloquear seu acesso.`, 'warning');
            }
        }
        
        // Carregar dados lembrados
        function loadRememberedData() {
            try {
                const rememberedEmail = localStorage.getItem('remembered_email');
                const rememberChecked = localStorage.getItem('remember_me') === 'true';
                
                const emailInput = document.getElementById('email');
                const rememberCheckbox = document.getElementById('remember');
                
                if (rememberedEmail && emailInput && !emailInput.value) {
                    emailInput.value = rememberedEmail;
                }
                
                if (rememberCheckbox) {
                    rememberCheckbox.checked = rememberChecked;
                }
            } catch (error) {
                console.error('Erro ao carregar dados lembrados:', error);
            }
        }
        
        // Configurar event listeners
        function setupEventListeners() {
            // Alternar visibilidade da senha
            const togglePassword = document.getElementById('togglePassword');
            if (togglePassword) {
                togglePassword.addEventListener('click', function() {
                    const passwordInput = document.getElementById('password');
                    if (!passwordInput) return;
                    
                    const type = passwordInput.type === 'password' ? 'text' : 'password';
                    passwordInput.type = type;
                    this.innerHTML = type === 'password' ? 
                        '<i class="fas fa-eye"></i>' : 
                        '<i class="fas fa-eye-slash"></i>';
                    this.setAttribute('aria-label', type === 'password' ? 'Mostrar senha' : 'Ocultar senha');
                });
            }
            
            // Lembrar dados
            const rememberCheckbox = document.getElementById('remember');
            if (rememberCheckbox) {
                rememberCheckbox.addEventListener('change', function() {
                    const emailInput = document.getElementById('email');
                    if (!emailInput) return;
                    
                    try {
                        if (this.checked) {
                            const email = emailInput.value;
                            if (email) {
                                localStorage.setItem('remembered_email', email);
                                localStorage.setItem('remember_me', 'true');
                            }
                        } else {
                            localStorage.removeItem('remembered_email');
                            localStorage.removeItem('remember_me');
                        }
                    } catch (error) {
                        console.error('Erro ao salvar dados:', error);
                    }
                });
            }
            
            // Fechar modais ao clicar fora ou pressionar ESC
            window.addEventListener('click', function(e) {
                if (e.target.classList.contains('modal')) {
                    e.target.style.display = 'none';
                    e.target.setAttribute('aria-hidden', 'true');
                }
            });
            
            window.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const modals = document.querySelectorAll('.modal');
                    modals.forEach(modal => {
                        modal.style.display = 'none';
                        modal.setAttribute('aria-hidden', 'true');
                    });
                }
            });
            
            // Adicionar suporte a teclado nos elementos clicáveis
            document.querySelectorAll('.demo-account').forEach(element => {
                element.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        const type = this.querySelector('h4').textContent.toLowerCase();
                        const accountMap = {
                            'cliente': 'client',
                            'vendedor': 'seller',
                            'fornecedor': 'supplier',
                            'administrador': 'admin'
                        };
                        fillDemoAccount(accountMap[type]);
                    }
                });
            });
        }
        
        // Funções auxiliares (placeholders)
        function resendTwoFactorCode() {
            showNotification('Código reenviado!', 'info');
        }
        
        function useBackupCode() {
            showNotification('Use um código de backup de 8 dígitos', 'info');
        }
        
        // Estilos CSS dinâmicos para notificações
        const style = document.createElement('style');
        style.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                border-radius: 8px;
                color: white;
                display: flex;
                align-items: center;
                gap: 10px;
                z-index: 10000;
                transform: translateX(100%);
                transition: transform 0.3s ease;
                max-width: 350px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            }
            .notification.show {
                transform: translateX(0);
            }
            .notification-success { background: #28a745; }
            .notification-error { background: #dc3545; }
            .notification-warning { background: #ffc107; color: #212529; }
            .notification-info { background: #17a2b8; }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>