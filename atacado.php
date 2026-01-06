<?php
// atacado.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();
$page_title = "Venda por Atacado - Xhalunga Inc.";

// Configuração de paginação
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 12;
$offset = ($page - 1) * $items_per_page;

// Filtros
$filters = [
    'categoria' => $_GET['categoria'] ?? '',
    'quantidade_min' => $_GET['quantidade_min'] ?? '',
    'preco_atacado' => $_GET['preco_atacado'] ?? '',
    'ordenar' => $_GET['ordenar'] ?? 'recentes',
    'search' => $_GET['search'] ?? ''
];

// Conectar ao banco
$db = new Database();
$conn = $db->getConnection();

$wholesale_products = [];
$total_products = 0;
$total_pages = 1;

if ($conn) {
    try {
        // Construir query base para produtos atacado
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
                         p.quantidade_min_atacado,
                         p.preco_atacado,
                         p.quantidade_max_atacado
                  FROM produtos p
                  JOIN categorias c ON p.categoria_id = c.id
                  JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  WHERE p.status = 'ativo'
                  AND p.preco_atacado IS NOT NULL
                  AND p.quantidade_min_atacado IS NOT NULL";
        
        // Adicionar filtros
        $params = [];
        
        if (!empty($filters['categoria'])) {
            $query .= " AND p.categoria_id = :categoria";
            $params[':categoria'] = $filters['categoria'];
        }
        
        if (!empty($filters['quantidade_min']) && is_numeric($filters['quantidade_min'])) {
            $query .= " AND p.quantidade_min_atacado <= :quantidade_min";
            $params[':quantidade_min'] = intval($filters['quantidade_min']);
        }
        
        if (!empty($filters['preco_atacado']) && is_numeric($filters['preco_atacado'])) {
            $query .= " AND p.preco_atacado <= :preco_atacado";
            $params[':preco_atacado'] = floatval($filters['preco_atacado']);
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (p.nome LIKE :search OR p.descricao LIKE :search)";
            $params[':search'] = "%{$filters['search']}%";
        }
        
        // Ordenação
        switch ($filters['ordenar']) {
            case 'preco_atacado':
                $query .= " ORDER BY p.preco_atacado ASC";
                break;
            case 'quantidade_min':
                $query .= " ORDER BY p.quantidade_min_atacado ASC";
                break;
            case 'desconto':
                $query .= " ORDER BY ((p.preco - p.preco_atacado) / p.preco * 100) DESC";
                break;
            case 'estoque':
                $query .= " ORDER BY p.quantidade DESC";
                break;
            default:
                $query .= " ORDER BY p.criado_em DESC";
        }
        
        // Paginação
        $query .= " LIMIT :limit OFFSET :offset";
        
        // Preparar e executar
        $stmt = $conn->prepare($query);
        
        foreach ($params as $key => $value) {
            if (is_float($value) || is_int($value)) {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        
        $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $wholesale_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obter total
        $stmt = $conn->query("SELECT FOUND_ROWS()");
        $total_products = $stmt->fetchColumn();
        $total_pages = ceil($total_products / $items_per_page);
        
        // Buscar categorias para filtros
        $query = "SELECT DISTINCT c.id, c.nome
                  FROM categorias c
                  JOIN produtos p ON c.id = p.categoria_id
                  WHERE p.preco_atacado IS NOT NULL
                  AND c.ativo = TRUE
                  ORDER BY c.nome";
        $stmt = $conn->query($query);
        $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar produtos atacado: " . $e->getMessage());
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
    <link rel="stylesheet" href="css/wholesale.css">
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
                    <li class="active">Atacado</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="wholesale-page">
        <div class="container">
            <!-- Header da Página -->
            <div class="page-header">
                <h1><i class="fas fa-boxes"></i> Venda por Atacado</h1>
                <p>Preços especiais para compras em grande quantidade</p>
                <div class="header-stats">
                    <div class="stat">
                        <i class="fas fa-industry"></i>
                        <span>Preço de Fábrica</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-percentage"></i>
                        <span>Até 50% OFF</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-shipping-fast"></i>
                        <span>Entrega Direta</span>
                    </div>
                </div>
            </div>
            
            <!-- Banner de Benefícios -->
            <div class="benefits-banner">
                <div class="benefits-content">
                    <h2><i class="fas fa-award"></i> Benefícios do Atacado</h2>
                    <div class="benefits-grid">
                        <div class="benefit">
                            <div class="benefit-icon">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <h3>Melhor Preço</h3>
                            <p>Preços especiais para grandes quantidades</p>
                        </div>
                        <div class="benefit">
                            <div class="benefit-icon">
                                <i class="fas fa-truck"></i>
                            </div>
                            <h3>Entrega Direta</h3>
                            <p>Receba direto do fornecedor</p>
                        </div>
                        <div class="benefit">
                            <div class="benefit-icon">
                                <i class="fas fa-file-contract"></i>
                            </div>
                            <h3>Negociação Direta</h3>
                            <p>Contato direto com vendedores</p>
                        </div>
                        <div class="benefit">
                            <div class="benefit-icon">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <h3>Garantia Comercial</h3>
                            <p>Condições especiais para revendedores</p>
                        </div>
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
                                       placeholder="Pesquisar produtos atacado..."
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
                        
                        <!-- Quantidade Mínima -->
                        <div class="filter-group">
                            <select name="quantidade_min">
                                <option value="">Qualquer Quantidade</option>
                                <option value="10" <?php echo $filters['quantidade_min'] == '10' ? 'selected' : ''; ?>>10+ unidades</option>
                                <option value="50" <?php echo $filters['quantidade_min'] == '50' ? 'selected' : ''; ?>>50+ unidades</option>
                                <option value="100" <?php echo $filters['quantidade_min'] == '100' ? 'selected' : ''; ?>>100+ unidades</option>
                                <option value="500" <?php echo $filters['quantidade_min'] == '500' ? 'selected' : ''; ?>>500+ unidades</option>
                            </select>
                        </div>
                        
                        <!-- Preço Atacado Máximo -->
                        <div class="filter-group">
                            <select name="preco_atacado">
                                <option value="">Qualquer Preço</option>
                                <option value="100" <?php echo $filters['preco_atacado'] == '100' ? 'selected' : ''; ?>>Até MT 100</option>
                                <option value="500" <?php echo $filters['preco_atacado'] == '500' ? 'selected' : ''; ?>>Até MT 500</option>
                                <option value="1000" <?php echo $filters['preco_atacado'] == '1000' ? 'selected' : ''; ?>>Até MT 1.000</option>
                                <option value="5000" <?php echo $filters['preco_atacado'] == '5000' ? 'selected' : ''; ?>>Até MT 5.000</option>
                            </select>
                        </div>
                        
                        <!-- Ordenação -->
                        <div class="filter-group">
                            <select name="ordenar">
                                <option value="recentes" <?php echo $filters['ordenar'] == 'recentes' ? 'selected' : ''; ?>>Mais Recentes</option>
                                <option value="preco_atacado" <?php echo $filters['ordenar'] == 'preco_atacado' ? 'selected' : ''; ?>>Menor Preço Atacado</option>
                                <option value="quantidade_min" <?php echo $filters['ordenar'] == 'quantidade_min' ? 'selected' : ''; ?>>Menor Quantidade Mínima</option>
                                <option value="desconto" <?php echo $filters['ordenar'] == 'desconto' ? 'selected' : ''; ?>>Maior Desconto</option>
                                <option value="estoque" <?php echo $filters['ordenar'] == 'estoque' ? 'selected' : ''; ?>>Maior Estoque</option>
                            </select>
                        </div>
                        
                        <!-- Botões -->
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-filter"></i>
                                Filtrar
                            </button>
                            <a href="atacado.php" class="btn-clear">
                                <i class="fas fa-times"></i>
                                Limpar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Produtos em Atacado -->
            <div class="wholesale-products">
                <div class="section-header">
                    <h2><i class="fas fa-boxes"></i> Produtos Disponíveis</h2>
                    <div class="wholesale-types">
                        <button class="type-btn active" data-type="all">Todos</button>
                        <button class="type-btn" data-type="factory">Preço Fábrica</button>
                        <button class="type-btn" data-type="bulk">Grandes Quantidades</button>
                        <button class="type-btn" data-type="negotiable">Negociável</button>
                    </div>
                </div>
                
                <div class="products-grid">
                    <?php if (empty($wholesale_products)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-boxes"></i>
                            </div>
                            <h3>Nenhum produto atacado encontrado</h3>
                            <p>Tente ajustar seus filtros de pesquisa</p>
                            <a href="atacado.php" class="btn-primary">
                                <i class="fas fa-redo"></i>
                                Limpar Filtros
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($wholesale_products as $product): ?>
                            <div class="product-card wholesale">
                                <!-- Badge de Atacado -->
                                <div class="wholesale-badge">
                                    <i class="fas fa-industry"></i>
                                    ATACADO
                                </div>
                                
                                <?php
                                // Calcular desconto
                                $discount = 0;
                                if ($product['preco'] > 0 && $product['preco_atacado'] > 0) {
                                    $discount = round((($product['preco'] - $product['preco_atacado']) / $product['preco']) * 100);
                                }
                                
                                if ($discount > 0):
                                ?>
                                    <div class="discount-badge">
                                        -<?php echo $discount; ?>%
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
                                    
                                    <!-- Preços -->
                                    <div class="wholesale-prices">
                                        <div class="retail-price">
                                            <span class="label">Varejo:</span>
                                            <span class="value">MT <?php echo number_format($product['preco'], 2, ',', '.'); ?></span>
                                        </div>
                                        <div class="wholesale-price">
                                            <span class="label">Atacado:</span>
                                            <span class="value highlight">MT <?php echo number_format($product['preco_atacado'], 2, ',', '.'); ?></span>
                                            <?php if ($discount > 0): ?>
                                                <span class="discount">Economize <?php echo $discount; ?>%</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Condições de Atacado -->
                                    <div class="wholesale-conditions">
                                        <div class="condition">
                                            <i class="fas fa-box"></i>
                                            <span>Mínimo: <?php echo number_format($product['quantidade_min_atacado'], 0, ',', '.'); ?> unidades</span>
                                        </div>
                                        <?php if ($product['quantidade_max_atacado']): ?>
                                            <div class="condition">
                                                <i class="fas fa-box-open"></i>
                                                <span>Máximo: <?php echo number_format($product['quantidade_max_atacado'], 0, ',', '.'); ?> unidades</span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="condition">
                                            <i class="fas fa-cubes"></i>
                                            <span>Estoque: <?php echo number_format($product['quantidade'], 0, ',', '.'); ?> unidades</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Calculadora de Atacado -->
                                    <div class="wholesale-calculator">
                                        <div class="calculator-header">
                                            <h4>Simule sua compra:</h4>
                                        </div>
                                        <div class="calculator-inputs">
                                            <div class="input-group">
                                                <label>Quantidade:</label>
                                                <input type="number" 
                                                       min="<?php echo $product['quantidade_min_atacado']; ?>"
                                                       max="<?php echo min($product['quantidade'], $product['quantidade_max_atacado'] ?: $product['quantidade']); ?>"
                                                       value="<?php echo $product['quantidade_min_atacado']; ?>"
                                                       class="quantity-input"
                                                       data-product-id="<?php echo $product['id']; ?>"
                                                       onchange="calculateWholesale(this)">
                                            </div>
                                            <div class="calculator-results">
                                                <div class="result-item">
                                                    <span>Total:</span>
                                                    <span class="total-price" 
                                                          id="total-price-<?php echo $product['id']; ?>">
                                                        MT <?php echo number_format($product['preco_atacado'] * $product['quantidade_min_atacado'], 2, ',', '.'); ?>
                                                    </span>
                                                </div>
                                                <div class="result-item">
                                                    <span>Economia:</span>
                                                    <span class="savings-amount" 
                                                          id="savings-<?php echo $product['id']; ?>">
                                                        MT <?php echo number_format(($product['preco'] - $product['preco_atacado']) * $product['quantidade_min_atacado'], 2, ',', '.'); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Ações -->
                                    <div class="product-actions">
                                        <button class="btn-contact-seller" 
                                                data-product-id="<?php echo $product['id']; ?>"
                                                data-store-id="<?php echo $product['vendedor_id']; ?>"
                                                onclick="contactSeller(this)">
                                            <i class="fas fa-comment-dots"></i>
                                            Falar com Vendedor
                                        </button>
                                        <button class="btn-add-to-cart" 
                                                data-product-id="<?php echo $product['id']; ?>"
                                                data-quantity="<?php echo $product['quantidade_min_atacado']; ?>"
                                                onclick="addToCartWholesale(this)">
                                            <i class="fas fa-shopping-cart"></i>
                                            Comprar Atacado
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
            </div>
            
            <!-- Como Funciona o Atacado -->
            <div class="how-it-works">
                <div class="section-header">
                    <h2><i class="fas fa-question-circle"></i> Como Funciona</h2>
                </div>
                
                <div class="steps-grid">
                    <div class="step">
                        <div class="step-number">1</div>
                        <div class="step-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h3>Encontre Produtos</h3>
                        <p>Busque produtos com preços atacado</p>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-icon">
                            <i class="fas fa-calculator"></i>
                        </div>
                        <h3>Simule Compra</h3>
                        <p>Calcule quantidade e valor total</p>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h3>Negocie Diretamente</h3>
                        <p>Contate o vendedor para condições especiais</p>
                    </div>
                    <div class="step">
                        <div class="step-number">4</div>
                        <div class="step-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                        <h3>Receba Seu Pedido</h3>
                        <p>Entrega direta do fornecedor</p>
                    </div>
                </div>
            </div>
            
            <!-- Cadastro para Revendedores -->
            <div class="wholesale-registration">
                <div class="registration-content">
                    <div class="registration-text">
                        <h2><i class="fas fa-user-tie"></i> Cadastro de Revendedor</h2>
                        <p>Cadastre-se como revendedor e tenha acesso a benefícios exclusivos:</p>
                        <ul class="benefits-list">
                            <li><i class="fas fa-check-circle"></i> Preços especiais negociáveis</li>
                            <li><i class="fas fa-check-circle"></i> Catálogo completo de fornecedores</li>
                            <li><i class="fas fa-check-circle"></i> Suporte dedicado para compras em grande volume</li>
                            <li><i class="fas fa-check-circle"></i> Condições de pagamento flexíveis</li>
                            <li><i class="fas fa-check-circle"></i> Acesso a novos produtos antes do lançamento</li>
                        </ul>
                        <div class="registration-actions">
                            <a href="registro.php?tipo=revendedor" class="btn-register">
                                <i class="fas fa-user-plus"></i>
                                Cadastrar como Revendedor
                            </a>
                            <a href="login.php" class="btn-login">
                                <i class="fas fa-sign-in-alt"></i>
                                Já tenho conta
                            </a>
                        </div>
                    </div>
                    <div class="registration-image">
                        <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d" alt="Revendedor">
                    </div>
                </div>
            </div>
            
            <!-- FAQ -->
            <div class="faq-section">
                <div class="section-header">
                    <h2><i class="fas fa-question-circle"></i> Perguntas Frequentes</h2>
                </div>
                
                <div class="faq-grid">
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Qual a quantidade mínima para compra atacado?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>A quantidade mínima varia por produto e vendedor. Geralmente começa em 10 unidades, mas pode ser maior dependendo do produto.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Posso negociar o preço?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Sim! Os preços atacado são base para negociação. Entre em contato diretamente com o vendedor para melhores condições.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Como funciona a entrega?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>As entregas são feitas diretamente do fornecedor. Os custos e prazos são negociados diretamente com o vendedor.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Preciso de CNPJ para comprar atacado?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Não necessariamente. Muitos vendedores aceitam compradores pessoa física para quantidades menores.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Calcular preço atacado
        function calculateWholesale(input) {
            const productId = input.dataset.productId;
            const quantity = parseInt(input.value);
            
            // Obter preços do produto
            const productElement = input.closest('.product-card');
            const retailPrice = parseFloat(productElement.querySelector('.retail-price .value').textContent
                .replace('MT ', '')
                .replace('.', '')
                .replace(',', '.'));
            const wholesalePrice = parseFloat(productElement.querySelector('.wholesale-price .value').textContent
                .replace('MT ', '')
                .replace('.', '')
                .replace(',', '.'));
            
            // Calcular totais
            const totalPrice = wholesalePrice * quantity;
            const retailTotal = retailPrice * quantity;
            const savings = retailTotal - totalPrice;
            
            // Atualizar valores
            document.getElementById(`total-price-${productId}`).textContent = 
                `MT ${totalPrice.toFixed(2).replace('.', ',')}`;
            document.getElementById(`savings-${productId}`).textContent = 
                `MT ${savings.toFixed(2).replace('.', ',')}`;
            
            // Atualizar botão de compra
            const buyButton = productElement.querySelector('.btn-add-to-cart');
            buyButton.dataset.quantity = quantity;
        }
        
        // Adicionar ao carrinho (atacado)
        function addToCartWholesale(button) {
            const productId = button.dataset.productId;
            const quantity = parseInt(button.dataset.quantity);
            
            // Verificar quantidade mínima
            const productElement = button.closest('.product-card');
            const minQuantity = parseInt(productElement.querySelector('.wholesale-conditions .condition:first-child span')
                .textContent.replace('Mínimo: ', '').replace(' unidades', '').replace('.', ''));
            
            if (quantity < minQuantity) {
                showNotification(`Quantidade mínima: ${minQuantity} unidades`, 'error');
                return;
            }
            
            fetch('includes/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    product_id: productId, 
                    quantity: quantity,
                    wholesale: true 
                })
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
        
        // Contatar vendedor
        function contactSeller(button) {
            const productId = button.dataset.productId;
            const storeId = button.dataset.storeId;
            
            // Abrir modal de contato
            openContactModal(productId, storeId);
        }
        
        // Abrir modal de contato
        function openContactModal(productId, storeId) {
            // Criar modal
            const modal = document.createElement('div');
            modal.className = 'modal contact-modal';
            modal.innerHTML = `
                <div class="modal-content">
                    <button class="close-modal">&times;</button>
                    <h2><i class="fas fa-comment-dots"></i> Falar com Vendedor</h2>
                    
                    <div class="contact-form">
                        <div class="form-group">
                            <label>Assunto</label>
                            <input type="text" id="contactSubject" placeholder="Interesse em compra atacado" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Mensagem</label>
                            <textarea id="contactMessage" rows="5" required>
Olá, estou interessado em comprar este produto por atacado.
Produto ID: ${productId}

Por favor, entre em contato para discutirmos:
1. Quantidade desejada
2. Preço negociado
3. Condições de pagamento
4. Prazos de entrega

Aguardo seu retorno.
                            </textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Quantidade de interesse</label>
                            <input type="number" id="contactQuantity" min="1" value="100" required>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" class="btn-cancel" onclick="closeModal(this)">Cancelar</button>
                            <button type="button" class="btn-send" onclick="sendContactMessage(${productId}, ${storeId})">Enviar Mensagem</button>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
            
            // Fechar modal
            modal.querySelector('.close-modal').addEventListener('click', () => {
                modal.remove();
                document.body.style.overflow = '';
            });
        }
        
        // Enviar mensagem de contato
        function sendContactMessage(productId, storeId) {
            const subject = document.getElementById('contactSubject').value;
            const message = document.getElementById('contactMessage').value;
            const quantity = document.getElementById('contactQuantity').value;
            
            fetch('includes/send_contact_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    product_id: productId,
                    store_id: storeId,
                    subject: subject,
                    message: message,
                    quantity: quantity
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Mensagem enviada com sucesso!', 'success');
                    document.querySelector('.contact-modal')?.remove();
                    document.body.style.overflow = '';
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro ao enviar mensagem', 'error');
            });
        }
        
        // Fechar modal
        function closeModal(button) {
            const modal = button.closest('.modal');
            modal.remove();
            document.body.style.overflow = '';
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
        
        // Inicializar calculadoras
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar todas as calculadoras
            document.querySelectorAll('.quantity-input').forEach(input => {
                calculateWholesale(input);
            });
            
            // FAQ toggle
            document.querySelectorAll('.faq-question').forEach(question => {
                question.addEventListener('click', function() {
                    const answer = this.nextElementSibling;
                    const icon = this.querySelector('i');
                    
                    // Toggle answer
                    answer.style.display = answer.style.display === 'block' ? 'none' : 'block';
                    
                    // Rotate icon
                    icon.classList.toggle('fa-chevron-down');
                    icon.classList.toggle('fa-chevron-up');
                });
            });
            
            // Tipos de atacado
            document.querySelectorAll('.wholesale-types .type-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.wholesale-types .type-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Filtrar produtos
                    const type = this.dataset.type;
                    filterWholesaleProducts(type);
                });
            });
        });
        
        // Filtrar produtos atacado
        function filterWholesaleProducts(type) {
            const products = document.querySelectorAll('.product-card.wholesale');
            
            products.forEach(product => {
                if (type === 'all') {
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