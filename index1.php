<?php
// index.php
require_once 'includes/auth.php';

// Verificar autenticação
$isLoggedIn = $auth->isLoggedIn();
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userEmail = $isLoggedIn ? $_SESSION['user_email'] : '';
$userType = $isLoggedIn ? $_SESSION['user_type'] : '';
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xhalunga Inc. - Marketplace Moçambicano</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/components.css">
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/currency.css">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
</head>
<body>
    <!-- Currency Selector -->
    <div class="currency-selector">
        <div class="container">
            <div class="currency-wrapper">
                <span>Moeda:</span>
                <div class="currency-dropdown">
                    <button class="currency-btn" id="currencyBtn">
                        <span class="currency-flag">🇲🇿</span>
                        <span class="currency-code">MZN</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="currency-dropdown-content">
                        <button class="currency-option" data-currency="MZN" data-symbol="MT" data-rate="1">
                            <span class="currency-flag">🇲🇿</span> Metical (MZN)
                        </button>
                        <button class="currency-option" data-currency="USD" data-symbol="$" data-rate="64.5">
                            <span class="currency-flag">🇺🇸</span> Dólar Americano (USD)
                        </button>
                        <button class="currency-option" data-currency="ZAR" data-symbol="R" data-rate="3.4">
                            <span class="currency-flag">🇿🇦</span> Rand Sul-Africano (ZAR)
                        </button>
                        <button class="currency-option" data-currency="EUR" data-symbol="€" data-rate="70.2">
                            <span class="currency-flag">🇪🇺</span> Euro (EUR)
                        </button>
                    </div>
                </div>
                <div class="exchange-rate">
                    <span id="currentRate">1 USD ≈ 64.5 MZN</span>
                    <small>Taxas atualizadas automaticamente</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="container">
            <!-- Logo -->
            <div class="logo">
                <a href="index.php">
                    <div class="logo-icon">
                        <i class="fas fa-store-alt"></i>
                    </div>
                    <div class="logo-text">
                        <h1>Xhalunga Inc.</h1>
                        <p>Marketplace Moçambicano</p>
                    </div>
                </a>
            </div>

            <!-- Search Bar -->
            <div class="search-container">
                <form action="produtos.php" method="GET" class="search-form">
                    <div class="search-box">
                        <input type="text" name="q" id="globalSearch" placeholder="Pesquisar produtos, lojas, categorias...">
                        <button type="submit" class="search-btn" id="searchBtn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    <div class="search-categories">
                        <select name="categoria" id="searchCategory">
                            <option value="all">Todas categorias</option>
                            <?php
                            // Buscar categorias do banco de dados
                            require_once 'config/database.php';
                            $db = new Database();
                            $conn = $db->getConnection();
                            
                            if ($conn) {
                                $query = "SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY ordem_exibicao";
                                $stmt = $conn->prepare($query);
                                $stmt->execute();
                                
                                while ($categoria = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value='{$categoria['id']}'>{$categoria['nome']}</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                </form>
            </div>

            <!-- User Actions -->
            <div class="user-actions">
                <!-- Language -->
                <div class="language-selector">
                    <button class="lang-btn">
                        <i class="fas fa-globe"></i>
                        PT
                    </button>
                </div>

                <!-- Cart -->
                <div class="cart-wrapper">
                    <a href="carrinho.php" class="cart-btn">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count" id="cartCount">0</span>
                    </a>
                </div>

                <!-- User Menu -->
                <div class="user-menu-wrapper">
                    <button class="user-menu-btn" id="userMenuBtn">
                        <i class="fas fa-user-circle"></i>
                        <span>Conta</span>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <div class="user-info" id="userInfo">
                            <?php if ($isLoggedIn): ?>
                                <!-- Logged in state -->
                                <div class="logged-state">
                                    <div class="user-avatar">
                                        <img src="<?php echo $_SESSION['user_image'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=4CAF50&color=fff'; ?>" alt="User">
                                    </div>
                                    <div class="user-details">
                                        <h4 id="userName"><?php echo htmlspecialchars($userName); ?></h4>
                                        <p id="userEmail"><?php echo htmlspecialchars($userEmail); ?></p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <!-- Logged out state -->
                                <div class="guest-state">
                                    <h4>Bem-vindo!</h4>
                                    <p>Faça login para melhor experiência</p>
                                    <div class="auth-buttons">
                                        <button class="btn-login" id="loginTrigger">Entrar</button>
                                        <button class="btn-register" id="registerTrigger">Registrar</button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="user-links">
                            <?php if ($isLoggedIn): ?>
                                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                                <a href="pedidos.php"><i class="fas fa-shopping-bag"></i> Meus Pedidos</a>
                                <a href="mensagens.php"><i class="fas fa-comments"></i> Mensagens</a>
                                <a href="favoritos.php"><i class="fas fa-heart"></i> Favoritos</a>
                                <a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a>
                                <?php if ($userType == 'vendedor'): ?>
                                    <a href="vendor/dashboard.php"><i class="fas fa-store"></i> Minha Loja</a>
                                <?php endif; ?>
                                <div class="divider"></div>
                                <a href="logout.php" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Sair</a>
                            <?php else: ?>
                                <a href="#" id="loginTriggerMenu"><i class="fas fa-sign-in-alt"></i> Entrar</a>
                                <a href="#" id="registerTriggerMenu"><i class="fas fa-user-plus"></i> Registrar</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Sell Button -->
                <?php if ($isLoggedIn && $userType == 'vendedor'): ?>
                    <a href="vendor/adicionar-produto.php" class="btn-sell">
                        <i class="fas fa-plus-circle"></i>
                        Vender
                    </a>
                <?php else: ?>
                    <a href="registro.php?tipo=vendedor" class="btn-sell">
                        <i class="fas fa-plus-circle"></i>
                        Vender
                    </a>
                <?php endif; ?>
            </div>

            <!-- Mobile Menu Toggle -->
            <button class="mobile-menu-toggle" id="mobileMenuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="main-nav">
        <div class="container">
            <ul class="nav-menu">
                <li><a href="index.php" class="active"><i class="fas fa-home"></i> Início</a></li>
                <li class="dropdown">
                    <a href="#"><i class="fas fa-th-large"></i> Categorias <i class="fas fa-chevron-down"></i></a>
                    <div class="dropdown-content mega-menu">
                        <?php
                        // Buscar categorias do banco de dados
                        if ($conn) {
                            $query = "SELECT id, nome, icone FROM categorias WHERE ativo = TRUE AND categoria_pai IS NULL ORDER BY ordem_exibicao";
                            $stmt = $conn->prepare($query);
                            $stmt->execute();
                            
                            $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            $chunked = array_chunk($categorias, ceil(count($categorias) / 4));
                            
                            foreach ($chunked as $column) {
                                echo '<div class="mega-menu-column">';
                                foreach ($column as $cat) {
                                    echo "<a href='categoria.php?id={$cat['id']}'>";
                                    if ($cat['icone']) echo "<i class='{$cat['icone']}'></i> ";
                                    echo htmlspecialchars($cat['nome']) . '</a>';
                                }
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                </li>
                <li><a href="lojas.php"><i class="fas fa-store"></i> Lojas</a></li>
                <li><a href="ofertas.php"><i class="fas fa-bolt"></i> Ofertas</a></li>
                <li><a href="novidades.php"><i class="fas fa-star"></i> Novidades</a></li>
                <li><a href="mais-vendidos.php"><i class="fas fa-crown"></i> Mais Vendidos</a></li>
                <li><a href="atacado.php"><i class="fas fa-boxes"></i> Atacado</a></li>
                <li><a href="servicos.php"><i class="fas fa-tools"></i> Serviços</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Hero Slider -->
        <section class="hero-slider">
            <div class="swiper heroSwiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide hero-slide">
                        <div class="slide-content">
                            <h2>Grande Venda de Verão</h2>
                            <p>Até 70% de desconto em moda e eletrônicos</p>
                            <a href="ofertas.php" class="btn-primary">Comprar Agora</a>
                        </div>
                        <div class="slide-image">
                            <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8" alt="Sale">
                        </div>
                    </div>
                    <div class="swiper-slide hero-slide">
                        <div class="slide-content">
                            <h2>Venda Atacado</h2>
                            <p>Preços de fábrica para revendedores</p>
                            <a href="atacado.php" class="btn-primary">Ver Ofertas</a>
                        </div>
                        <div class="slide-image">
                            <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d" alt="Wholesale">
                        </div>
                    </div>
                    <div class="swiper-slide hero-slide">
                        <div class="slide-content">
                            <h2>Lojas Verificadas</h2>
                            <p>Compre com segurança de vendedores confiáveis</p>
                            <a href="lojas.php" class="btn-primary">Explorar Lojas</a>
                        </div>
                        <div class="slide-image">
                            <img src="https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da" alt="Stores">
                        </div>
                    </div>
                </div>
                <div class="swiper-pagination"></div>
                <div class="swiper-button-next"></div>
                <div class="swiper-button-prev"></div>
            </div>
        </section>

        <!-- Features -->
        <section class="features-section">
            <div class="container">
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3>Compra Segura</h3>
                        <p>Proteção do comprador e pagamento seguro</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-truck-fast"></i>
                        </div>
                        <h3>Entrega Rápida</h3>
                        <p>Entrega em todo Moçambique</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <h3>Devolução Fácil</h3>
                        <p>15 dias para devolução</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h3>Suporte 24/7</h3>
                        <p>Atendimento em Português</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Categories -->
        <section class="categories-section">
            <div class="container">
                <div class="section-header">
                    <h2>Categorias Populares</h2>
                    <a href="categorias.php" class="view-all">Ver todas</a>
                </div>
                <div class="categories-grid" id="categoriesContainer">
                    <!-- Categorias carregadas via JavaScript -->
                </div>
            </div>
        </section>

        <!-- Flash Deals -->
        <section class="flash-deals">
            <div class="container">
                <div class="section-header">
                    <div class="deal-header">
                        <h2><i class="fas fa-bolt"></i> Ofertas Relâmpago</h2>
                        <div class="countdown" id="flashCountdown">
                            <div class="countdown-item">
                                <span class="countdown-value hours">12</span>
                                <span class="countdown-label">Horas</span>
                            </div>
                            <div class="countdown-item">
                                <span class="countdown-value minutes">45</span>
                                <span class="countdown-label">Minutos</span>
                            </div>
                            <div class="countdown-item">
                                <span class="countdown-value seconds">30</span>
                                <span class="countdown-label">Segundos</span>
                            </div>
                        </div>
                    </div>
                    <a href="ofertas.php" class="view-all">Ver todas</a>
                </div>
                <div class="deals-grid" id="flashDealsContainer">
                    <!-- Ofertas carregadas via PHP -->
                    <?php include 'includes/get_flash_deals.php'; ?>
                </div>
            </div>
        </section>

        <!-- Featured Products -->
        <section class="featured-products">
            <div class="container">
                <div class="section-header">
                    <h2>Produtos em Destaque</h2>
                    <div class="product-tabs">
                        <button class="tab-btn active" data-category="all">Todos</button>
                        <button class="tab-btn" data-category="eletronicos">Eletrônicos</button>
                        <button class="tab-btn" data-category="moda">Moda</button>
                        <button class="tab-btn" data-category="casa">Casa</button>
                    </div>
                </div>
                <div class="products-grid" id="featuredProducts">
                    <!-- Produtos carregados via PHP -->
                    <?php include 'includes/get_featured_products.php'; ?>
                </div>
            </div>
        </section>

        <!-- Top Stores -->
        <section class="top-stores">
            <div class="container">
                <div class="section-header">
                    <h2>Lojas em Destaque</h2>
                    <a href="lojas.php" class="view-all">Ver todas as lojas</a>
                </div>
                <div class="stores-grid" id="topStoresContainer">
                    <!-- Lojas carregadas via PHP -->
                    <?php include 'includes/get_top_stores.php'; ?>
                </div>
            </div>
        </section>

        <!-- How It Works -->
        <section class="how-it-works">
            <div class="container">
                <h2>Como Funciona</h2>
                <div class="steps-grid">
                    <div class="step-card">
                        <div class="step-number">1</div>
                        <div class="step-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h3>Encontre Produtos</h3>
                        <p>Busque entre milhares de produtos de lojas verificadas</p>
                    </div>
                    <div class="step-card">
                        <div class="step-number">2</div>
                        <div class="step-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h3>Adicione ao Carrinho</h3>
                        <p>Escolha a quantidade e adicione ao carrinho</p>
                    </div>
                    <div class="step-card">
                        <div class="step-number">3</div>
                        <div class="step-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <h3>Pague com Segurança</h3>
                        <p>Use múltiplos métodos de pagamento disponíveis</p>
                    </div>
                    <div class="step-card">
                        <div class="step-number">4</div>
                        <div class="step-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                        <h3>Receba em Casa</h3>
                        <p>Acompanhe a entrega e receba seus produtos</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Become Seller -->
        <section class="become-seller">
            <div class="container">
                <div class="seller-content">
                    <div class="seller-text">
                        <h2>Comece a Vender Hoje</h2>
                        <p>Junte-se a milhares de vendedores em nossa plataforma. Crie sua loja online em minutos e alcance clientes em todo Moçambique.</p>
                        <ul class="seller-benefits">
                            <li><i class="fas fa-check-circle"></i> Sem custo de inscrição</li>
                            <li><i class="fas fa-check-circle"></i> Ferramentas de gestão completas</li>
                            <li><i class="fas fa-check-circle"></i> Suporte dedicado</li>
                            <li><i class="fas fa-check-circle"></i> Pagamentos seguros</li>
                        </ul>
                        <a href="registro.php?tipo=vendedor" class="btn-seller">
                            <i class="fas fa-store"></i>
                            Abrir Minha Loja
                        </a>
                    </div>
                    <div class="seller-image">
                        <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d" alt="Seller">
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <!-- Company Info -->
                <div class="footer-col">
                    <div class="footer-logo">
                        <div class="logo-icon">
                            <i class="fas fa-store-alt"></i>
                        </div>
                        <div class="logo-text">
                            <h3>Xhalunga Inc.</h3>
                            <p>Marketplace Moçambicano</p>
                        </div>
                    </div>
                    <p class="footer-description">
                        Plataforma líder de comércio eletrônico em Moçambique, conectando compradores e vendedores em todo o país.
                    </p>
                    <div class="developer-info">
                        <h4>Desenvolvido por:</h4>
                        <p><strong>Gimo Dombo</strong></p>
                        <div class="developer-contacts">
                            <a href="mailto:dombo1gimo@gmail.com"><i class="fas fa-envelope"></i> dombo1gimo@gmail.com</a>
                            <a href="https://wa.me/258848860487"><i class="fab fa-whatsapp"></i> +258 84 886 0487</a>
                        </div>
                        <div class="social-links">
                            <a href="#"><i class="fab fa-facebook"></i></a>
                            <a href="#"><i class="fab fa-instagram"></i></a>
                            <a href="#"><i class="fab fa-linkedin"></i></a>
                            <a href="#"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="footer-col">
                    <h4>Links Rápidos</h4>
                    <ul class="footer-links">
                        <li><a href="sobre.php">Sobre Nós</a></li>
                        <li><a href="contato.php">Contato</a></li>
                        <li><a href="faq.php">FAQ</a></li>
                        <li><a href="blog.php">Blog</a></li>
                        <li><a href="carreiras.php">Carreiras</a></li>
                    </ul>
                </div>

                <!-- Customer Service -->
                <div class="footer-col">
                    <h4>Serviço ao Cliente</h4>
                    <ul class="footer-links">
                        <li><a href="ajuda.php">Central de Ajuda</a></li>
                        <li><a href="envio.php">Política de Envio</a></li>
                        <li><a href="devolucoes.php">Devoluções</a></li>
                        <li><a href="privacidade.php">Privacidade</a></li>
                        <li><a href="termos.php">Termos de Uso</a></li>
                    </ul>
                </div>

                <!-- Payment Methods -->
                <div class="footer-col">
                    <h4>Pagamentos Aceitos</h4>
                    <div class="payment-methods">
                        <div class="payment-icon">
                            <i class="fas fa-mobile-alt"></i>
                            <span>M-Pesa</span>
                        </div>
                        <div class="payment-icon">
                            <i class="fas fa-university"></i>
                            <span>e-Mola</span>
                        </div>
                        <div class="payment-icon">
                            <i class="fab fa-cc-visa"></i>
                            <span>Visa</span>
                        </div>
                        <div class="payment-icon">
                            <i class="fab fa-cc-mastercard"></i>
                            <span>Mastercard</span>
                        </div>
                        <div class="payment-icon">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>Dinheiro</span>
                        </div>
                    </div>

                    <div class="newsletter">
                        <h4>Newsletter</h4>
                        <p>Receba as melhores ofertas primeiro</p>
                        <form id="newsletterForm" method="POST" action="includes/newsletter_subscribe.php">
                            <input type="email" name="email" placeholder="Seu email" required>
                            <button type="submit">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <div class="footer-bottom-content">
                    <div class="copyright">
                        <p>&copy; <?php echo date('Y'); ?> Xhalunga Inc. Todos os direitos reservados.</p>
                        <p>Desenvolvido por Gimo Dombo | dombo1gimo@gmail.com | +258 84 886 0487</p>
                    </div>
                    <div class="footer-badges">
                        <span class="badge secure">
                            <i class="fas fa-lock"></i>
                            Site Seguro
                        </span>
                        <span class="badge ssl">
                            <i class="fas fa-shield-alt"></i>
                            SSL
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Modals -->
    <!-- Auth Modal -->
    <div class="modal" id="authModal">
        <div class="modal-content auth-modal">
            <button class="close-modal">&times;</button>
            <div class="auth-tabs">
                <button class="auth-tab active" data-tab="login">Entrar</button>
                <button class="auth-tab" data-tab="register">Registrar</button>
            </div>
            
            <div class="auth-content">
                <!-- Login Form -->
                <form id="loginForm" class="auth-form active" method="POST" action="includes/login_handler.php">
                    <div class="form-group">
                        <label for="loginEmail">Email</label>
                        <input type="email" id="loginEmail" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="loginPassword">Senha</label>
                        <input type="password" id="loginPassword" name="senha" required>
                    </div>
                    <div class="form-options">
                        <label class="checkbox">
                            <input type="checkbox" name="remember">
                            <span>Lembrar-me</span>
                        </label>
                        <a href="esqueci-senha.php" class="forgot-password">Esqueci a senha</a>
                    </div>
                    <button type="submit" class="btn-primary btn-block">Entrar</button>
                </form>

                <!-- Register Form -->
                <form id="registerForm" class="auth-form" method="POST" action="includes/register_handler.php">
                    <div class="form-group">
                        <label for="registerName">Nome Completo</label>
                        <input type="text" id="registerName" name="nome_completo" required>
                    </div>
                    <div class="form-group">
                        <label for="registerEmail">Email</label>
                        <input type="email" id="registerEmail" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="registerPhone">Telefone</label>
                        <input type="tel" id="registerPhone" name="telefone">
                    </div>
                    <div class="form-group">
                        <label for="registerPassword">Senha</label>
                        <input type="password" id="registerPassword" name="senha" required>
                    </div>
                    <div class="form-group">
                        <label for="registerConfirm">Confirmar Senha</label>
                        <input type="password" id="registerConfirm" name="confirmar_senha" required>
                    </div>
                    <div class="form-group">
                        <label class="checkbox">
                            <input type="checkbox" name="tipo_usuario" value="vendedor">
                            <span>Quero ser vendedor</span>
                        </label>
                    </div>
                    <button type="submit" class="btn-primary btn-block">Registrar</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Quick Cart -->
    <div class="quick-cart" id="quickCart">
        <div class="cart-header">
            <h3>Carrinho de Compras</h3>
            <button class="close-cart">&times;</button>
        </div>
        <div class="cart-items" id="cartItems">
            <!-- Itens do carrinho carregados via JavaScript -->
        </div>
        <div class="cart-footer">
            <div class="cart-total">
                <span>Total:</span>
                <span class="total-amount">MT 0.00</span>
            </div>
            <a href="carrinho.php" class="btn-primary btn-block">Ver Carrinho</a>
            <a href="checkout.php" class="btn-secondary btn-block">Finalizar Compra</a>
        </div>
    </div>

    <!-- Back to Top -->
    <button class="back-to-top" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="js/currency.js"></script>
    <script src="js/main.js"></script>
    <script src="js/auth.js"></script>
    <script src="js/cart.js"></script>
    <script src="js/products.js"></script>
    
    <script>
        // Inicializar a aplicação
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar Swiper
            const swiper = new Swiper('.heroSwiper', {
                loop: true,
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
                autoplay: {
                    delay: 5000,
                },
            });

            // Inicializar conversor de moeda
            if (typeof CurrencyConverter !== 'undefined') {
                CurrencyConverter.init();
            }

            // Carregar categorias
            loadCategories();
            
            // Iniciar contagem regressiva
            startFlashCountdown();

            // Atualizar contador do carrinho
            updateCartCount();

            // Configurar modais de autenticação
            setupAuthModals();
        });

        function loadCategories() {
            fetch('includes/get_categories.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const container = document.getElementById('categoriesContainer');
                        container.innerHTML = data.html;
                    }
                })
                .catch(error => console.error('Erro ao carregar categorias:', error));
        }

        function updateCartCount() {
            fetch('includes/get_cart_count.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('cartCount').textContent = data.count;
                    }
                });
        }

        function startFlashCountdown() {
            const countdownElement = document.getElementById('flashCountdown');
            if (!countdownElement) return;

            const hoursElement = countdownElement.querySelector('.hours');
            const minutesElement = countdownElement.querySelector('.minutes');
            const secondsElement = countdownElement.querySelector('.seconds');

            let hours = parseInt(hoursElement.textContent);
            let minutes = parseInt(minutesElement.textContent);
            let seconds = parseInt(secondsElement.textContent);

            const interval = setInterval(() => {
                seconds--;
                
                if (seconds < 0) {
                    seconds = 59;
                    minutes--;
                    
                    if (minutes < 0) {
                        minutes = 59;
                        hours--;
                        
                        if (hours < 0) {
                            clearInterval(interval);
                            // Recarregar ofertas
                            location.reload();
                            return;
                        }
                    }
                }

                hoursElement.textContent = hours.toString().padStart(2, '0');
                minutesElement.textContent = minutes.toString().padStart(2, '0');
                secondsElement.textContent = seconds.toString().padStart(2, '0');
            }, 1000);
        }

        function setupAuthModals() {
            const loginTrigger = document.getElementById('loginTrigger');
            const registerTrigger = document.getElementById('registerTrigger');
            const authModal = document.getElementById('authModal');
            const loginTab = document.querySelector('[data-tab="login"]');
            const registerTab = document.querySelector('[data-tab="register"]');
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');

            if (loginTrigger) {
                loginTrigger.addEventListener('click', () => {
                    authModal.style.display = 'block';
                    loginTab.classList.add('active');
                    registerTab.classList.remove('active');
                    loginForm.classList.add('active');
                    registerForm.classList.remove('active');
                });
            }

            if (registerTrigger) {
                registerTrigger.addEventListener('click', () => {
                    authModal.style.display = 'block';
                    registerTab.classList.add('active');
                    loginTab.classList.remove('active');
                    registerForm.classList.add('active');
                    loginForm.classList.remove('active');
                });
            }

            // Fechar modal
            const closeModal = authModal.querySelector('.close-modal');
            if (closeModal) {
                closeModal.addEventListener('click', () => {
                    authModal.style.display = 'none';
                });
            }

            // Mudar entre abas
            loginTab?.addEventListener('click', () => {
                loginTab.classList.add('active');
                registerTab.classList.remove('active');
                loginForm.classList.add('active');
                registerForm.classList.remove('active');
            });

            registerTab?.addEventListener('click', () => {
                registerTab.classList.add('active');
                loginTab.classList.remove('active');
                registerForm.classList.add('active');
                loginForm.classList.remove('active');
            });
        }
    </script>
</body>
</html>