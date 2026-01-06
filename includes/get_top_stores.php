<?php
// includes/get_top_stores.php
//require_once '..../../config/database.php';
require_once __DIR__ . '/../config/database.php';

//header('Content-Type: application/json');

$db = new Database();
$conn = $db->getConnection();

$stores = [];

if ($conn) {
    try {
        // Buscar lojas em destaque
        $query = "SELECT l.*,
                         u.nome_completo as vendedor_nome,
                         COUNT(DISTINCT p.id) as total_produtos,
                         AVG(a.classificacao) as avaliacao_media,
                         COUNT(DISTINCT a.id) as total_avaliacoes,
                         COUNT(DISTINCT seg.id) as seguidores
                  FROM lojas l
                  JOIN usuarios u ON l.vendedor_id = u.id
                  LEFT JOIN produtos p ON l.vendedor_id = p.vendedor_id AND p.status = 'ativo'
                  LEFT JOIN avaliacoes a ON p.id = a.produto_id
                  LEFT JOIN seguidores_lojas seg ON l.id = seg.loja_id
                  WHERE l.status = 'ativo'
                  AND l.verificada = TRUE
                  GROUP BY l.id
                  ORDER BY seguidores DESC, total_produtos DESC
                  LIMIT 8";
        
        $stmt = $conn->query($query);
        $stores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Gerar HTML das lojas
        $html = '';
        foreach ($stores as $store) {
            $rating = round($store['avaliacao_media'] ?? 0);
            
            $html .= '
            <div class="store-card">
                <div class="store-header">
                    ' . ($store['verificada'] ? '
                    <span class="store-badge verified">
                        <i class="fas fa-check-circle"></i>
                        Verificada
                    </span>' : '') . '
                    
                    <div class="store-logo">
                        <img src="' . ($store['logo'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($store['nome_loja']) . '&background=2196F3&color=fff') . '" 
                             alt="' . htmlspecialchars($store['nome_loja']) . '">
                    </div>
                    
                    <h3 class="store-name">
                        <a href="loja.php?id=' . $store['id'] . '">
                            ' . htmlspecialchars($store['nome_loja']) . '
                        </a>
                    </h3>
                    
                    <div class="store-location">
                        <i class="fas fa-map-marker-alt"></i>
                        ' . htmlspecialchars($store['cidade'] . ', ' . $store['provincia']) . '
                    </div>
                    
                    ' . ($store['categoria_principal'] ? '
                    <span class="store-category">
                        ' . htmlspecialchars($store['categoria_principal']) . '
                    </span>' : '') . '
                </div>
                
                <div class="store-body">
                    <p class="store-description">
                        ' . (strlen($store['descricao'] ?? '') > 100 ? 
                           substr(htmlspecialchars($store['descricao']), 0, 100) . '...' : 
                           htmlspecialchars($store['descricao'] ?? '')) . '
                    </p>
                    
                    <div class="store-stats">
                        <div class="stat">
                            <i class="fas fa-box"></i>
                            <span>' . number_format($store['total_produtos'] ?? 0, 0, ',', '.') . ' produtos</span>
                        </div>
                        <div class="stat">
                            <i class="fas fa-users"></i>
                            <span>' . number_format($store['seguidores'] ?? 0, 0, ',', '.') . ' seguidores</span>
                        </div>
                    </div>
                    
                    ' . ($store['avaliacao_media'] ? '
                    <div class="store-rating">
                        <div class="stars">' . 
                            str_repeat('<i class="fas fa-star"></i>', $rating) .
                            str_repeat('<i class="far fa-star"></i>', 5 - $rating) . '
                        </div>
                        <span class="rating-value">
                            ' . number_format($store['avaliacao_media'], 1, ',', '.') . '
                            <small>(' . ($store['total_avaliacoes'] ?? 0) . ')</small>
                        </span>
                    </div>' : '
                    <div class="no-rating">
                        <i class="far fa-star"></i>
                        <span>Sem avaliações</span>
                    </div>') . '
                    
                    <div class="store-actions">
                        <a href="loja.php?id=' . $store['id'] . '" class="btn-visit-store">
                            <i class="fas fa-eye"></i>
                            Ver Loja
                        </a>
                        <button class="btn-follow-store" 
                                data-store-id="' . $store['id'] . '"
                                onclick="toggleFollow(this)">
                            <i class="fas fa-user-plus"></i>
                            Seguir
                        </button>
                    </div>
                </div>
            </div>';
        }
        
        echo json_encode([
            'success' => true,
            'html' => $html,
            'count' => count($stores)
        ]);
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar lojas em destaque: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao carregar lojas'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Erro de conexão com o banco de dados'
    ]);
}
?>