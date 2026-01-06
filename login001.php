<?php
// login.php
require_once 'includes/auth.php';

// Redirecionar se já estiver logado
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Verificar se veio do registro
$registered = isset($_GET['registered']) && $_GET['registered'] == 1;
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Xhalunga Inc.</title>
   <link rel="stylesheet" href="css/global.css">
    <link rel="stylesheet" href="css/auth1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .login-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <a href="index.php" class="logo">
                    <i class="fas fa-store-alt"></i>
                    <span>Xhalunga Inc.</span>
                </a>
                <h1>Entrar na sua conta</h1>
                <p>Faça login para continuar sua jornada de compras</p>
            </div>

            <?php if ($registered): ?>
                <div class="login-success">
                    <i class="fas fa-check-circle"></i>
                    Conta criada com sucesso! Por favor faça login.
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['login_error'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $_SESSION['login_error']; ?>
                    <?php unset($_SESSION['login_error']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="includes/login_handler.php" class="auth-form">
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo isset($_SESSION['old_email']) ? htmlspecialchars($_SESSION['old_email']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Senha</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="senha" required>
                        <button type="button" class="toggle-password" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-options">
                    <label class="checkbox">
                        <input type="checkbox" name="remember" id="remember">
                        <span>Lembrar-me</span>
                    </label>
                    <a href="esqueci-senha.php" class="forgot-password">Esqueci a senha</a>
                </div>

                <button type="submit" class="btn-primary btn-block">
                    <i class="fas fa-sign-in-alt"></i>
                    Entrar
                </button>

                <div class="divider">
                    <span>ou</span>
                </div>

                <div class="social-login">
                    <button type="button" class="btn-social btn-google">
                        <i class="fab fa-google"></i>
                        Continuar com Google
                    </button>
                    <button type="button" class="btn-social btn-facebook">
                        <i class="fab fa-facebook"></i>
                        Continuar com Facebook
                    </button>
                </div>
            </form>

            <div class="auth-footer">
                <p>Não tem uma conta? <a href="registro.php">Registre-se</a></p>
                <p>Quer vender produtos? <a href="registro.php?tipo=vendedor">Torne-se um vendedor</a></p>
            </div>
        </div>
    </div>

    <script>
        // Alternar visibilidade da senha
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        
        togglePassword?.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
        });

        // Verificar se há dados salvos para lembrar
        document.addEventListener('DOMContentLoaded', function() {
            const rememberCheckbox = document.getElementById('remember');
            const emailInput = document.getElementById('email');
            
            // Tentar carregar dados salvos
            const savedEmail = localStorage.getItem('remembered_email');
            if (savedEmail && emailInput) {
                emailInput.value = savedEmail;
                rememberCheckbox.checked = true;
            }

            // Salvar dados se "lembrar-me" estiver marcado
            document.querySelector('form').addEventListener('submit', function() {
                if (rememberCheckbox.checked && emailInput.value) {
                    localStorage.setItem('remembered_email', emailInput.value);
                } else {
                    localStorage.removeItem('remembered_email');
                }
            });
        });
    </script>
</body>
</html>