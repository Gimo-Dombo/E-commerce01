<?php
// login.php - Versão avançada
session_start();
require_once 'config/database.php';

// Redirecionar se já estiver logado
if (isset($_SESSION['user_id'])) {
    $redirect = $_SESSION['user_type'] == 'admin' ? 'admin/dashboard.php' : 'dashboard.php';
    header('Location: ' . $redirect);
    exit;
}

// Obter dados da URL
$registered = isset($_GET['registered']) && $_GET['registered'] == 1;
$verified = isset($_GET['verified']) && $_GET['verified'] == 1;
$reset = isset($_GET['reset']) && $_GET['reset'] == 1;
$type = isset($_GET['type']) ? $_GET['type'] : '';
$redirect = isset($_GET['redirect']) ? urldecode($_GET['redirect']) : 'dashboard.php';

// Verificar bloqueio de tentativas
$blocked = false;
$ip = $_SERVER['REMOTE_ADDR'];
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
?>

<!DOCTYPE html>
<html lang="pt-MZ" class="modern-theme">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Login - <?php echo $site_name; ?></title>
    
    <!-- SEO -->
    <meta name="description" content="Faça login na sua conta <?php echo $site_name; ?>">
    <meta name="robots" content="noindex, follow">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    
    <!-- CSS -->
     <link rel="stylesheet" href="css/global.css">
    <link rel="stylesheet" href="css/auth1.css?v=4.0">
    <link rel="stylesheet" href="css/animations.css">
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
                        <h1><?php echo $site_name; ?></h1>
                        <p>Marketplace Moçambicano</p>
                    </div>
                </a>
                
                <h1 class="animated-fade-in" data-delay="100">Bem-vindo de volta!</h1>
                <p class="animated-fade-in" data-delay="200"><?php echo $welcome_message; ?></p>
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
                  <?php echo $blocked ? 'onsubmit="return false;"' : ''; ?>>
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
                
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
                               autocomplete="email username">
                        <?php if (!$blocked): ?>
                            <button type="button" class="input-action" onclick="fillDemoAccount('client')" title="Conta demo cliente">
                                <i class="fas fa-magic"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php unset($_SESSION['old_email']); ?>
                </div>

                <div class="form-group animated-fade-in" data-delay="400">
                    <label for="password" class="required">
                        <i class="fas fa-lock"></i> Senha
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-key"></i>
                        <input type="password" id="password" name="senha" 
                               required <?php echo $blocked ? 'disabled' : ''; ?>
                               autocomplete="current-password">
                        <button type="button" class="toggle-password" id="togglePassword">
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
                        <input type="checkbox" name="remember" id="remember" 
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
                                   placeholder="000000" maxlength="6" pattern="[0-9]{6}">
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
                    <button type="button" class="btn-biometric" id="biometricBtn" 
                            onclick="authenticateBiometric()">
                        <i class="fas fa-fingerprint"></i>
                        <span>Login Biométrico</span>
                    </button>
                </div>
            </div>

            <!-- Footer -->
            <div class="auth-footer animated-fade-in" data-delay="800">
                <div class="login-links">
                    <p>Novo por aqui? <a href="registro.php<?php echo $type ? '?type=' . $type : ''; ?>" 
                       class="animated-link">Crie sua conta</a></p>
                    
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
                    © <?php echo date('Y'); ?> <?php echo $site_name; ?>. 
                    <a href="privacidade.php">Privacidade</a> • 
                    <a href="termos.php">Termos</a>
                </p>
            </div>

            <!-- Modal de Contas Demo -->
            <div class="modal" id="demoModal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Contas de Demonstração</h3>
                        <button class="close-modal" onclick="closeModal('demoModal')">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="demo-accounts">
                            <div class="demo-account" onclick="fillDemoAccount('client')">
                                <div class="demo-icon client">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="demo-info">
                                    <h4>Cliente</h4>
                                    <p>Acesse como cliente para explorar produtos</p>
                                    <code>cliente@demo.com / demo123</code>
                                </div>
                            </div>
                            
                            <div class="demo-account" onclick="fillDemoAccount('seller')">
                                <div class="demo-icon seller">
                                    <i class="fas fa-store"></i>
                                </div>
                                <div class="demo-info">
                                    <h4>Vendedor</h4>
                                    <p>Gerencie sua loja e produtos</p>
                                    <code>vendedor@demo.com / demo123</code>
                                </div>
                            </div>
                            
                            <div class="demo-account" onclick="fillDemoAccount('supplier')">
                                <div class="demo-icon supplier">
                                    <i class="fas fa-truck"></i>
                                </div>
                                <div class="demo-info">
                                    <h4>Fornecedor</h4>
                                    <p>Forneça produtos para a plataforma</p>
                                    <code>fornecedor@demo.com / demo123</code>
                                </div>
                            </div>
                            
                            <div class="demo-account" onclick="fillDemoAccount('admin')">
                                <div class="demo-icon admin">
                                    <i class="fas fa-cogs"></i>
                                </div>
                                <div class="demo-info">
                                    <h4>Administrador</h4>
                                    <p>Acesse o painel administrativo</p>
                                    <code>admin@demo.com / admin123</code>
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
    <script src="js/auth.js?v=4.0"></script>
    <script src="js/animations.js"></script>
    <script src="js/canvas-effects.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/web-credentials-polyfill@1.0.0/dist/web-credentials-polyfill.min.js"></script>
    
    <script>
        // Configurações
        let loginAttempts = 0;
        let twoFactorRequired = false;
        
        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            initLoginPage();
            initCanvasEffects();
            loadRememberedData();
            setupEventListeners();
        });
        
        function initLoginPage() {
            // Iniciar animações
            initAnimations();
            
            // Verificar suporte a WebAuthn
            if (window.PublicKeyCredential) {
                checkBiometricSupport();
            }
            
            // Configurar validação de formulário
            const form = document.getElementById('loginForm');
            form.addEventListener('submit', handleLoginSubmit);
            
            // Configurar validação em tempo real
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            
            emailInput.addEventListener('input', validateEmail);
            passwordInput.addEventListener('input', validatePassword);
        }
        
        // Manipular submit do login
        function handleLoginSubmit(e) {
            e.preventDefault();
            
            if (!validateLoginForm()) {
                return;
            }
            
            // Mostrar loading
            showLoginLoading(true);
            
            // Simular envio (remover em produção)
            setTimeout(() => {
                // Em produção, isso seria uma requisição AJAX
                const formData = new FormData(e.target);
                
                fetch('includes/login_handler.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    showLoginLoading(false);
                    
                    if (data.success) {
                        if (data.two_factor_required) {
                            showTwoFactorSection();
                        } else {
                            onLoginSuccess(data);
                        }
                    } else {
                        onLoginError(data.message);
                    }
                })
                .catch(error => {
                    showLoginLoading(false);
                    onLoginError('Erro de conexão. Tente novamente.');
                });
            }, 1500);
        }
        
        // Mostrar/ocultar seção de 2FA
        function showTwoFactorSection() {
            twoFactorRequired = true;
            document.getElementById('twoFactorSection').classList.remove('hidden');
            document.getElementById('twoFactorCode').focus();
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
                document.getElementById('email').value = account.email;
                document.getElementById('password').value = account.password;
                
                // Mostrar notificação
                showNotification(`Conta ${type} preenchida`, 'info');
                
                // Focar no botão de login
                document.getElementById('loginBtn').focus();
            }
        }
        
        // Mostrar modal de contas demo
        function showDemoAccounts() {
            showModal('demoModal');
        }
        
        // Login social
        function socialLogin(provider) {
            showLoginLoading(true);
            
            // Redirecionar para endpoint de login social
            window.location.href = `includes/social_login.php?provider=${provider}&action=login`;
        }
        
        // Autenticação biométrica
        function authenticateBiometric() {
            if (!window.PublicKeyCredential) {
                showNotification('Biometria não suportada no seu navegador', 'error');
                return;
            }
            
            // Implementar WebAuthn
            // Esta é uma implementação simplificada
            navigator.credentials.get({
                publicKey: {
                    challenge: new Uint8Array(32),
                    allowCredentials: [],
                    timeout: 60000
                }
            })
            .then(assertion => {
                // Enviar assertion para o servidor
                showNotification('Autenticação biométrica bem-sucedida!', 'success');
                // Redirecionar ou prosseguir com login
            })
            .catch(error => {
                showNotification('Falha na autenticação biométrica', 'error');
            });
        }
        
        // Verificar suporte a biometria
        function checkBiometricSupport() {
            if (window.PublicKeyCredential) {
                PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable()
                .then(available => {
                    if (available) {
                        document.getElementById('biometricBtn').classList.remove('hidden');
                    }
                });
            }
        }
        
        // Funções de validação
        function validateLoginForm() {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            
            if (!email) {
                showValidationError('email', 'Por favor, insira seu email ou nome de usuário');
                return false;
            }
            
            if (!password) {
                showValidationError('password', 'Por favor, insira sua senha');
                return false;
            }
            
            if (password.length < 6) {
                showValidationError('password', 'A senha deve ter pelo menos 6 caracteres');
                return false;
            }
            
            return true;
        }
        
        function validateEmail() {
            const email = document.getElementById('email').value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email && !emailRegex.test(email)) {
                showValidationError('email', 'Formato de email inválido');
                return false;
            }
            
            clearValidationError('email');
            return true;
        }
        
        function validatePassword() {
            const password = document.getElementById('password').value;
            const strengthIndicator = document.getElementById('passwordStrength');
            
            if (password) {
                strengthIndicator.classList.remove('hidden');
                const strength = calculatePasswordStrength(password);
                updatePasswordStrength(strength);
            } else {
                strengthIndicator.classList.add('hidden');
            }
            
            clearValidationError('password');
            return true;
        }
        
        // Calcular força da senha
        function calculatePasswordStrength(password) {
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            return strength;
        }
        
        function updatePasswordStrength(strength) {
            const bar = document.querySelector('#passwordStrength .strength-bar');
            bar.className = 'strength-bar strength-' + strength;
        }
        
        // Funções de UI
        function showLoginLoading(show) {
            const btn = document.getElementById('loginBtn');
            const text = document.getElementById('loginBtnText');
            const spinner = document.getElementById('loginSpinner');
            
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
            field.classList.add('error');
            
            let errorDiv = field.parentElement.querySelector('.error-message');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                field.parentElement.appendChild(errorDiv);
            }
            errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        }
        
        function clearValidationError(fieldId) {
            const field = document.getElementById(fieldId);
            field.classList.remove('error');
            
            const errorDiv = field.parentElement.querySelector('.error-message');
            if (errorDiv) {
                errorDiv.remove();
            }
        }
        
        function showNotification(message, type = 'info') {
            // Implementar sistema de notificações bonito
            console.log(`${type}: ${message}`);
        }
        
        function showModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Callbacks
        function onLoginSuccess(data) {
            // Mostrar animação de sucesso
            document.querySelector('.auth-card').classList.add('login-success');
            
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
            const rememberedEmail = localStorage.getItem('remembered_email');
            const rememberChecked = localStorage.getItem('remember_me') === 'true';
            
            if (rememberedEmail) {
                document.getElementById('email').value = rememberedEmail;
                document.getElementById('remember').checked = rememberChecked;
            }
        }
        
        // Configurar event listeners
        function setupEventListeners() {
            // Alternar visibilidade da senha
            document.getElementById('togglePassword').addEventListener('click', function() {
                const passwordInput = document.getElementById('password');
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                this.innerHTML = type === 'password' ? 
                    '<i class="fas fa-eye"></i>' : 
                    '<i class="fas fa-eye-slash"></i>';
            });
            
            // Lembrar dados
            document.getElementById('remember').addEventListener('change', function() {
                if (this.checked) {
                    const email = document.getElementById('email').value;
                    if (email) {
                        localStorage.setItem('remembered_email', email);
                        localStorage.setItem('remember_me', 'true');
                    }
                } else {
                    localStorage.removeItem('remembered_email');
                    localStorage.removeItem('remember_me');
                }
            });
            
            // Fechar modais ao clicar fora
            window.addEventListener('click', function(e) {
                if (e.target.classList.contains('modal')) {
                    e.target.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>