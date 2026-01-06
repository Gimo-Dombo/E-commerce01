<?php
// vendor/dashboard.php
require_once '../includes/auth.php';

// Verificar se é vendedor
if (!$auth->isLoggedIn() || $_SESSION['user_type'] !== 'vendedor') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Obter estatísticas da loja
require_once '../config/database.php';
$db = new Database();
$conn = $db->getConnection();

$store_stats = [
    'total_produtos' => 0,
    'produtos_ativos' => 0,
    'total_pedidos' => 0,
    'pedidos_pendentes' => 0,
    'receita_total' => 0,
    'receita_mensal' => 0,
    'avaliacao_media' => 0,
    'clientes' => 0
];

$recent_orders = [];
$top_products = [];

if ($conn) {
    try {
        // Obter ID da loja
        $query = "SELECT id, nome_loja, logo, status FROM lojas WHERE vendedor_id = :vendedor_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        $store = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$store) {
            header('Location: ../registro.php?tipo=vendedor');
            exit;
        }
        
        $store_id = $store['id'];
        
        // Estatísticas dos produtos
        $query = "SELECT COUNT(*) as total,
                         SUM(CASE WHEN status = 'ativo' THEN 1 ELSE 0 END) as ativos
                  FROM produtos WHERE vendedor_id = :vendedor_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        $produtos = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $store_stats['total_produtos'] = $produtos['total'] ?? 0;
        $store_stats['produtos_ativos'] = $produtos['ativos'] ?? 0;
        
        // Estatísticas dos pedidos
        $query = "SELECT COUNT(*) as total,
                         SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
                         SUM(total) as receita_total,
                         SUM(CASE WHEN MONTH(criado_em) = MONTH(CURRENT_DATE()) 
                                  AND YEAR(criado_em) = YEAR(CURRENT_DATE()) 
                                  THEN total ELSE 0 END) as receita_mensal
                  FROM pedidos WHERE vendedor_id = :vendedor_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        $pedidos = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $store_stats['total_pedidos'] = $pedidos['total'] ?? 0;
        $store_stats['pedidos_pendentes'] = $pedidos['pendentes'] ?? 0;
        $store_stats['receita_total'] = $pedidos['receita_total'] ?? 0;
        $store_stats['receita_mensal'] = $pedidos['receita_mensal'] ?? 0;
        
        // Avaliação média
        $query = "SELECT AVG(a.classificacao) as media
                  FROM avaliacoes a
                  JOIN produtos p ON a.produto_id = p.id
                  WHERE p.vendedor_id = :vendedor_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        $avaliacao = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $store_stats['avaliacao_media'] = round($avaliacao['media'] ?? 0, 1);
        
        // Total de clientes únicos
        $query = "SELECT COUNT(DISTINCT usuario_id) as clientes
                  FROM pedidos WHERE vendedor_id = :vendedor_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        $clientes = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $store_stats['clientes'] = $clientes['clientes'] ?? 0;
        
        // Pedidos recentes
        $query = "SELECT p.*, u.nome_completo, u.email, u.telefone
                  FROM pedidos p
                  JOIN usuarios u ON p.usuario_id = u.id
                  WHERE p.vendedor_id = :vendedor_id
                  ORDER BY p.criado_em DESC
                  LIMIT 5";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Produtos mais vendidos
        $query = "SELECT pr.nome, pr.preco, 
                         SUM(pi.quantidade) as quantidade_vendida,
                         SUM(pi.total) as receita_total,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = pr.id AND principal = 1 LIMIT 1) as imagem
                  FROM pedido_itens pi
                  JOIN produtos pr ON pi.produto_id = pr.id
                  JOIN pedidos pe ON pi.pedido_id = pe.id
                  WHERE pe.vendedor_id = :vendedor_id
                  GROUP BY pr.id
                  ORDER BY quantidade_vendida DESC
                  LIMIT 5";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        $top_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar dashboard do vendedor: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Minha Loja - Xhalunga Inc.</title>
    <link rel="stylesheet" href="../css/vendor-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.css">
