<?php
// index.php
session_start();
require_once 'config/database.php';

// Inicializar conexão com banco de dados
$db = new Database();
$conn = $db->getConnection();

// Verificar autenticação
$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userEmail = $isLoggedIn ? $_SESSION['user_email'] : '';
$userType = $isLoggedIn ? $_SESSION['user_type'] : '';
$userAvatar = $isLoggedIn ? $_SESSION['user_avatar'] : '';

// Função para verificar se tabela existe
function tabelaExiste($conn, $tabela) {
    try {
        $stmt = $conn->query("SHOW TABLES LIKE '{$tabela}'");
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

// Buscar configurações do site
$config = [];
if ($conn) {
    if (tabelaExiste($conn, 'configuracoes')) {
        $stmt = $conn->prepare("SELECT chave, valor FROM configuracoes");
        $stmt->execute();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $config[$row['chave']] = $row['valor'];
        }
    } else {
        // Configurações padrão se a tabela não existir
        $config = [
            'site_nome' => 'Xhalunga Inc.',
            'site_slogan' => 'Marketplace Moçambicano',
            'moeda_padrao' => 'MZN',
            'taxa_dolar_mzn' => '64.5',
            'taxa_zar_mzn' => '3.4',
            'taxa_eur_mzn' => '70.2',
            'horario_funcionamento' => '24/7',
            'politica_devolucao_dias' => '15',
            'email_contato' => 'suporte@xhalunga.mz',
            'telefone_contato' => '+258 84 886 0487',
            'endereco_fisico' => 'Maputo, Moçambique'
        ];
    }
}

// Buscar taxas de câmbio atuais
$exchangeRates = [];
if ($conn && tabelaExiste($conn, 'taxas_cambio')) {
    $stmt = $conn->prepare("SELECT moeda_origem, moeda_destino, taxa FROM taxas_cambio");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $exchangeRates[$row['moeda_origem'] . '_' . $row['moeda_destino']] = $row['taxa'];
    }
} else {
    // Taxas de câmbio padrão
    $exchangeRates = [
        'USD_MZN' => '64.5',
        'ZAR_MZN' => '3.4',
        'EUR_MZN' => '70.2'
    ];
}

