<?php
// ofertas.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();
$page_title = "Ofertas Especiais - Xhalunga Inc.";

// Configuração de paginação
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 16;
$offset = ($page - 1) * $items_per_page;

// Filtros
$filters = [
    'categoria' => $_GET['categoria'] ?? '',
    'preco_min' => $_GET['preco_min'] ?? '',
    'preco_max' => $_GET['preco_max'] ?? '',
    'desconto' => $_GET['desconto'] ?? '',
    'ordenar' => $_GET['ordenar'] ?? 'recentes',
    'search' => $_GET['search'] ?? ''
];

// Conectar ao banco
$db = new Database();
$conn = $db->getConnection();

$products = [];
$total_products = 0;
$total_pages = 1;

if ($conn) {
    try {
        // Construir query base
        $query = "SELECT SQL_CALC_FOUND_ROWS 
                         p.*,
                         c.nome as categoria_nome,
                         l.nome_loja,
                         l.logo as loja_logo,
                         l.verificada as loja_verificada,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem,
                         (SELECT COUNT(*) FROM avaliacoes a WHERE a.produto_id = p.id) as total_avaliacoes,
                         (SELECT AVG(classificacao) FROM avaliacoes a WHERE a.produto_id = p.id) as media_avaliacao,
                         ((p.preco_original - p.preco) / p.preco_original * 100) as percentual_desconto
                  FROM produtos p
                  JOIN categorias c ON p.categoria_id = c.id
                  JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  WHERE p.status = 'ativo'
                  AND p.preco_original > p.preco
                  AND p.preco_original IS NOT NULL";
        
        // Adicionar filtros
        $params = [];
        
        if (!empty($filters['categoria'])) {
            $query .= " AND p.categoria_id = :categoria";
            $params[':categoria'] = $filters['categoria'];
        }
        
        if (!empty($filters['preco_min']) && is_numeric($filters['preco_min'])) {
            $query .= " AND p.preco >= :preco_min";
            $params[':preco_min'] = floatval($filters['preco_min']);
        }
        
        if (!empty($filters['preco_max']) && is_numeric($filters['preco_max'])) {
            $query .= " AND p.preco <= :preco_max";
            $params[':preco_max'] = floatval($filters['preco_max']);
        }
        
        if (!empty($filters['desconto'])) {
            switch ($filters['desconto']) {
                case '10-30':
                    $query .= " AND ((p.preco_original - p.preco) / p.preco_original * 100) BETWEEN 10 AND 30";
                    break;
                case '31-50':
                    $query .= " AND ((p.preco_original - p.preco) / p.preco_original * 100) BETWEEN 31 AND 50";
                    break;
                case '51-70':
                    $query .= " AND ((p.preco_original - p.preco) / p.preco_original * 100) BETWEEN 51 AND 70";
                    break;
                case '71':
                    $query .= " AND ((p.preco_original - p.preco) / p.preco_original * 100) >= 71";
                    break;
            }
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (p.nome LIKE :search OR p.descricao LIKE :search)";
            $params[':search'] = "%{$filters['search']}%";
        }
        
        // Ordenação
        switch ($filters['ordenar']) {
            case 'desconto':
                $query .= " ORDER BY percentual_desconto DESC";
                break;
            case 'preco_asc':
                $query .= " ORDER BY p.preco ASC";
                break;
            case 'preco_desc':
                $query .= " ORDER BY p.preco DESC";
                break;
            case 'avaliacao':
                $query .= " ORDER BY media_avaliacao DESC";
                break;
            default:
                $query .= " ORDER BY p.criado_em DESC";
        }
        
        // Paginação
        $query .= " LIMIT :limit OFFSET :offset";
        
        // Preparar e executar
        $stmt = $conn->prepare($query);
        
        foreach ($params as $key => $value) {
            if (is_float($value)) {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        
        $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obter total
        $stmt = $conn->query("SELECT FOUND_ROWS()");
        $total_products = $stmt->fetchColumn();
        $total_pages = ceil($total_products / $items_per_page);
        
        // Buscar categorias para filtros
        $query = "SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome";
        $stmt = $conn->query($query);
        $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar ofertas: " . $e->getMessage());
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
    <link rel="stylesheet" href="css/offers.css">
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
                    <li class="active">Ofertas</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="offers-page">
        <div class="container">
            <!-- Header da Página -->
            <div class="page-header">
                <h1><i class="fas fa-bolt"></i> Ofertas Especiais</h1>
                <p>Encontre os melhores descontos do marketplace</p>
                <div class="header-stats">
                    <div class="stat">
                        <i class="fas fa-tag"></i>
                        <span><?php echo number_format($total_products, 0, ',', '.'); ?> Ofertas</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-percentage"></i>
                        <span>Até 80% OFF</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-clock"></i>
                        <span>Ofertas Limitadas</span>
                    </div>
                </div>
            </div>
            
            <!-- Banner de Ofertas Flash -->
            <div class="flash-banner">
                <div class="flash-content">
                    <h2><i class="fas fa-fire"></i> Ofertas Relâmpago</h2>
                    <p>Descontos que acabam em breve! Aproveite agora</p>
                    <div class="countdown" id="flashCountdown">
                        <div class="countdown-item">
                            <span class="countdown-value hours">24</span>
                            <span class="countdown-label">Horas</span>
                        </div>
                        <div class="countdown-item">
                            <span class="countdown-value minutes">00</span>
                            <span class="countdown-label">Minutos</span>
                        </div>
                        <div class="countdown-item">
                            <span class="countdown-value seconds">00</span>
                            <span class="countdown-label">Segundos</span>
                        </div>
                    </div>
                </div>
                <a href="#flash-deals" class="btn-flash">
                    Ver Ofertas
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <!-- Filtros e Ordenação -->
            <div class="filters-section">
                <form method="GET" class="filters-form">
                    <div class="filters-grid">
                        <!-- Pesquisa -->
                        <div class="filter-group">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" 
                                       name="search" 
                                       placeholder="Pesquisar ofertas..."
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
                        
                        <!-- Faixa de Preço -->
                        <div class="filter-group price-range">
                            <input type="number" 
                                   name="preco_min" 
                                   placeholder="Preço mínimo"
                                   value="<?php echo htmlspecialchars($filters['preco_min']); ?>"
                                   min="0">
                            <span>até</span>
                            <input type="number" 
                                   name="preco_max" 
                                   placeholder="Preço máximo"
                                   value="<?php echo htmlspecialchars($filters['preco_max']); ?>"
                                   min="0">
                        </div>
                        
                        <!-- Percentual de Desconto -->
                        <div class="filter-group">
                            <select name="desconto">
                                <option value="">Todos Descontos</option>
                                <option value="10-30" <?php echo $filters['desconto'] == '10-30' ? 'selected' : ''; ?>>10% - 30% OFF</option>
                                <option value="31-50" <?php echo $filters['desconto'] == '31-50' ? 'selected' : ''; ?>>31% - 50% OFF</option>
                                <option value="51-70" <?php echo $filters['desconto'] == '51-70' ? 'selected' : ''; ?>>51% - 70% OFF</option>
                                <option value="71" <?php echo $filters['desconto'] == '71' ? 'selected' : ''; ?>>+70% OFF</option>
                            </select>
                        </div>
                        
                        <!-- Ordenação -->
                        <div class="filter-group">
                            <select name="ordenar">
                                <option value="recentes" <?php echo $filters['ordenar'] == 'recentes' ? 'selected' : ''; ?>>Mais Recentes</option>
                                <option value="desconto" <?php echo $filters['ordenar'] == 'desconto' ? 'selected' : ''; ?>>Maior Desconto</option>
                                <option value="preco_asc" <?php echo $filters['ordenar'] == 'preco_asc' ? 'selected' : ''; ?>>Menor Preço</option>
                                <option value="preco_desc" <?php echo $filters['ordenar'] == 'preco_desc' ? 'selected' : ''; ?>>Maior Preço</option>
                                <option value="avaliacao" <?php echo $filters['ordenar'] == 'avaliacao' ? 'selected' : ''; ?>>Melhor Avaliação</option>
                            </select>
                        </div>
                        
                        <!-- Botões -->
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-filter"></i>
                                Filtrar
                            </button>
                            <a href="ofertas.php" class="btn-clear">
                                <i class="fas fa-times"></i>
                                Limpar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Ofertas Flash -->
            <div id="flash-deals" class="flash-deals-section">
                <div class="section-header">
                    <h2><i class="fas fa-fire"></i> Ofertas em Destaque</h2>
                    <div class="deals-tabs">
                        <button class="tab-btn active" data-category="all">Todas</button>
                        <button class="tab-btn" data-category="ending">Terminando</button>
                        <button class="tab-btn" data-category="popular">Populares</button>
                    </div>
                </div>
                
                <div class="flash-products">
                    <?php if (empty($products)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-search"></i>
                            </div>
                            <h3>Nenhuma oferta encontrada</h3>
                            <p>Tente ajustar seus filtros de pesquisa</p>
                            <a href="ofertas.php" class="btn-primary">
                                <i class="fas fa-redo"></i>
                                Limpar Filtros
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="products-grid">
                            <?php foreach ($products as $product): ?>
                                <div class="product-card flash">
                                    <!-- Badge de Desconto -->
                                    <div class="discount-badge">
                                        -<?php echo round($product['percentual_desconto']); ?>%
                                    </div>
                                    
                                    <?php if ($product['quantidade'] <= 10 && $product['quantidade'] > 0): ?>
                                        <div class="stock-badge">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            Últimas <?php echo $product['quantidade']; ?> unidades
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Imagem -->
                                    <div class="product-image">
                                        <a href="produto.php?id=<?php echo $product['id']; ?>">
                                            <img src="<?php echo $product['imagem'] ?: 'images/default-product.jpg'; ?>" 
                                                 alt="<?php echo htmlspecialchars($product['nome']); ?>">
                                        </a>
                                    </div>
                                    
                                    <!-- Info -->
                                    <div class="product-info">
                                        <!-- Loja -->
                                        <div class="product-store">
                                            <div class="store-logo">
                                                <img src="<?php echo $product['loja_logo'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($product['nome_loja']) . '&background=2196F3&color=fff'; ?>" 
                                                     alt="<?php echo htmlspecialchars($product['nome_loja']); ?>">
                                            </div>
                                            <div class="store-info">
                                                <span class="store-name"><?php echo htmlspecialchars($product['nome_loja']); ?></span>
                                                <?php if ($product['loja_verificada']): ?>
                                                    <span class="verified-badge">
                                                        <i class="fas fa-check-circle"></i>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Título -->
                                        <h3 class="product-title">
                                            <a href="produto.php?id=<?php echo $product['id']; ?>">
                                                <?php echo htmlspecialchars($product['nome']); ?>
                                            </a>
                                        </h3>
                                        
                                        <!-- Categoria -->
                                        <div class="product-category">
                                            <?php echo htmlspecialchars($product['categoria_nome']); ?>
                                        </div>
                                        
                                        <!-- Avaliação -->
                                        <?php if ($product['media_avaliacao']): ?>
                                            <div class="product-rating">
                                                <div class="stars">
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
                                                <span class="rating-count">(<?php echo $product['total_avaliacoes']; ?>)</span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Preço -->
                                        <div class="product-price">
                                            <div class="current-price">
                                                MT <?php echo number_format($product['preco'], 2, ',', '.'); ?>
                                            </div>
                                            <div class="original-price">
                                                MT <?php echo number_format($product['preco_original'], 2, ',', '.'); ?>
                                            </div>
                                            <div class="price-saved">
                                                Economize MT <?php echo number_format($product['preco_original'] - $product['preco'], 2, ',', '.'); ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Estoque -->
                                        <div class="product-stock">
                                            <div class="stock-bar">
                                                <?php
                                                $stock_percentage = min(100, ($product['quantidade'] / 100) * 100);
                                                ?>
                                                <div class="stock-fill" style="width: <?php echo $stock_percentage; ?>%"></div>
                                            </div>
                                            <div class="stock-info">
                                                <span>Disponível: <?php echo $product['quantidade']; ?> unidades</span>
                                                <span><?php echo round($stock_percentage); ?>% disponível</span>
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
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Paginação -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                                       class="page-link prev">
                                        <i class="fas fa-chevron-left"></i>
                                        Anterior
                                    </a>
                                <?php endif; ?>
                                
                                <div class="page-numbers">
                                    <?php
                                    $start = max(1, $page - 2);
                                    $end = min($total_pages, $page + 2);
                                    
                                    for ($i = $start; $i <= $end; $i++):
                                    ?>
                                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"
                                           class="page-number <?php echo $i == $page ? 'active' : ''; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>
                                </div>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                                       class="page-link next">
                                        Próxima
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Categorias em Oferta -->
            <div class="categories-offer">
                <div class="section-header">
                    <h2><i class="fas fa-tags"></i> Categorias em Promoção</h2>
                    <a href="categorias.php" class="view-all">Ver todas</a>
                </div>
                
                <div class="categories-grid">
                    <?php
                    // Buscar categorias com ofertas
                    if ($conn) {
                        $query = "SELECT c.id, c.nome, c.icone, 
                                         COUNT(p.id) as total_ofertas,
                                         AVG((p.preco_original - p.preco) / p.preco_original * 100) as media_desconto
                                  FROM categorias c
                                  JOIN produtos p ON c.id = p.categoria_id
                                  WHERE p.status = 'ativo'
                                  AND p.preco_original > p.preco
                                  GROUP BY c.id
                                  HAVING total_ofertas > 0
                                  ORDER BY total_ofertas DESC
                                  LIMIT 8";
                        
                        $stmt = $conn->query($query);
                        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($categories as $category):
                    ?>
                        <a href="ofertas.php?categoria=<?php echo $category['id']; ?>" class="category-card">
                            <div class="category-icon">
                                <i class="<?php echo $category['icone'] ?: 'fas fa-tag'; ?>"></i>
                            </div>
                            <div class="category-info">
                                <h3><?php echo htmlspecialchars($category['nome']); ?></h3>
                                <div class="category-stats">
                                    <span><?php echo $category['total_ofertas']; ?> ofertas</span>
                                    <span class="discount"><?php echo round($category['media_desconto']); ?>% OFF</span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; } ?>
                </div>
            </div>
            
            <!-- Newsletter -->
            <div class="newsletter-section">
                <div class="newsletter-content">
                    <h2><i class="fas fa-envelope"></i> Receba Ofertas Exclusivas</h2>
                    <p>Cadastre-se e seja o primeiro a saber das melhores promoções</p>
                    <form class="newsletter-form" id="newsletterForm">
                        <input type="email" placeholder="Seu melhor email" required>
                        <button type="submit">
                            <i class="fas fa-paper-plane"></i>
                            Inscrever
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Contador regressivo
        function startCountdown() {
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
            startCountdown();
            
            // Verificar wishlist status
            <?php if ($isLoggedIn): ?>
                const productIds = Array.from(document.querySelectorAll('.btn-wishlist'))
                    .map(btn => btn.dataset.productId)
                    .filter(id => id);
                
                if (productIds.length > 0) {
                    fetch('includes/check_wishlist.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ product_ids: productIds })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            data.in_wishlist.forEach(productId => {
                                const button = document.querySelector(`.btn-wishlist[data-product-id="${productId}"]`);
                                if (button) {
                                    button.classList.add('active');
                                    button.innerHTML = '<i class="fas fa-heart"></i>';
                                    button.title = 'Remover da lista de desejos';
                                }
                            });
                        }
                    });
                }
            <?php endif; ?>
            
            // Newsletter
            const newsletterForm = document.getElementById('newsletterForm');
            if (newsletterForm) {
                newsletterForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const email = this.querySelector('input[type="email"]').value;
                    
                    fetch('includes/newsletter_subscribe.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ email: email })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Inscrição realizada com sucesso!', 'success');
                            this.reset();
                        } else {
                            showNotification(data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Erro:', error);
                        showNotification('Erro ao realizar inscrição', 'error');
                    });
                });
            }
            
            // Tabs
            document.querySelectorAll('.deals-tabs .tab-btn').forEach(tab => {
                tab.addEventListener('click', function() {
                    document.querySelectorAll('.deals-tabs .tab-btn').forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Filtrar produtos (simulação)
                    const category = this.dataset.category;
                    filterProducts(category);
                });
            });
        });
        
        // Filtrar produtos por categoria
        function filterProducts(category) {
            const products = document.querySelectorAll('.product-card.flash');
            
            products.forEach(product => {
                if (category === 'all') {
                    product.style.display = 'block';
                } else {
                    // Simulação de filtro
                    // Na implementação real, você buscaria do servidor
                    product.style.display = 'block';
                }
            });
        }
    </script>
</body>
</html>