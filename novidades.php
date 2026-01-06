<?php
// novidades.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();
$page_title = "Produtos Novos - Xhalunga Inc.";

// Configuração de paginação
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 16;
$offset = ($page - 1) * $items_per_page;

// Filtros
$filters = [
    'categoria' => $_GET['categoria'] ?? '',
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
        // Construir query base - produtos adicionados nos últimos 30 dias
        $query = "SELECT SQL_CALC_FOUND_ROWS 
                         p.*,
                         c.nome as categoria_nome,
                         l.nome_loja,
                         l.logo as loja_logo,
                         l.verificada as loja_verificada,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem,
                         (SELECT COUNT(*) FROM avaliacoes a WHERE a.produto_id = p.id) as total_avaliacoes,
                         (SELECT AVG(classificacao) FROM avaliacoes a WHERE a.produto_id = p.id) as media_avaliacao
                  FROM produtos p
                  JOIN categorias c ON p.categoria_id = c.id
                  JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  WHERE p.status = 'ativo'
                  AND p.criado_em >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        
        // Adicionar filtros
        $params = [];
        
        if (!empty($filters['categoria'])) {
            $query .= " AND p.categoria_id = :categoria";
            $params[':categoria'] = $filters['categoria'];
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (p.nome LIKE :search OR p.descricao LIKE :search)";
            $params[':search'] = "%{$filters['search']}%";
        }
        
        // Ordenação
        switch ($filters['ordenar']) {
            case 'popular':
                $query .= " ORDER BY (SELECT COUNT(*) FROM visualizacoes_produto vp WHERE vp.produto_id = p.id) DESC";
                break;
            case 'vendidos':
                $query .= " ORDER BY (SELECT COUNT(*) FROM pedido_itens pi WHERE pi.produto_id = p.id) DESC";
                break;
            case 'preco_asc':
                $query .= " ORDER BY p.preco ASC";
                break;
            case 'preco_desc':
                $query .= " ORDER BY p.preco DESC";
                break;
            default:
                $query .= " ORDER BY p.criado_em DESC";
        }
        
        // Paginação
        $query .= " LIMIT :limit OFFSET :offset";
        
        // Preparar e executar
        $stmt = $conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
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
        error_log("Erro ao carregar novidades: " . $e->getMessage());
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
    <link rel="stylesheet" href="css/new-products.css">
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
                    <li class="active">Novidades</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="new-products-page">
        <div class="container">
            <!-- Header da Página -->
            <div class="page-header">
                <h1><i class="fas fa-star"></i> Novidades</h1>
                <p>Produtos recentes e tendências do momento</p>
                <div class="header-stats">
                    <div class="stat">
                        <i class="fas fa-box-open"></i>
                        <span><?php echo number_format($total_products, 0, ',', '.'); ?> Novos Produtos</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Últimos 30 dias</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-bolt"></i>
                        <span>Lançamentos Exclusivos</span>
                    </div>
                </div>
            </div>
            
            <!-- Banner de Lançamentos -->
            <div class="launch-banner">
                <div class="banner-content">
                    <h2><i class="fas fa-rocket"></i> Lançamentos Exclusivos</h2>
                    <p>Seja o primeiro a conhecer os produtos mais recentes do mercado</p>
                    <div class="banner-tags">
                        <span class="tag">Tecnologia</span>
                        <span class="tag">Moda</span>
                        <span class="tag">Beleza</span>
                        <span class="tag">Casa</span>
                        <span class="tag">Eletrônicos</span>
                    </div>
                </div>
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
                                       placeholder="Pesquisar novidades..."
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
                                <option value="recentes" <?php echo $filters['ordenar'] == 'recentes' ? 'selected' : ''; ?>>Mais Recentes</option>
                                <option value="popular" <?php echo $filters['ordenar'] == 'popular' ? 'selected' : ''; ?>>Mais Populares</option>
                                <option value="vendidos" <?php echo $filters['ordenar'] == 'vendidos' ? 'selected' : ''; ?>>Mais Vendidos</option>
                                <option value="preco_asc" <?php echo $filters['ordenar'] == 'preco_asc' ? 'selected' : ''; ?>>Menor Preço</option>
                                <option value="preco_desc" <?php echo $filters['ordenar'] == 'preco_desc' ? 'selected' : ''; ?>>Maior Preço</option>
                            </select>
                        </div>
                        
                        <!-- Botões -->
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-filter"></i>
                                Filtrar
                            </button>
                            <a href="novidades.php" class="btn-clear">
                                <i class="fas fa-times"></i>
                                Limpar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Novidades em Destaque -->
            <div class="featured-new">
                <div class="section-header">
                    <h2><i class="fas fa-crown"></i> Destaques da Semana</h2>
                    <div class="view-tabs">
                        <button class="view-btn active" data-view="grid">
                            <i class="fas fa-th"></i>
                        </button>
                        <button class="view-btn" data-view="list">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
                
                <div class="products-container" id="productsView" data-view="grid">
                    <?php if (empty($products)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-search"></i>
                            </div>
                            <h3>Nenhuma novidade encontrada</h3>
                            <p>Volte em breve para ver os lançamentos mais recentes</p>
                            <a href="index.php" class="btn-primary">
                                <i class="fas fa-home"></i>
                                Voltar ao Início
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="products-grid">
                            <?php foreach ($products as $index => $product): ?>
                                <div class="product-card new <?php echo $index < 3 ? 'featured' : ''; ?>">
                                    <!-- Badge de Novo -->
                                    <div class="new-badge">
                                        <i class="fas fa-certificate"></i>
                                        NOVO
                                    </div>
                                    
                                    <!-- Dias desde lançamento -->
                                    <div class="days-badge">
                                        <?php
                                        $created_date = new DateTime($product['criado_em']);
                                        $today = new DateTime();
                                        $interval = $today->diff($created_date);
                                        $days = $interval->days;
                                        
                                        if ($days == 0) {
                                            echo 'Hoje';
                                        } elseif ($days == 1) {
                                            echo 'Ontem';
                                        } else {
                                            echo $days . ' dias';
                                        }
                                        ?>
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
                                        
                                        <!-- Descrição -->
                                        <p class="product-description">
                                            <?php 
                                            $descricao = htmlspecialchars($product['descricao'] ?? '');
                                            echo strlen($descricao) > 100 ? substr($descricao, 0, 100) . '...' : $descricao;
                                            ?>
                                        </p>
                                        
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
                                            <?php if ($product['preco_original'] && $product['preco_original'] > $product['preco']): ?>
                                                <div class="original-price">
                                                    MT <?php echo number_format($product['preco_original'], 2, ',', '.'); ?>
                                                </div>
                                            <?php endif; ?>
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
            
            <!-- Categorias Populares -->
            <div class="trending-categories">
                <div class="section-header">
                    <h2><i class="fas fa-chart-line"></i> Categorias em Alta</h2>
                    <a href="categorias.php" class="view-all">Ver todas</a>
                </div>
                
                <div class="categories-grid">
                    <?php
                    // Buscar categorias em tendência
                    if ($conn) {
                        $query = "SELECT c.id, c.nome, c.icone,
                                         COUNT(p.id) as novos_produtos,
                                         AVG(p.preco) as preco_medio
                                  FROM categorias c
                                  JOIN produtos p ON c.id = p.categoria_id
                                  WHERE p.status = 'ativo'
                                  AND p.criado_em >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                                  GROUP BY c.id
                                  HAVING novos_produtos > 0
                                  ORDER BY novos_produtos DESC
                                  LIMIT 6";
                        
                        $stmt = $conn->query($query);
                        $trending_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($trending_categories as $category):
                    ?>
                        <div class="trending-category">
                            <div class="category-header">
                                <div class="category-icon">
                                    <i class="<?php echo $category['icone'] ?: 'fas fa-tag'; ?>"></i>
                                </div>
                                <div class="category-info">
                                    <h3><?php echo htmlspecialchars($category['nome']); ?></h3>
                                    <div class="trend-stats">
                                        <span class="new-count">
                                            <i class="fas fa-plus-circle"></i>
                                            <?php echo $category['novos_produtos']; ?> novos
                                        </span>
                                        <span class="avg-price">
                                            <i class="fas fa-tag"></i>
                                            MT <?php echo number_format($category['preco_medio'], 2, ',', '.'); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="category-actions">
                                <a href="novidades.php?categoria=<?php echo $category['id']; ?>" class="btn-view-category">
                                    Ver Produtos
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; } ?>
                </div>
            </div>
            
            <!-- Newsletter para Novidades -->
            <div class="new-products-newsletter">
                <div class="newsletter-content">
                    <div class="newsletter-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="newsletter-text">
                        <h2>Quer saber dos lançamentos primeiro?</h2>
                        <p>Ative as notificações e seja avisado sobre novos produtos</p>
                    </div>
                    <div class="newsletter-actions">
                        <button class="btn-notify" onclick="enableNotifications()">
                            <i class="fas fa-bell"></i>
                            Ativar Notificações
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Alterar visualização (grid/list)
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const view = this.dataset.view;
                const container = document.getElementById('productsView');
                
                // Atualizar botões ativos
                document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Alterar visualização
                container.dataset.view = view;
                container.classList.remove('grid-view', 'list-view');
                container.classList.add(view + '-view');
            });
        });
        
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
        
        // Ativar notificações
        function enableNotifications() {
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission().then(permission => {
                    if (permission === 'granted') {
                        showNotification('Notificações ativadas com sucesso!', 'success');
                        subscribeToNotifications();
                    }
                });
            } else {
                showNotification('Notificações já estão ativadas ou não suportadas', 'info');
            }
        }
        
        // Subscrever para notificações
        function subscribeToNotifications() {
            // Implementação real usaria Push API
            // Por enquanto, apenas simulação
            showNotification('Agora você receberá alertas sobre novos produtos!', 'success');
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
        });
    </script>
</body>
</html>