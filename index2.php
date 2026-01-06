<?php
// index.php
require_once 'includes/auth.php';
require_once 'includes/notifications.php';

// Verificar autenticação
$isLoggedIn = $auth->isLoggedIn();
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userEmail = $isLoggedIn ? $_SESSION['user_email'] : '';
$userType = $isLoggedIn ? $_SESSION['user_type'] : '';

// Verificar notificações não lidas
$unreadNotifications = $isLoggedIn ? $notifications->getUnreadCount($auth->getUserId()) : 0;
?>
<!DOCTYPE html>
<html lang="pt-MZ" class="modern-theme">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Xhalunga Inc. - Marketplace Moçambicano</title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="Marketplace líder em Moçambique - Compre, venda e encontre serviços profissionais com segurança e facilidade">
    <meta name="keywords" content="marketplace Moçambique, comprar online, vender online, serviços profissionais, e-commerce MZ">
    <meta name="author" content="Xhalunga Inc. - Desenvolvido por Gimo Dombo">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/apple-touch-icon.png">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&family=Space+Grotesk:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
    
    <!-- CSS -->
    <link rel="stylesheet" href="css/main.css?v=2.0">
    <link rel="stylesheet" href="css/components.css?v=2.0">
    <link rel="stylesheet" href="css/responsive.css?v=2.0">
    <link rel="stylesheet" href="css/animations.css?v=2.0">
    <link rel="stylesheet" href="css/dark-mode.css?v=2.0">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
    
    <!-- Animate CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <!-- AOS CSS -->
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
</head>
<body class="dark-mode-enabled" data-theme="light">
    <!-- Theme Toggle -->
    <button class="theme-toggle" id="themeToggle">
        <i class="fas fa-sun"></i>
        <i class="fas fa-moon"></i>
    </button>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <button class="quick-action" id="voiceSearchBtn" data-tooltip="Pesquisa por voz">
            <i class="fas fa-microphone"></i>
        </button>
        <button class="quick-action" id="aiAssistantBtn" data-tooltip="Assistente IA">
            <i class="fas fa-robot"></i>
        </button>
        <button class="quick-action" id="quickHelpBtn" data-tooltip="Ajuda Rápida">
            <i class="fas fa-question-circle"></i>
        </button>
    </div>

    <!-- Currency Selector -->
    <div class="currency-selector animated-fade-in">
        <div class="container">
            <div class="currency-wrapper">
                <span>Moeda:</span>
                <div class="currency-dropdown">
                    <button class="currency-btn glass-effect" id="currencyBtn">
                        <span class="currency-flag">🇲🇿</span>
                        <span class="currency-code">MZN</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="currency-dropdown-content glass-effect">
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
                    <small><i class="fas fa-sync-alt"></i> Taxas atualizadas em tempo real</small>
                </div>
                <button class="refresh-rates" id="refreshRates">
                    <i class="fas fa-redo"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Header -->
    <header class="header glass-effect sticky-header">
        <div class="container">
            <!-- Mobile Menu -->
            <div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>
            <div class="mobile-sidebar" id="mobileSidebar">
                <div class="sidebar-header">
                    <div class="user-info-mobile">
                        <?php if ($isLoggedIn): ?>
                            <img src="<?php echo $_SESSION['user_image'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=4CAF50&color=fff'; ?>" 
                                 alt="User" class="user-avatar-mobile">
                            <div class="user-details-mobile">
                                <h4><?php echo htmlspecialchars($userName); ?></h4>
                                <p><?php echo htmlspecialchars($userEmail); ?></p>
                            </div>
                        <?php else: ?>
                            <div class="guest-state-mobile">
                                <h4>Bem-vindo!</h4>
                                <p>Faça login para melhor experiência</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button class="close-sidebar" id="closeSidebar">&times;</button>
                </div>
                <nav class="sidebar-nav">
                    <a href="index.php" class="active"><i class="fas fa-home"></i> Início</a>
                    <a href="categorias.php"><i class="fas fa-th-large"></i> Categorias</a>
                    <a href="lojas.php"><i class="fas fa-store"></i> Lojas</a>
                    <a href="servicos.php"><i class="fas fa-tools"></i> Serviços</a>
                    <a href="ofertas.php"><i class="fas fa-bolt"></i> Ofertas</a>
                    <a href="pedidos.php"><i class="fas fa-shopping-bag"></i> Meus Pedidos</a>
                    <a href="favoritos.php"><i class="fas fa-heart"></i> Favoritos</a>
                    <a href="mensagens.php"><i class="fas fa-comments"></i> Mensagens</a>
                    <?php if ($isLoggedIn): ?>
                        <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                        <?php if ($userType == 'vendedor'): ?>
                            <a href="vendor/dashboard.php"><i class="fas fa-store"></i> Minha Loja</a>
                        <?php endif; ?>
                        <a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a>
                        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
                    <?php else: ?>
                        <a href="#" id="loginTriggerMobile"><i class="fas fa-sign-in-alt"></i> Entrar</a>
                        <a href="#" id="registerTriggerMobile"><i class="fas fa-user-plus"></i> Registrar</a>
                    <?php endif; ?>
                </nav>
            </div>

            <!-- Logo -->
            <div class="logo" data-aos="fade-right">
                <a href="index.php" class="logo-link">
                    <div class="logo-icon gradient-bg">
                        <i class="fas fa-store-alt"></i>
                        <div class="pulse-effect"></div>
                    </div>
                    <div class="logo-text">
                        <h1 class="logo-title">Xhalunga Inc.</h1>
                        <p class="logo-subtitle">Marketplace Moçambicano</p>
                    </div>
                </a>
            </div>

            <!-- Search Bar -->
            <div class="search-container" data-aos="fade-down" data-aos-delay="100">
                <form action="produtos.php" method="GET" class="search-form" id="searchForm">
                    <div class="search-box glass-effect">
                        <div class="search-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <input type="text" name="q" id="globalSearch" 
                               placeholder="Pesquisar produtos, serviços, lojas..." 
                               autocomplete="off"
                               data-search-type="all">
                        <div class="search-actions">
                            <button type="button" class="search-clear" id="searchClear" style="display: none;">
                                <i class="fas fa-times"></i>
                            </button>
                            <button type="button" class="search-by-image" id="searchByImage" data-tooltip="Pesquisa por imagem">
                                <i class="fas fa-camera"></i>
                            </button>
                        </div>
                        <button type="submit" class="search-btn gradient-bg" id="searchBtn">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                    <div class="search-suggestions glass-effect" id="searchSuggestions"></div>
                    <div class="search-filters">
                        <select name="categoria" id="searchCategory" class="select-custom">
                            <option value="all">Todas categorias</option>
                            <?php
                            require_once 'config/database.php';
                            $db = new Database();
                            $conn = $db->getConnection();
                            
                            if ($conn) {
                                $query = "SELECT id, nome, icone FROM categorias WHERE ativo = TRUE ORDER BY ordem_exibicao";
                                $stmt = $conn->prepare($query);
                                $stmt->execute();
                                
                                while ($categoria = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    $icon = $categoria['icone'] ? "<i class='{$categoria['icone']}'></i> " : '';
                                    echo "<option value='{$categoria['id']}'>{$icon}{$categoria['nome']}</option>";
                                }
                            }
                            ?>
                        </select>
                        <select name="cidade" id="searchCity" class="select-custom">
                            <option value="all">Todas cidades</option>
                            <option value="maputo">Maputo</option>
                            <option value="matola">Matola</option>
                            <option value="beira">Beira</option>
                            <option value="nampula">Nampula</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- User Actions -->
            <div class="user-actions" data-aos="fade-left" data-aos-delay="200">
                <!-- AI Assistant -->
                <button class="action-btn ai-assistant" id="aiAssistantTrigger" data-tooltip="Assistente IA">
                    <i class="fas fa-robot"></i>
                </button>

                <!-- Notifications -->
                <div class="notifications-wrapper">
                    <button class="action-btn notifications-btn" id="notificationsBtn" data-count="<?php echo $unreadNotifications; ?>">
                        <i class="fas fa-bell"></i>
                    </button>
                    <div class="notifications-dropdown glass-effect" id="notificationsDropdown">
                        <div class="notifications-header">
                            <h4>Notificações</h4>
                            <button class="mark-all-read" id="markAllRead">Marcar todas como lidas</button>
                        </div>
                        <div class="notifications-list" id="notificationsList">
                            <!-- Notificações carregadas via AJAX -->
                        </div>
                        <a href="notificacoes.php" class="view-all-notifications">Ver todas</a>
                    </div>
                </div>

                <!-- Messages -->
                <div class="messages-wrapper">
                    <button class="action-btn messages-btn" id="messagesBtn" data-count="3">
                        <i class="fas fa-comments"></i>
                    </button>
                    <div class="messages-dropdown glass-effect" id="messagesDropdown">
                        <div class="messages-header">
                            <h4>Mensagens</h4>
                        </div>
                        <div class="messages-list" id="messagesList">
                            <!-- Mensagens carregadas via AJAX -->
                        </div>
                        <a href="mensagens.php" class="view-all-messages">Ver todas</a>
                    </div>
                </div>

                <!-- Cart -->
                <div class="cart-wrapper">
                    <button class="action-btn cart-btn" id="cartBtn" data-count="0">
                        <i class="fas fa-shopping-cart"></i>
                    </button>
                    <div class="cart-dropdown glass-effect" id="cartDropdown">
                        <div class="cart-header">
                            <h4>Carrinho</h4>
                        </div>
                        <div class="cart-items-preview" id="cartItemsPreview">
                            <!-- Itens do carrinho carregados via AJAX -->
                        </div>
                        <div class="cart-footer">
                            <div class="cart-total-preview">
                                <span>Total:</span>
                                <span class="total-amount">MT 0.00</span>
                            </div>
                            <div class="cart-actions">
                                <a href="carrinho.php" class="btn-outline">Ver Carrinho</a>
                                <a href="checkout.php" class="btn-primary">Finalizar</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Menu -->
                <div class="user-menu-wrapper">
                    <button class="user-menu-btn glass-effect" id="userMenuBtn">
                        <div class="user-avatar-small">
                            <?php if ($isLoggedIn): ?>
                                <img src="<?php echo $_SESSION['user_image'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=4CAF50&color=fff'; ?>" 
                                     alt="User">
                                <?php if ($userType == 'vendedor'): ?>
                                    <span class="verified-badge">
                                        <i class="fas fa-check-circle"></i>
                                    </span>
                                <?php endif; ?>
                            <?php else: ?>
                                <i class="fas fa-user-circle"></i>
                            <?php endif; ?>
                        </div>
                        <span class="user-name-truncated"><?php echo $isLoggedIn ? explode(' ', $userName)[0] : 'Conta'; ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="user-dropdown glass-effect" id="userDropdown">
                        <div class="user-info" id="userInfo">
                            <?php if ($isLoggedIn): ?>
                                <div class="logged-state">
                                    <div class="user-avatar">
                                        <img src="<?php echo $_SESSION['user_image'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=4CAF50&color=fff'; ?>" 
                                             alt="User">
                                        <?php if ($userType == 'vendedor'): ?>
                                            <span class="verified-badge large">
                                                <i class="fas fa-check-circle"></i>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-details">
                                        <h4 id="userName"><?php echo htmlspecialchars($userName); ?></h4>
                                        <p id="userEmail"><?php echo htmlspecialchars($userEmail); ?></p>
                                        <div class="user-stats">
                                            <span class="stat-item">
                                                <i class="fas fa-shopping-bag"></i>
                                                <span id="orderCount">0</span> pedidos
                                            </span>
                                            <span class="stat-item">
                                                <i class="fas fa-star"></i>
                                                <span id="ratingAvg">5.0</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="guest-state">
                                    <div class="guest-icon">
                                        <i class="fas fa-user-circle"></i>
                                    </div>
                                    <div class="guest-text">
                                        <h4>Bem-vindo!</h4>
                                        <p>Faça login para melhor experiência</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="user-links">
                            <?php if ($isLoggedIn): ?>
                                <a href="dashboard.php" class="user-link">
                                    <i class="fas fa-tachometer-alt"></i>
                                    <span>Dashboard</span>
                                    <span class="link-badge" id="dashboardBadge">3</span>
                                </a>
                                <a href="pedidos.php" class="user-link">
                                    <i class="fas fa-shopping-bag"></i>
                                    <span>Meus Pedidos</span>
                                </a>
                                <a href="mensagens.php" class="user-link">
                                    <i class="fas fa-comments"></i>
                                    <span>Mensagens</span>
                                    <span class="link-badge">5</span>
                                </a>
                                <a href="favoritos.php" class="user-link">
                                    <i class="fas fa-heart"></i>
                                    <span>Favoritos</span>
                                </a>
                                <a href="configuracoes.php" class="user-link">
                                    <i class="fas fa-cog"></i>
                                    <span>Configurações</span>
                                </a>
                                <?php if ($userType == 'vendedor'): ?>
                                    <a href="vendor/dashboard.php" class="user-link">
                                        <i class="fas fa-store"></i>
                                        <span>Minha Loja</span>
                                        <span class="link-badge new">NOVO</span>
                                    </a>
                                <?php endif; ?>
                                <div class="divider"></div>
                                <a href="logout.php" class="user-link logout">
                                    <i class="fas fa-sign-out-alt"></i>
                                    <span>Sair</span>
                                </a>
                            <?php else: ?>
                                <a href="#" class="user-link" id="loginTriggerMenu">
                                    <i class="fas fa-sign-in-alt"></i>
                                    <span>Entrar</span>
                                </a>
                                <a href="#" class="user-link" id="registerTriggerMenu">
                                    <i class="fas fa-user-plus"></i>
                                    <span>Registrar</span>
                                </a>
                                <div class="divider"></div>
                                <a href="registro.php?tipo=vendedor" class="user-link highlight">
                                    <i class="fas fa-store"></i>
                                    <span>Torne-se Vendedor</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Sell Button -->
                <?php if ($isLoggedIn && $userType == 'vendedor'): ?>
                    <a href="vendor/adicionar-produto.php" class="btn-sell gradient-bg pulse-animation">
                        <i class="fas fa-plus-circle"></i>
                        <span>Vender</span>
                    </a>
                <?php else: ?>
                    <a href="registro.php?tipo=vendedor" class="btn-sell gradient-bg">
                        <i class="fas fa-store"></i>
                        <span>Vender</span>
                    </a>
                <?php endif; ?>

                <!-- Mobile Menu Toggle -->
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="main-nav glass-effect">
        <div class="container">
            <ul class="nav-menu">
                <li><a href="index.php" class="nav-link active"><i class="fas fa-home"></i> Início</a></li>
                <li class="dropdown">
                    <a href="#" class="nav-link"><i class="fas fa-th-large"></i> Categorias <i class="fas fa-chevron-down"></i></a>
                    <div class="dropdown-content mega-menu glass-effect">
                        <?php
                        if ($conn) {
                            $query = "SELECT c1.id, c1.nome, c1.icone, 
                                     (SELECT COUNT(*) FROM produtos WHERE categoria_id = c1.id AND ativo = TRUE) as total_produtos
                                     FROM categorias c1 
                                     WHERE c1.ativo = TRUE AND c1.categoria_pai IS NULL 
                                     ORDER BY c1.ordem_exibicao";
                            $stmt = $conn->prepare($query);
                            $stmt->execute();
                            
                            $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            $chunked = array_chunk($categorias, ceil(count($categorias) / 4));
                            
                            foreach ($chunked as $column) {
                                echo '<div class="mega-menu-column">';
                                foreach ($column as $cat) {
                                    $icon = $cat['icone'] ? "<i class='{$cat['icone']}'></i>" : '<i class="fas fa-folder"></i>';
                                    echo "<a href='categoria.php?id={$cat['id']}' class='mega-menu-link'>";
                                    echo "<div class='mega-menu-icon'>{$icon}</div>";
                                    echo "<div class='mega-menu-text'>";
                                    echo "<span class='mega-menu-title'>{$cat['nome']}</span>";
                                    echo "<span class='mega-menu-count'>{$cat['total_produtos']} produtos</span>";
                                    echo "</div>";
                                    echo "</a>";
                                }
                                echo '</div>';
                            }
                        }
                        ?>
                        <div class="mega-menu-footer">
                            <a href="categorias.php" class="view-all-categories">
                                <i class="fas fa-arrow-right"></i>
                                Ver todas categorias
                            </a>
                        </div>
                    </div>
                </li>
                <li><a href="servicos.php" class="nav-link"><i class="fas fa-tools"></i> Serviços</a></li>
                <li><a href="lojas.php" class="nav-link"><i class="fas fa-store"></i> Lojas</a></li>
                <li><a href="ofertas.php" class="nav-link hot"><i class="fas fa-bolt"></i> Ofertas <span class="badge-hot">HOT</span></a></li>
                <li><a href="novidades.php" class="nav-link"><i class="fas fa-star"></i> Novidades</a></li>
                <li><a href="mais-vendidos.php" class="nav-link"><i class="fas fa-crown"></i> Top Vendidos</a></li>
                <li><a href="atacado.php" class="nav-link"><i class="fas fa-boxes"></i> Atacado</a></li>
                <li><a href="blog.php" class="nav-link"><i class="fas fa-blog"></i> Blog</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Hero Slider -->
        <section class="hero-slider" data-aos="fade-up">
            <div class="swiper heroSwiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide hero-slide">
                        <div class="slide-background"></div>
                        <div class="container">
                            <div class="slide-content">
                                <span class="slide-badge">Grande Venda</span>
                                <h2 class="slide-title">Verão 2024</h2>
                                <p class="slide-description">Até 70% de desconto em moda e eletrônicos. Ofertas exclusivas por tempo limitado!</p>
                                <div class="slide-actions">
                                    <a href="ofertas.php" class="btn-primary btn-large btn-animated">
                                        <span>Comprar Agora</span>
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                    <a href="#" class="btn-outline">Saiba Mais</a>
                                </div>
                                <div class="slide-stats">
                                    <div class="stat-item">
                                        <i class="fas fa-users"></i>
                                        <span>500+ compradores</span>
                                    </div>
                                    <div class="stat-item">
                                        <i class="fas fa-clock"></i>
                                        <span class="countdown-inline" data-time="2024-12-31">Termina em 2 dias</span>
                                    </div>
                                </div>
                            </div>
                            <div class="slide-image">
                                <div class="image-wrapper floating-animation">
                                    <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8" alt="Sale" loading="lazy">
                                    <div class="image-badge discount">-70%</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="swiper-slide hero-slide">
                        <div class="slide-background"></div>
                        <div class="container">
                            <div class="slide-content">
                                <span class="slide-badge">Atacado</span>
                                <h2 class="slide-title">Venda Atacado</h2>
                                <p class="slide-description">Preços de fábrica para revendedores. Grandes quantidades, melhores preços!</p>
                                <div class="slide-actions">
                                    <a href="atacado.php" class="btn-primary btn-large btn-animated">
                                        <span>Ver Ofertas</span>
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                                <ul class="slide-features">
                                    <li><i class="fas fa-check"></i> Preços competitivos</li>
                                    <li><i class="fas fa-check"></i> Entrega nacional</li>
                                    <li><i class="fas fa-check"></i> Suporte personalizado</li>
                                </ul>
                            </div>
                            <div class="slide-image">
                                <div class="image-wrapper floating-animation">
                                    <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d" alt="Wholesale" loading="lazy">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="swiper-slide hero-slide">
                        <div class="slide-background"></div>
                        <div class="container">
                            <div class="slide-content">
                                <span class="slide-badge">Premium</span>
                                <h2 class="slide-title">Lojas Verificadas</h2>
                                <p class="slide-description">Compre com segurança de vendedores confiáveis e avaliações verificadas.</p>
                                <div class="slide-actions">
                                    <a href="lojas.php" class="btn-primary btn-large btn-animated">
                                        <span>Explorar Lojas</span>
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                                <div class="verified-stats">
                                    <div class="verified-item">
                                        <i class="fas fa-shield-alt"></i>
                                        <div>
                                            <span class="number">100%</span>
                                            <span class="label">Seguro</span>
                                        </div>
                                    </div>
                                    <div class="verified-item">
                                        <i class="fas fa-star"></i>
                                        <div>
                                            <span class="number">4.8</span>
                                            <span class="label">Avaliação</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="slide-image">
                                <div class="image-wrapper floating-animation">
                                    <img src="https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da" alt="Stores" loading="lazy">
                                    <div class="image-badge verified">
                                        <i class="fas fa-check"></i>
                                        Verificado
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="swiper-pagination"></div>
                <div class="swiper-button-next"></div>
                <div class="swiper-button-prev"></div>
            </div>
        </section>

        <!-- Live Stats -->
        <section class="live-stats" data-aos="fade-up">
            <div class="container">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-count="10000">0</h3>
                            <p class="stat-label">Pedidos Hoje</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-count="2500">0</h3>
                            <p class="stat-label">Lojas Ativas</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-count="50000">0</h3>
                            <p class="stat-label">Clientes Satisfeitos</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-count="98.5">0</h3>
                            <p class="stat-label">% Entregas no Prazo</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features -->
        <section class="features-section" data-aos="fade-up">
            <div class="container">
                <div class="section-header center">
                    <h2 class="section-title">Por que escolher Xhalunga?</h2>
                    <p class="section-subtitle">Oferecemos a melhor experiência de compra online em Moçambique</p>
                </div>
                <div class="features-grid">
                    <div class="feature-card glass-effect hover-lift">
                        <div class="feature-icon gradient-bg">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3>Compra 100% Segura</h3>
                        <p>Proteção do comprador e pagamento seguro com criptografia avançada</p>
                        <a href="#" class="feature-link">Saiba mais <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="feature-card glass-effect hover-lift">
                        <div class="feature-icon gradient-bg">
                            <i class="fas fa-truck-fast"></i>
                        </div>
                        <h3>Entrega Rápida</h3>
                        <p>Entregamos em todo Moçambique em até 48h para as principais cidades</p>
                        <a href="#" class="feature-link">Rastrear entrega <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="feature-card glass-effect hover-lift">
                        <div class="feature-icon gradient-bg">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <h3>Devolução Fácil</h3>
                        <p>30 dias para devolução garantida. Processo simples e rápido</p>
                        <a href="#" class="feature-link">Política de devolução <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="feature-card glass-effect hover-lift">
                        <div class="feature-icon gradient-bg">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h3>Suporte 24/7</h3>
                        <p>Atendimento em Português via chat, email e telefone</p>
                        <a href="#" class="feature-link">Falar com suporte <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Categories -->
        <section class="categories-section" data-aos="fade-up">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Categorias Populares</h2>
                    <a href="categorias.php" class="view-all">
                        Ver todas
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="categories-grid" id="categoriesContainer">
                    <!-- Categorias carregadas via JavaScript -->
                </div>
            </div>
        </section>

        <!-- Flash Deals -->
        <section class="flash-deals" data-aos="fade-up">
            <div class="container">
                <div class="section-header">
                    <div class="deal-header">
                        <h2 class="section-title"><i class="fas fa-bolt"></i> Ofertas Relâmpago</h2>
                        <div class="countdown-deal" id="flashCountdown">
                            <div class="countdown-item">
                                <span class="countdown-value hours">12</span>
                                <span class="countdown-label">Horas</span>
                            </div>
                            <span class="countdown-separator">:</span>
                            <div class="countdown-item">
                                <span class="countdown-value minutes">45</span>
                                <span class="countdown-label">Minutos</span>
                            </div>
                            <span class="countdown-separator">:</span>
                            <div class="countdown-item">
                                <span class="countdown-value seconds">30</span>
                                <span class="countdown-label">Segundos</span>
                            </div>
                        </div>
                    </div>
                    <a href="ofertas.php" class="view-all">
                        Ver todas
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="deals-grid" id="flashDealsContainer">
                    <!-- Ofertas carregadas via PHP -->
                    <?php include 'includes/get_flash_deals.php'; ?>
                </div>
                <div class="deals-progress">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 75%"></div>
                    </div>
                    <p>As ofertas estão esgotando rapidamente! <strong>75% já vendidos</strong></p>
                </div>
            </div>
        </section>

        <!-- Featured Products -->
        <section class="featured-products" data-aos="fade-up">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Produtos em Destaque</h2>
                    <div class="product-tabs" id="productTabs">
                        <button class="tab-btn active" data-category="all">
                            <i class="fas fa-star"></i>
                            Todos
                        </button>
                        <button class="tab-btn" data-category="eletronicos">
                            <i class="fas fa-laptop"></i>
                            Eletrônicos
                        </button>
                        <button class="tab-btn" data-category="moda">
                            <i class="fas fa-tshirt"></i>
                            Moda
                        </button>
                        <button class="tab-btn" data-category="casa">
                            <i class="fas fa-home"></i>
                            Casa
                        </button>
                        <button class="tab-btn" data-category="beleza">
                            <i class="fas fa-spa"></i>
                            Beleza
                        </button>
                    </div>
                </div>
                <div class="products-grid" id="featuredProducts">
                    <!-- Produtos carregados via PHP -->
                    <?php include 'includes/get_featured_products.php'; ?>
                </div>
                <div class="section-footer">
                    <button class="btn-load-more" id="loadMoreProducts">
                        <i class="fas fa-sync-alt"></i>
                        Carregar mais produtos
                    </button>
                </div>
            </div>
        </section>

        <!-- Services Showcase -->
        <section class="services-showcase" data-aos="fade-up">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Serviços Profissionais</h2>
                    <a href="servicos.php" class="view-all">
                        Ver todos serviços
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="services-grid" id="servicesContainer">
                    <!-- Serviços carregados via PHP -->
                    <?php include 'includes/get_services.php'; ?>
                </div>
            </div>
        </section>

        <!-- Top Stores -->
        <section class="top-stores" data-aos="fade-up">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Lojas em Destaque</h2>
                    <a href="lojas.php" class="view-all">
                        Ver todas as lojas
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="stores-grid" id="topStoresContainer">
                    <!-- Lojas carregadas via PHP -->
                    <?php include 'includes/get_top_stores.php'; ?>
                </div>
            </div>
        </section>

        <!-- How It Works -->
        <section class="how-it-works" data-aos="fade-up">
            <div class="container">
                <div class="section-header center">
                    <h2 class="section-title">Como Funciona</h2>
                    <p class="section-subtitle">Compre e venda em 4 passos simples</p>
                </div>
                <div class="steps-grid">
                    <div class="step-card">
                        <div class="step-number gradient-bg">1</div>
                        <div class="step-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h3>Encontre Produtos</h3>
                        <p>Busque entre milhares de produtos de lojas verificadas com nosso sistema de busca inteligente</p>
                    </div>
                    <div class="step-card">
                        <div class="step-number gradient-bg">2</div>
                        <div class="step-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h3>Adicione ao Carrinho</h3>
                        <p>Escolha a quantidade e adicione ao carrinho. Compare preços e avaliações</p>
                    </div>
                    <div class="step-card">
                        <div class="step-number gradient-bg">3</div>
                        <div class="step-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <h3>Pague com Segurança</h3>
                        <p>Use múltiplos métodos de pagamento disponíveis com proteção garantida</p>
                    </div>
                    <div class="step-card">
                        <div class="step-number gradient-bg">4</div>
                        <div class="step-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                        <h3>Receba em Casa</h3>
                        <p>Acompanhe a entrega em tempo real e receba seus produtos com garantia</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Become Seller -->
        <section class="become-seller" data-aos="fade-up">
            <div class="container">
                <div class="seller-content glass-effect">
                    <div class="seller-text">
                        <span class="seller-badge">OPORTUNIDADE</span>
                        <h2>Comece a Vender Hoje</h2>
                        <p class="seller-description">Junte-se a milhares de vendedores em nossa plataforma. Crie sua loja online em minutos e alcance clientes em todo Moçambique.</p>
                        <ul class="seller-benefits">
                            <li><i class="fas fa-check-circle"></i> <strong>Sem custo de inscrição</strong> - Comece gratuitamente</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Ferramentas completas</strong> - Dashboard intuitivo</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Suporte dedicado</strong> - Equipe especializada</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Pagamentos seguros</strong> - Receba com segurança</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Marketing integrado</strong> - Alcance mais clientes</li>
                        </ul>
                        <div class="seller-actions">
                            <a href="registro.php?tipo=vendedor" class="btn-seller gradient-bg">
                                <i class="fas fa-store"></i>
                                Abrir Minha Loja
                            </a>
                            <a href="#" class="btn-outline" id="learnMoreSelling">
                                <i class="fas fa-play-circle"></i>
                                Ver vídeo tutorial
                            </a>
                        </div>
                    </div>
                    <div class="seller-image">
                        <div class="image-container">
                            <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d" alt="Seller" loading="lazy">
                            <div class="image-overlay">
                                <div class="seller-stats">
                                    <div class="stat">
                                        <h4>2.5K+</h4>
                                        <p>Vendedores Ativos</p>
                                    </div>
                                    <div class="stat">
                                        <h4>4.8★</h4>
                                        <p>Avaliação Média</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials -->
        <section class="testimonials" data-aos="fade-up">
            <div class="container">
                <div class="section-header center">
                    <h2 class="section-title">O que dizem nossos clientes</h2>
                    <p class="section-subtitle">Avaliações verificadas de compradores e vendedores</p>
                </div>
                <div class="testimonials-grid" id="testimonialsContainer">
                    <!-- Depoimentos carregados via JavaScript -->
                </div>
            </div>
        </section>

        <!-- App Download -->
        <section class="app-download" data-aos="fade-up">
            <div class="container">
                <div class="app-content glass-effect">
                    <div class="app-text">
                        <h2>Baixe nosso App</h2>
                        <p>Compre e venda em qualquer lugar com nosso aplicativo móvel. Receba notificações de ofertas, acompanhe pedidos e muito mais.</p>
                        <div class="app-features">
                            <div class="feature">
                                <i class="fas fa-bolt"></i>
                                <span>Ofertas exclusivas</span>
                            </div>
                            <div class="feature">
                                <i class="fas fa-bell"></i>
                                <span>Notificações push</span>
                            </div>
                            <div class="feature">
                                <i class="fas fa-sync-alt"></i>
                                <span>Sincronização em tempo real</span>
                            </div>
                        </div>
                        <div class="app-buttons">
                            <a href="#" class="app-btn google-play">
                                <i class="fab fa-google-play"></i>
                                <div>
                                    <span>Disponível no</span>
                                    <strong>Google Play</strong>
                                </div>
                            </a>
                            <a href="#" class="app-btn app-store">
                                <i class="fab fa-app-store"></i>
                                <div>
                                    <span>Baixe na</span>
                                    <strong>App Store</strong>
                                </div>
                            </a>
                        </div>
                    </div>
                    <div class="app-image">
                        <div class="phone-mockup floating-animation">
                            <div class="phone-screen">
                                <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d" alt="App Screenshot">
                            </div>
                        </div>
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
                        Plataforma líder de comércio eletrônico em Moçambique, conectando compradores e vendedores em todo o país com segurança e confiança.
                    </p>
                    <div class="developer-info">
                        <h4>Desenvolvido por:</h4>
                        <div class="developer-card">
                            <div class="developer-avatar">
                                <i class="fas fa-code"></i>
                            </div>
                            <div class="developer-details">
                                <strong>Gimo Dombo</strong>
                                <p>Full Stack Developer</p>
                                <div class="developer-contacts">
                                    <a href="mailto:dombo1gimo@gmail.com" class="contact-link">
                                        <i class="fas fa-envelope"></i> dombo1gimo@gmail.com
                                    </a>
                                    <a href="https://wa.me/258848860487" class="contact-link">
                                        <i class="fab fa-whatsapp"></i> +258 84 886 0487
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-github"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="footer-col">
                    <h4>Links Rápidos</h4>
                    <ul class="footer-links">
                        <li><a href="sobre.php"><i class="fas fa-chevron-right"></i> Sobre Nós</a></li>
                        <li><a href="contato.php"><i class="fas fa-chevron-right"></i> Contato</a></li>
                        <li><a href="faq.php"><i class="fas fa-chevron-right"></i> FAQ</a></li>
                        <li><a href="blog.php"><i class="fas fa-chevron-right"></i> Blog</a></li>
                        <li><a href="carreiras.php"><i class="fas fa-chevron-right"></i> Carreiras</a></li>
                        <li><a href="parceiros.php"><i class="fas fa-chevron-right"></i> Seja Parceiro</a></li>
                    </ul>
                </div>

                <!-- Customer Service -->
                <div class="footer-col">
                    <h4>Serviço ao Cliente</h4>
                    <ul class="footer-links">
                        <li><a href="ajuda.php"><i class="fas fa-chevron-right"></i> Central de Ajuda</a></li>
                        <li><a href="envio.php"><i class="fas fa-chevron-right"></i> Política de Envio</a></li>
                        <li><a href="devolucoes.php"><i class="fas fa-chevron-right"></i> Devoluções</a></li>
                        <li><a href="privacidade.php"><i class="fas fa-chevron-right"></i> Privacidade</a></li>
                        <li><a href="termos.php"><i class="fas fa-chevron-right"></i> Termos de Uso</a></li>
                        <li><a href="seguranca.php"><i class="fas fa-chevron-right"></i> Segurança</a></li>
                    </ul>
                </div>

                <!-- Payment & Newsletter -->
                <div class="footer-col">
                    <h4>Pagamentos Aceitos</h4>
                    <div class="payment-methods">
                        <div class="payment-icon" data-tooltip="M-Pesa">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <div class="payment-icon" data-tooltip="e-Mola">
                            <i class="fas fa-university"></i>
                        </div>
                        <div class="payment-icon" data-tooltip="Visa">
                            <i class="fab fa-cc-visa"></i>
                        </div>
                        <div class="payment-icon" data-tooltip="Mastercard">
                            <i class="fab fa-cc-mastercard"></i>
                        </div>
                        <div class="payment-icon" data-tooltip="PayPal">
                            <i class="fab fa-cc-paypal"></i>
                        </div>
                        <div class="payment-icon" data-tooltip="Dinheiro">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>

                    <div class="newsletter">
                        <h4>Newsletter</h4>
                        <p>Receba ofertas exclusivas e atualizações</p>
                        <form id="newsletterForm" class="newsletter-form">
                            <div class="input-group">
                                <input type="email" placeholder="Seu email" required>
                                <button type="submit" class="newsletter-btn">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="newsletterConsent" required>
                                <label for="newsletterConsent">Concordo em receber comunicações</label>
                            </div>
                        </form>
                    </div>

                    <div class="app-download-footer">
                        <h4>Baixe nosso App</h4>
                        <div class="app-links">
                            <a href="#" class="app-link">
                                <i class="fab fa-google-play"></i>
                                Google Play
                            </a>
                            <a href="#" class="app-link">
                                <i class="fab fa-app-store"></i>
                                App Store
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <div class="footer-bottom-content">
                    <div class="copyright">
                        <p>&copy; <?php echo date('Y'); ?> Xhalunga Inc. Todos os direitos reservados.</p>
                        <p>Desenvolvido por <strong>Gimo Dombo</strong> | dombo1gimo@gmail.com | +258 84 886 0487</p>
                    </div>
                    <div class="footer-badges">
                        <span class="badge secure">
                            <i class="fas fa-lock"></i>
                            Site Seguro SSL
                        </span>
                        <span class="badge gdpr">
                            <i class="fas fa-shield-alt"></i>
                            GDPR Compliant
                        </span>
                        <span class="badge trust">
                            <i class="fas fa-award"></i>
                            Trusted Marketplace
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Modals -->
    <!-- Auth Modal -->
    <div class="modal" id="authModal">
        <div class="modal-content auth-modal glass-effect">
            <button class="close-modal">&times;</button>
            <div class="auth-tabs">
                <button class="auth-tab active" data-tab="login">
                    <i class="fas fa-sign-in-alt"></i>
                    Entrar
                </button>
                <button class="auth-tab" data-tab="register">
                    <i class="fas fa-user-plus"></i>
                    Registrar
                </button>
            </div>
            
            <div class="auth-content">
                <!-- Login Form -->
                <form id="loginForm" class="auth-form active" method="POST" action="includes/login_handler.php">
                    <div class="form-header">
                        <h3>Bem-vindo de volta</h3>
                        <p>Entre para continuar sua jornada</p>
                    </div>
                    <div class="social-login">
                        <button type="button" class="btn-social google">
                            <i class="fab fa-google"></i>
                            Continuar com Google
                        </button>
                        <button type="button" class="btn-social facebook">
                            <i class="fab fa-facebook-f"></i>
                            Continuar com Facebook
                        </button>
                    </div>
                    <div class="divider">
                        <span>ou</span>
                    </div>
                    <div class="form-group">
                        <label for="loginEmail">Email</label>
                        <input type="email" id="loginEmail" name="email" placeholder="seu@email.com" required>
                    </div>
                    <div class="form-group">
                        <label for="loginPassword">Senha</label>
                        <div class="password-input">
                            <input type="password" id="loginPassword" name="senha" placeholder="Sua senha" required>
                            <button type="button" class="toggle-password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-options">
                        <label class="checkbox">
                            <input type="checkbox" name="remember">
                            <span>Lembrar-me</span>
                        </label>
                        <a href="esqueci-senha.php" class="forgot-password">Esqueci a senha</a>
                    </div>
                    <button type="submit" class="btn-primary btn-block btn-animated">
                        <span>Entrar</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                    <p class="auth-switch">
                        Não tem uma conta? <a href="#" class="switch-to-register">Registre-se</a>
                    </p>
                </form>

                <!-- Register Form -->
                <form id="registerForm" class="auth-form" method="POST" action="includes/register_handler.php">
                    <div class="form-header">
                        <h3>Crie sua conta</h3>
                        <p>Junte-se à nossa comunidade</p>
                    </div>
                    <div class="form-group">
                        <label for="registerName">Nome Completo</label>
                        <input type="text" id="registerName" name="nome_completo" placeholder="Seu nome completo" required>
                    </div>
                    <div class="form-group">
                        <label for="registerEmail">Email</label>
                        <input type="email" id="registerEmail" name="email" placeholder="seu@email.com" required>
                    </div>
                    <div class="form-group">
                        <label for="registerPhone">Telefone</label>
                        <input type="tel" id="registerPhone" name="telefone" placeholder="+258 84 000 0000">
                    </div>
                    <div class="form-group">
                        <label for="registerPassword">Senha</label>
                        <div class="password-input">
                            <input type="password" id="registerPassword" name="senha" placeholder="Crie uma senha forte" required>
                            <button type="button" class="toggle-password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="registerConfirm">Confirmar Senha</label>
                        <div class="password-input">
                            <input type="password" id="registerConfirm" name="confirmar_senha" placeholder="Confirme sua senha" required>
                            <button type="button" class="toggle-password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="checkbox">
                            <input type="checkbox" name="tipo_usuario" value="vendedor">
                            <span>Quero abrir uma loja e vender produtos</span>
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="termsAccept" required>
                        <label for="termsAccept">Concordo com os <a href="termos.php">Termos de Uso</a> e <a href="privacidade.php">Política de Privacidade</a></label>
                    </div>
                    <button type="submit" class="btn-primary btn-block btn-animated">
                        <span>Criar Conta</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                    <p class="auth-switch">
                        Já tem uma conta? <a href="#" class="switch-to-login">Entre aqui</a>
                    </p>
                </form>
            </div>
        </div>
    </div>

    <!-- AI Assistant Modal -->
    <div class="modal" id="aiAssistantModal">
        <div class="modal-content ai-assistant-modal glass-effect">
            <div class="ai-header">
                <div class="ai-title">
                    <div class="ai-avatar gradient-bg">
                        <i class="fas fa-robot"></i>
                    </div>
                    <div>
                        <h3>Assistente Xhalunga AI</h3>
                        <p>Como posso ajudá-lo hoje?</p>
                    </div>
                </div>
                <button class="close-modal">&times;</button>
            </div>
            <div class="ai-content">
                <div class="ai-conversation" id="aiConversation">
                    <div class="ai-message">
                        <div class="message-avatar">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="message-content">
                            <p>Olá! Sou seu assistente virtual. Posso ajudar você a encontrar produtos, comparar preços, explicar como funciona nosso sistema e muito mais. O que você gostaria de saber?</p>
                        </div>
                    </div>
                </div>
                <div class="ai-quick-questions">
                    <button class="quick-question" data-question="Como comprar?">Como comprar?</button>
                    <button class="quick-question" data-question="Como vender?">Como vender?</button>
                    <button class="quick-question" data-question="Ofertas hoje">Ofertas de hoje</button>
                    <button class="quick-question" data-question="Entrega">Entrega e envio</button>
                </div>
                <div class="ai-input">
                    <input type="text" id="aiInput" placeholder="Digite sua pergunta...">
                    <button id="sendAiMessage">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Search Modal -->
    <div class="modal" id="imageSearchModal">
        <div class="modal-content image-search-modal glass-effect">
            <button class="close-modal">&times;</button>
            <div class="search-header">
                <h3>Pesquisa por Imagem</h3>
                <p>Envie uma imagem para encontrar produtos similares</p>
            </div>
            <div class="search-dropzone" id="imageDropzone">
                <i class="fas fa-cloud-upload-alt"></i>
                <p>Arraste e solte uma imagem aqui</p>
                <span>ou</span>
                <button class="btn-browse" id="browseImages">Selecionar arquivo</button>
                <input type="file" id="imageUpload" accept="image/*" style="display: none;">
            </div>
            <div class="search-preview" id="imagePreview"></div>
            <button class="btn-primary btn-block" id="searchByImageBtn" disabled>
                <i class="fas fa-search"></i>
                Buscar produtos similares
            </button>
        </div>
    </div>

    <!-- Quick Cart Sidebar -->
    <div class="quick-cart-sidebar" id="quickCartSidebar">
        <div class="cart-sidebar-header">
            <h3>Carrinho de Compras</h3>
            <button class="close-sidebar-cart">&times;</button>
        </div>
        <div class="cart-sidebar-content">
            <div class="cart-items-list" id="cartItemsList">
                <!-- Itens do carrinho carregados via JavaScript -->
            </div>
            <div class="cart-sidebar-footer">
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span class="subtotal-amount">MT 0.00</span>
                    </div>
                    <div class="summary-row">
                        <span>Entrega</span>
                        <span class="delivery-amount">Calcular</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span class="total-amount">MT 0.00</span>
                    </div>
                </div>
                <div class="cart-actions">
                    <a href="carrinho.php" class="btn-outline btn-block">Ver Carrinho Detalhado</a>
                    <a href="checkout.php" class="btn-primary btn-block btn-animated">
                        <span>Finalizar Compra</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="cart-security">
                    <i class="fas fa-shield-alt"></i>
                    <span>Compra 100% segura. Seus dados estão protegidos.</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Back to Top -->
    <button class="back-to-top gradient-bg" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Loading Screen -->
    <div class="loading-screen" id="loadingScreen">
        <div class="loader">
            <div class="loader-spinner"></div>
            <div class="loader-logo">
                <i class="fas fa-store-alt"></i>
            </div>
            <p>Carregando Xhalunga Inc...</p>
        </div>
    </div>

    <!-- Toast Notifications -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script src="js/currency.js?v=2.0"></script>
    <script src="js/main.js?v=2.0"></script>
    <script src="js/auth.js?v=2.0"></script>
    <script src="js/cart.js?v=2.0"></script>
    <script src="js/products.js?v=2.0"></script>
    <script src="js/animations.js?v=2.0"></script>
    <script src="js/search.js?v=2.0"></script>
    <script src="js/notifications.js?v=2.0"></script>
    <script src="js/ai-assistant.js?v=2.0"></script>
    
    <script>
        // Inicializar a aplicação
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar AOS
            AOS.init({
                duration: 1000,
                once: true,
                offset: 100
            });

            // Inicializar Swiper
            const swiper = new Swiper('.heroSwiper', {
                loop: true,
                effect: 'fade',
                speed: 1000,
                autoplay: {
                    delay: 5000,
                    disableOnInteraction: false,
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
            });

            // Inicializar contadores animados
            initAnimatedCounters();
            
            // Carregar dados iniciais
            loadInitialData();
            
            // Configurar listeners
            setupEventListeners();
            
            // Verificar notificações
            checkNotifications();
            
            // Esconder loading screen
            setTimeout(() => {
                document.getElementById('loadingScreen').style.opacity = '0';
                setTimeout(() => {
                    document.getElementById('loadingScreen').style.display = 'none';
                }, 500);
            }, 1000);
        });

        function initAnimatedCounters() {
            const counters = document.querySelectorAll('.stat-number');
            counters.forEach(counter => {
                const target = +counter.getAttribute('data-count');
                const increment = target / 100;
                let current = 0;
                
                const updateCounter = () => {
                    if (current < target) {
                        current += increment;
                        counter.textContent = Math.ceil(current).toLocaleString();
                        setTimeout(updateCounter, 20);
                    } else {
                        counter.textContent = target.toLocaleString();
                    }
                };
                
                const observer = new IntersectionObserver((entries) => {
                    if (entries[0].isIntersecting) {
                        updateCounter();
                        observer.unobserve(counter);
                    }
                });
                
                observer.observe(counter);
            });
        }

        function loadInitialData() {
            // Carregar categorias
            loadCategories();
            
            // Carregar carrinho
            loadCart();
            
            // Carregar notificações
            loadNotifications();
            
            // Carregar depoimentos
            loadTestimonials();
        }

        async function loadCategories() {
            try {
                const response = await fetch('includes/get_categories.php');
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('categoriesContainer').innerHTML = data.html;
                    // Inicializar animações das categorias
                    initCategoryAnimations();
                }
            } catch (error) {
                console.error('Erro ao carregar categorias:', error);
                showToast('Erro ao carregar categorias', 'error');
            }
        }

        async function loadCart() {
            try {
                const response = await fetch('includes/get_cart.php');
                const data = await response.json();
                
                if (data.success) {
                    updateCartUI(data);
                }
            } catch (error) {
                console.error('Erro ao carregar carrinho:', error);
            }
        }

        async function loadNotifications() {
            try {
                const response = await fetch('includes/get_notifications.php');
                const data = await response.json();
                
                if (data.success) {
                    updateNotificationsUI(data);
                }
            } catch (error) {
                console.error('Erro ao carregar notificações:', error);
            }
        }

        async function loadTestimonials() {
            try {
                const response = await fetch('includes/get_testimonials.php');
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('testimonialsContainer').innerHTML = data.html;
                }
            } catch (error) {
                console.error('Erro ao carregar depoimentos:', error);
            }
        }

        function setupEventListeners() {
            // Theme toggle
            document.getElementById('themeToggle').addEventListener('click', toggleTheme);
            
            // Voice search
            document.getElementById('voiceSearchBtn').addEventListener('click', startVoiceSearch);
            
            // AI Assistant
            document.getElementById('aiAssistantBtn').addEventListener('click', openAIAssistant);
            document.getElementById('aiAssistantTrigger').addEventListener('click', openAIAssistant);
            
            // Image search
            document.getElementById('searchByImage').addEventListener('click', openImageSearch);
            
            // Mobile menu
            document.getElementById('mobileMenuToggle').addEventListener('click', toggleMobileMenu);
            document.getElementById('closeSidebar').addEventListener('click', toggleMobileMenu);
            document.getElementById('mobileMenuOverlay').addEventListener('click', toggleMobileMenu);
            
            // Back to top
            document.getElementById('backToTop').addEventListener('click', scrollToTop);
            
            // Newsletter form
            document.getElementById('newsletterForm').addEventListener('submit', handleNewsletterSubmit);
            
            // Refresh currency rates
            document.getElementById('refreshRates').addEventListener('click', refreshCurrencyRates);
            
            // Load more products
            document.getElementById('loadMoreProducts').addEventListener('click', loadMoreProducts);
            
            // Product tabs
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.addEventListener('click', () => switchProductTab(btn.dataset.category));
            });
            
            // Auth modals
            setupAuthModalListeners();
            
            // Quick cart
            document.getElementById('cartBtn').addEventListener('click', toggleCartDropdown);
            
            // Notifications
            document.getElementById('notificationsBtn').addEventListener('click', toggleNotificationsDropdown);
            document.getElementById('markAllRead').addEventListener('click', markAllNotificationsRead);
        }

        function toggleTheme() {
            const body = document.body;
            const theme = body.getAttribute('data-theme');
            const newTheme = theme === 'light' ? 'dark' : 'light';
            
            body.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            // Animação do toggle
            const icon = document.querySelector('.theme-toggle i');
            icon.classList.toggle('fa-sun');
            icon.classList.toggle('fa-moon');
            
            showToast(`Modo ${newTheme === 'dark' ? 'escuro' : 'claro'} ativado`, 'success');
        }

        async function startVoiceSearch() {
            if ('webkitSpeechRecognition' in window) {
                const recognition = new webkitSpeechRecognition();
                recognition.lang = 'pt-PT';
                recognition.continuous = false;
                recognition.interimResults = false;
                
                recognition.onresult = (event) => {
                    const transcript = event.results[0][0].transcript;
                    document.getElementById('globalSearch').value = transcript;
                    showToast(`Pesquisando por: "${transcript}"`, 'info');
                    // Submeter formulário após 1 segundo
                    setTimeout(() => {
                        document.getElementById('searchForm').submit();
                    }, 1000);
                };
                
                recognition.start();
                showToast('Ouvindo... fale agora', 'info');
            } else {
                showToast('Navegador não suporta pesquisa por voz', 'error');
            }
        }

        function openAIAssistant() {
            document.getElementById('aiAssistantModal').style.display = 'block';
        }

        function openImageSearch() {
            document.getElementById('imageSearchModal').style.display = 'block';
        }

        function toggleMobileMenu() {
            const sidebar = document.getElementById('mobileSidebar');
            const overlay = document.getElementById('mobileMenuOverlay');
            
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            document.body.classList.toggle('menu-open');
        }

        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        async function handleNewsletterSubmit(e) {
            e.preventDefault();
            const email = e.target.querySelector('input[type="email"]').value;
            
            try {
                const response = await fetch('includes/newsletter_subscribe.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email: email })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast('Inscrito na newsletter com sucesso!', 'success');
                    e.target.reset();
                } else {
                    showToast(data.message || 'Erro ao inscrever', 'error');
                }
            } catch (error) {
                showToast('Erro de conexão', 'error');
            }
        }

        async function refreshCurrencyRates() {
            const btn = document.getElementById('refreshRates');
            btn.classList.add('rotating');
            
            try {
                const response = await fetch('includes/update_currency_rates.php');
                const data = await response.json();
                
                if (data.success) {
                    showToast('Taxas de câmbio atualizadas', 'success');
                    // Atualizar UI das taxas
                    if (typeof CurrencyConverter !== 'undefined') {
                        CurrencyConverter.updateRates(data.rates);
                    }
                } else {
                    showToast('Erro ao atualizar taxas', 'error');
                }
            } catch (error) {
                showToast('Erro de conexão', 'error');
            } finally {
                setTimeout(() => {
                    btn.classList.remove('rotating');
                }, 1000);
            }
        }

        async function loadMoreProducts() {
            const btn = document.getElementById('loadMoreProducts');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Carregando...';
            btn.disabled = true;
            
            try {
                const currentCategory = document.querySelector('.tab-btn.active').dataset.category;
                const offset = document.querySelectorAll('.product-card').length;
                
                const response = await fetch(`includes/load_more_products.php?category=${currentCategory}&offset=${offset}`);
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('featuredProducts').insertAdjacentHTML('beforeend', data.html);
                    
                    if (!data.hasMore) {
                        btn.style.display = 'none';
                    }
                    
                    // Inicializar animações dos novos produtos
                    AOS.refresh();
                } else {
                    showToast('Erro ao carregar mais produtos', 'error');
                }
            } catch (error) {
                showToast('Erro de conexão', 'error');
            } finally {
                btn.innerHTML = '<i class="fas fa-sync-alt"></i> Carregar mais produtos';
                btn.disabled = false;
            }
        }

        function switchProductTab(category) {
            // Atualizar botões ativos
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.category === category);
            });
            
            // Filtrar produtos
            document.querySelectorAll('.product-card').forEach(card => {
                if (category === 'all' || card.dataset.category === category) {
                    card.style.display = 'block';
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, 100);
                } else {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                    setTimeout(() => {
                        card.style.display = 'none';
                    }, 300);
                }
            });
            
            // Resetar botão de carregar mais
            const loadBtn = document.getElementById('loadMoreProducts');
            loadBtn.style.display = 'block';
        }

        function setupAuthModalListeners() {
            const authModal = document.getElementById('authModal');
            const loginTriggers = [
                document.getElementById('loginTrigger'),
                document.getElementById('loginTriggerMenu'),
                document.getElementById('loginTriggerMobile')
            ];
            const registerTriggers = [
                document.getElementById('registerTrigger'),
                document.getElementById('registerTriggerMenu'),
                document.getElementById('registerTriggerMobile')
            ];
            
            // Abrir modal de login
            loginTriggers.forEach(trigger => {
                if (trigger) {
                    trigger.addEventListener('click', (e) => {
                        e.preventDefault();
                        openAuthModal('login');
                    });
                }
            });
            
            // Abrir modal de registro
            registerTriggers.forEach(trigger => {
                if (trigger) {
                    trigger.addEventListener('click', (e) => {
                        e.preventDefault();
                        openAuthModal('register');
                    });
                }
            });
            
            // Fechar modal
            authModal.querySelector('.close-modal').addEventListener('click', () => {
                authModal.style.display = 'none';
            });
            
            // Alternar entre abas
            authModal.querySelectorAll('.auth-tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    const tabName = tab.dataset.tab;
                    switchAuthTab(tabName);
                });
            });
            
            // Links de alternância no formulário
            document.querySelector('.switch-to-register')?.addEventListener('click', (e) => {
                e.preventDefault();
                switchAuthTab('register');
            });
            
            document.querySelector('.switch-to-login')?.addEventListener('click', (e) => {
                e.preventDefault();
                switchAuthTab('login');
            });
            
            // Mostrar/ocultar senha
            authModal.querySelectorAll('.toggle-password').forEach(btn => {
                btn.addEventListener('click', function() {
                    const input = this.parentElement.querySelector('input');
                    const icon = this.querySelector('i');
                    
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            });
        }

        function openAuthModal(tab = 'login') {
            const authModal = document.getElementById('authModal');
            authModal.style.display = 'block';
            switchAuthTab(tab);
        }

        function switchAuthTab(tab) {
            // Atualizar abas
            document.querySelectorAll('.auth-tab').forEach(t => {
                t.classList.toggle('active', t.dataset.tab === tab);
            });
            
            // Atualizar formulários
            document.querySelectorAll('.auth-form').forEach(form => {
                form.classList.toggle('active', form.id === `${tab}Form`);
            });
        }

        function toggleCartDropdown() {
            const dropdown = document.getElementById('cartDropdown');
            dropdown.classList.toggle('show');
            
            // Fechar outros dropdowns
            closeAllDropdownsExcept('cartDropdown');
            
            // Carregar carrinho se estiver vazio
            if (dropdown.classList.contains('show')) {
                const items = dropdown.querySelector('.cart-items-preview');
                if (!items.innerHTML.trim()) {
                    loadCartPreview();
                }
            }
        }

        function toggleNotificationsDropdown() {
            const dropdown = document.getElementById('notificationsDropdown');
            dropdown.classList.toggle('show');
            
            // Fechar outros dropdowns
            closeAllDropdownsExcept('notificationsDropdown');
            
            // Marcar como lidas ao abrir
            if (dropdown.classList.contains('show')) {
                const countBadge = document.querySelector('.notifications-btn .badge-count');
                if (countBadge) {
                    countBadge.style.display = 'none';
                }
            }
        }

        function closeAllDropdownsExcept(exceptId) {
            const dropdowns = [
                'cartDropdown',
                'notificationsDropdown',
                'messagesDropdown',
                'userDropdown'
            ];
            
            dropdowns.forEach(id => {
                if (id !== exceptId) {
                    const dropdown = document.getElementById(id);
                    if (dropdown) {
                        dropdown.classList.remove('show');
                    }
                }
            });
        }

        async function markAllNotificationsRead() {
            try {
                const response = await fetch('includes/mark_notifications_read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast('Todas as notificações marcadas como lidas', 'success');
                    // Atualizar UI
                    document.querySelectorAll('.notification-item.unread').forEach(item => {
                        item.classList.remove('unread');
                    });
                    document.getElementById('notificationsBtn').removeAttribute('data-count');
                }
            } catch (error) {
                showToast('Erro ao marcar notificações', 'error');
            }
        }

        function updateCartUI(data) {
            // Atualizar contador
            const cartBtn = document.getElementById('cartBtn');
            cartBtn.setAttribute('data-count', data.itemCount || 0);
            
            // Atualizar dropdown se estiver aberto
            const dropdown = document.getElementById('cartDropdown');
            if (dropdown.classList.contains('show')) {
                updateCartPreview(data);
            }
        }

        function updateCartPreview(data) {
            const container = document.querySelector('.cart-items-preview');
            const totalElement = document.querySelector('.total-amount');
            
            if (data.items && data.items.length > 0) {
                let html = '';
                data.items.forEach(item => {
                    html += `
                    <div class="cart-item-preview">
                        <img src="${item.image}" alt="${item.name}">
                        <div class="cart-item-info">
                            <h5>${item.name}</h5>
                            <p>${item.quantity} × MT ${item.price.toFixed(2)}</p>
                        </div>
                        <button class="remove-item" data-id="${item.id}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    `;
                });
                container.innerHTML = html;
                totalElement.textContent = `MT ${data.total.toFixed(2)}`;
            } else {
                container.innerHTML = '<div class="empty-cart">Seu carrinho está vazio</div>';
                totalElement.textContent = 'MT 0.00';
            }
        }

        function updateNotificationsUI(data) {
            const container = document.getElementById('notificationsList');
            const badge = document.querySelector('.notifications-btn');
            
            if (data.notifications && data.notifications.length > 0) {
                let html = '';
                data.notifications.forEach(notification => {
                    html += `
                    <div class="notification-item ${notification.read ? '' : 'unread'}">
                        <div class="notification-icon">
                            <i class="fas fa-${notification.icon || 'bell'}"></i>
                        </div>
                        <div class="notification-content">
                            <p>${notification.message}</p>
                            <span class="notification-time">${notification.time}</span>
                        </div>
                    </div>
                    `;
                });
                container.innerHTML = html;
                badge.setAttribute('data-count', data.unreadCount);
            } else {
                container.innerHTML = '<div class="empty-notifications">Nenhuma notificação</div>';
                badge.removeAttribute('data-count');
            }
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <div class="toast-content">
                    <i class="fas fa-${getToastIcon(type)}"></i>
                    <span>${message}</span>
                </div>
                <button class="toast-close">&times;</button>
            `;
            
            container.appendChild(toast);
            
            // Animação de entrada
            setTimeout(() => {
                toast.classList.add('show');
            }, 10);
            
            // Fechar toast
            toast.querySelector('.toast-close').addEventListener('click', () => {
                toast.classList.remove('show');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            });
            
            // Auto-remover após 5 segundos
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.classList.remove('show');
                    setTimeout(() => {
                        toast.remove();
                    }, 300);
                }
            }, 5000);
        }

        function getToastIcon(type) {
            switch (type) {
                case 'success': return 'check-circle';
                case 'error': return 'exclamation-circle';
                case 'warning': return 'exclamation-triangle';
                case 'info': return 'info-circle';
                default: return 'bell';
            }
        }

        function checkNotifications() {
            // Verificar notificações periodicamente (a cada 30 segundos)
            setInterval(async () => {
                if (<?php echo $isLoggedIn ? 'true' : 'false'; ?>) {
                    try {
                        const response = await fetch('includes/check_new_notifications.php');
                        const data = await response.json();
                        
                        if (data.hasNew) {
                            showToast('Nova notificação recebida', 'info');
                            // Atualizar badge
                            const badge = document.querySelector('.notifications-btn');
                            const currentCount = parseInt(badge.getAttribute('data-count') || 0);
                            badge.setAttribute('data-count', currentCount + 1);
                        }
                    } catch (error) {
                        console.error('Erro ao verificar notificações:', error);
                    }
                }
            }, 30000); // 30 segundos
        }

        // Observar scroll para back-to-top
        window.addEventListener('scroll', () => {
            const backToTop = document.getElementById('backToTop');
            if (window.scrollY > 300) {
                backToTop.classList.add('visible');
            } else {
                backToTop.classList.remove('visible');
            }
            
            // Adicionar shadow ao header
            const header = document.querySelector('.header');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Carregar tema salvo
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.body.setAttribute('data-theme', savedTheme);
        
        if (savedTheme === 'dark') {
            const icon = document.querySelector('.theme-toggle i');
            icon.classList.remove('fa-sun');
            icon.classList.add('fa-moon');
        }
    </script>
</body>
</html>