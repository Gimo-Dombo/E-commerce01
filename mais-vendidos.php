<?php
// mais-vendidos.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();
$page_title = "Mais Vendidos - Xhalunga Inc.";

// Período de vendas (últimos 30 dias por padrão)
$period = $_GET['period'] ?? '30';
$valid_periods = ['7', '30', '90', '365', 'all'];
$period = in_array($period, $valid_periods) ? $period : '30';

// Filtros
$filters = [
    'categoria' => $_GET['categoria'] ?? '',
    'ordenar' => $_GET['ordenar'] ?? 'vendas',
    'search' => $_GET['search'] ?? ''
];

// Conectar ao banco
$db = new Database();
$conn = $db->getConnection();

$products = [];
$total_products = 0;

if ($conn) {
    try {
        // Construir query base para produtos mais vendidos
        $query = "SELECT 
                         p.*,
                         c.nome as categoria_nome,
                         l.nome_loja,
                         l.logo as loja_logo,
                         l.verificada as loja_verificada,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem,
                         (SELECT COUNT(*) FROM avaliacoes a WHERE a.produto_id = p.id) as total_avaliacoes,
                         (SELECT AVG(classificacao) FROM avaliacoes a WHERE a.produto_id = p.id) as media_avaliacao,
                         COALESCE(SUM(pi.quantidade), 0) as total_vendido,
                         COALESCE(SUM(pi.total), 0) as receita_total
                  FROM produtos p
                  JOIN categorias c ON p.categoria_id = c.id
                  JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  LEFT JOIN pedido_itens pi ON p.id = pi.produto_id
                  LEFT JOIN pedidos ped ON pi.pedido_id = ped.id
                  WHERE p.status = 'ativo'";
        
        // Adicionar filtro de período
        if ($period !== 'all') {
            $query .= " AND ped.criado_em >= DATE_SUB(NOW(), INTERVAL :period DAY)";
        }
        
        // Adicionar outros filtros
        $params = [];
        if ($period !== 'all') {
            $params[':period'] = $period;
        }
        
        if (!empty($filters['categoria'])) {
            $query .= " AND p.categoria_id = :categoria";
            $params[':categoria'] = $filters['categoria'];
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (p.nome LIKE :search OR p.descricao LIKE :search)";
            $params[':search'] = "%{$filters['search']}%";
        }
        
        // Agrupar por produto
        $query .= " GROUP BY p.id
                    HAVING total_vendido > 0";
        
        // Ordenação
        switch ($filters['ordenar']) {
            case 'receita':
                $query .= " ORDER BY receita_total DESC";
                break;
            case 'avaliacao':
                $query .= " ORDER BY media_avaliacao DESC";
                break;
            case 'recentes':
                $query .= " ORDER BY p.criado_em DESC";
                break;
            default:
                $query .= " ORDER BY total_vendido DESC";
        }
        
        $query .= " LIMIT 50"; // Limitar a 50 produtos mais vendidos
        
        // Preparar e executar
        $stmt = $conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total_products = count($products);
        
        // Buscar categorias para filtros
        $query = "SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome";
        $stmt = $conn->query($query);
        $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar mais vendidos: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/best-sellers.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb-list">
                    <li><a href="index.php"><i class="fas fa-home"></i> Início</a></li>
                    <li class="active">Mais Vendidos</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="best-sellers-page">
        <div class="container">
            <!-- Header da Página -->
            <div class="page-header">
                <h1><i class="fas fa-crown"></i> Mais Vendidos</h1>
                <p>Os produtos mais populares do marketplace</p>
                <div class="header-stats">
                    <div class="stat">
                        <i class="fas fa-chart-line"></i>
                        <span>Top 50 Produtos</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-shopping-cart"></i>
                        <span><?php echo number_format(array_sum(array_column($products, 'total_vendido')), 0, ',', '.'); ?> Unidades Vendidas</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>MT <?php echo number_format(array_sum(array_column($products, 'receita_total')), 2, ',', '.'); ?> em Vendas</span>
                    </div>
                </div>
            </div>
            
            <!-- Período e Filtros -->
            <div class="period-filters">
                <div class="period-tabs">
                    <a href="?period=7<?php echo !empty($filters['categoria']) ? '&categoria=' . $filters['categoria'] : ''; ?>" 
                       class="period-tab <?php echo $period == '7' ? 'active' : ''; ?>">
                        Últimos 7 dias
                    </a>
                    <a href="?period=30<?php echo !empty($filters['categoria']) ? '&categoria=' . $filters['categoria'] : ''; ?>" 
                       class="period-tab <?php echo $period == '30' ? 'active' : ''; ?>">
                        Últimos 30 dias
                    </a>
                    <a href="?period=90<?php echo !empty($filters['categoria']) ? '&categoria=' . $filters['categoria'] : ''; ?>" 
                       class="period-tab <?php echo $period == '90' ? 'active' : ''; ?>">
                        Últimos 3 meses
                    </a>
                    <a href="?period=365<?php echo !empty($filters['categoria']) ? '&categoria=' . $filters['categoria'] : ''; ?>" 
                       class="period-tab <?php echo $period == '365' ? 'active' : ''; ?>">
                        Último ano
                    </a>
                    <a href="?period=all<?php echo !empty($filters['categoria']) ? '&categoria=' . $filters['categoria'] : ''; ?>" 
                       class="period-tab <?php echo $period == 'all' ? 'active' : ''; ?>">
                        Todos os tempos
                    </a>
                </div>
                
                <div class="filters-section">
                    <form method="GET" class="filters-form">
                        <input type="hidden" name="period" value="<?php echo $period; ?>">
                        
                        <div class="filters-grid">
                            <!-- Pesquisa -->
                            <div class="filter-group">
                                <div class="search-box">
                                    <i class="fas fa-search"></i>
                                    <input type="text" 
                                           name="search" 
                                           placeholder="Pesquisar produtos..."
                                           value="<?php echo htmlspecialchars($filters['search']); ?>">
                                </div>
                            </div>
                            
                            <!-- Categoria -->
                            <div class="filter-group">
                                <select name="categoria">
                                    <option value="">Todas Categorias</option>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"
                                                <?php echo $filters['categoria'] == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Ordenação -->
                            <div class="filter-group">
                                <select name="ordenar">
                                    <option value="vendas" <?php echo $filters['ordenar'] == 'vendas' ? 'selected' : ''; ?>>Mais Vendidos</option>
                                    <option value="receita" <?php echo $filters['ordenar'] == 'receita' ? 'selected' : ''; ?>>Maior Receita</option>
                                    <option value="avaliacao" <?php echo $filters['ordenar'] == 'avaliacao' ? 'selected' : ''; ?>>Melhor Avaliação</option>
                                    <option value="recentes" <?php echo $filters['ordenar'] == 'recentes' ? 'selected' : ''; ?>>Mais Recentes</option>
                                </select>
                            </div>
                            
                            <!-- Botões -->
                            <div class="filter-actions">
                                <button type="submit" class="btn-filter">
                                    <i class="fas fa-filter"></i>
                                    Filtrar
                                </button>
                                <a href="mais-vendidos.php" class="btn-clear">
                                    <i class="fas fa-times"></i>
                                    Limpar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Top 10 Produtos -->
            <div class="top-products-section">
                <div class="section-header">
                    <h2><i class="fas fa-trophy"></i> Top 10 Mais Vendidos</h2>
                    <div class="ranking-toggle">
                        <button class="toggle-btn active" data-metric="quantity">
                            <i class="fas fa-box"></i>
                            Por Quantidade
                        </button>
                        <button class="toggle-btn" data-metric="revenue">
                            <i class="fas fa-money-bill-wave"></i>
                            Por Receita
                        </button>
                    </div>
                </div>
                
                <div class="top-products-list" id="topProducts">
                    <?php if (empty($products)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <h3>Nenhum dado de vendas disponível</h3>
                            <p>Os dados serão atualizados conforme as vendas ocorrem</p>
                        </div>
                    <?php else: ?>
                        <?php 
                        // Ordenar para o top 10 por quantidade
                        $top_products = $products;
                        usort($top_products, function($a, $b) {
                            return $b['total_vendido'] - $a['total_vendido'];
                        });
                        $top_products = array_slice($top_products, 0, 10);
                        
                        foreach ($top_products as $index => $product):
                        ?>
                            <div class="top-product-item" data-rank="<?php echo $index + 1; ?>">
                                <!-- Ranking -->
                                <div class="product-rank">
                                    <span class="rank-number"><?php echo $index + 1; ?></span>
                                    <div class="rank-change">
                                        <?php if ($index == 0): ?>
                                            <i class="fas fa-crown gold"></i>
                                        <?php elseif ($index == 1): ?>
                                            <i class="fas fa-crown silver"></i>
                                        <?php elseif ($index == 2): ?>
                                            <i class="fas fa-crown bronze"></i>
                                        <?php else: ?>
                                            <i class="fas fa-chart-line"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Imagem -->
                                <div class="product-image">
                                    <a href="produto.php?id=<?php echo $product['id']; ?>">
                                        <img src="<?php echo $product['imagem'] ?: 'images/default-product.jpg'; ?>" 
                                             alt="<?php echo htmlspecialchars($product['nome']); ?>">
                                    </a>
                                </div>
                                
                                <!-- Info -->
                                <div class="product-info">
                                    <div class="product-header">
                                        <h3 class="product-title">
                                            <a href="produto.php?id=<?php echo $product['id']; ?>">
                                                <?php echo htmlspecialchars($product['nome']); ?>
                                            </a>
                                        </h3>
                                        <div class="product-store">
                                            <?php echo htmlspecialchars($product['nome_loja']); ?>
                                            <?php if ($product['loja_verificada']): ?>
                                                <span class="verified-badge">
                                                    <i class="fas fa-check-circle"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Estatísticas de Vendas -->
                                    <div class="sales-stats">
                                        <div class="stat-item">
                                            <i class="fas fa-box"></i>
                                            <span><?php echo number_format($product['total_vendido'], 0, ',', '.'); ?> vendidos</span>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-money-bill-wave"></i>
                                            <span>MT <?php echo number_format($product['receita_total'], 2, ',', '.'); ?></span>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-star"></i>
                                            <span><?php echo number_format($product['media_avaliacao'] ?? 0, 1, ',', '.'); ?> (<?php echo $product['total_avaliacoes']; ?>)</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Preço -->
                                    <div class="product-price">
                                        <span class="current-price">
                                            MT <?php echo number_format($product['preco'], 2, ',', '.'); ?>
                                        </span>
                                        <?php if ($product['preco_original'] && $product['preco_original'] > $product['preco']): ?>
                                            <span class="original-price">
                                                MT <?php echo number_format($product['preco_original'], 2, ',', '.'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Ações -->
                                <div class="product-actions">
                                    <button class="btn-add-to-cart" 
                                            data-product-id="<?php echo $product['id']; ?>"
                                            onclick="addToCart(this)">
                                        <i class="fas fa-shopping-cart"></i>
                                        Comprar
                                    </button>
                                    <button class="btn-wishlist" 
                                            data-product-id="<?php echo $product['id']; ?>"
                                            onclick="toggleWishlist(this)">
                                        <i class="far fa-heart"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Lista Completa de Produtos -->
            <div class="all-products-section">
                <div class="section-header">
                    <h2><i class="fas fa-list-ol"></i> Lista Completa</h2>
                    <span class="total-count"><?php echo $total_products; ?> produtos</span>
                </div>
                
                <div class="products-table">
                    <?php if (empty($products)): ?>
                        <div class="empty-state">
                            <p>Nenhum produto encontrado para este período</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Produto</th>
                                    <th>Categoria</th>
                                    <th>Loja</th>
                                    <th>Vendidos</th>
                                    <th>Receita</th>
                                    <th>Avaliação</th>
                                    <th>Preço</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $index => $product): ?>
                                    <tr>
                                        <td class="rank-cell">
                                            <span class="rank-number"><?php echo $index + 1; ?></span>
                                        </td>
                                        <td class="product-cell">
                                            <div class="product-info-compact">
                                                <div class="product-image">
                                                    <img src="<?php echo $product['imagem'] ?: 'images/default-product.jpg'; ?>" 
                                                         alt="<?php echo htmlspecialchars($product['nome']); ?>">
                                                </div>
                                                <div class="product-details">
                                                    <h4>
                                                        <a href="produto.php?id=<?php echo $product['id']; ?>">
                                                            <?php echo htmlspecialchars($product['nome']); ?>
                                                        </a>
                                                    </h4>
                                                    <div class="product-meta">
                                                        <?php if ($product['total_vendido'] > 0): ?>
                                                            <span class="sales-badge">
                                                                <i class="fas fa-fire"></i>
                                                                Em alta
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($product['categoria_nome']); ?>
                                        </td>
                                        <td class="store-cell">
                                            <div class="store-info-compact">
                                                <div class="store-logo">
                                                    <img src="<?php echo $product['loja_logo'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($product['nome_loja']) . '&background=2196F3&color=fff'; ?>" 
                                                         alt="<?php echo htmlspecialchars($product['nome_loja']); ?>">
                                                </div>
                                                <span><?php echo htmlspecialchars($product['nome_loja']); ?></span>
                                            </div>
                                        </td>
                                        <td class="sales-cell">
                                            <div class="sales-count">
                                                <i class="fas fa-box"></i>
                                                <?php echo number_format($product['total_vendido'], 0, ',', '.'); ?>
                                            </div>
                                        </td>
                                        <td class="revenue-cell">
                                            <div class="revenue-amount">
                                                <i class="fas fa-money-bill-wave"></i>
                                                MT <?php echo number_format($product['receita_total'], 2, ',', '.'); ?>
                                            </div>
                                        </td>
                                        <td class="rating-cell">
                                            <?php if ($product['media_avaliacao']): ?>
                                                <div class="rating-stars">
                                                    <?php
                                                    $rating = round($product['media_avaliacao']);
                                                    for ($i = 1; $i <= 5; $i++) {
                                                        if ($i <= $rating) {
                                                            echo '<i class="fas fa-star"></i>';
                                                        } else {
                                                            echo '<i class="far fa-star"></i>';
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                                <div class="rating-value">
                                                    <?php echo number_format($product['media_avaliacao'], 1, ',', '.'); ?>
                                                    <small>(<?php echo $product['total_avaliacoes']; ?>)</small>
                                                </div>
                                            <?php else: ?>
                                                <span class="no-rating">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="price-cell">
                                            <div class="price-amount">
                                                MT <?php echo number_format($product['preco'], 2, ',', '.'); ?>
                                            </div>
                                            <?php if ($product['preco_original'] && $product['preco_original'] > $product['preco']): ?>
                                                <div class="original-price">
                                                    MT <?php echo number_format($product['preco_original'], 2, ',', '.'); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="actions-cell">
                                            <div class="table-actions">
                                                <button class="btn-table-action" 
                                                        data-product-id="<?php echo $product['id']; ?>"
                                                        onclick="addToCart(this)">
                                                    <i class="fas fa-shopping-cart"></i>
                                                </button>
                                                <button class="btn-table-action" 
                                                        data-product-id="<?php echo $product['id']; ?>"
                                                        onclick="toggleWishlist(this)">
                                                    <i class="far fa-heart"></i>
                                                </button>
                                                <a href="produto.php?id=<?php echo $product['id']; ?>" 
                                                   class="btn-table-action">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Insights e Estatísticas -->
            <div class="insights-section">
                <div class="section-header">
                    <h2><i class="fas fa-chart-pie"></i> Insights das Vendas</h2>
                </div>
                
                <div class="insights-grid">
                    <div class="insight-card">
                        <div class="insight-icon">
                            <i class="fas fa-boxes"></i>
                        </div>
                        <div class="insight-content">
                            <h3>Categoria Mais Popular</h3>
                            <p class="insight-value">
                                <?php
                                if (!empty($products)) {
                                    $category_counts = [];
                                    foreach ($products as $product) {
                                        $category = $product['categoria_nome'];
                                        if (!isset($category_counts[$category])) {
                                            $category_counts[$category] = 0;
                                        }
                                        $category_counts[$category] += $product['total_vendido'];
                                    }
                                    
                                    if (!empty($category_counts)) {
                                        arsort($category_counts);
                                        $top_category = array_key_first($category_counts);
                                        echo htmlspecialchars($top_category);
                                    } else {
                                        echo 'N/A';
                                    }
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </p>
                            <p class="insight-desc">Categoria com mais unidades vendidas</p>
                        </div>
                    </div>
                    
                    <div class="insight-card">
                        <div class="insight-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <div class="insight-content">
                            <h3>Loja Top</h3>
                            <p class="insight-value">
                                <?php
                                if (!empty($products)) {
                                    $store_counts = [];
                                    foreach ($products as $product) {
                                        $store = $product['nome_loja'];
                                        if (!isset($store_counts[$store])) {
                                            $store_counts[$store] = 0;
                                        }
                                        $store_counts[$store] += $product['total_vendido'];
                                    }
                                    
                                    if (!empty($store_counts)) {
                                        arsort($store_counts);
                                        $top_store = array_key_first($store_counts);
                                        echo htmlspecialchars($top_store);
                                    } else {
                                        echo 'N/A';
                                    }
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </p>
                            <p class="insight-desc">Loja com mais produtos vendidos</p>
                        </div>
                    </div>
                    
                    <div class="insight-card">
                        <div class="insight-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="insight-content">
                            <h3>Ticket Médio</h3>
                            <p class="insight-value">
                                MT <?php
                                if (!empty($products) && array_sum(array_column($products, 'total_vendido')) > 0) {
                                    echo number_format(
                                        array_sum(array_column($products, 'receita_total')) / 
                                        array_sum(array_column($products, 'total_vendido')), 
                                        2, ',', '.'
                                    );
                                } else {
                                    echo '0,00';
                                }
                                ?>
                            </p>
                            <p class="insight-desc">Valor médio por produto vendido</p>
                        </div>
                    </div>
                    
                    <div class="insight-card">
                        <div class="insight-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="insight-content">
                            <h3>Crescimento</h3>
                            <p class="insight-value">
                                <?php
                                // Simulação de crescimento
                                echo '+15%';
                                ?>
                            </p>
                            <p class="insight-desc">Em relação ao período anterior</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Alternar entre quantidade e receita
        document.querySelectorAll('.ranking-toggle .toggle-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const metric = this.dataset.metric;
                
                // Atualizar botões ativos
                document.querySelectorAll('.ranking-toggle .toggle-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Ordenar produtos
                sortTopProducts(metric);
            });
        });
        
        // Ordenar produtos top
        function sortTopProducts(metric) {
            const container = document.getElementById('topProducts');
            const items = Array.from(container.querySelectorAll('.top-product-item'));
            
            items.sort((a, b) => {
                const aValue = getProductValue(a, metric);
                const bValue = getProductValue(b, metric);
                return bValue - aValue;
            });
            
            // Reordenar
            items.forEach((item, index) => {
                container.appendChild(item);
                
                // Atualizar ranking
                const rankNumber = item.querySelector('.rank-number');
                rankNumber.textContent = index + 1;
                
                // Atualizar ícone de ranking
                const rankIcon = item.querySelector('.rank-change i');
                rankIcon.className = 'fas';
                
                if (index === 0) {
                    rankIcon.classList.add('fa-crown', 'gold');
                } else if (index === 1) {
                    rankIcon.classList.add('fa-crown', 'silver');
                } else if (index === 2) {
                    rankIcon.classList.add('fa-crown', 'bronze');
                } else {
                    rankIcon.classList.add('fa-chart-line');
                }
            });
        }
        
        // Obter valor do produto baseado na métrica
        function getProductValue(item, metric) {
            if (metric === 'quantity') {
                const text = item.querySelector('.sales-stats .stat-item:nth-child(1) span').textContent;
                return parseInt(text.replace(/\./g, ''));
            } else {
                const text = item.querySelector('.sales-stats .stat-item:nth-child(2) span').textContent;
                return parseFloat(text.replace('MT ', '').replace('.', '').replace(',', '.'));
            }
        }
        
        // Adicionar ao carrinho
        function addToCart(button) {
            const productId = button.dataset.productId;
            
            fetch('includes/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ product_id: productId, quantity: 1 })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Produto adicionado ao carrinho!', 'success');
                    updateCartCount(data.cart_count);
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro ao adicionar ao carrinho', 'error');
            });
        }
        
        // Toggle wishlist
        function toggleWishlist(button) {
            const productId = button.dataset.productId;
            const isInWishlist = button.classList.contains('active');
            
            fetch('includes/toggle_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ product_id: productId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (isInWishlist) {
                        button.classList.remove('active');
                        button.innerHTML = '<i class="far fa-heart"></i>';
                        button.title = 'Adicionar à lista de desejos';
                    } else {
                        button.classList.add('active');
                        button.innerHTML = '<i class="fas fa-heart"></i>';
                        button.title = 'Remover da lista de desejos';
                    }
                    
                    showNotification(data.message, 'success');
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro ao atualizar lista de desejos', 'error');
            });
        }
        
        // Atualizar contador do carrinho
        function updateCartCount(count) {
            const cartCountElement = document.getElementById('cartCount');
            if (cartCountElement) {
                cartCountElement.textContent = count;
            }
        }
        
        // Mostrar notificação
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.classList.add('fade-out');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
        
        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            // Verificar wishlist status
            <?php if ($isLoggedIn): ?>
                const productIds = Array.from(document.querySelectorAll('.btn-wishlist, .btn-table-action[data-product-id]'))
                    .map(btn => btn.dataset.productId)
                    .filter(id => id);
                
                const uniqueProductIds = [...new Set(productIds)];
                
                if (uniqueProductIds.length > 0) {
                    fetch('includes/check_wishlist.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ product_ids: uniqueProductIds })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            data.in_wishlist.forEach(productId => {
                                const buttons = document.querySelectorAll(`.btn-wishlist[data-product-id="${productId}"], .btn-table-action[data-product-id="${productId}"]`);
                                buttons.forEach(button => {
                                    if (button.classList.contains('btn-wishlist') || button.classList.contains('btn-table-action')) {
                                        button.classList.add('active');
                                        button.innerHTML = '<i class="fas fa-heart"></i>';
                                        button.title = 'Remover da lista de desejos';
                                    }
                                });
                            });
                        }
                    });
                }
            <?php endif; ?>
        });
    </script>
</body>
</html>