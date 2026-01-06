<?php
// registro.php - Versão avançada com múltiplas funcionalidades
session_start();
require_once 'config/database.php';

// Redirecionar se já estiver logado
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Configurações
$db = new Database();
$conn = $db->getConnection();

// Obter tipo de usuário da URL
$tipo_usuario = isset($_GET['tipo']) ? $_GET['tipo'] : 'cliente';
$tipo_usuario = in_array($tipo_usuario, ['cliente', 'vendedor', 'fornecedor']) ? $tipo_usuario : 'cliente';

// Obter categorias para vendedores
$categorias = [];
if ($tipo_usuario == 'vendedor' && $conn) {
    $query = "SELECT id, nome FROM categorias WHERE ativo = TRUE AND categoria_pai IS NULL ORDER BY nome";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Verificar se há referência de afiliado
$codigo_afiliado = isset($_GET['ref']) ? preg_replace('/[^a-zA-Z0-9]/', '', $_GET['ref']) : '';

// Configurar título e descrição baseados no tipo
$titulos = [
    'cliente' => ['Criar Conta de Cliente', 'Registre-se para uma experiência personalizada de compras'],
    'vendedor' => ['Torne-se um Vendedor', 'Junte-se à nossa plataforma e comece a vender hoje mesmo'],
    'fornecedor' => ['Registro de Fornecedor', 'Forneça produtos para nossa rede de vendedores']
];

// Verificar se veio do login social
$social_data = isset($_SESSION['social_data']) ? $_SESSION['social_data'] : null;
?>
<!DOCTYPE html>
<html lang="pt-MZ" class="modern-theme">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?php echo $titulos[$tipo_usuario][0]; ?> - Xhalunga Inc.</title>
    
    <!-- SEO -->
    <meta name="description" content="<?php echo $titulos[$tipo_usuario][1]; ?>">
    <meta name="robots" content="index, follow">
    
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
    
    <!-- Recaptcha -->
    <script src="https://www.google.com/recaptcha/api.js?render=<?php echo isset($_ENV['RECAPTCHA_SITE_KEY']) ? $_ENV['RECAPTCHA_SITE_KEY'] : '6LcK7XUpAAAAAFk4XHj_oQEQT9nGm0f0I9w6xY0B'; ?>"></script>
</head>
<body>
    <!-- Background Particles -->
    <div class="particles-background" id="particles"></div>
    
    <!-- Auth Container -->
    <div class="auth-container">
        <div class="auth-card">
            <!-- Header -->
            <div class="auth-header">
                <a href="index.php" class="logo animated-fade-in">
                    <div class="logo-icon gradient-bg">
                        <i class="fas fa-store-alt"></i>
                    </div>
                    <div class="logo-text">
                        <h1>Xhalunga Inc.</h1>
                        <p>Marketplace Moçambicano</p>
                    </div>
                </a>
                
                <div class="user-type-badges">
                    <span class="user-type-badge <?php echo $tipo_usuario == 'cliente' ? 'active' : ''; ?>">
                        <i class="fas fa-user"></i> Cliente
                    </span>
                    <span class="user-type-badge <?php echo $tipo_usuario == 'vendedor' ? 'active' : ''; ?>">
                        <i class="fas fa-store"></i> Vendedor
                    </span>
                    <span class="user-type-badge <?php echo $tipo_usuario == 'fornecedor' ? 'active' : ''; ?>">
                        <i class="fas fa-truck"></i> Fornecedor
                    </span>
                </div>
                
                <h1 class="animated-fade-in" data-delay="100"><?php echo $titulos[$tipo_usuario][0]; ?></h1>
                <p class="animated-fade-in" data-delay="200"><?php echo $titulos[$tipo_usuario][1]; ?></p>
            </div>

            <!-- Social Login (primeiro passo) -->
            <div class="social-register-section animated-fade-in" data-delay="300" style="<?php echo $social_data ? 'display:none;' : ''; ?>">
                <h3><i class="fas fa-rocket"></i> Comece rapidamente</h3>
                <p>Registre-se com suas redes sociais em um clique</p>
                
                <div class="social-login">
                    <button type="button" class="btn-social btn-google" onclick="socialLogin('google')">
                        <i class="fab fa-google"></i>
                        Continuar com Google
                    </button>
                    <button type="button" class="btn-social btn-facebook" onclick="socialLogin('facebook')">
                        <i class="fab fa-facebook-f"></i>
                        Continuar com Facebook
                    </button>
                    <button type="button" class="btn-social btn-apple" onclick="socialLogin('apple')">
                        <i class="fab fa-apple"></i>
                        Continuar com Apple
                    </button>
                </div>
                
                <div class="divider">
                    <span>ou continue com email</span>
                </div>
                
                <button type="button" class="btn-secondary btn-block" onclick="showEmailRegister()">
                    <i class="fas fa-envelope"></i>
                    Registrar com Email
                </button>
            </div>

            <!-- Formulário de Registro -->
            <form id="registerForm" method="POST" action="includes/register_handler.php" class="auth-form" style="<?php echo !$social_data ? 'display:none;' : ''; ?>">
                <!-- Dados do Social Login (ocultos) -->
                <?php if ($social_data): ?>
                <div class="social-data-preview">
                    <div class="social-avatar">
                        <img src="<?php echo htmlspecialchars($social_data['picture']); ?>" alt="Avatar">
                    </div>
                    <div class="social-info">
                        <h4><?php echo htmlspecialchars($social_data['name']); ?></h4>
                        <p><?php echo htmlspecialchars($social_data['email']); ?></p>
                        <button type="button" class="btn-text" onclick="changeSocialAccount()">
                            <i class="fas fa-sync-alt"></i> Alterar conta
                        </button>
                    </div>
                </div>
                <input type="hidden" name="social_id" value="<?php echo $social_data['id']; ?>">
                <input type="hidden" name="social_provider" value="<?php echo $social_data['provider']; ?>">
                <?php endif; ?>

                <!-- Step 1: Informações Básicas -->
                <div class="form-step active" id="step1">
                    <h3><i class="fas fa-user-circle"></i> Informações Básicas</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome_completo" class="required">Nome Completo</label>
                            <div class="input-with-icon">
                                <i class="fas fa-user"></i>
                                <input type="text" id="nome_completo" name="nome_completo" 
                                       value="<?php echo $social_data['name'] ?? ''; ?>"
                                       required autocomplete="name">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="data_nascimento">Data de Nascimento</label>
                            <div class="input-with-icon">
                                <i class="fas fa-calendar"></i>
                                <input type="date" id="data_nascimento" name="data_nascimento" 
                                       max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                            </div>
                            <small class="form-text">Você deve ter pelo menos 18 anos</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="required">Email</label>
                        <div class="input-with-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo $social_data['email'] ?? ''; ?>"
                                   required autocomplete="email">
                            <button type="button" class="input-action" onclick="checkEmailAvailability()" title="Verificar disponibilidade">
                                <i class="fas fa-check"></i>
                            </button>
                        </div>
                        <div class="email-availability" id="emailAvailability"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="telefone" class="required">Telefone</label>
                        <div class="phone-input-wrapper">
                            <div class="form-group country-code-select">
                                <select name="codigo_pais" id="codigo_pais" class="form-control">
                                    <option value="258" selected>🇲🇿 +258</option>
                                    <option value="244">🇦🇴 +244</option>
                                    <option value="27">🇿🇦 +27</option>
                                    <option value="255">🇹🇿 +255</option>
                                    <option value="263">🇿🇼 +263</option>
                                </select>
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <input type="tel" id="telefone" name="telefone" required 
                                       pattern="[0-9]{9}" placeholder="84 123 5678" autocomplete="tel">
                                                                              pattern="[0-9]{9}" placeholder="84 123 4567"
                                       autocomplete="tel">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="genero">Gênero</label>
                        <div class="radio-group">
                            <label class="radio">
                                <input type="radio" name="genero" value="M">
                                <span class="radio-custom"></span>
                                Masculino
                            </label>
                            <label class="radio">
                                <input type="radio" name="genero" value="F">
                                <span class="radio-custom"></span>
                                Feminino
                            </label>
                            <label class="radio">
                                <input type="radio" name="genero" value="O">
                                <span class="radio-custom"></span>
                                Outro
                            </label>
                            <label class="radio">
                                <input type="radio" name="genero" value="P" checked>
                                <span class="radio-custom"></span>
                                Prefiro não dizer
                            </label>
                        </div>
                    </div>
                    
                    <button type="button" class="btn-next" onclick="nextStep(2)">
                        Continuar <i class="fas fa-arrow-right"></i>
                    </button>
                </div>

                <!-- Step 2: Informações Específicas -->
                <div class="form-step" id="step2">
                    <?php if ($tipo_usuario == 'vendedor'): ?>
                        <h3><i class="fas fa-store"></i> Informações da Loja</h3>
                        
                        <div class="form-group">
                            <label for="nome_loja" class="required">Nome da Loja</label>
                            <div class="input-with-icon">
                                <i class="fas fa-signature"></i>
                                <input type="text" id="nome_loja" name="nome_loja" required>
                            </div>
                            <small class="form-text">Este nome será visível para os clientes</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="descricao_loja">Descrição da Loja</label>
                            <textarea id="descricao_loja" name="descricao_loja" rows="3" 
                                      placeholder="Descreva sua loja, produtos e valores..."></textarea>
                            <div class="char-count">
                                <span id="descCounter">0</span>/500 caracteres
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="categoria_loja" class="required">Categoria Principal</label>
                            <select id="categoria_loja" name="categoria_loja" required>
                                <option value="">Selecione uma categoria</option>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?php echo $categoria['id']; ?>">
                                        <?php echo htmlspecialchars($categoria['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="website_loja">Website da Loja</label>
                            <div class="input-with-icon">
                                <i class="fas fa-globe"></i>
                                <input type="url" id="website_loja" name="website_loja" 
                                       placeholder="https://exemplo.com">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Logo da Loja</label>
                            <div class="file-upload">
                                <input type="file" id="logo_loja" name="logo_loja" 
                                       accept="image/*" class="file-input">
                                <label for="logo_loja" class="file-upload-label">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <span>Clique para fazer upload do logo</span>
                                    <small>PNG, JPG ou SVG (max. 2MB)</small>
                                </label>
                            </div>
                            <div class="file-preview" id="logoPreview"></div>
                        </div>
                        
                    <?php elseif ($tipo_usuario == 'fornecedor'): ?>
                        <h3><i class="fas fa-industry"></i> Informações da Empresa</h3>
                        
                        <div class="form-group">
                            <label for="nome_empresa" class="required">Nome da Empresa</label>
                            <input type="text" id="nome_empresa" name="nome_empresa" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="nuit" class="required">NUIT</label>
                            <input type="text" id="nuit" name="nuit" required 
                                   pattern="[0-9]{9}" placeholder="123456789">
                        </div>
                        
                        <div class="form-group">
                            <label for="tipo_fornecedor">Tipo de Fornecedor</label>
                            <select id="tipo_fornecedor" name="tipo_fornecedor">
                                <option value="">Selecione</option>
                                <option value="atacado">Atacado</option>
                                <option value="fabricante">Fabricante</option>
                                <option value="distribuidor">Distribuidor</option>
                                <option value="importador">Importador</option>
                            </select>
                        </div>
                        
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="endereco" class="required">Endereço</label>
                        <input type="text" id="endereco" name="endereco" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="cidade" class="required">Cidade</label>
                            <input type="text" id="cidade" name="cidade" required>
                        </div>
                        <div class="form-group">
                            <label for="provincia" class="required">Província</label>
                            <select id="provincia" name="provincia" required>
                                <option value="">Selecione</option>
                                <option value="Maputo">Maputo</option>
                                <option value="Maputo Cidade">Maputo Cidade</option>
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
                    
                    <div class="form-buttons">
                        <button type="button" class="btn-prev" onclick="prevStep(1)">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </button>
                        <button type="button" class="btn-next" onclick="nextStep(3)">
                            Continuar <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 3: Segurança e Privacidade -->
                <div class="form-step" id="step3">
                    <h3><i class="fas fa-shield-alt"></i> Segurança da Conta</h3>
                    
                    <?php if (!$social_data): ?>
                        <div class="form-group">
                            <label for="senha" class="required">Senha</label>
                            <div class="input-with-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="senha" name="senha" required 
                                       autocomplete="new-password">
                                <button type="button" class="toggle-password" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            
                            <div class="password-strength">
                                <div class="strength-bar">
                                    <div class="strength-fill"></div>
                                </div>
                                <span class="strength-text">Força: Muito fraca</span>
                            </div>
                            
                            <div class="password-requirements">
                                <h4>Requisitos da senha:</h4>
                                <div class="requirement" data-requirement="length">
                                    <i class="fas fa-circle"></i>
                                    <span>Pelo menos 8 caracteres</span>
                                </div>
                                <div class="requirement" data-requirement="uppercase">
                                    <i class="fas fa-circle"></i>
                                    <span>Pelo menos uma letra maiúscula</span>
                                </div>
                                <div class="requirement" data-requirement="lowercase">
                                    <i class="fas fa-circle"></i>
                                    <span>Pelo menos uma letra minúscula</span>
                                </div>
                                <div class="requirement" data-requirement="number">
                                    <i class="fas fa-circle"></i>
                                    <span>Pelo menos um número</span>
                                </div>
                                <div class="requirement" data-requirement="special">
                                    <i class="fas fa-circle"></i>
                                    <span>Pelo menos um caractere especial</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmar_senha" class="required">Confirmar Senha</label>
                            <div class="input-with-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="confirmar_senha" name="confirmar_senha" 
                                       required autocomplete="new-password">
                                <button type="button" class="toggle-password" id="toggleConfirmPassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-match" id="passwordMatch"></div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label class="checkbox">
                            <input type="checkbox" id="newsletter" name="newsletter" checked>
                            <span class="checkbox-custom"></span>
                            <span>Desejo receber ofertas exclusivas e atualizações por email</span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox required">
                            <input type="checkbox" id="termos" name="termos" required>
                            <span class="checkbox-custom"></span>
                            <span>Eu concordo com os <a href="#" class="terms-link" onclick="showTermsModal()">Termos de Serviço</a> e <a href="#" class="terms-link" onclick="showPrivacyModal()">Política de Privacidade</a></span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox">
                            <input type="checkbox" id="marketing" name="marketing">
                            <span class="checkbox-custom"></span>
                            <span>Aceito receber comunicações de marketing personalizadas</span>
                        </label>
                    </div>
                    
                    <?php if ($codigo_afiliado): ?>
                        <div class="affiliate-info">
                            <i class="fas fa-user-friends"></i>
                            <span>Você está se registrando através do afiliado: <strong><?php echo htmlspecialchars($codigo_afiliado); ?></strong></span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Recaptcha -->
                    <div class="g-recaptcha" 
                         data-sitekey="<?php echo isset($_ENV['RECAPTCHA_SITE_KEY']) ? $_ENV['RECAPTCHA_SITE_KEY'] : '6LcK7XUpAAAAAFk4XHj_oQEQT9nGm0f0I9w6xY0B'; ?>"
                         data-callback="onRecaptchaSuccess"
                         data-expired-callback="onRecaptchaExpired"
                         data-error-callback="onRecaptchaError">
                    </div>
                    
                    <div class="form-buttons">
                        <button type="button" class="btn-prev" onclick="prevStep(<?php echo $tipo_usuario == 'cliente' ? 1 : 2; ?>)">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </button>
                        <button type="submit" class="btn-submit" id="submitBtn" disabled>
                            <i class="fas fa-user-plus"></i>
                            <span>Criar Conta</span>
                            <div class="spinner hidden" id="submitSpinner"></div>
                        </button>
                    </div>
                    
                    <div class="security-tips">
                        <h4><i class="fas fa-lightbulb"></i> Dicas de segurança:</h4>
                        <ul>
                            <li>Use uma senha única para cada conta</li>
                            <li>Ative a verificação em duas etapas após o registro</li>
                            <li>Nunca compartilhe suas credenciais de login</li>
                        </ul>
                    </div>
                </div>

                <!-- Campos ocultos -->
                <input type="hidden" name="tipo_usuario" value="<?php echo $tipo_usuario; ?>">
                <input type="hidden" name="codigo_afiliado" value="<?php echo $codigo_afiliado; ?>">
                <input type="hidden" name="recaptcha_token" id="recaptchaToken">
            </form>

            <!-- Footer -->
            <div class="auth-footer animated-fade-in" data-delay="400">
                <p>Já tem uma conta? <a href="login.php?ref=<?php echo $tipo_usuario; ?>" class="animated-link">Faça login</a></p>
                
                <div class="user-type-links">
                    <?php if ($tipo_usuario != 'cliente'): ?>
                        <a href="registro.php?tipo=cliente<?php echo $codigo_afiliado ? '&ref=' . $codigo_afiliado : ''; ?>">
                            <i class="fas fa-shopping-cart"></i> Registrar como cliente
                        </a>
                    <?php endif; ?>
                    <?php if ($tipo_usuario != 'vendedor'): ?>
                        <a href="registro.php?tipo=vendedor<?php echo $codigo_afiliado ? '&ref=' . $codigo_afiliado : ''; ?>">
                            <i class="fas fa-store"></i> Tornar-se vendedor
                        </a>
                    <?php endif; ?>
                    <?php if ($tipo_usuario != 'fornecedor'): ?>
                        <a href="registro.php?tipo=fornecedor<?php echo $codigo_afiliado ? '&ref=' . $codigo_afiliado : ''; ?>">
                            <i class="fas fa-truck"></i> Registrar como fornecedor
                        </a>
                    <?php endif; ?>
                </div>
                
                <p class="copyright">
                    © <?php echo date('Y'); ?> Xhalunga Inc. Todos os direitos reservados.
                </p>
            </div>

            <!-- Progress Bar -->
            <div class="progress-container">
                <div class="progress-bar">
                    <div class="progress-step active" data-step="1">
                        <div class="step-number">1</div>
                        <div class="step-label">Básico</div>
                    </div>
                    <div class="progress-line"></div>
                    <div class="progress-step" data-step="2">
                        <div class="step-number">2</div>
                        <div class="step-label"><?php echo $tipo_usuario == 'cliente' ? 'Endereço' : 'Informações'; ?></div>
                    </div>
                    <div class="progress-line"></div>
                    <div class="progress-step" data-step="3">
                        <div class="step-number">3</div>
                        <div class="step-label">Segurança</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Termos -->
    <div class="modal" id="termsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Termos de Serviço</h3>
                <button class="close-modal" onclick="closeModal('termsModal')">&times;</button>
            </div>
            <div class="modal-body">
                <!-- Conteúdo dos termos -->
                <?php include 'includes/terms_content.php'; ?>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeModal('termsModal')">Fechar</button>
            </div>
        </div>
    </div>

    <!-- Modal de Privacidade -->
    <div class="modal" id="privacyModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Política de Privacidade</h3>
                <button class="close-modal" onclick="closeModal('privacyModal')">&times;</button>
            </div>
            <div class="modal-body">
                <!-- Conteúdo da política -->
                <?php include 'includes/privacy_content.php'; ?>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeModal('privacyModal')">Fechar</button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.5.1/dist/confetti.browser.min.js"></script>
    <script src="js/auth.js?v=4.0"></script>
    <script src="js/particles.min.js"></script>
    <script src="js/animations.js"></script>
    
    <script>
        // Configurações globais
        const tipoUsuario = '<?php echo $tipo_usuario; ?>';
        const totalSteps = tipoUsuario === 'cliente' ? 3 : 3; // Todos têm 3 passos agora
        let currentStep = 1;
        let recaptchaVerified = false;
        
        // Inicializar animações
        document.addEventListener('DOMContentLoaded', function() {
            initAnimations();
            initParticles();
            
            // Verificar se há dados salvos
            loadSavedData();
            
            // Configurar eventos
            setupFormEvents();
            
            // Pré-carregar modais
            preloadModals();
        });
        
        // Navegação entre passos
        function nextStep(step) {
            if (validateStep(currentStep)) {
                animateStepTransition(currentStep, step, 'next');
                currentStep = step;
                updateProgressBar(step);
                updateURLHash(step);
            }
        }
        
        function prevStep(step) {
            animateStepTransition(currentStep, step, 'prev');
            currentStep = step;
            updateProgressBar(step);
            updateURLHash(step);
        }
        
        // Validar passo atual
        function validateStep(step) {
            const stepElement = document.getElementById('step' + step);
            const inputs = stepElement.querySelectorAll('input[required], select[required], textarea[required]');
            let isValid = true;
            
            for (let input of inputs) {
                if (!input.value.trim()) {
                    input.classList.add('error');
                    showValidationError(input, 'Este campo é obrigatório');
                    isValid = false;
                } else {
                    input.classList.remove('error');
                    
                    // Validações específicas
                    if (input.type === 'email' && !isValidEmail(input.value)) {
                        showValidationError(input, 'Email inválido');
                        isValid = false;
                    }
                    
                    if (input.id === 'telefone' && !isValidPhone(input.value)) {
                        showValidationError(input, 'Número de telefone inválido');
                        isValid = false;
                    }
                }
            }
            
            return isValid;
        }
        
        // Mostrar/ocultar registro por email
        function showEmailRegister() {
            document.querySelector('.social-register-section').style.display = 'none';
            document.getElementById('registerForm').style.display = 'block';
        }
        
        // Login social
        function socialLogin(provider) {
            showLoading();
            
            // Redirecionar para autenticação social
            window.location.href = `includes/social_login.php?provider=${provider}&type=${tipoUsuario}`;
        }
        
        // Alterar conta social
        function changeSocialAccount() {
            <?php unset($_SESSION['social_data']); ?>
            window.location.reload();
        }
        
        // Verificar disponibilidade de email
        function checkEmailAvailability() {
            const email = document.getElementById('email').value;
            const emailAvailability = document.getElementById('emailAvailability');
            
            if (!isValidEmail(email)) {
                emailAvailability.innerHTML = '<span class="error-text"><i class="fas fa-times"></i> Email inválido</span>';
                return;
            }
            
            showLoading('#emailAvailability');
            
            fetch('includes/check_email.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email: email })
            })
            .then(response => response.json())
            .then(data => {
                if (data.available) {
                    emailAvailability.innerHTML = '<span class="success-text"><i class="fas fa-check"></i> Email disponível</span>';
                } else {
                    emailAvailability.innerHTML = '<span class="error-text"><i class="fas fa-times"></i> Email já registrado</span>';
                }
            })
            .catch(error => {
                emailAvailability.innerHTML = '<span class="warning-text"><i class="fas fa-exclamation-triangle"></i> Erro ao verificar</span>';
            });
        }
        
        // Upload de logo da loja
        document.getElementById('logo_loja')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('logoPreview');
            
            if (file) {
                if (file.size > 2 * 1024 * 1024) {
                    alert('O arquivo é muito grande. Máximo: 2MB');
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(event) {
                    preview.innerHTML = `
                        <div class="preview-item">
                            <img src="${event.target.result}" alt="Preview">
                            <button type="button" onclick="removeLogo()" class="remove-file">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    `;
                };
                reader.readAsDataURL(file);
            }
        });
        
        function removeLogo() {
            document.getElementById('logo_loja').value = '';
            document.getElementById('logoPreview').innerHTML = '';
        }
        
        // Forçar verificação do recaptcha no submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!recaptchaVerified) {
                alert('Por favor, complete a verificação do recaptcha');
                return;
            }
            
            // Validar senha se não for login social
            <?php if (!$social_data): ?>
            const password = document.getElementById('senha').value;
            const confirmPassword = document.getElementById('confirmar_senha').value;
            
            if (password !== confirmPassword) {
                showAlert('As senhas não coincidem', 'error');
                return;
            }
            
            if (!validatePasswordStrength(password)) {
                showAlert('A senha não atende aos requisitos mínimos', 'error');
                return;
            }
            <?php endif; ?>
            
            // Verificar termos
            const terms = document.getElementById('terms');
            if (!terms.checked) {
                showAlert('Você deve aceitar os termos e condições', 'error');
                return;
            }
            
            // Mostrar loading
            showLoading('#submitBtn');
            
            // Enviar formulário
            this.submit();
        });
        
        // Funções do Recaptcha
        function onRecaptchaSuccess(token) {
            recaptchaVerified = true;
            document.getElementById('recaptchaToken').value = token;
            document.getElementById('submitBtn').disabled = false;
        }
        
        function onRecaptchaExpired() {
            recaptchaVerified = false;
            document.getElementById('submitBtn').disabled = true;
            showAlert('Verificação expirada. Por favor, tente novamente.', 'warning');
        }
        
        function onRecaptchaError() {
            recaptchaVerified = false;
            document.getElementById('submitBtn').disabled = true;
            showAlert('Erro na verificação. Por favor, recarregue a página.', 'error');
        }
        
        // Funções de utilidade
        function isValidEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        function isValidPhone(phone) {
            const re = /^[0-9]{9}$/;
            return re.test(phone);
        }
        
        function showValidationError(input, message) {
            const errorDiv = input.parentElement.querySelector('.error-message') || document.createElement('div');
            errorDiv.className = 'error-message';
            errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
            
            if (!input.parentElement.querySelector('.error-message')) {
                input.parentElement.appendChild(errorDiv);
            }
        }
        
        function showLoading(selector = null) {
            if (selector) {
                const element = document.querySelector(selector);
                if (element) {
                    element.classList.add('loading');
                }
            }
        }
        
        function showAlert(message, type = 'info') {
            // Implementar sistema de alertas bonito
            console.log(`${type}: ${message}`);
        }
        
        // Atualizar barra de progresso
        function updateProgressBar(step) {
            document.querySelectorAll('.progress-step').forEach((stepEl, index) => {
                if (index + 1 <= step) {
                    stepEl.classList.add('active');
                } else {
                    stepEl.classList.remove('active');
                }
            });
        }
        
        // Animar transição entre passos
        function animateStepTransition(fromStep, toStep, direction) {
            const fromEl = document.getElementById('step' + fromStep);
            const toEl = document.getElementById('step' + toStep);
            
            fromEl.classList.add(direction === 'next' ? 'slide-out-left' : 'slide-out-right');
            toEl.classList.add(direction === 'next' ? 'slide-in-right' : 'slide-in-left');
            
            setTimeout(() => {
                fromEl.classList.remove('active', 'slide-out-left', 'slide-out-right');
                toEl.classList.add('active');
                toEl.classList.remove('slide-in-right', 'slide-in-left');
            }, 300);
        }
        
        // Carregar dados salvos do localStorage
        function loadSavedData() {
            const savedData = localStorage.getItem('registration_data');
            if (savedData) {
                const data = JSON.parse(savedData);
                Object.keys(data).forEach(key => {
                    const input = document.querySelector(`[name="${key}"]`);
                    if (input && input.type !== 'password') {
                        input.value = data[key];
                    }
                });
            }
        }
        
        // Salvar dados no localStorage enquanto digita
        function setupFormEvents() {
            const form = document.getElementById('registerForm');
            const inputs = form.querySelectorAll('input, select, textarea');
            
            inputs.forEach(input => {
                input.addEventListener('input', saveFormData);
                input.addEventListener('change', saveFormData);
            });
            
            // Configurar validação de senha em tempo real
            const passwordInput = document.getElementById('senha');
            if (passwordInput) {
                passwordInput.addEventListener('input', validatePassword);
            }
            
            // Configurar contador de caracteres
            const descTextarea = document.getElementById('descricao_loja');
            if (descTextarea) {
                descTextarea.addEventListener('input', updateCharCount);
            }
        }
        
        function saveFormData() {
            const form = document.getElementById('registerForm');
            const formData = new FormData(form);
            const data = {};
            
            formData.forEach((value, key) => {
                if (key !== 'senha' && key !== 'confirmar_senha') {
                    data[key] = value;
                }
            });
            
            localStorage.setItem('registration_data', JSON.stringify(data));
        }
        
        // Inicializar particles background
        function initParticles() {
            if (typeof particlesJS !== 'undefined') {
                particlesJS('particles', {
                    particles: {
                        number: { value: 80, density: { enable: true, value_area: 800 } },
                        color: { value: ["#667eea", "#764ba2", "#f5576c"] },
                        shape: { type: "circle" },
                        opacity: { value: 0.5, random: true },
                        size: { value: 3, random: true },
                        line_linked: {
                            enable: true,
                            distance: 150,
                            color: "#667eea",
                            opacity: 0.2,
                            width: 1
                        },
                        move: {
                            enable: true,
                            speed: 2,
                            direction: "none",
                            random: true,
                            straight: false,
                            out_mode: "out",
                            bounce: false
                        }
                    },
                    interactivity: {
                        detect_on: "canvas",
                        events: {
                            onhover: { enable: true, mode: "repulse" },
                            onclick: { enable: true, mode: "push" }
                        }
                    }
                });
            }
        }
    </script>
</body>
</html>