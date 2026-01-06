<?php
// registro.php
require_once 'includes/auth.php';

// Redirecionar se já estiver logado
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Obter tipo de usuário da URL
$tipo_usuario = isset($_GET['tipo']) ? $_GET['tipo'] : 'cliente';
$tipo_usuario = in_array($tipo_usuario, ['cliente', 'vendedor']) ? $tipo_usuario : 'cliente';
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar - Xhalunga Inc.</title>
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <a href="index.php" class="logo">
                    <i class="fas fa-store-alt"></i>
                    <span>Xhalunga Inc.</span>
                </a>
                <h1><?php echo $tipo_usuario == 'vendedor' ? 'Torne-se um Vendedor' : 'Criar Conta'; ?></h1>
                <p><?php echo $tipo_usuario == 'vendedor' ? 'Junte-se à nossa plataforma e comece a vender hoje' : 'Registre-se para uma experiência personalizada'; ?></p>
            </div>

            <form id="registerForm" method="POST" action="includes/register_handler.php" class="auth-form">
                <?php if ($tipo_usuario == 'vendedor'): ?>
                    <div class="form-step active" id="step1">
                        <h3>Informações da Loja</h3>
                        <div class="form-group">
                            <label for="storeName">Nome da Loja *</label>
                            <input type="text" id="storeName" name="nome_loja" required>
                        </div>
                        <div class="form-group">
                            <label for="storeDescription">Descrição da Loja</label>
                            <textarea id="storeDescription" name="descricao_loja" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="storeCategory">Categoria Principal</label>
                            <select id="storeCategory" name="categoria_loja">
                                <option value="">Selecione uma categoria</option>
                                <?php
                                require_once 'config/database.php';
                                $db = new Database();
                                $conn = $db->getConnection();
                                
                                if ($conn) {
                                    $query = "SELECT id, nome FROM categorias WHERE ativo = TRUE";
                                    $stmt = $conn->prepare($query);
                                    $stmt->execute();
                                    
                                    while ($cat = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo "<option value='{$cat['id']}'>{$cat['nome']}</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <button type="button" class="btn-next" onclick="nextStep(2)">Próximo</button>
                    </div>
                <?php endif; ?>

                <div class="form-step <?php echo $tipo_usuario == 'cliente' ? 'active' : ''; ?>" 
                     id="<?php echo $tipo_usuario == 'vendedor' ? 'step2' : 'step1'; ?>">
                    <h3>Informações Pessoais</h3>
                    <div class="form-group">
                        <label for="fullName">Nome Completo *</label>
                        <input type="text" id="fullName" name="nome_completo" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Telefone *</label>
                            <input type="tel" id="phone" name="telefone" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="address">Endereço</label>
                        <input type="text" id="address" name="endereco">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">Cidade</label>
                            <input type="text" id="city" name="cidade">
                        </div>
                        <div class="form-group">
                            <label for="province">Província</label>
                            <select id="province" name="provincia">
                                <option value="">Selecione</option>
                                <option value="Maputo">Maputo</option>
                                <option value="Gaza">Gaza</option>
                                <option value="Inhambane">Inhambane</option>
                                <option value="Sofala">Sofala</option>
                                <option value="Manica">Manica</option>
                                <option value="Tete">Tete</option>
                                <option value="Zambezia">Zambezia</option>
                                <option value="Nampula">Nampula</option>
                                <option value="Cabo Delgado">Cabo Delgado</option>
                                <option value="Niassa">Niassa</option>
                            </select>
                        </div>
                    </div>
                    <?php if ($tipo_usuario == 'vendedor'): ?>
                        <button type="button" class="btn-prev" onclick="prevStep(1)">Anterior</button>
                        <button type="button" class="btn-next" onclick="nextStep(3)">Próximo</button>
                    <?php else: ?>
                        <button type="button" class="btn-next" onclick="nextStep(2)">Próximo</button>
                    <?php endif; ?>
                </div>

                <div class="form-step" id="<?php echo $tipo_usuario == 'vendedor' ? 'step3' : 'step2'; ?>">
                    <h3>Segurança da Conta</h3>
                    <div class="form-group">
                        <label for="password">Senha *</label>
                        <input type="password" id="password" name="senha" required>
                        <div class="password-strength">
                            <div class="strength-bar"></div>
                            <span class="strength-text">Força da senha</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirmPassword">Confirmar Senha *</label>
                        <input type="password" id="confirmPassword" name="confirmar_senha" required>
                    </div>
                    <div class="form-group">
                        <label class="checkbox">
                            <input type="checkbox" id="terms" name="termos" required>
                            <span>Eu concordo com os <a href="termos.php">Termos de Serviço</a> e <a href="privacidade.php">Política de Privacidade</a></span>
                        </label>
                    </div>
                    <?php if ($tipo_usuario == 'vendedor'): ?>
                        <button type="button" class="btn-prev" onclick="prevStep(2)">Anterior</button>
                    <?php else: ?>
                        <button type="button" class="btn-prev" onclick="prevStep(1)">Anterior</button>
                    <?php endif; ?>
                    <button type="submit" class="btn-submit">Criar Conta</button>
                </div>

                <input type="hidden" name="tipo_usuario" value="<?php echo $tipo_usuario; ?>">
            </form>

            <div class="auth-footer">
                <p>Já tem uma conta? <a href="login.php">Faça login</a></p>
                <?php if ($tipo_usuario == 'vendedor'): ?>
                    <p>Quer apenas comprar? <a href="registro.php?tipo=cliente">Registre-se como cliente</a></p>
                <?php else: ?>
                    <p>Quer vender produtos? <a href="registro.php?tipo=vendedor">Torne-se um vendedor</a></p>
                <?php endif; ?>
            </div>

            <div class="progress-bar">
                <div class="progress-step active"></div>
                <div class="progress-step"></div>
                <div class="progress-step"></div>
            </div>
        </div>
    </div>

    <script src="js/auth.js"></script>
    <script>
        let currentStep = 1;
        const totalSteps = <?php echo $tipo_usuario == 'vendedor' ? 3 : 2; ?>;

        function nextStep(step) {
            if (validateStep(currentStep)) {
                document.getElementById('step' + currentStep).classList.remove('active');
                document.getElementById('step' + step).classList.add('active');
                updateProgressBar(step);
                currentStep = step;
            }
        }

        function prevStep(step) {
            document.getElementById('step' + currentStep).classList.remove('active');
            document.getElementById('step' + step).classList.add('active');
            updateProgressBar(step);
            currentStep = step;
        }

        function validateStep(step) {
            const stepElement = document.getElementById('step' + step);
            const inputs = stepElement.querySelectorAll('input[required], select[required]');
            
            for (let input of inputs) {
                if (!input.value.trim()) {
                    input.focus();
                    return false;
                }
            }
            return true;
        }

        function updateProgressBar(step) {
            const steps = document.querySelectorAll('.progress-step');
            steps.forEach((s, index) => {
                if (index < step) {
                    s.classList.add('active');
                } else {
                    s.classList.remove('active');
                }
            });
        }

        // Validar força da senha
        const passwordInput = document.getElementById('password');
        const strengthBar = document.querySelector('.strength-bar');
        const strengthText = document.querySelector('.strength-text');

        passwordInput?.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthBar.className = 'strength-bar strength-' + strength;
            
            const texts = ['Muito fraca', 'Fraca', 'Razoável', 'Boa', 'Excelente'];
            strengthText.textContent = 'Força: ' + (texts[strength] || 'Muito fraca');
        });

        // Validar formulário final
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            if (!validateStep(currentStep)) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
            }
            
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('As senhas não coincidem.');
            }
            
            const terms = document.getElementById('terms');
            if (terms && !terms.checked) {
                e.preventDefault();
                alert('Você deve concordar com os termos e condições.');
            }
        });
    </script>
</body>
</html>