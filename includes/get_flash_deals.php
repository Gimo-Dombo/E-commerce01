<?php
// includes/get_flash_deals.php
//require_once '..../../config/database.php';
require_once __DIR__ . '/../config/database.php';

//header('Content-Type: application/json');

$db = new Database();
$conn = $db->getConnection();

$deals = [];

if ($conn) {
    try {
        // Buscar ofertas relâmpago
        $query = "SELECT p.*,
                         c.nome as categoria_nome,
                         l.nome_loja,
                         l.verificada as loja_verificada,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem,
                         (SELECT COUNT(*) FROM avaliacoes a WHERE a.produto_id = p.id) as total_avaliacoes,
                         (SELECT AVG(classificacao) FROM avaliacoes a WHERE a.produto_id = p.id) as media_avaliacao,
                         p.quantidade as estoque_atual,
                         ROUND(((p.preco_original - p.preco) / p.preco_original * 100)) as percentual_desconto,
                         FLOOR(RAND() * 100) + 1 as vendidos_hoje
                  FROM produtos p
                  JOIN categorias c ON p.categoria_id = c.id
                  JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  WHERE p.status = 'ativo'
                  AND p.preco_original > p.preco
                  AND p.preco_original IS NOT NULL
                  AND p.quantidade > 0
                  ORDER BY p.criado_em DESC
                  LIMIT 8";
        
        $stmt = $conn->query($query);
        $deals = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Gerar HTML das ofertas
        $html = '';
        foreach ($deals as $deal) {
            $rating = round($deal['media_avaliacao'] ?? 0);
            $stock_percentage = min(100, ($deal['vendidos_hoje'] / ($deal['vendidos_hoje'] + $deal['estoque_atual'])) * 100);
            $remaining = $deal['estoque_atual'];
            
            $html .= '
            <div class="deal-card">
                <div class="deal-badge">
                    -' . $deal['percentual_desconto'] . '%
                </div>
                
                <div class="deal-image">
                    <a href="produto.php?id=' . $deal['id'] . '">
                        <img src="' . ($deal['imagem'] ?: 'images/default-product.jpg') . '" 
                             alt="' . htmlspecialchars($deal['nome']) . '">
                    </a>
                </div>
                
                <div class="deal-info">
                    <h3 class="deal-title">
                        <a href="produto.php?id=' . $deal['id'] . '">
                            ' . htmlspecialchars($deal['nome']) . '
                        </a>
                    </h3>
                    
                    <div class="deal-store">
                        <span class="store-name">' . htmlspecialchars($deal['nome_loja']) . '</span>
                        ' . ($deal['loja_verificada'] ? '<span class="verified-badge"><i class="fas fa-check-circle"></i></span>' : '') . '
                    </div>
                    
                    <div class="deal-price">
                        <span class="deal-price-current">
                            MT ' . number_format($deal['preco'], 2, ',', '.') . '
                        </span>
                        <span class="deal-price-old">
                            MT ' . number_format($deal['preco_original'], 2, ',', '.') . '
                        </span>
                        <span class="deal-discount">
                            Economize ' . $deal['percentual_desconto'] . '%
                        </span>
                    </div>
                    
                    ' . ($deal['media_avaliacao'] ? '
                    <div class="deal-rating">
                        <div class="stars">' . 
                            str_repeat('<i class="fas fa-star"></i>', $rating) .
                            str_repeat('<i class="far fa-star"></i>', 5 - $rating) . '
                        </div>
                        <span class="rating-count">(' . $deal['total_avaliacoes'] . ')</span>
                    </div>' : '') . '
                    
                    <div class="deal-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ' . $stock_percentage . '%"></div>
                        </div>
                        <div class="progress-info">
                            <span>Vendidos: ' . $deal['vendidos_hoje'] . '</span>
                            <span>Restam: ' . $remaining . '</span>
                        </div>
                    </div>
                    
                    <div class="deal-actions">
                        <button class="btn-deal-cart" 
                                data-product-id="' . $deal['id'] . '"
                                onclick="addToCart(this)">
                            <i class="fas fa-shopping-cart"></i>
                            Comprar Agora
                        </button>
                        <button class="btn-deal-wishlist" 
                                data-product-id="' . $deal['id'] . '"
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
            'count' => count($deals)
        ]);
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar ofertas relâmpago: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao carregar ofertas'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Erro de conexão com o banco de dados'
    ]);
}
?>