<?php
// lojas.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();
$page_title = "Lojas Verificadas - Xhalunga Inc.";

// Configuração de paginação
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 12;
$offset = ($page - 1) * $items_per_page;

// Filtros
$filters = [
    'categoria' => $_GET['categoria'] ?? '',
    'localizacao' => $_GET['localizacao'] ?? '',
    'ordenar' => $_GET['ordenar'] ?? 'recentes',
    'search' => $_GET['search'] ?? ''
];

// Conectar ao banco
$db = new Database();
$conn = $db->getConnection();

$stores = [];
$total_stores = 0;
$total_pages = 1;

if ($conn) {
    try {
        // Construir query base
        $query = "SELECT SQL_CALC_FOUND_ROWS 
                         l.*, 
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
                  WHERE l.status = 'ativo'";
        
        // Adicionar filtros
        $params = [];
        
        if (!empty($filters['categoria'])) {
            $query .= " AND l.categoria_principal = :categoria";
            $params[':categoria'] = $filters['categoria'];
        }
        
        if (!empty($filters['localizacao'])) {
            $query .= " AND l.cidade LIKE :localizacao";
            $params[':localizacao'] = "%{$filters['localizacao']}%";
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (l.nome_loja LIKE :search OR l.descricao LIKE :search)";
            $params[':search'] = "%{$filters['search']}%";
        }
        
        // Agrupar
        $query .= " GROUP BY l.id";
        
        // Ordenação
        switch ($filters['ordenar']) {
            case 'avaliacao':
                $query .= " ORDER BY avaliacao_media DESC";
                break;
            case 'produtos':
                $query .= " ORDER BY total_produtos DESC";
                break;
            case 'seguidores':
                $query .= " ORDER BY seguidores DESC";
                break;
            case 'antigas':
                $query .= " ORDER BY l.criado_em ASC";
                break;
            default:
                $query .= " ORDER BY l.criado_em DESC";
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
        
        $stores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obter total
        $stmt = $conn->query("SELECT FOUND_ROWS()");
        $total_stores = $stmt->fetchColumn();
        $total_pages = ceil($total_stores / $items_per_page);
        
        // Buscar categorias para filtros
        $query = "SELECT DISTINCT categoria_principal 
                  FROM lojas 
                  WHERE categoria_principal IS NOT NULL 
                  AND categoria_principal != ''
                  ORDER BY categoria_principal";
        $stmt = $conn->query($query);
        $categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Buscar cidades para filtros
        $query = "SELECT DISTINCT cidade 
                  FROM lojas 
                  WHERE cidade IS NOT NULL 
                  AND cidade != ''
                  ORDER BY cidade";
        $stmt = $conn->query($query);
        $cidades = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar lojas: " . $e->getMessage());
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
    <link rel="stylesheet" href="css/stores.css">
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
                    <li class="active">Lojas</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="stores-page">
        <div class="container">
            <!-- Header da Página -->
            <div class="page-header">
                <h1>Lojas Verificadas</h1>
                <p>Encontre as melhores lojas do marketplace moçambicano</p>
                <div class="header-stats">
                    <div class="stat">
                        <i class="fas fa-store"></i>
                        <span><?php echo number_format($total_stores, 0, ',', '.'); ?> Lojas</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-check-circle"></i>
                        <span>100% Verificadas</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-shield-alt"></i>
                        <span>Compra Segura</span>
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
                                       placeholder="Pesquisar lojas..."
                                       value="<?php echo htmlspecialchars($filters['search']); ?>">
                            </div>
                        </div>
                        
                        <!-- Categoria -->
                        <div class="filter-group">
                            <select name="categoria">
                                <option value="">Todas Categorias</option>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?php echo htmlspecialchars($categoria); ?>"
                                            <?php echo $filters['categoria'] == $categoria ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($categoria); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Localização -->
                        <div class="filter-group">
                            <select name="localizacao">
                                <option value="">Todas Localizações</option>
                                <?php foreach ($cidades as $cidade): ?>
                                    <option value="<?php echo htmlspecialchars($cidade); ?>"
                                            <?php echo $filters['localizacao'] == $cidade ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cidade); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Ordenação -->
                        <div class="filter-group">
                            <select name="ordenar">
                                <option value="recentes" <?php echo $filters['ordenar'] == 'recentes' ? 'selected' : ''; ?>>Mais Recentes</option>
                                <option value="avaliacao" <?php echo $filters['ordenar'] == 'avaliacao' ? 'selected' : ''; ?>>Melhor Avaliação</option>
                                <option value="produtos" <?php echo $filters['ordenar'] == 'produtos' ? 'selected' : ''; ?>>Mais Produtos</option>
                                <option value="seguidores" <?php echo $filters['ordenar'] == 'seguidores' ? 'selected' : ''; ?>>Mais Seguidores</option>
                                <option value="antigas" <?php echo $filters['ordenar'] == 'antigas' ? 'selected' : ''; ?>>Mais Antigas</option>
                            </select>
                        </div>
                        
                        <!-- Botões -->
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-filter"></i>
                                Filtrar
                            </button>
                            <a href="lojas.php" class="btn-clear">
                                <i class="fas fa-times"></i>
                                Limpar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Lista de Lojas -->
            <div class="stores-section">
                <?php if (empty($stores)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-store-slash"></i>
                        </div>
                        <h3>Nenhuma loja encontrada</h3>
                        <p>Tente ajustar seus filtros de pesquisa</p>
                        <a href="lojas.php" class="btn-primary">
                            <i class="fas fa-redo"></i>
                            Limpar Filtros
                        </a>
                    </div>
                <?php else: ?>
                    <div class="stores-grid">
                        <?php foreach ($stores as $store): ?>
                            <div class="store-card">
                                <div class="store-header">
                                    <!-- Verificação -->
                                    <?php if ($store['verificada']): ?>
                                        <span class="store-badge verified">
                                            <i class="fas fa-check-circle"></i>
                                            Verificada
                                        </span>
                                    <?php endif; ?>
                                    
                                    <!-- Logo -->
                                    <div class="store-logo">
                                        <img src="<?php echo $store['logo'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($store['nome_loja']) . '&background=2196F3&color=fff'; ?>" 
                                             alt="<?php echo htmlspecialchars($store['nome_loja']); ?>">
                                    </div>
                                    
                                    <!-- Nome e Localização -->
                                    <h3 class="store-name">
                                        <a href="loja.php?id=<?php echo $store['id']; ?>">
                                            <?php echo htmlspecialchars($store['nome_loja']); ?>
                                        </a>
                                    </h3>
                                    
                                    <div class="store-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($store['cidade'] . ', ' . $store['provincia']); ?>
                                    </div>
                                    
                                    <!-- Categoria -->
                                    <?php if ($store['categoria_principal']): ?>
                                        <span class="store-category">
                                            <?php echo htmlspecialchars($store['categoria_principal']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="store-body">
                                    <!-- Descrição -->
                                    <p class="store-description">
                                        <?php 
                                        $descricao = htmlspecialchars($store['descricao'] ?? '');
                                        echo strlen($descricao) > 120 ? substr($descricao, 0, 120) . '...' : $descricao;
                                        ?>
                                    </p>
                                    
                                    <!-- Estatísticas -->
                                    <div class="store-stats">
                                        <div class="stat">
                                            <i class="fas fa-box"></i>
                                            <span><?php echo number_format($store['total_produtos'] ?? 0, 0, ',', '.'); ?> produtos</span>
                                        </div>
                                        <div class="stat">
                                            <i class="fas fa-users"></i>
                                            <span><?php echo number_format($store['seguidores'] ?? 0, 0, ',', '.'); ?> seguidores</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Avaliação -->
                                    <?php if ($store['avaliacao_media']): ?>
                                        <div class="store-rating">
                                            <div class="stars">
                                                <?php
                                                $rating = round($store['avaliacao_media']);
                                                for ($i = 1; $i <= 5; $i++) {
                                                    if ($i <= $rating) {
                                                        echo '<i class="fas fa-star"></i>';
                                                    } else {
                                                        echo '<i class="far fa-star"></i>';
                                                    }
                                                }
                                                ?>
                                            </div>
                                            <span class="rating-value">
                                                <?php echo number_format($store['avaliacao_media'], 1, ',', '.'); ?>
                                                <small>(<?php echo $store['total_avaliacoes'] ?? 0; ?>)</small>
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <div class="no-rating">
                                            <i class="far fa-star"></i>
                                            <span>Sem avaliações</span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Botões de Ação -->
                                    <div class="store-actions">
                                        <a href="loja.php?id=<?php echo $store['id']; ?>" class="btn-visit-store">
                                            <i class="fas fa-eye"></i>
                                            Ver Loja
                                        </a>
                                        
                                        <?php if ($isLoggedIn): ?>
                                            <button class="btn-follow-store" 
                                                    data-store-id="<?php echo $store['id']; ?>"
                                                    onclick="toggleFollow(this)">
                                                <i class="fas fa-user-plus"></i>
                                                Seguir
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Footer -->
                                <div class="store-footer">
                                    <div class="member-since">
                                        <i class="fas fa-calendar-alt"></i>
                                        Membro desde <?php echo date('m/Y', strtotime($store['criado_em'])); ?>
                                    </div>
                                    
                                    <?php if ($store['tempo_resposta']): ?>
                                        <div class="response-time">
                                            <i class="fas fa-clock"></i>
                                            Responde em <?php echo htmlspecialchars($store['tempo_resposta']); ?>
                                        </div>
                                    <?php endif; ?>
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
            
            <!-- Banner Promocional -->
            <div class="promo-banner">
                <div class="promo-content">
                    <h2>Quer vender na Xhalunga?</h2>
                    <p>Crie sua loja gratuitamente e alcance milhares de clientes</p>
                    <a href="registro.php?tipo=vendedor" class="btn-promo">
                        <i class="fas fa-store"></i>
                        Abrir Minha Loja
                    </a>
                </div>
                <div class="promo-image">
                    <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d" alt="Venda na Xhalunga">
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Toggle seguir loja
        function toggleFollow(button) {
            const storeId = button.dataset.storeId;
            const isFollowing = button.classList.contains('following');
            
            fetch('includes/toggle_follow.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    store_id: storeId,
                    action: isFollowing ? 'unfollow' : 'follow'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (isFollowing) {
                        button.classList.remove('following');
                        button.innerHTML = '<i class="fas fa-user-plus"></i> Seguir';
                        button.title = 'Seguir loja';
                    } else {
                        button.classList.add('following');
                        button.innerHTML = '<i class="fas fa-user-check"></i> Seguindo';
                        button.title = 'Deixar de seguir';
                    }
                    
                    // Mostrar notificação
                    showNotification(data.message, 'success');
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro ao seguir loja', 'error');
            });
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
        
        // Verificar status de seguimento ao carregar
        document.addEventListener('DOMContentLoaded', function() {
            // Carregar status de seguimento se logado
            <?php if ($isLoggedIn): ?>
                const storeIds = Array.from(document.querySelectorAll('.btn-follow-store'))
                    .map(btn => btn.dataset.storeId)
                    .filter(id => id);
                
                if (storeIds.length > 0) {
                    fetch('includes/check_follow_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ store_ids: storeIds })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            data.following.forEach(storeId => {
                                const button = document.querySelector(`.btn-follow-store[data-store-id="${storeId}"]`);
                                if (button) {
                                    button.classList.add('following');
                                    button.innerHTML = '<i class="fas fa-user-check"></i> Seguindo';
                                    button.title = 'Deixar de seguir';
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