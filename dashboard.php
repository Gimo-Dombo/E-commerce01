<?php
// dashboard.php
require_once 'includes/auth.php';

// Verificar autenticação
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Obter estatísticas do usuário
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

$stats = [
    'total_pedidos' => 0,
    'pedidos_pendentes' => 0,
    'total_gasto' => 0,
    'favoritos' => 0
];

if ($conn) {
    // Estatísticas para clientes
    if ($user_type == 'cliente') {
        $query = "SELECT COUNT(*) as total, 
                         SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
                         SUM(total) as gasto_total 
                  FROM pedidos WHERE usuario_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $pedidos_stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stats['total_pedidos'] = $pedidos_stats['total'] ?? 0;
        $stats['pedidos_pendentes'] = $pedidos_stats['pendentes'] ?? 0;
        $stats['total_gasto'] = $pedidos_stats['gasto_total'] ?? 0;
        
        $query = "SELECT COUNT(*) as total FROM favoritos WHERE usuario_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $favoritos = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['favoritos'] = $favoritos['total'] ?? 0;
    }
    
    // Estatísticas para vendedores
    if ($user_type == 'vendedor') {
        $query = "SELECT COUNT(*) as total_produtos FROM produtos WHERE vendedor_id = :user_id AND status = 'ativo'";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $produtos = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_produtos'] = $produtos['total_produtos'] ?? 0;
        
        $query = "SELECT COUNT(*) as total_pedidos, 
                         SUM(total) as receita_total 
                  FROM pedidos WHERE vendedor_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $pedidos = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_pedidos'] = $pedidos['total_pedidos'] ?? 0;
        $stats['receita_total'] = $pedidos['receita_total'] ?? 0;
        
        $query = "SELECT COUNT(*) as avaliacoes FROM avaliacoes a 
                  JOIN produtos p ON a.produto_id = p.id 
                  WHERE p.vendedor_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $avaliacoes = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_avaliacoes'] = $avaliacoes['avaliacoes'] ?? 0;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Xhalunga Inc.</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="dashboard-sidebar">
            <div class="sidebar-header">
                <div class="user-profile">
                    <img src="<?php echo $_SESSION['user_image'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['user_name']) . '&background=4CAF50&color=fff'; ?>" 
                         alt="<?php echo htmlspecialchars($_SESSION['user_name']); ?>">
                    <div class="user-info">
                        <h3><?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>
                        <p><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
                        <span class="user-badge <?php echo $_SESSION['user_type']; ?>">
                            <?php echo ucfirst($_SESSION['user_type']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <ul>
                    <li class="active"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="pedidos.php"><i class="fas fa-shopping-bag"></i> Meus Pedidos</a></li>
                    <li><a href="mensagens.php"><i class="fas fa-comments"></i> Mensagens</a></li>
                    <li><a href="favoritos.php"><i class="fas fa-heart"></i> Favoritos</a></li>
                    <li><a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a></li>
                    
                    <?php if ($user_type == 'vendedor'): ?>
                        <li class="divider">Minha Loja</li>
                        <li><a href="vendor/dashboard.php"><i class="fas fa-store"></i> Dashboard da Loja</a></li>
                        <li><a href="vendor/produtos.php"><i class="fas fa-box"></i> Meus Produtos</a></li>
                        <li><a href="vendor/pedidos.php"><i class="fas fa-clipboard-list"></i> Pedidos da Loja</a></li>
                        <li><a href="vendor/relatorios.php"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
                    <?php endif; ?>
                    
                    <li class="divider">Conta</li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="dashboard-main">
            <header class="dashboard-header">
                <div class="header-left">
                    <h1>Dashboard</h1>
                    <p>Bem-vindo de volta, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn-outline"><i class="fas fa-home"></i> Ir para Loja</a>
                    <?php if ($user_type == 'vendedor'): ?>
                        <a href="vendor/adicionar-produto.php" class="btn-primary"><i class="fas fa-plus"></i> Adicionar Produto</a>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <?php if ($user_type == 'cliente'): ?>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_pedidos']; ?></h3>
                            <p>Total de Pedidos</p>
                        </div>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['pedidos_pendentes']; ?></h3>
                            <p>Pedidos Pendentes</p>
                        </div>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-info">
                            <h3>MT <?php echo number_format($stats['total_gasto'], 2, ',', '.'); ?></h3>
                            <p>Total Gasto</p>
                        </div>
                    </div>
                    
                    <div class="stat-card info">
                        <div class="stat-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['favoritos']; ?></h3>
                            <p>Favoritos</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_produtos']; ?></h3>
                            <p>Produtos Ativos</p>
                        </div>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_pedidos']; ?></h3>
                            <p>Total de Pedidos</p>
                        </div>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-info">
                            <h3>MT <?php echo number_format($stats['receita_total'], 2, ',', '.'); ?></h3>
                            <p>Receita Total</p>
                        </div>
                    </div>
                    
                    <div class="stat-card info">
                        <div class="stat-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_avaliacoes']; ?></h3>
                            <p>Avaliações</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Activity -->
            <div class="dashboard-section">
                <h2>Atividade Recente</h2>
                <div class="activity-list">
                    <?php
                    if ($conn) {
                        if ($user_type == 'cliente') {
                            $query = "SELECT p.*, o.status as pedido_status, o.total as pedido_total 
                                     FROM pedidos o 
                                     JOIN produtos p ON o.produto_id = p.id 
                                     WHERE o.usuario_id = :user_id 
                                     ORDER BY o.criado_em DESC LIMIT 5";
                        } else {
                            $query = "SELECT p.*, o.status as pedido_status, o.total as pedido_total 
                                     FROM pedidos o 
                                     JOIN produtos p ON o.produto_id = p.id 
                                     WHERE o.vendedor_id = :user_id 
                                     ORDER BY o.criado_em DESC LIMIT 5";
                        }
                        
                        $stmt = $conn->prepare($query);
                        $stmt->bindParam(':user_id', $user_id);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            while ($activity = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo '<div class="activity-item">';
                                echo '<div class="activity-icon">';
                                echo '<i class="fas fa-shopping-cart"></i>';
                                echo '</div>';
                                echo '<div class="activity-content">';
                                echo '<h4>Pedido #' . $activity['id'] . '</h4>';
                                echo '<p>' . htmlspecialchars($activity['nome']) . '</p>';
                                echo '</div>';
                                echo '<div class="activity-meta">';
                                echo '<span class="status-badge ' . $activity['pedido_status'] . '">' . ucfirst($activity['pedido_status']) . '</span>';
                                echo '<span>MT ' . number_format($activity['pedido_total'], 2, ',', '.') . '</span>';
                                echo '</div>';
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="empty-state">';
                            echo '<i class="fas fa-clock"></i>';
                            echo '<p>Nenhuma atividade recente</p>';
                            echo '</div>';
                        }
                    }
                    ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Ações Rápidas</h2>
                <div class="actions-grid">
                    <a href="pedidos.php" class="action-card">
                        <i class="fas fa-shopping-bag"></i>
                        <span>Ver Meus Pedidos</span>
                    </a>
                    <a href="configuracoes.php" class="action-card">
                        <i class="fas fa-user-cog"></i>
                        <span>Editar Perfil</span>
                    </a>
                    <a href="mensagens.php" class="action-card">
                        <i class="fas fa-envelope"></i>
                        <span>Ver Mensagens</span>
                    </a>
                    <?php if ($user_type == 'vendedor'): ?>
                        <a href="vendor/adicionar-produto.php" class="action-card">
                            <i class="fas fa-plus-circle"></i>
                            <span>Adicionar Produto</span>
                        </a>
                    <?php else: ?>
                        <a href="favoritos.php" class="action-card">
                            <i class="fas fa-heart"></i>
                            <span>Meus Favoritos</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="js/dashboard.js"></script>
</body>
</html>