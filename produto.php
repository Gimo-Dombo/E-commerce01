<?php
// produto.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();
$user_id = $isLoggedIn ? $_SESSION['user_id'] : null;

// Obter ID do produto
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    header('Location: produtos.php');
    exit;
}

// Obter informações do produto
$db = new Database();
$conn = $db->getConnection();

$product = null;
$images = [];
$related_products = [];
$reviews = [];

if ($conn) {
    try {
        // Incrementar visualizações
        $query = "UPDATE produtos SET visualizacoes = visualizacoes + 1 WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $product_id);
        $stmt->execute();
        
        // Obter informações do produto
        $query = "SELECT p.*, 
                         c.nome as categoria_nome,
                         c.slug as categoria_slug,
                         u.nome_completo as vendedor_nome,
                         u.telefone as vendedor_telefone,
                         l.nome_loja,
                         l.descricao as loja_descricao,
                         l.logo as loja_logo,
                         l.avaliacao as loja_avaliacao,
                         l.total_vendas as loja_total_vendas,
                         (SELECT COUNT(*) FROM pedidos WHERE produto_id = p.id) as vendidos
                  FROM produtos p
                  LEFT JOIN categorias c ON p.categoria_id = c.id
                  LEFT JOIN usuarios u ON p.vendedor_id = u.id
                  LEFT JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  WHERE p.id = :id AND p.status = 'ativo'";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $product_id);
        $stmt->execute();
        
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            header('Location: produtos.php');
            exit;
        }
        
        // Obter imagens do produto
        $query = "SELECT * FROM produto_imagens WHERE produto_id = :product_id ORDER BY principal DESC, ordem_exibicao";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obter produtos relacionados
        $query = "SELECT p.*, 
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                  FROM produtos p
                  WHERE p.categoria_id = :category_id 
                    AND p.id != :product_id 
                    AND p.status = 'ativo'
                  ORDER BY RAND() 
                  LIMIT 4";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':category_id', $product['categoria_id']);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        $related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obter avaliações
        $query = "SELECT a.*, u.nome_completo, u.imagem_perfil 
                  FROM avaliacoes a
                  LEFT JOIN usuarios u ON a.usuario_id = u.id
                  WHERE a.produto_id = :product_id AND a.aprovado = TRUE
                  ORDER BY a.criado_em DESC
                  LIMIT 10";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Verificar se usuário já favoritou este produto
        if ($user_id) {
            $query = "SELECT id FROM favoritos WHERE usuario_id = :user_id AND produto_id = :product_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            $is_favorited = $stmt->rowCount() > 0;
        }
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar produto: " . $e->getMessage());
        header('Location: produtos.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['nome']); ?> - Xhalunga Inc.</title>
    <link rel="stylesheet" href="css/product-detail.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
    
    <!-- Meta tags para SEO -->
    <meta name="description" content="<?php echo htmlspecialchars($product['descricao_curta']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($product['nome']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($product['descricao_curta']); ?>">
    <meta property="og:image" content="<?php echo $images[0]['imagem_url'] ?? 'images/default-product.jpg'; ?>">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb-list">
                    <li><a href="index.php"><i class="fas fa-home"></i> Início</a></li>
                    <li><a href="categorias.php">Categorias</a></li>
                    <li><a href="categoria.php?id=<?php echo $product['categoria_id']; ?>">
                        <?php echo htmlspecialchars($product['categoria_nome']); ?>
                    </a></li>
                    <li class="active"><?php echo htmlspecialchars($product['nome']); ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="product-detail-page">
        <div class="container">
            <div class="product-detail">
                <!-- Galeria de imagens -->
                <div class="product-gallery">
                    <div class="gallery-main">
                        <div class="swiper productGallerySwiper">
                            <div class="swiper-wrapper">
                                <?php if (empty($images)): ?>
                                    <div class="swiper-slide">
                                        <img src="images/default-product.jpg" alt="<?php echo htmlspecialchars($product['nome']); ?>">
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($images as $image): ?>
                                        <div class="swiper-slide">
                                            <img src="<?php echo $image['imagem_url']; ?>" 
                                                 alt="<?php echo htmlspecialchars($product['nome']); ?>">
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="swiper-button-next"></div>
                            <div class="swiper-button-prev"></div>
                        </div>
                    </div>
                    
                    <?php if (!empty($images) && count($images) > 1): ?>
                        <div class="gallery-thumbs">
                            <div class="swiper productThumbsSwiper">
                                <div class="swiper-wrapper">
                                    <?php foreach ($images as $image): ?>
                                        <div class="swiper-slide">
                                            <img src="<?php echo $image['imagem_url']; ?>" 
                                                 alt="<?php echo htmlspecialchars($product['nome']); ?>">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="product-share">
                        <h4>Compartilhar:</h4>
                        <div class="share-buttons">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode("https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" 
                               target="_blank" class="share-btn facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="https://api.whatsapp.com/send?text=<?php echo urlencode($product['nome'] . " - https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" 
                               target="_blank" class="share-btn whatsapp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                            <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($product['nome'] . " - https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" 
                               target="_blank" class="share-btn twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <button class="share-btn link" onclick="copyToClipboard()" title="Copiar link">
                                <i class="fas fa-link"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Informações do produto -->
                <div class="product-info">
                    <div class="product-header">
                        <div class="product-badges">
                            <?php if ($product['promocao_relampago']): ?>
                                <span class="badge flash">Oferta Relâmpago</span>
                            <?php endif; ?>
                            <?php if ($product['em_destaque']): ?>
                                <span class="badge featured">Destaque</span>
                            <?php endif; ?>
                            <?php if ($product['condicao'] == 'novo'): ?>
                                <span class="badge new">Novo</span>
                            <?php elseif ($product['condicao'] == 'usado'): ?>
                                <span class="badge used">Usado</span>
                            <?php else: ?>
                                <span class="badge refurbished">Recondicionado</span>
                            <?php endif; ?>
                        </div>
                        
                        <h1 class="product-title"><?php echo htmlspecialchars($product['nome']); ?></h1>
                        
                        <div class="product-meta">
                            <div class="product-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?php echo $i <= floor($product['avaliacao']) ? '' : '-o'; ?>"></i>
                                <?php endfor; ?>
                                <span class="rating-value"><?php echo number_format($product['avaliacao'], 1); ?></span>
                                <span class="rating-count">(<?php echo $product['total_avaliacoes']; ?> avaliações)</span>
                                <a href="#reviews" class="review-link">Ver avaliações</a>
                            </div>
                            <div class="product-sku">
                                <span>SKU:</span>
                                <strong><?php echo $product['codigo']; ?></strong>
                            </div>
                            <div class="product-stock">
                                <?php if ($product['quantidade'] > 0): ?>
                                    <span class="in-stock">
                                        <i class="fas fa-check-circle"></i>
                                        <?php echo $product['quantidade']; ?> disponíveis
                                    </span>
                                <?php else: ?>
                                    <span class="out-of-stock">
                                        <i class="fas fa-times-circle"></i>
                                        Esgotado
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="product-pricing">
                        <?php if ($product['preco_original'] && $product['preco_original'] > $product['preco']): ?>
                            <div class="original-price">
                                MT <?php echo number_format($product['preco_original'], 2, ',', '.'); ?>
                            </div>
                            <div class="discount-percent">
                                <?php 
                                $discount = (($product['preco_original'] - $product['preco']) / $product['preco_original']) * 100;
                                echo round($discount) . '% OFF';
                                ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="current-price">
                            MT <?php echo number_format($product['preco'], 2, ',', '.'); ?>
                        </div>
                        
                        <?php if ($product['promocao_relampago'] && $product['fim_promocao']): ?>
                            <div class="flash-deal-countdown">
                                <h4>A oferta termina em:</h4>
                                <div class="countdown" id="productCountdown" 
                                     data-end="<?php echo $product['fim_promocao']; ?>">
                                    <div class="countdown-item">
                                        <span class="countdown-value days">00</span>
                                        <span class="countdown-label">Dias</span>
                                    </div>
                                    <div class="countdown-item">
                                        <span class="countdown-value hours">00</span>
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
                        <?php endif; ?>
                    </div>

                    <div class="product-description">
                        <h3>Descrição</h3>
                        <div class="description-content">
                            <?php echo nl2br(htmlspecialchars($product['descricao'])); ?>
                        </div>
                    </div>

                    <div class="product-specifications">
                        <h3>Especificações</h3>
                        <div class="specs-grid">
                            <?php if ($product['marca']): ?>
                                <div class="spec-item">
                                    <span class="spec-label">Marca:</span>
                                    <span class="spec-value"><?php echo htmlspecialchars($product['marca']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="spec-item">
                                <span class="spec-label">Condição:</span>
                                <span class="spec-value">
                                    <?php echo ucfirst($product['condicao']); ?>
                                </span>
                            </div>
                            
                            <?php if ($product['peso']): ?>
                                <div class="spec-item">
                                    <span class="spec-label">Peso:</span>
                                    <span class="spec-value"><?php echo $product['peso']; ?> kg</span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($product['dimensoes']): ?>
                                <div class="spec-item">
                                    <span class="spec-label">Dimensões:</span>
                                    <span class="spec-value"><?php echo $product['dimensoes']; ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="product-actions">
                        <div class="quantity-selector">
                            <button class="qty-btn minus" id="qtyMinus">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['quantidade']; ?>">
                            <button class="qty-btn plus" id="qtyPlus">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        
                        <div class="action-buttons">
                            <button class="btn-add-to-cart" id="addToCartBtn"
                                    <?php echo $product['quantidade'] == 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i>
                                Adicionar ao Carrinho
                            </button>
                            
                            <button class="btn-buy-now" id="buyNowBtn"
                                    <?php echo $product['quantidade'] == 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-bolt"></i>
                                Comprar Agora
                            </button>
                            
                            <button class="btn-wishlist" id="wishlistBtn"
                                    data-product-id="<?php echo $product_id; ?>"
                                    data-favorited="<?php echo isset($is_favorited) && $is_favorited ? 'true' : 'false'; ?>">
                                <i class="<?php echo (isset($is_favorited) && $is_favorited) ? 'fas' : 'far'; ?> fa-heart"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Informações do vendedor -->
                    <div class="seller-info">
                        <div class="seller-header">
                            <div class="seller-logo">
                                <img src="<?php echo $product['loja_logo'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($product['nome_loja']) . '&background=2196F3&color=fff'; ?>" 
                                     alt="<?php echo htmlspecialchars($product['nome_loja']); ?>">
                            </div>
                            <div class="seller-details">
                                <h3>
                                    <a href="loja.php?id=<?php echo $product['vendedor_id']; ?>">
                                        <?php echo htmlspecialchars($product['nome_loja']); ?>
                                    </a>
                                </h3>
                                <div class="seller-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star<?php echo $i <= floor($product['loja_avaliacao']) ? '' : '-o'; ?>"></i>
                                    <?php endfor; ?>
                                    <span>(<?php echo $product['loja_total_vendas']; ?> vendas)</span>
                                </div>
                                <p class="seller-description">
                                    <?php echo htmlspecialchars($product['loja_descricao']); ?>
                                </p>
                            </div>
                        </div>
                        <div class="seller-actions">
                            <button class="btn-contact-seller" onclick="openChat(<?php echo $product['vendedor_id']; ?>)">
                                <i class="fas fa-comments"></i>
                                Contatar Vendedor
                            </button>
                            <a href="loja.php?id=<?php echo $product['vendedor_id']; ?>" class="btn-view-store">
                                <i class="fas fa-store"></i>
                                Ver Loja
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Abas de detalhes -->
            <div class="product-tabs">
                <nav class="tabs-nav">
                    <button class="tab-btn active" data-tab="description">Descrição Detalhada</button>
                    <button class="tab-btn" data-tab="specifications">Especificações</button>
                    <button class="tab-btn" data-tab="reviews">Avaliações (<?php echo count($reviews); ?>)</button>
                    <button class="tab-btn" data-tab="shipping">Entrega & Devolução</button>
                </nav>
                
                <div class="tabs-content">
                    <div class="tab-pane active" id="description">
                        <div class="detailed-description">
                            <?php echo nl2br(htmlspecialchars($product['descricao'])); ?>
                        </div>
                    </div>
                    
                    <div class="tab-pane" id="specifications">
                        <div class="specifications-table">
                            <table>
                                <tbody>
                                    <tr>
                                        <th>Marca</th>
                                        <td><?php echo htmlspecialchars($product['marca']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Modelo</th>
                                        <td><?php echo htmlspecialchars($product['codigo']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Condição</th>
                                        <td><?php echo ucfirst($product['condicao']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Peso</th>
                                        <td><?php echo $product['peso']; ?> kg</td>
                                    </tr>
                                    <tr>
                                        <th>Dimensões</th>
                                        <td><?php echo $product['dimensoes']; ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="tab-pane" id="reviews">
                        <div class="reviews-section">
                            <div class="reviews-summary">
                                <div class="overall-rating">
                                    <div class="rating-number">
                                        <?php echo number_format($product['avaliacao'], 1); ?>
                                        <span>/5</span>
                                    </div>
                                    <div class="rating-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star<?php echo $i <= floor($product['avaliacao']) ? '' : '-o'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <div class="rating-count">
                                        <?php echo $product['total_avaliacoes']; ?> avaliações
                                    </div>
                                </div>
                                
                                <div class="rating-bars">
                                    <?php
                                    $ratings = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
                                    if ($conn && $product['total_avaliacoes'] > 0) {
                                        $query = "SELECT classificacao, COUNT(*) as count 
                                                  FROM avaliacoes 
                                                  WHERE produto_id = :product_id AND aprovado = TRUE
                                                  GROUP BY classificacao";
                                        $stmt = $conn->prepare($query);
                                        $stmt->bindParam(':product_id', $product_id);
                                        $stmt->execute();
                                        
                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            $ratings[$row['classificacao']] = $row['count'];
                                        }
                                    }
                                    
                                    foreach (array_reverse($ratings, true) as $stars => $count):
                                        $percentage = $product['total_avaliacoes'] > 0 ? 
                                            ($count / $product['total_avaliacoes']) * 100 : 0;
                                    ?>
                                        <div class="rating-bar">
                                            <div class="stars">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star<?php echo $i <= $stars ? '' : '-o'; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                            <div class="bar">
                                                <div class="bar-fill" style="width: <?php echo $percentage; ?>%"></div>
                                            </div>
                                            <div class="count"><?php echo $count; ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="reviews-list">
                                <?php if (empty($reviews)): ?>
                                    <div class="no-reviews">
                                        <i class="fas fa-comment"></i>
                                        <h4>Este produto ainda não tem avaliações</h4>
                                        <p>Seja o primeiro a avaliar este produto!</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($reviews as $review): ?>
                                        <div class="review-item">
                                            <div class="review-header">
                                                <div class="reviewer-avatar">
                                                    <img src="<?php echo $review['imagem_perfil'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($review['nome_completo']) . '&background=4CAF50&color=fff'; ?>" 
                                                         alt="<?php echo htmlspecialchars($review['nome_completo']); ?>">
                                                </div>
                                                <div class="reviewer-info">
                                                    <h4><?php echo htmlspecialchars($review['nome_completo']); ?></h4>
                                                    <div class="review-rating">
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <i class="fas fa-star<?php echo $i <= $review['classificacao'] ? '' : '-o'; ?>"></i>
                                                        <?php endfor; ?>
                                                        <span class="review-date">
                                                            <?php echo date('d/m/Y', strtotime($review['criado_em'])); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="review-content">
                                                <p><?php echo nl2br(htmlspecialchars($review['comentario'])); ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($isLoggedIn): ?>
                                <div class="add-review-form">
                                    <h4>Deixe sua avaliação</h4>
                                    <form id="reviewForm" method="POST" action="includes/add_review.php">
                                        <input type="hidden" name="produto_id" value="<?php echo $product_id; ?>">
                                        
                                        <div class="form-group">
                                            <label>Avaliação</label>
                                            <div class="rating-input">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="far fa-star" data-rating="<?php echo $i; ?>"></i>
                                                <?php endfor; ?>
                                                <input type="hidden" name="classificacao" id="reviewRating" value="5">
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="reviewComment">Seu comentário</label>
                                            <textarea id="reviewComment" name="comentario" rows="4" 
                                                      placeholder="Compartilhe sua experiência com este produto..." required></textarea>
                                        </div>
                                        
                                        <button type="submit" class="btn-submit-review">
                                            <i class="fas fa-paper-plane"></i>
                                            Enviar Avaliação
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="login-to-review">
                                    <p>Faça <a href="login.php">login</a> para deixar uma avaliação</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="tab-pane" id="shipping">
                        <div class="shipping-info">
                            <h4>Política de Entrega</h4>
                            <ul>
                                <li><i class="fas fa-check"></i> Entrega em todo Moçambique</li>
                                <li><i class="fas fa-check"></i> Prazo de entrega: 3-7 dias úteis</li>
                                <li><i class="fas fa-check"></i> Rastreamento disponível</li>
                                <li><i class="fas fa-check"></i> Entrega gratuita para compras acima de MT 5000</li>
                            </ul>
                            
                            <h4>Política de Devolução</h4>
                            <ul>
                                <li><i class="fas fa-check"></i> 15 dias para devolução</li>
                                <li><i class="fas fa-check"></i> Produto deve estar na embalagem original</li>
                                <li><i class="fas fa-check"></i> Reembolso processado em 5 dias úteis</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Produtos relacionados -->
            <?php if (!empty($related_products)): ?>
                <div class="related-products">
                    <h2>Produtos Relacionados</h2>
                    <div class="products-grid">
                        <?php foreach ($related_products as $related): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <a href="produto.php?id=<?php echo $related['id']; ?>">
                                        <img src="<?php echo $related['imagem_principal'] ?: 'images/default-product.jpg'; ?>" 
                                             alt="<?php echo htmlspecialchars($related['nome']); ?>">
                                    </a>
                                </div>
                                <div class="product-info">
                                    <h3 class="product-title">
                                        <a href="produto.php?id=<?php echo $related['id']; ?>">
                                            <?php echo htmlspecialchars($related['nome']); ?>
                                        </a>
                                    </h3>
                                    <div class="product-price">
                                        MT <?php echo number_format($related['preco'], 2, ',', '.'); ?>
                                    </div>
                                    <button class="btn-add-to-cart" 
                                            data-product-id="<?php echo $related['id']; ?>"
                                            <?php echo $related['quantidade'] == 0 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-shopping-cart"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="js/product-detail.js"></script>
    
    <script>
        // Inicializar galeria Swiper
        document.addEventListener('DOMContentLoaded', function() {
            const gallerySwiper = new Swiper('.productGallerySwiper', {
                spaceBetween: 10,
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
                thumbs: {
                    swiper: {
                        el: '.productThumbsSwiper',
                        slidesPerView: 4,
                        spaceBetween: 10,
                        freeMode: true,
                        watchSlidesProgress: true,
                    },
                },
            });
            
            // Contagem regressiva para ofertas
            const countdownElement = document.getElementById('productCountdown');
            if (countdownElement) {
                const endTime = new Date(countdownElement.dataset.end).getTime();
                startCountdown(endTime, countdownElement);
            }
            
            // Seletor de quantidade
            const quantityInput = document.getElementById('quantity');
            const qtyMinus = document.getElementById('qtyMinus');
            const qtyPlus = document.getElementById('qtyPlus');
            
            qtyMinus.addEventListener('click', () => {
                let value = parseInt(quantityInput.value);
                if (value > 1) quantityInput.value = value - 1;
            });
            
            qtyPlus.addEventListener('click', () => {
                let value = parseInt(quantityInput.value);
                const max = parseInt(quantityInput.max);
                if (value < max) quantityInput.value = value + 1;
            });
            
            // Botão de favoritos
            const wishlistBtn = document.getElementById('wishlistBtn');
            wishlistBtn.addEventListener('click', toggleWishlist);
            
            // Botão de adicionar ao carrinho
            const addToCartBtn = document.getElementById('addToCartBtn');
            addToCartBtn.addEventListener('click', addToCart);
            
            // Botão de comprar agora
            const buyNowBtn = document.getElementById('buyNowBtn');
            buyNowBtn.addEventListener('click', buyNow);
            
            // Sistema de avaliações
            const ratingStars = document.querySelectorAll('.rating-input i');
            ratingStars.forEach(star => {
                star.addEventListener('click', setRating);
            });
            
            // Tabs
            const tabButtons = document.querySelectorAll('.tab-btn');
            const tabPanes = document.querySelectorAll('.tab-pane');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const tabId = button.dataset.tab;
                    
                    // Remover classe ativa de todos
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabPanes.forEach(pane => pane.classList.remove('active'));
                    
                    // Adicionar classe ativa
                    button.classList.add('active');
                    document.getElementById(tabId).classList.add('active');
                });
            });
        });
        
        function startCountdown(endTime, element) {
            const updateCountdown = () => {
                const now = new Date().getTime();
                const distance = endTime - now;
                
                if (distance < 0) {
                    element.innerHTML = '<div class="countdown-ended">Oferta expirada!</div>';
                    return;
                }
                
                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                
                element.querySelector('.days').textContent = days.toString().padStart(2, '0');
                element.querySelector('.hours').textContent = hours.toString().padStart(2, '0');
                element.querySelector('.minutes').textContent = minutes.toString().padStart(2, '0');
                element.querySelector('.seconds').textContent = seconds.toString().padStart(2, '0');
            };
            
            updateCountdown();
            setInterval(updateCountdown, 1000);
        }
        
        function toggleWishlist() {
            const button = this;
            const productId = button.dataset.productId;
            const isFavorited = button.dataset.favorited === 'true';
            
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
                    const icon = button.querySelector('i');
                    
                    if (data.is_favorited) {
                        icon.classList.remove('far');
                        icon.classList.add('fas');
                        button.dataset.favorited = 'true';
                        showNotification('Produto adicionado aos favoritos!', 'success');
                    } else {
                        icon.classList.remove('fas');
                        icon.classList.add('far');
                        button.dataset.favorited = 'false';
                        showNotification('Produto removido dos favoritos', 'info');
                    }
                } else {
                    if (data.redirect) {
                        window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                    } else {
                        showNotification(data.message, 'error');
                    }
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro ao processar solicitação', 'error');
            });
        }
        
        function addToCart() {
            const quantity = parseInt(document.getElementById('quantity').value);
            const productId = <?php echo $product_id; ?>;
            
            fetch('includes/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    product_id: productId, 
                    quantity: quantity 
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Produto adicionado ao carrinho!', 'success');
                    updateCartCount();
                } else {
                    if (data.redirect) {
                        window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                    } else {
                        showNotification(data.message, 'error');
                    }
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro ao adicionar produto', 'error');
            });
        }
        
        function buyNow() {
            const quantity = parseInt(document.getElementById('quantity').value);
            const productId = <?php echo $product_id; ?>;
            
            fetch('includes/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    product_id: productId, 
                    quantity: quantity,
                    checkout: true 
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'checkout.php';
                } else {
                    if (data.redirect) {
                        window.location.href = 'login.php?redirect=' + encodeURIComponent('checkout.php');
                    } else {
                        showNotification(data.message, 'error');
                    }
                }
            });
        }
        
        function setRating() {
            const rating = parseInt(this.dataset.rating);
            const stars = document.querySelectorAll('.rating-input i');
            const ratingInput = document.getElementById('reviewRating');
            
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.remove('far');
                    star.classList.add('fas');
                } else {
                    star.classList.remove('fas');
                    star.classList.add('far');
                }
            });
            
            ratingInput.value = rating;
        }
        
        function updateCartCount() {
            fetch('includes/get_cart_count.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const cartCountElement = document.getElementById('cartCount');
                        if (cartCountElement) {
                            cartCountElement.textContent = data.count;
                        }
                    }
                });
        }
        
        function showNotification(message, type = 'info') {
            // Implementação da função de notificação
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
        
        function copyToClipboard() {
            const url = window.location.href;
            navigator.clipboard.writeText(url)
                .then(() => showNotification('Link copiado para a área de transferência!', 'success'))
                .catch(() => showNotification('Erro ao copiar link', 'error'));
        }
        
        function openChat(sellerId) {
            <?php if ($isLoggedIn): ?>
                window.location.href = `mensagens.php?seller_id=${sellerId}`;
            <?php else: ?>
                window.location.href = `login.php?redirect=${encodeURIComponent(`mensagens.php?seller_id=${sellerId}`)}`;
            <?php endif; ?>
        }
    </script>
</body>
</html>