// Buscar contador do carrinho
$cartCount = 0;
if ($isLoggedIn && $conn && tabelaExiste($conn, 'carrinho')) {
    $stmt = $conn->prepare("SELECT SUM(quantidade) as total FROM carrinho WHERE usuario_id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $cartCount = $result['total'] ?: 0;
} elseif (isset($_COOKIE['session_id']) && $conn && tabelaExiste($conn, 'carrinho')) {
    $stmt = $conn->prepare("SELECT SUM(quantidade) as total FROM carrinho WHERE sessao_id = ?");
    $stmt->execute([$_COOKIE['session_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $cartCount = $result['total'] ?: 0;
}

// Buscar notificações não lidas
$unreadNotifications = 0;
if ($isLoggedIn && $conn && tabelaExiste($conn, 'notificacoes')) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM notificacoes WHERE usuario_id = ? AND lida = FALSE");
    $stmt->execute([$userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $unreadNotifications = $result['total'] ?: 0;
}

// Buscar mensagens não lidas
$unreadMessages = 0;
if ($isLoggedIn && $conn && tabelaExiste($conn, 'mensagens')) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = FALSE");
    $stmt->execute([$userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $unreadMessages = $result['total'] ?: 0;
}

// Buscar estatísticas do usuário
$userStats = [
    'pedidos' => 0,
    'favoritos' => 0,
    'avaliacao' => '5.0'
];

if ($isLoggedIn && $conn) {
    // Total de pedidos
    if (tabelaExiste($conn, 'pedidos')) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM pedidos WHERE usuario_id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $userStats['pedidos'] = $result['total'] ?: 0;
    }
    
    // Total de favoritos
    if (tabelaExiste($conn, 'favoritos')) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM favoritos WHERE usuario_id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $userStats['favoritos'] = $result['total'] ?: 0;
    }
    
    // Média de avaliações (se vendedor)
    if ($userType == 'vendedor' && tabelaExiste($conn, 'lojas')) {
        $stmt = $conn->prepare("SELECT avaliacao_media FROM lojas WHERE usuario_id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $userStats['avaliacao'] = $result['avaliacao_media'] ?: '5.0';
    }
}

// Buscar estatísticas gerais do site
$siteStats = [
    'pedidos_hoje' => 10000,
    'lojas_ativas' => 2500,
    'clientes_satisfeitos' => 50000,
    'entregas_prazo' => 98.5
];

if ($conn) {
    // Pedidos hoje
    if (tabelaExiste($conn, 'pedidos')) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM pedidos WHERE DATE(data_pedido) = CURDATE()");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $siteStats['pedidos_hoje'] = $result['total'] ?: 10000;
    }
    
    // Lojas ativas
    if (tabelaExiste($conn, 'lojas')) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM lojas WHERE ativo = TRUE");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $siteStats['lojas_ativas'] = $result['total'] ?: 2500;
    }
    
    // Clientes satisfeitos (usuários com avaliações >= 4)
    if (tabelaExiste($conn, 'usuarios') && tabelaExiste($conn, 'avaliacoes')) {
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT u.id) as total 
                               FROM usuarios u 
                               JOIN avaliacoes a ON u.id = a.usuario_id 
                               WHERE a.nota >= 4");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $siteStats['clientes_satisfeitos'] = $result['total'] ?: 50000;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-MZ" class="modern-theme">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?php echo htmlspecialchars($config['site_nome'] ?? 'Xhalunga Inc.'); ?> - <?php echo htmlspecialchars($config['site_slogan'] ?? 'Marketplace Moçambicano'); ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo htmlspecialchars($config['site_slogan'] ?? 'Marketplace líder em Moçambique'); ?>">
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
    <link rel="stylesheet" href="css/main.css?v=3.0">
    <link rel="stylesheet" href="css/components.css?v=3.0">
    <link rel="stylesheet" href="css/responsive.css?v=3.0">
    <link rel="stylesheet" href="css/animations.css?v=3.0">
    <link rel="stylesheet" href="css/dark-mode.css?v=3.0">
    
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
                        <span class="currency-code"><?php echo htmlspecialchars($config['moeda_padrao'] ?? 'MZN'); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="currency-dropdown-content glass-effect">
                        <button class="currency-option" data-currency="MZN" data-symbol="MT" data-rate="1">
                            <span class="currency-flag">🇲🇿</span> Metical (MZN)
                        </button>
                        <button class="currency-option" data-currency="USD" data-symbol="$" data-rate="<?php echo htmlspecialchars($config['taxa_dolar_mzn'] ?? '64.5'); ?>">
                            <span class="currency-flag">🇺🇸</span> Dólar Americano (USD)
                        </button>
                        <button class="currency-option" data-currency="ZAR" data-symbol="R" data-rate="<?php echo htmlspecialchars($config['taxa_zar_mzn'] ?? '3.4'); ?>">
                            <span class="currency-flag">🇿🇦</span> Rand Sul-Africano (ZAR)
                        </button>
                        <button class="currency-option" data-currency="EUR" data-symbol="€" data-rate="<?php echo htmlspecialchars($config['taxa_eur_mzn'] ?? '70.2'); ?>">
                            <span class="currency-flag">🇪🇺</span> Euro (EUR)
                        </button>
                    </div>
                </div>
                <div class="exchange-rate">
                    <span id="currentRate">1 USD ≈ <?php echo htmlspecialchars($config['taxa_dolar_mzn'] ?? '64.5'); ?> MZN</span>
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
                            <img src="<?php echo htmlspecialchars($userAvatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=4CAF50&color=fff'); ?>" 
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
                        <a href="login.php" id="loginTriggerMobile"><i class="fas fa-sign-in-alt"></i> Entrar</a>
                        <a href="registro.php" id="registerTriggerMobile"><i class="fas fa-user-plus"></i> Registrar</a>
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
                        <h1 class="logo-title"><?php echo htmlspecialchars($config['site_nome'] ?? 'Xhalunga Inc.'); ?></h1>
                        <p class="logo-subtitle"><?php echo htmlspecialchars($config['site_slogan'] ?? 'Marketplace Moçambicano'); ?></p>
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
                            if ($conn && tabelaExiste($conn, 'categorias')) {
                                $query = "SELECT id, nome, icone FROM categorias WHERE ativo = TRUE AND categoria_pai IS NULL ORDER BY ordem_exibicao";
                                $stmt = $conn->prepare($query);
                                $stmt->execute();
                                
                                while ($categoria = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    $icon = $categoria['icone'] ? "<i class='{$categoria['icone']}'></i> " : '';
                                    echo "<option value='{$categoria['id']}'>{$icon}" . htmlspecialchars($categoria['nome']) . "</option>";
                                }
                            }
                            ?>
                        </select>
                        <select name="cidade" id="searchCity" class="select-custom">
                            <option value="all">Todas cidades</option>
                            <?php
                            if ($conn && tabelaExiste($conn, 'lojas')) {
                                $query = "SELECT DISTINCT cidade FROM lojas WHERE cidade IS NOT NULL AND cidade != '' ORDER BY cidade";
                                $stmt = $conn->prepare($query);
                                $stmt->execute();
                                
                                while ($cidade = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value='" . htmlspecialchars($cidade['cidade']) . "'>" . htmlspecialchars($cidade['cidade']) . "</option>";
                                }
                            }
                            ?>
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
                            <?php if ($unreadNotifications > 0): ?>
                                <button class="mark-all-read" id="markAllRead">Marcar todas como lidas</button>
                            <?php endif; ?>
                        </div>
                        <div class="notifications-list" id="notificationsList">
                            <?php
                            if ($isLoggedIn && $conn && tabelaExiste($conn, 'notificacoes')) {
                                $query = "SELECT id, titulo, mensagem, icone, url_acao, data_criacao 
                                         FROM notificacoes 
                                         WHERE usuario_id = ? 
                                         ORDER BY data_criacao DESC 
                                         LIMIT 5";
                                $stmt = $conn->prepare($query);
                                $stmt->execute([$userId]);
                                
                                if ($stmt->rowCount() > 0) {
                                    while ($notificacao = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        $timeAgo = time_elapsed_string($notificacao['data_criacao']);
                                        echo '
                                        <div class="notification-item" data-id="' . $notificacao['id'] . '">
                                            <div class="notification-icon">
                                                <i class="fas fa-' . ($notificacao['icone'] ?: 'bell') . '"></i>
                                            </div>
                                            <div class="notification-content">
                                                <p>' . htmlspecialchars($notificacao['mensagem']) . '</p>
                                                <span class="notification-time">' . $timeAgo . '</span>
                                            </div>
                                        </div>';
                                    }
                                } else {
                                    echo '<div class="empty-notifications">Nenhuma notificação</div>';
                                }
                            } else {
                                echo '<div class="empty-notifications">Faça login para ver notificações</div>';
                            }
                            ?>
                        </div>
                        <?php if ($isLoggedIn): ?>
                            <a href="notificacoes.php" class="view-all-notifications">Ver todas</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Messages -->
                <div class="messages-wrapper">
                    <button class="action-btn messages-btn" id="messagesBtn" data-count="<?php echo $unreadMessages; ?>">
                        <i class="fas fa-comments"></i>
                    </button>
                    <div class="messages-dropdown glass-effect" id="messagesDropdown">
                        <div class="messages-header">
                            <h4>Mensagens</h4>
                        </div>
                        <div class="messages-list" id="messagesList">
                            <?php
                            if ($isLoggedIn && $conn && tabelaExiste($conn, 'mensagens')) {
                                $query = "SELECT m.id, m.mensagem, u.nome_completo as remetente, m.data_envio 
                                         FROM mensagens m 
                                         JOIN usuarios u ON m.remetente_id = u.id 
                                         WHERE m.destinatario_id = ? 
                                         ORDER BY m.data_envio DESC 
                                         LIMIT 5";
                                $stmt = $conn->prepare($query);
                                $stmt->execute([$userId]);
                                
                                if ($stmt->rowCount() > 0) {
                                    while ($mensagem = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        $timeAgo = time_elapsed_string($mensagem['data_envio']);
                                        $mensagemCurta = strlen($mensagem['mensagem']) > 50 ? substr($mensagem['mensagem'], 0, 50) . '...' : $mensagem['mensagem'];
                                        echo '
                                        <div class="message-item">
                                            <div class="message-sender">' . htmlspecialchars($mensagem['remetente']) . '</div>
                                            <div class="message-preview">' . htmlspecialchars($mensagemCurta) . '</div>
                                            <span class="message-time">' . $timeAgo . '</span>
                                        </div>';
                                    }
                                } else {
                                    echo '<div class="empty-messages">Nenhuma mensagem</div>';
                                }
                            } else {
                                echo '<div class="empty-messages">Faça login para ver mensagens</div>';
                            }
                            ?>
                        </div>
                        <?php if ($isLoggedIn): ?>
                            <a href="mensagens.php" class="view-all-messages">Ver todas</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Cart -->
                <div class="cart-wrapper">
                    <button class="action-btn cart-btn" id="cartBtn" data-count="<?php echo $cartCount; ?>">
                        <i class="fas fa-shopping-cart"></i>
                    </button>
                    <div class="cart-dropdown glass-effect" id="cartDropdown">
                        <div class="cart-header">
                            <h4>Carrinho</h4>
                        </div>
                        <div class="cart-items-preview" id="cartItemsPreview">
                            <?php
                            if ($conn && tabelaExiste($conn, 'carrinho') && tabelaExiste($conn, 'produtos')) {
                                $query = "SELECT c.id, c.quantidade, p.nome, p.imagem_principal, p.preco 
                                         FROM carrinho c 
                                         JOIN produtos p ON c.produto_id = p.id 
                                         WHERE " . ($isLoggedIn ? "c.usuario_id = ?" : "c.sessao_id = ?") . "
                                         LIMIT 3";
                                $stmt = $conn->prepare($query);
                                $stmt->execute([$isLoggedIn ? $userId : ($_COOKIE['session_id'] ?? '')]);
                                
                                if ($stmt->rowCount() > 0) {
                                    while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        $imagem = $item['imagem_principal'] ?: 'assets/images/default-product.jpg';
                                        $total = $item['preco'] * $item['quantidade'];
                                        echo '
                                        <div class="cart-item-preview">
                                            <img src="' . htmlspecialchars($imagem) . '" alt="' . htmlspecialchars($item['nome']) . '">
                                            <div class="cart-item-info">
                                                <h5>' . htmlspecialchars($item['nome']) . '</h5>
                                                <p>' . $item['quantidade'] . ' × MT ' . number_format($item['preco'], 2, ',', '.') . '</p>
                                            </div>
                                            <button class="remove-item" data-id="' . $item['id'] . '">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>';
                                    }
                                } else {
                                    echo '<div class="empty-cart">Seu carrinho está vazio</div>';
                                }
                            } else {
                                echo '<div class="empty-cart">Seu carrinho está vazio</div>';
                            }
                            ?>
                        </div>
                        <div class="cart-footer">
                            <div class="cart-total-preview">
                                <span>Total:</span>
                                <span class="total-amount">
                                    <?php
                                    if ($conn && tabelaExiste($conn, 'carrinho') && tabelaExiste($conn, 'produtos')) {
                                        $query = "SELECT SUM(c.quantidade * p.preco) as total 
                                                 FROM carrinho c 
                                                 JOIN produtos p ON c.produto_id = p.id 
                                                 WHERE " . ($isLoggedIn ? "c.usuario_id = ?" : "c.sessao_id = ?");
                                        $stmt = $conn->prepare($query);
                                        $stmt->execute([$isLoggedIn ? $userId : ($_COOKIE['session_id'] ?? '')]);
                                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                        echo 'MT ' . number_format($result['total'] ?: 0, 2, ',', '.');
                                    } else {
                                        echo 'MT 0,00';
                                    }
                                    ?>
                                </span>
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
                                <img src="<?php echo htmlspecialchars($userAvatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=4CAF50&color=fff'); ?>" 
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
                                        <img src="<?php echo htmlspecialchars($userAvatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=4CAF50&color=fff'); ?>" 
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
                                                <span id="orderCount"><?php echo $userStats['pedidos']; ?></span> pedidos
                                            </span>
                                            <?php if ($userType == 'vendedor'): ?>
                                                <span class="stat-item">
                                                    <i class="fas fa-star"></i>
                                                    <span id="ratingAvg"><?php echo $userStats['avaliacao']; ?></span>
                                                </span>
                                            <?php endif; ?>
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
                                    <?php if ($unreadNotifications > 0): ?>
                                        <span class="link-badge" id="dashboardBadge"><?php echo $unreadNotifications; ?></span>
                                    <?php endif; ?>
                                </a>
                                <a href="pedidos.php" class="user-link">
                                    <i class="fas fa-shopping-bag"></i>
                                    <span>Meus Pedidos</span>
                                </a>
                                <a href="mensagens.php" class="user-link">
                                    <i class="fas fa-comments"></i>
                                    <span>Mensagens</span>
                                    <?php if ($unreadMessages > 0): ?>
                                        <span class="link-badge"><?php echo $unreadMessages; ?></span>
                                    <?php endif; ?>
                                </a>
                                <a href="favoritos.php" class="user-link">
                                    <i class="fas fa-heart"></i>
                                    <span>Favoritos</span>
                                    <?php if ($userStats['favoritos'] > 0): ?>
                                        <span class="link-badge"><?php echo $userStats['favoritos']; ?></span>
                                    <?php endif; ?>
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
                                <a href="login.php" class="user-link">
                                    <i class="fas fa-sign-in-alt"></i>
                                    <span>Entrar</span>
                                </a>
                                <a href="registro.php" class="user-link">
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
                        if ($conn && tabelaExiste($conn, 'categorias') && tabelaExiste($conn, 'produtos')) {
                            $query = "SELECT c1.id, c1.nome, c1.icone, 
                                     (SELECT COUNT(*) FROM produtos WHERE categoria_id = c1.id AND ativo = TRUE) as total_produtos
                                     FROM categorias c1 
                                     WHERE c1.ativo = TRUE AND c1.categoria_pai IS NULL 
                                     ORDER BY c1.ordem_exibicao";
                            $stmt = $conn->prepare($query);
                            $stmt->execute();
                            
                            $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            if (!empty($categorias)) {
                                $chunked = array_chunk($categorias, ceil(count($categorias) / 4));
                                
                                foreach ($chunked as $column) {
                                    echo '<div class="mega-menu-column">';
                                    foreach ($column as $cat) {
                                        $icon = $cat['icone'] ? "<i class='{$cat['icone']}'></i>" : '<i class="fas fa-folder"></i>';
                                        echo "<a href='categoria.php?id={$cat['id']}' class='mega-menu-link'>";
                                        echo "<div class='mega-menu-icon'>{$icon}</div>";
                                        echo "<div class='mega-menu-text'>";
                                        echo "<span class='mega-menu-title'>" . htmlspecialchars($cat['nome']) . "</span>";
                                        echo "<span class='mega-menu-count'>{$cat['total_produtos']} produtos</span>";
                                        echo "</div>";
                                        echo "</a>";
                                    }
                                    echo '</div>';
                                }
                            } else {
                                echo '<div class="no-categories">Nenhuma categoria encontrada</div>';
                            }
                        } else {
                            echo '<div class="no-categories">Categorias não disponíveis no momento</div>';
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
                    <?php
                    if ($conn && tabelaExiste($conn, 'banners')) {
                        // Buscar banners ativos do banco
                        $query = "SELECT titulo, descricao, imagem, link, botao_texto, ordem 
                                 FROM banners 
                                 WHERE ativo = TRUE AND tipo = 'principal' 
                                 ORDER BY ordem 
                                 LIMIT 3";
                        $stmt = $conn->prepare($query);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            while ($banner = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo '
                                <div class="swiper-slide hero-slide">
                                    <div class="slide-background"></div>
                                    <div class="container">
                                        <div class="slide-content">
                                            <span class="slide-badge">Destaque</span>
                                            <h2 class="slide-title">' . htmlspecialchars($banner['titulo']) . '</h2>
                                            <p class="slide-description">' . htmlspecialchars($banner['descricao']) . '</p>
                                            <div class="slide-actions">
                                                <a href="' . htmlspecialchars($banner['link']) . '" class="btn-primary btn-large btn-animated">
                                                    <span>' . htmlspecialchars($banner['botao_texto'] ?: 'Saiba Mais') . '</span>
                                                    <i class="fas fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                        <div class="slide-image">
                                            <div class="image-wrapper floating-animation">
                                                <img src="' . htmlspecialchars($banner['imagem']) . '" alt="' . htmlspecialchars($banner['titulo']) . '" loading="lazy">
                                            </div>
                                        </div>
                                    </div>
                                </div>';
                            }
                        } else {
                            // Slides padrão se não houver banners no banco
                            echo '
                            <div class="swiper-slide hero-slide">
                                <div class="slide-background"></div>
                                <div class="container">
                                    <div class="slide-content">
                                        <span class="slide-badge">Grande Venda</span>
                                        <h2 class="slide-title">Verão 2024</h2>
                                        <p class="slide-description">Até 70% de desconto em moda e eletrônicos</p>
                                        <div class="slide-actions">
                                            <a href="ofertas.php" class="btn-primary btn-large btn-animated">
                                                <span>Comprar Agora</span>
                                                <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="slide-image">
                                        <div class="image-wrapper floating-animation">
                                            <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8" alt="Sale" loading="lazy">
                                        </div>
                                    </div>
                                </div>
                            </div>';
                        }
                    } else {
                        // Slides padrão se não houver tabela de banners
                        echo '
                        <div class="swiper-slide hero-slide">
                            <div class="slide-background"></div>
                            <div class="container">
                                <div class="slide-content">
                                    <span class="slide-badge">Grande Venda</span>
                                    <h2 class="slide-title">Verão 2024</h2>
                                    <p class="slide-description">Até 70% de desconto em moda e eletrônicos</p>
                                    <div class="slide-actions">
                                        <a href="ofertas.php" class="btn-primary btn-large btn-animated">
                                            <span>Comprar Agora</span>
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                                <div class="slide-image">
                                    <div class="image-wrapper floating-animation">
                                        <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8" alt="Sale" loading="lazy">
                                    </div>
                                </div>
                            </div>
                        </div>';
                    }
                    ?>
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
                            <h3 class="stat-number" data-count="<?php echo $siteStats['pedidos_hoje']; ?>">0</h3>
                            <p class="stat-label">Pedidos Hoje</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-count="<?php echo $siteStats['lojas_ativas']; ?>">0</h3>
                            <p class="stat-label">Lojas Ativas</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-count="<?php echo $siteStats['clientes_satisfeitos']; ?>">0</h3>
                            <p class="stat-label">Clientes Satisfeitos</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-count="<?php echo $siteStats['entregas_prazo']; ?>">0</h3>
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
                    <h2 class="section-title">Por que escolher <?php echo htmlspecialchars($config['site_nome'] ?? 'Xhalunga'); ?>?</h2>
                    <p class="section-subtitle">Oferecemos a melhor experiência de compra online em Moçambique</p>
                </div>
                <div class="features-grid">
                    <div class="feature-card glass-effect hover-lift">
                        <div class="feature-icon gradient-bg">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3>Compra 100% Segura</h3>
                        <p>Proteção do comprador e pagamento seguro com criptografia avançada</p>
                        <a href="seguranca.php" class="feature-link">Saiba mais <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="feature-card glass-effect hover-lift">
                        <div class="feature-icon gradient-bg">
                            <i class="fas fa-truck-fast"></i>
                        </div>
                        <h3>Entrega Rápida</h3>
                        <p>Entregamos em todo Moçambique em até 48h para as principais cidades</p>
                        <a href="entrega.php" class="feature-link">Rastrear entrega <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="feature-card glass-effect hover-lift">
                        <div class="feature-icon gradient-bg">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <h3>Devolução Fácil</h3>
                        <p><?php echo htmlspecialchars($config['politica_devolucao_dias'] ?? '15'); ?> dias para devolução garantida</p>
                        <a href="devolucoes.php" class="feature-link">Política de devolução <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="feature-card glass-effect hover-lift">
                        <div class="feature-icon gradient-bg">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h3>Suporte <?php echo htmlspecialchars($config['horario_funcionamento'] ?? '24/7'); ?></h3>
                        <p>Atendimento em Português via chat, email e telefone</p>
                        <a href="contato.php" class="feature-link">Falar com suporte <i class="fas fa-arrow-right"></i></a>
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
                    <?php
                    if ($conn && tabelaExiste($conn, 'categorias') && tabelaExiste($conn, 'produtos')) {
                        $query = "SELECT c.id, c.nome, c.icone, c.slug, 
                                 COUNT(p.id) as total_produtos
                                 FROM categorias c
                                 LEFT JOIN produtos p ON c.id = p.categoria_id AND p.ativo = TRUE
                                 WHERE c.ativo = TRUE AND c.categoria_pai IS NULL
                                 GROUP BY c.id
                                 ORDER BY c.ordem_exibicao
                                 LIMIT 6";
                        $stmt = $conn->prepare($query);
                        $stmt->execute();
                        
                        while ($categoria = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $icon = $categoria['icone'] ? "<i class='{$categoria['icone']}'></i>" : '<i class="fas fa-folder"></i>';
                            echo '
                            <div class="category-card glass-effect">
                                <div class="category-icon gradient-bg">
                                    ' . $icon . '
                                </div>
                                <h3>' . htmlspecialchars($categoria['nome']) . '</h3>
                                <p>' . $categoria['total_produtos'] . ' produtos</p>
                                <a href="categoria.php?id=' . $categoria['id'] . '" class="category-link"></a>
                            </div>';
                        }
                    } else {
                        // Categorias padrão
                        $categoriasPadrao = [
                            ['id' => 1, 'nome' => 'Eletrônicos', 'icon' => 'fas fa-laptop', 'total' => 150],
                            ['id' => 2, 'nome' => 'Moda', 'icon' => 'fas fa-tshirt', 'total' => 230],
                            ['id' => 3, 'nome' => 'Casa & Decoração', 'icon' => 'fas fa-home', 'total' => 180],
                            ['id' => 4, 'nome' => 'Beleza', 'icon' => 'fas fa-spa', 'total' => 95],
                            ['id' => 5, 'nome' => 'Esportes', 'icon' => 'fas fa-basketball-ball', 'total' => 120],
                            ['id' => 6, 'nome' => 'Livros', 'icon' => 'fas fa-book', 'total' => 75]
                        ];
                        
                        foreach ($categoriasPadrao as $cat) {
                            echo '
                            <div class="category-card glass-effect">
                                <div class="category-icon gradient-bg">
                                    <i class="' . $cat['icon'] . '"></i>
                                </div>
                                <h3>' . $cat['nome'] . '</h3>
                                <p>' . $cat['total'] . ' produtos</p>
                                <a href="categorias.php" class="category-link"></a>
                            </div>';
                        }
                    }
                    ?>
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
                    <?php
                    if ($conn && tabelaExiste($conn, 'produtos') && tabelaExiste($conn, 'lojas') && tabelaExiste($conn, 'avaliacoes')) {
                        $query = "SELECT p.id, p.nome, p.slug, p.preco, p.preco_promocional, p.imagem_principal,
                                 p.oferta_relampago, p.data_fim_oferta,
                                 ROUND(((p.preco - p.preco_promocional) / p.preco) * 100) as desconto_percent,
                                 l.nome_loja,
                                 AVG(a.nota) as avaliacao_media
                                 FROM produtos p
                                 JOIN lojas l ON p.vendedor_id = l.usuario_id
                                 LEFT JOIN avaliacoes a ON a.item_id = p.id AND a.tipo = 'produto'
                                 WHERE p.ativo = TRUE 
                                 AND p.oferta_relampago = TRUE 
                                 AND (p.data_fim_oferta IS NULL OR p.data_fim_oferta > NOW())
                                 GROUP BY p.id
                                 ORDER BY p.data_fim_oferta ASC
                                 LIMIT 5";
                        $stmt = $conn->prepare($query);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            while ($produto = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                $imagem = $produto['imagem_principal'] ?: 'assets/images/default-product.jpg';
                                $preco_atual = $produto['preco_promocional'] ?: $produto['preco'];
                                $desconto = $produto['preco_promocional'] ? round((($produto['preco'] - $produto['preco_promocional']) / $produto['preco']) * 100) : 0;
                                $avaliacao = $produto['avaliacao_media'] ?: 5;
                                
                                echo '
                                <div class="deal-card glass-effect">
                                    <div class="deal-badge">-' . $desconto . '%</div>
                                    <div class="deal-image">
                                        <img src="' . htmlspecialchars($imagem) . '" alt="' . htmlspecialchars($produto['nome']) . '" loading="lazy">
                                    </div>
                                    <div class="deal-content">
                                        <h4 class="deal-title">' . htmlspecialchars($produto['nome']) . '</h4>
                                        <div class="deal-price">
                                            <span class="current-price">MT ' . number_format($preco_atual, 2, ',', '.') . '</span>';
                                
                                if ($produto['preco_promocional']) {
                                    echo '<span class="original-price">MT ' . number_format($produto['preco'], 2, ',', '.') . '</span>';
                                }
                                
                                echo '
                                        </div>
                                        <div class="deal-rating">
                                            <div class="stars">';
                                
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= round($avaliacao) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                }
                                
                                echo '
                                            </div>
                                        </div>
                                        <div class="deal-seller">
                                            <small>Por: ' . htmlspecialchars($produto['nome_loja']) . '</small>
                                        </div>
                                        <a href="produto.php?id=' . $produto['id'] . '" class="btn-primary btn-block">Comprar Agora</a>
                                    </div>
                                </div>';
                            }
                        } else {
                            echo '<p class="no-deals">Nenhuma oferta relâmpago no momento. Volte em breve!</p>';
                        }
                    } else {
                        echo '<p class="no-deals">Ofertas disponíveis em breve!</p>';
                    }
                    ?>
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
                        <?php
                        if ($conn && tabelaExiste($conn, 'categorias') && tabelaExiste($conn, 'produtos')) {
                            $query = "SELECT DISTINCT c.id, c.nome, c.icone 
                                     FROM categorias c 
                                     JOIN produtos p ON c.id = p.categoria_id 
                                     WHERE p.destaque = TRUE AND p.ativo = TRUE 
                                     ORDER BY c.ordem_exibicao 
                                     LIMIT 4";
                            $stmt = $conn->prepare($query);
                            $stmt->execute();
                            
                            while ($categoria = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                $icon = $categoria['icone'] ? "<i class='{$categoria['icone']}'></i>" : '<i class="fas fa-box"></i>';
                                echo '<button class="tab-btn" data-category="' . $categoria['id'] . '">';
                                echo $icon . ' ' . htmlspecialchars($categoria['nome']);
                                echo '</button>';
                            }
                        }
                        ?>
                    </div>
                </div>
                <div class="products-grid" id="featuredProducts">
                    <?php
                    if ($conn && tabelaExiste($conn, 'produtos') && tabelaExiste($conn, 'categorias') && tabelaExiste($conn, 'lojas') && tabelaExiste($conn, 'avaliacoes')) {
                        $query = "SELECT p.id, p.nome, p.slug, p.descricao, p.preco, p.preco_promocional, 
                                 p.imagem_principal, p.destaque, p.em_oferta,
                                 c.nome as categoria_nome,
                                 l.nome_loja,
                                 AVG(a.nota) as avaliacao_media,
                                 COUNT(DISTINCT a.id) as total_avaliacoes
                                 FROM produtos p
                                 JOIN categorias c ON p.categoria_id = c.id
                                 JOIN lojas l ON p.vendedor_id = l.usuario_id
                                 LEFT JOIN avaliacoes a ON a.item_id = p.id AND a.tipo = 'produto'
                                 WHERE p.ativo = TRUE AND p.destaque = TRUE
                                 GROUP BY p.id
                                 ORDER BY p.data_criacao DESC
                                 LIMIT 8";
                        $stmt = $conn->prepare($query);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            while ($produto = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                $imagem = $produto['imagem_principal'] ?: 'assets/images/default-product.jpg';
                                $preco_atual = $produto['preco_promocional'] ?: $produto['preco'];
                                $desconto = $produto['preco_promocional'] ? round((($produto['preco'] - $produto['preco_promocional']) / $produto['preco']) * 100) : 0;
                                $avaliacao = $produto['avaliacao_media'] ?: 5;
                                
                                echo '
                                <div class="product-card glass-effect" data-category="' . htmlspecialchars($produto['categoria_nome']) . '">
                                    <div class="product-badges">';
                                
                                if ($produto['em_oferta']) {
                                    echo '<span class="product-badge badge-sale">Promoção</span>';
                                }
                                if ($produto['destaque']) {
                                    echo '<span class="product-badge badge-hot">Destaque</span>';
                                }
                                
                                echo '
                                    </div>
                                    <div class="product-image">
                                        <img src="' . htmlspecialchars($imagem) . '" alt="' . htmlspecialchars($produto['nome']) . '" loading="lazy">
                                        <div class="product-actions">
                                            <button class="action-btn-small add-to-wishlist" data-product-id="' . $produto['id'] . '">
                                                <i class="far fa-heart"></i>
                                            </button>
                                            <button class="action-btn-small quick-view" data-product-id="' . $produto['id'] . '">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-content">
                                        <div class="product-category">' . htmlspecialchars($produto['categoria_nome']) . '</div>
                                        <h3 class="product-title">' . htmlspecialchars($produto['nome']) . '</h3>
                                        <div class="product-rating">
                                            <div class="stars">';
                                
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= round($avaliacao) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                }
                                
                                echo '
                                            </div>
                                            <span class="rating-count">(' . $produto['total_avaliacoes'] . ')</span>
                                        </div>
                                        <div class="product-price">
                                            <span class="current">MT ' . number_format($preco_atual, 2, ',', '.') . '</span>';
                                
                                if ($produto['preco_promocional']) {
                                    echo '<span class="original">MT ' . number_format($produto['preco'], 2, ',', '.') . '</span>';
                                }
                                
                                echo '
                                        </div>
                                        <div class="product-seller">
                                            <small>Vendido por: ' . htmlspecialchars($produto['nome_loja']) . '</small>
                                        </div>
                                        <button class="add-to-cart btn-primary btn-block" data-product-id="' . $produto['id'] . '">
                                            <i class="fas fa-shopping-cart"></i> Adicionar ao Carrinho
                                        </button>
                                    </div>
                                </div>';
                            }
                        } else {
                            echo '<p class="no-products">Nenhum produto em destaque no momento.</p>';
                        }
                    } else {
                        echo '<p class="no-products">Produtos em destaque disponíveis em breve!</p>';
                    }
                    ?>
                </div>
                <div class="section-footer">
                    <a href="produtos.php?destaque=1" class="btn-load-more">
                        <i class="fas fa-eye"></i>
                        Ver todos os destaques
                    </a>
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
                    <?php
                    if ($conn && tabelaExiste($conn, 'servicos') && tabelaExiste($conn, 'usuarios') && tabelaExiste($conn, 'servicos_imagens')) {
                        $query = "SELECT s.id, s.titulo, s.descricao, s.categoria, s.preco_hora, s.preco_fixo,
                                 s.localizacao, s.avaliacao_media, s.total_avaliacoes,
                                 u.nome_completo as prestador,
                                 GROUP_CONCAT(DISTINCT si.url_imagem) as imagens
                                 FROM servicos s
                                 JOIN usuarios u ON s.prestador_id = u.id
                                 LEFT JOIN servicos_imagens si ON s.id = si.servico_id
                                 WHERE s.ativo = TRUE AND s.destaque = TRUE
                                 GROUP BY s.id
                                 ORDER BY s.data_criacao DESC
                                 LIMIT 4";
                        $stmt = $conn->prepare($query);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            while ($servico = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                $imagens = explode(',', $servico['imagens']);
                                $imagem_principal = $imagens[0] ?: 'assets/images/default-service.jpg';
                                $preco = $servico['preco_fixo'] ?: ($servico['preco_hora'] ? $servico['preco_hora'] . '/hora' : 'Sob consulta');
                                $avaliacao = $servico['avaliacao_media'] ?: 5;
                                
                                echo '
                                <div class="service-card glass-effect">
                                    <div class="service-header">
                                        <div class="service-icon gradient-bg">
                                            <i class="fas fa-tools"></i>
                                        </div>
                                        <h3 class="service-title">' . htmlspecialchars($servico['titulo']) . '</h3>
                                        <div class="service-rating">
                                            <div class="stars">';
                                
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= round($avaliacao) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                }
                                
                                echo '
                                            </div>
                                            <span class="rating-count">(' . $servico['total_avaliacoes'] . ')</span>
                                        </div>
                                    </div>
                                    <div class="service-content">
                                        <p class="service-description">' . htmlspecialchars(substr($servico['descricao'], 0, 100)) . '...</p>
                                        <div class="service-price">
                                            <strong>MT ' . $preco . '</strong>
                                        </div>
                                        <div class="service-meta">
                                            <span class="service-location">
                                                <i class="fas fa-map-marker-alt"></i> ' . htmlspecialchars($servico['localizacao']) . '
                                            </span>
                                            <span class="service-provider">
                                                <i class="fas fa-user"></i> ' . htmlspecialchars($servico['prestador']) . '
                                            </span>
                                        </div>
                                        <a href="servico.php?id=' . $servico['id'] . '" class="service-action btn-primary btn-block">
                                            Contratar Serviço
                                        </a>
                                    </div>
                                </div>';
                            }
                        } else {
                            echo '<p class="no-services">Nenhum serviço em destaque no momento.</p>';
                        }
                    } else {
                        echo '<p class="no-services">Serviços disponíveis em breve!</p>';
                    }
                    ?>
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
                    <?php
                    if ($conn && tabelaExiste($conn, 'lojas') && tabelaExiste($conn, 'usuarios')) {
                        $query = "SELECT l.id, l.nome_loja, l.slug, l.descricao, l.logo, l.banner,
                                 l.avaliacao_media, l.total_avaliacoes, l.total_vendas, l.total_produtos,
                                 l.verificada, l.premium,
                                 u.nome_completo as proprietario
                                 FROM lojas l
                                 JOIN usuarios u ON l.usuario_id = u.id
                                 WHERE l.ativo = TRUE
                                 ORDER BY l.premium DESC, l.avaliacao_media DESC, l.total_vendas DESC
                                 LIMIT 4";
                        $stmt = $conn->prepare($query);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            while ($loja = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                $logo = $loja['logo'] ?: 'assets/images/default-store.png';
                                $avaliacao = $loja['avaliacao_media'] ?: 5;
                                
                                echo '
                                <div class="store-card glass-effect">
                                    <div class="store-logo">
                                        <img src="' . htmlspecialchars($logo) . '" alt="' . htmlspecialchars($loja['nome_loja']) . '">
                                        ' . ($loja['verificada'] ? '<span class="verified-badge"><i class="fas fa-check-circle"></i></span>' : '') . '
                                    </div>
                                    <h3 class="store-name">' . htmlspecialchars($loja['nome_loja']) . '</h3>
                                    <p class="store-proprietario">Proprietário: ' . htmlspecialchars($loja['proprietario']) . '</p>
                                    <div class="store-rating">
                                        <div class="stars">';
                                
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= round($avaliacao) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                }
                                
                                echo '
                                        </div>
                                        <span class="rating-count">(' . $loja['total_avaliacoes'] . ')</span>
                                    </div>
                                    <div class="store-stats">
                                        <div class="store-stat">
                                            <span class="value">' . $loja['total_produtos'] . '</span>
                                            <span class="label">Produtos</span>
                                        </div>
                                        <div class="store-stat">
                                            <span class="value">' . $loja['total_vendas'] . '</span>
                                            <span class="label">Vendas</span>
                                        </div>
                                    </div>
                                    <p class="store-description">' . htmlspecialchars(substr($loja['descricao'], 0, 100)) . '...</p>
                                    <a href="loja.php?id=' . $loja['id'] . '" class="store-action btn-outline btn-block">
                                        Visitar Loja
                                    </a>
                                </div>';
                            }
                        } else {
                            echo '<p class="no-stores">Nenhuma loja em destaque no momento.</p>';
                        }
                    } else {
                        echo '<p class="no-stores">Lojas disponíveis em breve!</p>';
                    }
                    ?>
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
                        <p>Busque entre milhares de produtos de lojas verificadas</p>
                    </div>
                    <div class="step-card">
                        <div class="step-number gradient-bg">2</div>
                        <div class="step-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h3>Adicione ao Carrinho</h3>
                        <p>Escolha a quantidade e adicione ao carrinho</p>
                    </div>
                    <div class="step-card">
                        <div class="step-number gradient-bg">3</div>
                        <div class="step-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <h3>Pague com Segurança</h3>
                        <p>Use múltiplos métodos de pagamento disponíveis</p>
                    </div>
                    <div class="step-card">
                        <div class="step-number gradient-bg">4</div>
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
        <section class="become-seller" data-aos="fade-up">
            <div class="container">
                <div class="seller-content glass-effect">
                    <div class="seller-text">
                        <span class="seller-badge">OPORTUNIDADE</span>
                        <h2>Comece a Vender Hoje</h2>
                        <p class="seller-description">Junte-se a <?php echo $siteStats['lojas_ativas']; ?>+ vendedores em nossa plataforma. Crie sua loja online em minutos e alcance clientes em todo Moçambique.</p>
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
                            <a href="como-vender.php" class="btn-outline">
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
                                        <h4><?php echo $siteStats['lojas_ativas']; ?>+</h4>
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
                    <?php
                    if ($conn && tabelaExiste($conn, 'avaliacoes') && tabelaExiste($conn, 'usuarios') && tabelaExiste($conn, 'produtos') && tabelaExiste($conn, 'lojas') && tabelaExiste($conn, 'servicos')) {
                        $query = "SELECT a.comentario, a.nota, a.data_avaliacao,
                                 u.nome_completo, u.avatar,
                                 CASE a.tipo 
                                     WHEN 'produto' THEN p.nome
                                     WHEN 'loja' THEN l.nome_loja
                                     WHEN 'servico' THEN s.titulo
                                 END as item_nome
                                 FROM avaliacoes a
                                 JOIN usuarios u ON a.usuario_id = u.id
                                 LEFT JOIN produtos p ON a.tipo = 'produto' AND a.item_id = p.id
                                 LEFT JOIN lojas l ON a.tipo = 'loja' AND a.item_id = l.id
                                 LEFT JOIN servicos s ON a.tipo = 'servico' AND a.item_id = s.id
                                 WHERE a.verificada = TRUE
                                 ORDER BY a.data_avaliacao DESC
                                 LIMIT 3";
                        $stmt = $conn->prepare($query);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            while ($testimonial = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                $avatar = $testimonial['avatar'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($testimonial['nome_completo']) . '&background=4CAF50&color=fff';
                                $data = date('d/m/Y', strtotime($testimonial['data_avaliacao']));
                                
                                echo '
                                <div class="testimonial-card glass-effect">
                                    <div class="testimonial-header">
                                        <div class="testimonial-avatar">
                                            <img src="' . htmlspecialchars($avatar) . '" alt="' . htmlspecialchars($testimonial['nome_completo']) . '">
                                        </div>
                                        <div class="testimonial-info">
                                            <h4>' . htmlspecialchars($testimonial['nome_completo']) . '</h4>
                                            <p>Avaliou: ' . htmlspecialchars($testimonial['item_nome']) . '</p>
                                            <div class="testimonial-rating">';
                                
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $testimonial['nota'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                }
                                
                                echo '
                                            </div>
                                        </div>
                                    </div>
                                    <div class="testimonial-content">
                                        <p>"' . htmlspecialchars($testimonial['comentario']) . '"</p>
                                        <small class="testimonial-date">' . $data . '</small>
                                    </div>
                                </div>';
                            }
                        } else {
                            echo '<p class="no-testimonials">Nenhum depoimento disponível no momento.</p>';
                        }
                    } else {
                        echo '<p class="no-testimonials">Depoimentos disponíveis em breve!</p>';
                    }
                    ?>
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
                                <img src="assets/images/app-screenshot.jpg" alt="App Screenshot" loading="lazy">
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
                            <h3><?php echo htmlspecialchars($config['site_nome'] ?? 'Xhalunga Inc.'); ?></h3>
                            <p><?php echo htmlspecialchars($config['site_slogan'] ?? 'Marketplace Moçambicano'); ?></p>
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
                        <form id="newsletterForm" class="newsletter-form" method="POST" action="includes/newsletter_subscribe.php">
                            <div class="input-group">
                                <input type="email" name="email" placeholder="Seu email" required>
                                <button type="submit" class="newsletter-btn">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="newsletterConsent" name="consent" required>
                                <label for="newsletterConsent">Concordo em receber comunicações</label>
                            </div>
                        </form>
                    </div>

                    <div class="contact-info">
                        <h4>Contato</h4>
                        <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($config['email_contato'] ?? 'suporte@xhalunga.mz'); ?></p>
                        <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($config['telefone_contato'] ?? '+258 84 886 0487'); ?></p>
                        <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($config['endereco_fisico'] ?? 'Maputo, Moçambique'); ?></p>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <div class="footer-bottom-content">
                    <div class="copyright">
                        <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($config['site_nome'] ?? 'Xhalunga Inc.'); ?>. Todos os direitos reservados.</p>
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
                        <h3>Assistente <?php echo htmlspecialchars($config['site_nome'] ?? 'Xhalunga'); ?> AI</h3>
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
                        <span class="subtotal-amount">MT 0,00</span>
                    </div>
                    <div class="summary-row">
                        <span>Entrega</span>
                        <span class="delivery-amount">Calcular</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span class="total-amount">MT 0,00</span>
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
            <p>Carregando <?php echo htmlspecialchars($config['site_nome'] ?? 'Xhalunga Inc.'); ?>...</p>
        </div>
    </div>

    <!-- Toast Notifications -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script src="js/main.js?v=3.0"></script>
    <script src="js/cart.js?v=3.0"></script>
    <script src="js/animations.js?v=3.0"></script>
    <script src="js/auth.js?v=3.0"></script>
    <script src="js/search.js?v=3.0"></script>
    <script src="js/notifications.js?v=3.0"></script>
    <script src="js/ai-assistant.js?v=3.0"></script>
    
    <script>
        // Inicializar a aplicação
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar AOS
            if (typeof AOS !== 'undefined') {
                AOS.init({
                    duration: 1000,
                    once: true,
                    offset: 100
                });
            }

            // Inicializar Swiper
            if (typeof Swiper !== 'undefined') {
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
            }

            // Inicializar contadores animados
            initAnimatedCounters();
            
            // Configurar listeners
            setupEventListeners();
            
            // Verificar notificações periódicamente
            if (<?php echo $isLoggedIn ? 'true' : 'false'; ?>) {
                setInterval(checkNewNotifications, 30000);
            }
        });

        function initAnimatedCounters() {
            const counters = document.querySelectorAll('.stat-number');
            counters.forEach(counter => {
                const target = parseInt(counter.getAttribute('data-count'));
                if (isNaN(target)) return;
                
                const increment = target / 100;
                let current = 0;
                
                const observer = new IntersectionObserver((entries) => {
                    if (entries[0].isIntersecting) {
                        const updateCounter = () => {
                            if (current < target) {
                                current += increment;
                                counter.textContent = Math.ceil(current).toLocaleString('pt-MZ');
                                setTimeout(updateCounter, 20);
                            } else {
                                counter.textContent = target.toLocaleString('pt-MZ');
                            }
                        };
                        updateCounter();
                        observer.unobserve(counter);
                    }
                });
                
                observer.observe(counter);
            });
        }

        function setupEventListeners() {
            // Theme toggle
            document.getElementById('themeToggle')?.addEventListener('click', toggleTheme);
            
            // Voice search
            document.getElementById('voiceSearchBtn')?.addEventListener('click', startVoiceSearch);
            
            // AI Assistant
            document.getElementById('aiAssistantBtn')?.addEventListener('click', openAIAssistant);
            document.getElementById('aiAssistantTrigger')?.addEventListener('click', openAIAssistant);
            
            // Image search
            document.getElementById('searchByImage')?.addEventListener('click', openImageSearch);
            
            // Mobile menu
            document.getElementById('mobileMenuToggle')?.addEventListener('click', toggleMobileMenu);
            document.getElementById('closeSidebar')?.addEventListener('click', toggleMobileMenu);
            document.getElementById('mobileMenuOverlay')?.addEventListener('click', toggleMobileMenu);
            
            // Back to top
            document.getElementById('backToTop')?.addEventListener('click', scrollToTop);
            
            // Newsletter form
            document.getElementById('newsletterForm')?.addEventListener('submit', handleNewsletterSubmit);
            
            // Auth modals
            setupAuthModalListeners();
            
            // Product tabs
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const category = btn.dataset.category;
                    filterProductsByCategory(category);
                });
            });
            
            // Add to cart buttons
            document.querySelectorAll('.add-to-cart').forEach(btn => {
                btn.addEventListener('click', function() {
                    const productId = this.dataset.productId;
                    addToCart(productId);
                });
            });
            
            // Quick view buttons
            document.querySelectorAll('.quick-view').forEach(btn => {
                btn.addEventListener('click', function() {
                    const productId = this.dataset.productId;
                    quickViewProduct(productId);
                });
            });
            
            // Add to wishlist buttons
            document.querySelectorAll('.add-to-wishlist').forEach(btn => {
                btn.addEventListener('click', function() {
                    const productId = this.dataset.productId;
                    toggleWishlist(productId, this);
                });
            });
        }

        function toggleTheme() {
            const body = document.body;
            const currentTheme = body.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            body.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            // Update icon
            const icon = document.querySelector('.theme-toggle i');
            if (newTheme === 'dark') {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
            } else {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            }
            
            showToast(`Modo ${newTheme === 'dark' ? 'escuro' : 'claro'} ativado`, 'success');
        }

        async function startVoiceSearch() {
            if ('webkitSpeechRecognition' in window) {
                const recognition = new webkitSpeechRecognition();
                recognition.lang = 'pt-PT';
                recognition.continuous = false;
                recognition.interimResults = false;
                
                recognition.onstart = () => {
                    showToast('🎤 Ouvindo... fale agora', 'info');
                };
                
                recognition.onresult = (event) => {
                    const transcript = event.results[0][0].transcript;
                    document.getElementById('globalSearch').value = transcript;
                    showToast(`Pesquisando por: "${transcript}"`, 'success');
                    
                    // Submit form after 1 second
                    setTimeout(() => {
                        document.getElementById('searchForm').submit();
                    }, 1000);
                };
                
                recognition.onerror = (event) => {
                    showToast('Erro no reconhecimento de voz', 'error');
                };
                
                recognition.start();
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
            const form = e.target;
            const formData = new FormData(form);
            
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast('Inscrito na newsletter com sucesso!', 'success');
                    form.reset();
                } else {
                    showToast(data.message || 'Erro ao inscrever', 'error');
                }
            } catch (error) {
                showToast('Erro de conexão', 'error');
            }
        }

        function setupAuthModalListeners() {
            const authModal = document.getElementById('authModal');
            const loginTriggers = document.querySelectorAll('#loginTrigger, #loginTriggerMenu');
            const registerTriggers = document.querySelectorAll('#registerTrigger, #registerTriggerMenu');
            
            // Open login modal
            loginTriggers.forEach(trigger => {
                trigger?.addEventListener('click', (e) => {
                    e.preventDefault();
                    openAuthModal('login');
                });
            });
            
            // Open register modal
            registerTriggers.forEach(trigger => {
                trigger?.addEventListener('click', (e) => {
                    e.preventDefault();
                    openAuthModal('register');
                });
            });
            
            // Close modal
            authModal.querySelector('.close-modal').addEventListener('click', () => {
                authModal.style.display = 'none';
            });
            
            // Switch tabs
            authModal.querySelectorAll('.auth-tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    const tabName = tab.dataset.tab;
                    switchAuthTab(tabName);
                });
            });
        }

        function openAuthModal(tab) {
            const authModal = document.getElementById('authModal');
            authModal.style.display = 'block';
            switchAuthTab(tab);
        }

        function switchAuthTab(tab) {
            // Update tabs
            document.querySelectorAll('.auth-tab').forEach(t => {
                t.classList.toggle('active', t.dataset.tab === tab);
            });
            
            // Update forms
            document.querySelectorAll('.auth-form').forEach(form => {
                form.classList.toggle('active', form.id === `${tab}Form`);
            });
        }

        async function addToCart(productId, quantity = 1) {
            try {
                const response = await fetch('includes/add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        quantity: quantity
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast('Produto adicionado ao carrinho!', 'success');
                    updateCartCount(data.cart_count);
                } else {
                    showToast(data.message || 'Erro ao adicionar ao carrinho', 'error');
                }
            } catch (error) {
                showToast('Erro de conexão', 'error');
            }
        }

        async function toggleWishlist(productId, button) {
            try {
                const response = await fetch('includes/toggle_wishlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    const icon = button.querySelector('i');
                    if (data.in_wishlist) {
                        icon.classList.remove('far');
                        icon.classList.add('fas');
                        showToast('Adicionado aos favoritos', 'success');
                    } else {
                        icon.classList.remove('fas');
                        icon.classList.add('far');
                        showToast('Removido dos favoritos', 'info');
                    }
                } else {
                    showToast(data.message || 'Erro ao atualizar favoritos', 'error');
                }
            } catch (error) {
                showToast('Erro de conexão', 'error');
            }
        }

        async function quickViewProduct(productId) {
            try {
                const response = await fetch(`includes/get_product_details.php?id=${productId}`);
                const data = await response.json();
                
                if (data.success) {
                    // Show quick view modal with product details
                    showQuickViewModal(data.product);
                } else {
                    showToast('Erro ao carregar detalhes do produto', 'error');
                }
            } catch (error) {
                showToast('Erro de conexão', 'error');
            }
        }

        function filterProductsByCategory(category) {
            const products = document.querySelectorAll('.product-card');
            const tabButtons = document.querySelectorAll('.tab-btn');
            
            // Update active tab
            tabButtons.forEach(btn => {
                btn.classList.toggle('active', btn.dataset.category === category);
            });
            
            // Filter products
            products.forEach(product => {
                if (category === 'all' || product.dataset.category === category) {
                    product.style.display = 'block';
                    setTimeout(() => {
                        product.style.opacity = '1';
                        product.style.transform = 'translateY(0)';
                    }, 100);
                } else {
                    product.style.opacity = '0';
                    product.style.transform = 'translateY(20px)';
                    setTimeout(() => {
                        product.style.display = 'none';
                    }, 300);
                }
            });
        }

        function updateCartCount(count) {
            const cartBtn = document.getElementById('cartBtn');
            if (cartBtn) {
                cartBtn.setAttribute('data-count', count);
            }
            
            // Update all cart count elements
            document.querySelectorAll('.cart-count').forEach(el => {
                el.textContent = count;
            });
        }

        async function checkNewNotifications() {
            try {
                const response = await fetch('includes/check_notifications.php');
                const data = await response.json();
                
                if (data.has_new) {
                    showToast('Nova notificação recebida', 'info');
                    updateNotificationCount(data.unread_count);
                }
            } catch (error) {
                console.error('Erro ao verificar notificações:', error);
            }
        }

        function updateNotificationCount(count) {
            const notificationBtn = document.getElementById('notificationsBtn');
            if (notificationBtn) {
                notificationBtn.setAttribute('data-count', count);
            }
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            if (!container) return;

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
            
            // Show animation
            setTimeout(() => {
                toast.classList.add('show');
            }, 10);
            
            // Close toast
            toast.querySelector('.toast-close').addEventListener('click', () => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            });
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.classList.remove('show');
                    setTimeout(() => toast.remove(), 300);
                }
            }, 5000);
        }

        function getToastIcon(type) {
            const icons = {
                success: 'check-circle',
                error: 'exclamation-circle',
                warning: 'exclamation-triangle',
                info: 'info-circle'
            };
            return icons[type] || 'bell';
        }

        // Load saved theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.body.setAttribute('data-theme', savedTheme);
        
        if (savedTheme === 'dark') {
            const icon = document.querySelector('.theme-toggle i');
            icon.classList.remove('fa-sun');
            icon.classList.add('fa-moon');
        }

        // Handle scroll for back to top button
        window.addEventListener('scroll', () => {
            const backToTop = document.getElementById('backToTop');
            const header = document.querySelector('.header');
            
            if (backToTop) {
                if (window.scrollY > 300) {
                    backToTop.classList.add('visible');
                } else {
                    backToTop.classList.remove('visible');
                }
            }
            
            if (header) {
                if (window.scrollY > 50) {
                    header.classList.add('scrolled');
                } else {
                    header.classList.remove('scrolled');
                }
            }
        });
    </script>
</body>
</html>

<?php
// Função auxiliar para calcular tempo decorrido
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'ano',
        'm' => 'mês',
        'w' => 'semana',
        'd' => 'dia',
        'h' => 'hora',
        'i' => 'minuto',
        's' => 'segundo',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' atrás' : 'agora mesmo';
}
?>