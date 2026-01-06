<?php
// includes/header.php
require_once 'auth.php';

$isLoggedIn = $auth->isLoggedIn();
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userEmail = $isLoggedIn ? $_SESSION['user_email'] : '';
$userType = $isLoggedIn ? $_SESSION['user_type'] : '';
$userImage = $isLoggedIn ? ($_SESSION['user_image'] ?? '') : '';

// Obter contagem do carrinho
require_once 'config/database.php';
$cart_count = 0;
if ($isLoggedIn) {
    $db = new Database();
    $conn = $db->getConnection();
    if ($conn) {
        $query = "SELECT COUNT(*) as count FROM carrinho WHERE usuario_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $cart_count = $result['count'] ?? 0;
    }
}
?>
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
                    <span class="cart-count" id="cartCount"><?php echo $cart_count; ?></span>
                </a>
            </div>

            <!-- User Menu -->
            <div class="user-menu-wrapper">
                <button class="user-menu-btn" id="userMenuBtn">
                    <?php if ($isLoggedIn && $userImage): ?>
                        <img src="<?php echo $userImage; ?>" alt="User" class="user-avatar-small">
                    <?php else: ?>
                        <i class="fas fa-user-circle"></i>
                    <?php endif; ?>
                    <span>Conta</span>
                </button>
                <div class="user-dropdown" id="userDropdown">
                    <div class="user-info" id="userInfo">
                        <?php if ($isLoggedIn): ?>
                            <!-- Logged in state -->
                            <div class="logged-state">
                                <div class="user-avatar">
                                    <img src="<?php echo $userImage ?: 'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=4CAF50&color=fff'; ?>" alt="User">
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
            <li><a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Início</a></li>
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
            <li><a href="lojas.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'lojas.php' ? 'active' : ''; ?>"><i class="fas fa-store"></i> Lojas</a></li>
            <li><a href="ofertas.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'ofertas.php' ? 'active' : ''; ?>"><i class="fas fa-bolt"></i> Ofertas</a></li>
            <li><a href="novidades.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'novidades.php' ? 'active' : ''; ?>"><i class="fas fa-star"></i> Novidades</a></li>
            <li><a href="mais-vendidos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'mais-vendidos.php' ? 'active' : ''; ?>"><i class="fas fa-crown"></i> Mais Vendidos</a></li>
            <li><a href="atacado.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'atacado.php' ? 'active' : ''; ?>"><i class="fas fa-boxes"></i> Atacado</a></li>
            <li><a href="servicos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'servicos.php' ? 'active' : ''; ?>"><i class="fas fa-tools"></i> Serviços</a></li>
        </ul>
    </div>
</nav>