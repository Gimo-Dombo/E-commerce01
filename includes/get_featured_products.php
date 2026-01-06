<?php
// includes/get_featured_products.php
//require_once '..../../config/database.php';
require_once __DIR__ . '/../config/database.php';

//header('Content-Type: application/json');

$db = new Database();
$conn = $db->getConnection();

$products = [];

if ($conn) {
    try {
        // Buscar produtos em destaque
        $query = "SELECT p.*,
                         c.nome as categoria_nome,
                         l.nome_loja,
                         l.verificada as loja_verificada,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem,
                         (SELECT COUNT(*) FROM avaliacoes a WHERE a.produto_id = p.id) as total_avaliacoes,
                         (SELECT AVG(classificacao) FROM avaliacoes a WHERE a.produto_id = p.id) as media_avaliacao
                  FROM produtos p
                  JOIN categorias c ON p.categoria_id = c.id
                  JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  WHERE p.status = 'ativo'
                  AND p.destaque = TRUE
                  ORDER BY p.criado_em DESC
                  LIMIT 8";
        
        $stmt = $conn->query($query);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Gerar HTML dos produtos
        $html = '';
        foreach ($products as $product) {
            $discount = 0;
            if ($product['preco_original'] && $product['preco_original'] > $product['preco']) {
                $discount = round((($product['preco_original'] - $product['preco']) / $product['preco_original']) * 100);
            }
            
            $rating = round($product['media_avaliacao'] ?? 0);
            
            $html .= '
            <div class="product-card">
                ' . ($discount > 0 ? '<div class="product-badge">-' . $discount . '%</div>' : '') . '
                
                <div class="product-image">
                    <a href="produto.php?id=' . $product['id'] . '">
                        <img src="' . ($product['imagem'] ?: 'images/default-product.jpg') . '" 
                             alt="' . htmlspecialchars($product['nome']) . '">
                    </a>
                </div>
                
                <div class="product-info">
                    <div class="product-store">
                        <span class="store-name">' . htmlspecialchars($product['nome_loja']) . '</span>
                        ' . ($product['loja_verificada'] ? '<span class="verified-badge"><i class="fas fa-check-circle"></i></span>' : '') . '
                    </div>
                    
                    <h3 class="product-title">
                        <a href="produto.php?id=' . $product['id'] . '">
                            ' . htmlspecialchars($product['nome']) . '
                        </a>
                    </h3>
                    
                    <div class="product-category">
                        ' . htmlspecialchars($product['categoria_nome']) . '
                    </div>
                    
                    ' . ($product['media_avaliacao'] ? '
                    <div class="product-rating">
                        <div class="stars">' . 
                            str_repeat('<i class="fas fa-star"></i>', $rating) .
                            str_repeat('<i class="far fa-star"></i>', 5 - $rating) . '
                        </div>
                        <span class="rating-count">(' . $product['total_avaliacoes'] . ')</span>
                    </div>' : '') . '
                    
                    <div class="product-price">
                        <span class="price-current">
                            MT ' . number_format($product['preco'], 2, ',', '.') . '
                        </span>
                        ' . ($product['preco_original'] && $product['preco_original'] > $product['preco'] ? '
                        <span class="price-old">
                            MT ' . number_format($product['preco_original'], 2, ',', '.') . '
                        </span>' : '') . '
                    </div>
                    
                    <div class="product-actions">
                        <button class="btn-cart" 
                                data-product-id="' . $product['id'] . '"
                                onclick="addToCart(this)">
                            <i class="fas fa-shopping-cart"></i>
                            Comprar
                        </button>
                        <button class="btn-wishlist" 
                                data-product-id="' . $product['id'] . '"
                                onclick="toggleWishlist(this)">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                </div>
            </div>';
        }
        
        echo json_encode([
            'success' => true,
            'html' => $html,
            'count' => count($products)
        ]);
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar produtos em destaque: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao carregar produtos'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Erro de conexão com o banco de dados'
    ]);
}
?>