<?php
// produtos.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();

// Obter parâmetros da pesquisa
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$category_id = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
$min_price = isset($_GET['min_preco']) ? floatval($_GET['min_preco']) : 0;
$max_price = isset($_GET['max_preco']) ? floatval($_GET['max_preco']) : 0;
$sort = isset($_GET['ordenar']) ? $_GET['ordenar'] : 'recentes';
$page = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Construir query
$db = new Database();
$conn = $db->getConnection();

$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(p.nome LIKE :search OR p.descricao LIKE :search OR p.descricao_curta LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($category_id > 0) {
    $where[] = "p.categoria_id = :category_id";
    $params[':category_id'] = $category_id;
}

if ($min_price > 0) {
    $where[] = "p.preco >= :min_price";
    $params[':min_price'] = $min_price;
}

if ($max_price > 0) {
    $where[] = "p.preco <= :max_price";
    $params[':max_price'] = $max_price;
}

// Só mostrar produtos ativos
$where[] = "p.status = 'ativo'";

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Ordenação
$order_by = 'p.criado_em DESC';
switch ($sort) {
    case 'preco_asc':
        $order_by = 'p.preco ASC';
        break;
    case 'preco_desc':
        $order_by = 'p.preco DESC';
        break;
    case 'avaliacao':
        $order_by = 'p.avaliacao DESC, p.total_avaliacoes DESC';
        break;
    case 'vendidos':
        $order_by = 'p.vendidos DESC';
        break;
}

// Obter produtos
$products = [];
$total_products = 0;

if ($conn) {
    try {
        // Contar total
        $count_query = "SELECT COUNT(*) as total FROM produtos p $where_clause";
        $stmt = $conn->prepare($count_query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $total_result = $stmt->fetch(PDO::FETCH_ASSOC);
        $total_products = $total_result['total'];
        
        // Obter produtos
        $query = "SELECT p.*, 
                         c.nome as categoria_nome,
                         u.nome_completo as vendedor_nome,
                         l.nome_loja,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                  FROM produtos p
                  LEFT JOIN categorias c ON p.categoria_id = c.id
                  LEFT JOIN usuarios u ON p.vendedor_id = u.id
                  LEFT JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  $where_clause
                  ORDER BY $order_by
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Erro ao buscar produtos: " . $e->getMessage());
    }
}

// Obter categorias para filtro
$categories = [];
if ($conn) {
    $query = "SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Calcular total de páginas
$total_pages = ceil($total_products / $limit);
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos - Xhalunga Inc.</title>
    <link rel="stylesheet" href="css/products.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.0/nouislider.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="products-page">
        <div class="container">
            <div class="page-header">
                <h1>
                    <?php if (!empty($search)): ?>
                        Resultados para "<?php echo htmlspecialchars($search); ?>"
                    <?php else: ?>
                        Nossos Produtos
                    <?php endif; ?>
                </h1>
                <p class="results-count"><?php echo $total_products; ?> produtos encontrados</p>
            </div>

            <div class="products-layout">
                <!-- Sidebar de filtros -->
                <aside class="products-sidebar">
                    <div class="filter-section">
                        <h3>Filtros</h3>
                        
                        <!-- Filtro de categorias -->
                        <div class="filter-group">
                            <h4>Categorias</h4>
                            <div class="filter-list">
                                <?php foreach ($categories as $cat): ?>
                                    <label class="filter-item">
                                        <input type="checkbox" name="categoria[]" value="<?php echo $cat['id']; ?>"
                                               <?php echo $category_id == $cat['id'] ? 'checked' : ''; ?>
                                               onchange="applyFilters()">
                                        <span><?php echo htmlspecialchars($cat['nome']); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Filtro de preço -->
                        <div class="filter-group">
                            <h4>Faixa de Preço</h4>
                            <div class="price-filter">
                                <div id="price-slider"></div>
                                <div class="price-inputs">
                                    <input type="number" id="min-price" placeholder="Mínimo" value="<?php echo $min_price; ?>">
                                    <span>até</span>
                                    <input type="number" id="max-price" placeholder="Máximo" value="<?php echo $max_price; ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Filtro de condição -->
                        <div class="filter-group">
                            <h4>Condição</h4>
                            <div class="filter-list">
                                <label class="filter-item">
                                    <input type="checkbox" name="condicao[]" value="novo" onchange="applyFilters()">
                                    <span>Novo</span>
                                </label>
                                <label class="filter-item">
                                    <input type="checkbox" name="condicao[]" value="usado" onchange="applyFilters()">
                                    <span>Usado</span>
                                </label>
                                <label class="filter-item">
                                    <input type="checkbox" name="condicao[]" value="recondicionado" onchange="applyFilters()">
                                    <span>Recondicionado</span>
                                </label>
                            </div>
                        </div>

                        <!-- Filtro de avaliação -->
                        <div class="filter-group">
                            <h4>Avaliação</h4>
                            <div class="rating-filter">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <label class="rating-item">
                                        <input type="radio" name="rating" value="<?php echo $i; ?>" onchange="applyFilters()">
                                        <div class="stars">
                                            <?php for ($j = 1; $j <= 5; $j++): ?>
                                                <i class="fas fa-star<?php echo $j <= $i ? '' : '-o'; ?>"></i>
                                            <?php endfor; ?>
                                            <span>e acima</span>
                                        </div>
                                    </label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <button class="btn-apply-filters" onclick="applyFilters()">
                            <i class="fas fa-filter"></i>
                            Aplicar Filtros
                        </button>
                        <button class="btn-clear-filters" onclick="clearFilters()">
                            <i class="fas fa-times"></i>
                            Limpar Filtros
                        </button>
                    </div>
                </aside>

                <!-- Lista de produtos -->
                <main class="products-main">
                    <div class="products-toolbar">
                        <div class="toolbar-left">
                            <div class="view-toggle">
                                <button class="view-btn active" data-view="grid">
                                    <i class="fas fa-th"></i>
                                </button>
                                <button class="view-btn" data-view="list">
                                    <i class="fas fa-list"></i>
                                </button>
                            </div>
                            <div class="sort-select">
                                <label>Ordenar por:</label>
                                <select id="sort-select" onchange="applyFilters()">
                                    <option value="recentes" <?php echo $sort == 'recentes' ? 'selected' : ''; ?>>Mais recentes</option>
                                    <option value="preco_asc" <?php echo $sort == 'preco_asc' ? 'selected' : ''; ?>>Preço: menor para maior</option>
                                    <option value="preco_desc" <?php echo $sort == 'preco_desc' ? 'selected' : ''; ?>>Preço: maior para menor</option>
                                    <option value="avaliacao" <?php echo $sort == 'avaliacao' ? 'selected' : ''; ?>>Melhor avaliados</option>
                                    <option value="vendidos" <?php echo $sort == 'vendidos' ? 'selected' : ''; ?>>Mais vendidos</option>
                                </select>
                            </div>
                        </div>
                        <div class="toolbar-right">
                            <div class="pagination-info">
                                Página <?php echo $page; ?> de <?php echo $total_pages; ?>
                            </div>
                        </div>
                    </div>

                    <div class="products-grid" id="productsContainer">
                        <?php if (empty($products)): ?>
                            <div class="empty-state">
                                <i class="fas fa-search"></i>
                                <h3>Nenhum produto encontrado</h3>
                                <p>Tente ajustar seus filtros ou buscar por outro termo</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <div class="product-card">
                                    <div class="product-badges">
                                        <?php if ($product['promocao_relampago']): ?>
                                            <span class="badge flash">Oferta Relâmpago</span>
                                        <?php endif; ?>
                                        <?php if ($product['em_destaque']): ?>
                                            <span class="badge featured">Destaque</span>
                                        <?php endif; ?>
                                        <?php if ($product['quantidade'] < 10 && $product['quantidade'] > 0): ?>
                                            <span class="badge low-stock">Poucas unidades</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="product-image">
                                        <a href="produto.php?id=<?php echo $product['id']; ?>">
                                            <img src="<?php echo $product['imagem_principal'] ?: 'images/default-product.jpg'; ?>" 
                                                 alt="<?php echo htmlspecialchars($product['nome']); ?>">
                                        </a>
                                        <div class="product-actions">
                                            <button class="action-btn wishlist" 
                                                    data-product-id="<?php echo $product['id']; ?>"
                                                    title="Adicionar aos favoritos">
                                                <i class="<?php echo $isLoggedIn ? 'far' : 'fas'; ?> fa-heart"></i>
                                            </button>
                                            <button class="action-btn compare" 
                                                    data-product-id="<?php echo $product['id']; ?>"
                                                    title="Comparar produto">
                                                <i class="fas fa-exchange-alt"></i>
                                            </button>
                                            <button class="action-btn quick-view" 
                                                    data-product-id="<?php echo $product['id']; ?>"
                                                    title="Visualização rápida">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="product-info">
                                        <div class="product-category">
                                            <?php echo htmlspecialchars($product['categoria_nome']); ?>
                                        </div>
                                        <h3 class="product-title">
                                            <a href="produto.php?id=<?php echo $product['id']; ?>">
                                                <?php echo htmlspecialchars($product['nome']); ?>
                                            </a>
                                        </h3>
                                        
                                        <div class="product-seller">
                                            <i class="fas fa-store"></i>
                                            <a href="loja.php?id=<?php echo $product['vendedor_id']; ?>">
                                                <?php echo htmlspecialchars($product['nome_loja'] ?: $product['vendedor_nome']); ?>
                                            </a>
                                        </div>
                                        
                                        <div class="product-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star<?php echo $i <= floor($product['avaliacao']) ? '' : '-o'; ?>"></i>
                                            <?php endfor; ?>
                                            <span class="rating-count">(<?php echo $product['total_avaliacoes']; ?>)</span>
                                        </div>
                                        
                                        <div class="product-price">
                                            <span class="current-price">MT <?php echo number_format($product['preco'], 2, ',', '.'); ?></span>
                                            <?php if ($product['preco_original'] && $product['preco_original'] > $product['preco']): ?>
                                                <span class="old-price">MT <?php echo number_format($product['preco_original'], 2, ',', '.'); ?></span>
                                                <span class="discount">
                                                    <?php 
                                                    $discount = (($product['preco_original'] - $product['preco']) / $product['preco_original']) * 100;
                                                    echo round($discount) . '% OFF';
                                                    ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="product-stock">
                                            <?php if ($product['quantidade'] > 0): ?>
                                                <span class="in-stock">
                                                    <i class="fas fa-check-circle"></i>
                                                    <?php echo $product['quantidade']; ?> em estoque
                                                </span>
                                            <?php else: ?>
                                                <span class="out-of-stock">
                                                    <i class="fas fa-times-circle"></i>
                                                    Esgotado
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="product-actions-bottom">
                                            <button class="btn-add-to-cart" 
                                                    data-product-id="<?php echo $product['id']; ?>"
                                                    <?php echo $product['quantidade'] == 0 ? 'disabled' : ''; ?>>
                                                <i class="fas fa-shopping-cart"></i>
                                                Adicionar ao Carrinho
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Paginação -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <nav aria-label="Paginação">
                                <ul class="pagination-list">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $page - 1])); ?>">
                                                <i class="fas fa-chevron-left"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php 
                                    $start = max(1, $page - 2);
                                    $end = min($total_pages, $page + 2);
                                    
                                    if ($start > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => 1])); ?>">1</a>
                                        </li>
                                        <?php if ($start > 2): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($i = $start; $i <= $end; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $i])); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($end < $total_pages): ?>
                                        <?php if ($end < $total_pages - 1): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $total_pages])); ?>">
                                                <?php echo $total_pages; ?>
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $page + 1])); ?>">
                                                <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                </main>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.0/nouislider.min.js"></script>
    <script src="js/products-filter.js"></script>
    
    <script>
        // Inicializar slider de preço
        document.addEventListener('DOMContentLoaded', function() {
            const priceSlider = document.getElementById('price-slider');
            const minPriceInput = document.getElementById('min-price');
            const maxPriceInput = document.getElementById('max-price');
            
            if (priceSlider) {
                noUiSlider.create(priceSlider, {
                    start: [<?php echo $min_price; ?>, <?php echo $max_price ?: 10000; ?>],
                    connect: true,
                    range: {
                        'min': 0,
                        'max': 100000
                    },
                    step: 100,
                    format: {
                        to: function(value) {
                            return Math.round(value);
                        },
                        from: function(value) {
                            return parseInt(value);
                        }
                    }
                });
                
                priceSlider.noUiSlider.on('update', function(values) {
                    minPriceInput.value = Math.round(values[0]);
                    maxPriceInput.value = Math.round(values[1]);
                });
                
                minPriceInput.addEventListener('change', function() {
                    priceSlider.noUiSlider.set([this.value, null]);
                });
                
                maxPriceInput.addEventListener('change', function() {
                    priceSlider.noUiSlider.set([null, this.value]);
                });
            }
            
            // Alternar visualização
            const viewButtons = document.querySelectorAll('.view-btn');
            const productsContainer = document.getElementById('productsContainer');
            
            viewButtons.forEach(button => {
                button.addEventListener('click', function() {
                    viewButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    
                    const view = this.dataset.view;
                    productsContainer.className = 'products-' + view;
                });
            });
        });
        
        function applyFilters() {
            const formData = new FormData();
            const urlParams = new URLSearchParams(window.location.search);
            
            // Obter valores dos filtros
            const search = urlParams.get('q') || '';
            if (search) formData.append('q', search);
            
            // Categorias
            const categoriaSelect = document.querySelector('select[name="categoria"]');
            if (categoriaSelect && categoriaSelect.value) {
                formData.append('categoria', categoriaSelect.value);
            }
            
            // Preço
            const minPrice = document.getElementById('min-price').value;
            const maxPrice = document.getElementById('max-price').value;
            if (minPrice) formData.append('min_preco', minPrice);
            if (maxPrice) formData.append('max_preco', maxPrice);
            
            // Ordenação
            const sortSelect = document.getElementById('sort-select');
            if (sortSelect) {
                formData.append('ordenar', sortSelect.value);
            }
            
            // Construir URL
            let queryString = '';
            for (let [key, value] of formData) {
                if (value) {
                    queryString += `${key}=${encodeURIComponent(value)}&`;
                }
            }
            
            // Redirecionar
            window.location.href = 'produtos.php?' + queryString.slice(0, -1);
        }
        
        function clearFilters() {
            window.location.href = 'produtos.php';
        }
    </script>
</body>
</html>