</head>
<body>
    <div class="vendor-dashboard">
        <!-- Sidebar -->
        <aside class="vendor-sidebar">
            <div class="sidebar-header">
                <div class="store-info">
                    <div class="store-logo">
                        <img src="<?php echo $store['logo'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($store['nome_loja']) . '&background=2196F3&color=fff'; ?>" 
                             alt="<?php echo htmlspecialchars($store['nome_loja']); ?>">
                    </div>
                    <div class="store-details">
                        <h3><?php echo htmlspecialchars($store['nome_loja']); ?></h3>
                        <span class="store-status <?php echo $store['status']; ?>">
                            <?php echo ucfirst($store['status']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <ul>
                    <li class="active">
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="produtos.php">
                            <i class="fas fa-box"></i>
                            Produtos
                            <span class="badge"><?php echo $store_stats['total_produtos']; ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="pedidos.php">
                            <i class="fas fa-shopping-cart"></i>
                            Pedidos
                            <?php if ($store_stats['pedidos_pendentes'] > 0): ?>
                                <span class="badge pending"><?php echo $store_stats['pedidos_pendentes']; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="clientes.php">
                            <i class="fas fa-users"></i>
                            Clientes
                            <span class="badge"><?php echo $store_stats['clientes']; ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="mensagens.php">
                            <i class="fas fa-comments"></i>
                            Mensagens
                        </a>
                    </li>
                    <li>
                        <a href="avaliacoes.php">
                            <i class="fas fa-star"></i>
                            Avaliações
                        </a>
                    </li>
                    <li>
                        <a href="relatorios.php">
                            <i class="fas fa-chart-bar"></i>
                            Relatórios
                        </a>
                    </li>
                    <li>
                        <a href="configuracoes.php">
                            <i class="fas fa-cog"></i>
                            Configurações
                        </a>
                    </li>
                    <li class="divider"></li>
                    <li>
                        <a href="../dashboard.php">
                            <i class="fas fa-user"></i>
                            Minha Conta
                        </a>
                    </li>
                    <li>
                        <a href="../index.php" target="_blank">
                            <i class="fas fa-store"></i>
                            Ver Loja
                        </a>
                    </li>
                    <li>
                        <a href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            Sair
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="vendor-main">
            <!-- Header -->
            <header class="vendor-header">
                <div class="header-left">
                    <h1>Dashboard da Loja</h1>
                    <p>Bem-vindo de volta, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                </div>
                <div class="header-right">
                    <div class="header-actions">
                        <a href="adicionar-produto.php" class="btn-primary">
                            <i class="fas fa-plus"></i>
                            Adicionar Produto
                        </a>
                        <a href="pedidos.php" class="btn-secondary">
                            <i class="fas fa-eye"></i>
                            Ver Pedidos
                        </a>
                    </div>
                    <div class="header-date">
                        <i class="fas fa-calendar"></i>
                        <?php echo date('d/m/Y'); ?>
                    </div>
                </div>
            </header>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <h3>MT <?php echo number_format($store_stats['receita_total'], 2, ',', '.'); ?></h3>
                        <p>Receita Total</p>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i>
                        12%
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $store_stats['total_pedidos']; ?></h3>
                        <p>Total de Pedidos</p>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i>
                        8%
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $store_stats['produtos_ativos']; ?></h3>
                        <p>Produtos Ativos</p>
                    </div>
                    <div class="stat-trend down">
                        <i class="fas fa-arrow-down"></i>
                        3%
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $store_stats['clientes']; ?></h3>
                        <p>Clientes</p>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i>
                        15%
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Receita Mensal</h3>
                        <select id="chartPeriod">
                            <option value="30">Últimos 30 dias</option>
                            <option value="90">Últimos 3 meses</option>
                            <option value="365">Último ano</option>
                        </select>
                    </div>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Categorias de Produtos</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="categoriesChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="recent-orders">
                <div class="section-header">
                    <h3>Pedidos Recentes</h3>
                    <a href="pedidos.php" class="view-all">Ver todos</a>
                </div>
                
                <div class="orders-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Pedido #</th>
                                <th>Cliente</th>
                                <th>Data</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_orders)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <p>Nenhum pedido recente</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td>
                                            <a href="pedido.php?id=<?php echo $order['id']; ?>" class="order-number">
                                                #<?php echo $order['numero_pedido']; ?>
                                            </a>
                                        </td>
                                        <td>
                                            <div class="customer-info">
                                                <div class="customer-name"><?php echo htmlspecialchars($order['nome_completo']); ?></div>
                                                <div class="customer-email"><?php echo htmlspecialchars($order['email']); ?></div>
                                            </div>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($order['criado_em'])); ?></td>
                                        <td class="order-total">MT <?php echo number_format($order['total'], 2, ',', '.'); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="pedido.php?id=<?php echo $order['id']; ?>" class="btn-view" title="Ver detalhes">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($order['status'] === 'pendente'): ?>
                                                    <button class="btn-process" 
                                                            onclick="processOrder(<?php echo $order['id']; ?>)" 
                                                            title="Processar pedido">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Products -->
            <div class="top-products">
                <div class="section-header">
                    <h3>Produtos Mais Vendidos</h3>
                    <a href="produtos.php" class="view-all">Ver todos</a>
                </div>
                
                <div class="products-grid">
                    <?php if (empty($top_products)): ?>
                        <div class="empty-state">
                            <i class="fas fa-box"></i>
                            <p>Nenhum produto vendido ainda</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($top_products as $product): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <img src="<?php echo $product['imagem'] ?: '../images/default-product.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($product['nome']); ?>">
                                </div>
                                <div class="product-info">
                                    <h4><?php echo htmlspecialchars($product['nome']); ?></h4>
                                    <div class="product-stats">
                                        <div class="stat">
                                            <span class="stat-label">Vendidos:</span>
                                            <span class="stat-value"><?php echo $product['quantidade_vendida']; ?></span>
                                        </div>
                                        <div class="stat">
                                            <span class="stat-label">Receita:</span>
                                            <span class="stat-value">MT <?php echo number_format($product['receita_total'], 2, ',', '.'); ?></span>
                                        </div>
                                    </div>
                                    <div class="product-price">
                                        MT <?php echo number_format($product['preco'], 2, ',', '.'); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="quick-stats">
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-content">
                        <h4>Receita Hoje</h4>
                        <p class="stat-value">MT <?php echo number_format(0, 2, ',', '.'); ?></p>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-content">
                        <h4>Pedidos Hoje</h4>
                        <p class="stat-value">0</p>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div class="stat-content">
                        <h4>Visualizações</h4>
                        <p class="stat-value"><?php echo rand(50, 200); ?></p>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-content">
                        <h4>Avaliação Média</h4>
                        <p class="stat-value"><?php echo $store_stats['avaliacao_media']; ?>/5</p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script src="../js/vendor-dashboard.js"></script>
    
    <script>
        // Gráfico de receita
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul'],
                datasets: [{
                    label: 'Receita (MT)',
                    data: [12000, 19000, 15000, 25000, 22000, 30000, 28000],
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'MT ' + value.toLocaleString('pt-MZ');
                            }
                        }
                    }
                }
            }
        });
        
        // Gráfico de categorias
        const categoriesCtx = document.getElementById('categoriesChart').getContext('2d');
        const categoriesChart = new Chart(categoriesCtx, {
            type: 'doughnut',
            data: {
                labels: ['Eletrônicos', 'Moda', 'Casa', 'Beleza', 'Esportes'],
                datasets: [{
                    data: [30, 25, 20, 15, 10],
                    backgroundColor: [
                        '#4CAF50',
                        '#2196F3',
                        '#FF9800',
                        '#E91E63',
                        '#9C27B0'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
        
        // Atualizar gráfico quando período mudar
        document.getElementById('chartPeriod').addEventListener('change', function() {
            // Aqui você buscaria dados diferentes baseados no período
            console.log('Período alterado para:', this.value);
        });
        
        // Processar pedido
        function processOrder(orderId) {
            if (confirm('Deseja marcar este pedido como processado?')) {
                fetch('processar_pedido.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ order_id: orderId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erro ao processar pedido: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao processar pedido');
                });
            }
        }
        
        // Atualizar estatísticas em tempo real
        function updateRealTimeStats() {
            fetch('get_realtime_stats.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Atualizar elementos da interface
                        const todayRevenue = document.querySelector('.stat-item:nth-child(1) .stat-value');
                        const todayOrders = document.querySelector('.stat-item:nth-child(2) .stat-value');
                        
                        if (todayRevenue) todayRevenue.textContent = 'MT ' + data.today_revenue;
                        if (todayOrders) todayOrders.textContent = data.today_orders;
                    }
                });
        }
        
        // Atualizar a cada 30 segundos
        setInterval(updateRealTimeStats, 30000);
        
        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            updateRealTimeStats();
        });
    </script>
</body>
</html>