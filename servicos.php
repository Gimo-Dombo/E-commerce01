<?php
// servicos.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();
$page_title = "Serviços Profissionais - Xhalunga Inc.";

// Configuração de paginação
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 12;
$offset = ($page - 1) * $items_per_page;

// Filtros
$filters = [
    'categoria' => $_GET['categoria'] ?? '',
    'localizacao' => $_GET['localizacao'] ?? '',
    'preco_min' => $_GET['preco_min'] ?? '',
    'preco_max' => $_GET['preco_max'] ?? '',
    'ordenar' => $_GET['ordenar'] ?? 'recentes',
    'search' => $_GET['search'] ?? ''
];

// Conectar ao banco
$db = new Database();
$conn = $db->getConnection();

$services = [];
$total_services = 0;
$total_pages = 1;

if ($conn) {
    try {
        // Construir query base para serviços
        $query = "SELECT SQL_CALC_FOUND_ROWS 
                         s.*,
                         c.nome as categoria_nome,
                         l.nome_loja,
                         l.logo as loja_logo,
                         l.verificada as loja_verificada,
                         u.nome_completo as profissional_nome,
                         u.foto_perfil as profissional_foto,
                         (SELECT imagem_url FROM servico_imagens 
                          WHERE servico_id = s.id AND principal = 1 LIMIT 1) as imagem,
                         (SELECT COUNT(*) FROM avaliacoes_servicos a WHERE a.servico_id = s.id) as total_avaliacoes,
                         (SELECT AVG(classificacao) FROM avaliacoes_servicos a WHERE a.servico_id = s.id) as media_avaliacao
                  FROM servicos s
                  JOIN categorias_servicos c ON s.categoria_id = c.id
                  JOIN lojas l ON s.vendedor_id = l.vendedor_id
                  JOIN usuarios u ON s.vendedor_id = u.id
                  WHERE s.status = 'ativo'";
        
        // Adicionar filtros
        $params = [];
        
        if (!empty($filters['categoria'])) {
            $query .= " AND s.categoria_id = :categoria";
            $params[':categoria'] = $filters['categoria'];
        }
        
        if (!empty($filters['localizacao'])) {
            $query .= " AND (s.cidade LIKE :localizacao OR s.cobertura LIKE :localizacao)";
            $params[':localizacao'] = "%{$filters['localizacao']}%";
        }
        
        if (!empty($filters['preco_min']) && is_numeric($filters['preco_min'])) {
            $query .= " AND s.preco_base >= :preco_min";
            $params[':preco_min'] = floatval($filters['preco_min']);
        }
        
        if (!empty($filters['preco_max']) && is_numeric($filters['preco_max'])) {
            $query .= " AND s.preco_base <= :preco_max";
            $params[':preco_max'] = floatval($filters['preco_max']);
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (s.titulo LIKE :search OR s.descricao LIKE :search OR s.tags LIKE :search)";
            $params[':search'] = "%{$filters['search']}%";
        }
        
        // Ordenação
        switch ($filters['ordenar']) {
            case 'preco_asc':
                $query .= " ORDER BY s.preco_base ASC";
                break;
            case 'preco_desc':
                $query .= " ORDER BY s.preco_base DESC";
                break;
            case 'avaliacao':
                $query .= " ORDER BY media_avaliacao DESC";
                break;
            case 'popular':
                $query .= " ORDER BY s.visualizacoes DESC";
                break;
            default:
                $query .= " ORDER BY s.criado_em DESC";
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
        
        $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obter total
        $stmt = $conn->query("SELECT FOUND_ROWS()");
        $total_services = $stmt->fetchColumn();
        $total_pages = ceil($total_services / $items_per_page);
        
        // Buscar categorias para filtros
        $query = "SELECT id, nome, icone FROM categorias_servicos WHERE ativo = TRUE ORDER BY nome";
        $stmt = $conn->query($query);
        $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Buscar cidades para filtros
        $query = "SELECT DISTINCT cidade FROM servicos WHERE cidade IS NOT NULL AND cidade != '' ORDER BY cidade";
        $stmt = $conn->query($query);
        $cidades = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar serviços: " . $e->getMessage());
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
    <link rel="stylesheet" href="css/services.css">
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
                    <li class="active">Serviços</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="services-page">
        <div class="container">
            <!-- Header da Página -->
            <div class="page-header">
                <h1><i class="fas fa-tools"></i> Serviços Profissionais</h1>
                <p>Encontre os melhores profissionais para suas necessidades</p>
                <div class="header-stats">
                    <div class="stat">
                        <i class="fas fa-briefcase"></i>
                        <span><?php echo number_format($total_services, 0, ',', '.'); ?> Serviços</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-user-tie"></i>
                        <span>Profissionais Verificados</span>
                    </div>
                    <div class="stat">
                        <i class="fas fa-star"></i>
                        <span>Avaliações Reais</span>
                    </div>
                </div>
            </div>
            
            <!-- Banner de Serviços -->
            <div class="services-banner">
                <div class="banner-content">
                    <h2><i class="fas fa-handshake"></i> Encontre o Profissional Ideal</h2>
                    <p>De reparos domésticos a consultoria especializada</p>
                    <div class="banner-tags">
                        <span class="tag"><i class="fas fa-wrench"></i> Reparos</span>
                        <span class="tag"><i class="fas fa-paint-brush"></i> Beleza</span>
                        <span class="tag"><i class="fas fa-graduation-cap"></i> Aulas</span>
                        <span class="tag"><i class="fas fa-laptop-code"></i> Tecnologia</span>
                        <span class="tag"><i class="fas fa-heart"></i> Saúde</span>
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
                                       placeholder="Pesquisar serviços..."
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
                                        <i class="<?php echo $cat['icone']; ?>"></i>
                                        <?php echo htmlspecialchars($cat['nome']); ?>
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
                        
                        <!-- Ordenação -->
                        <div class="filter-group">
                            <select name="ordenar">
                                <option value="recentes" <?php echo $filters['ordenar'] == 'recentes' ? 'selected' : ''; ?>>Mais Recentes</option>
                                <option value="preco_asc" <?php echo $filters['ordenar'] == 'preco_asc' ? 'selected' : ''; ?>>Menor Preço</option>
                                <option value="preco_desc" <?php echo $filters['ordenar'] == 'preco_desc' ? 'selected' : ''; ?>>Maior Preço</option>
                                <option value="avaliacao" <?php echo $filters['ordenar'] == 'avaliacao' ? 'selected' : ''; ?>>Melhor Avaliação</option>
                                <option value="popular" <?php echo $filters['ordenar'] == 'popular' ? 'selected' : ''; ?>>Mais Populares</option>
                            </select>
                        </div>
                        
                        <!-- Botões -->
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-filter"></i>
                                Filtrar
                            </button>
                            <a href="servicos.php" class="btn-clear">
                                <i class="fas fa-times"></i>
                                Limpar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Serviços em Destaque -->
            <div class="featured-services">
                <div class="section-header">
                    <h2><i class="fas fa-star"></i> Serviços em Destaque</h2>
                    <div class="services-view">
                        <button class="view-btn active" data-view="grid">
                            <i class="fas fa-th"></i>
                        </button>
                        <button class="view-btn" data-view="list">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
                
                <div class="services-container" id="servicesView" data-view="grid">
                    <?php if (empty($services)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-search"></i>
                            </div>
                            <h3>Nenhum serviço encontrado</h3>
                            <p>Tente ajustar seus filtros de pesquisa</p>
                            <a href="servicos.php" class="btn-primary">
                                <i class="fas fa-redo"></i>
                                Limpar Filtros
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="services-grid">
                            <?php 
                            foreach ($services as $service): 
                                // Encontrar o ícone da categoria
                                $cat_icon = 'fas fa-tag';
                                foreach ($categorias as $cat) {
                                    if ($cat['id'] == $service['categoria_id']) {
                                        $cat_icon = $cat['icone'];
                                        break;
                                    }
                                }
                            ?>
                                <div class="service-card">
                                    <!-- Imagem -->
                                    <div class="service-image">
                                        <a href="servico.php?id=<?php echo $service['id']; ?>">
                                            <img src="<?php echo $service['imagem'] ?: 'images/default-service.jpg'; ?>" 
                                                 alt="<?php echo htmlspecialchars($service['titulo']); ?>">
                                        </a>
                                    </div>
                                    
                                    <!-- Info -->
                                    <div class="service-info">
                                        <!-- Profissional -->
                                        <div class="service-professional">
                                            <div class="professional-photo">
                                                <img src="<?php echo $service['profissional_foto'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($service['profissional_nome']) . '&background=2196F3&color=fff'; ?>" 
                                                     alt="<?php echo htmlspecialchars($service['profissional_nome']); ?>">
                                            </div>
                                            <div class="professional-info">
                                                <h4 class="professional-name">
                                                    <?php echo htmlspecialchars($service['profissional_nome']); ?>
                                                </h4>
                                                <div class="professional-meta">
                                                    <?php if ($service['loja_verificada']): ?>
                                                        <span class="verified-badge">
                                                            <i class="fas fa-check-circle"></i>
                                                            Verificado
                                                        </span>
                                                    <?php endif; ?>
                                                    <span class="professional-location">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                        <?php echo htmlspecialchars($service['cidade']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Título -->
                                        <h3 class="service-title">
                                            <a href="servico.php?id=<?php echo $service['id']; ?>">
                                                <?php echo htmlspecialchars($service['titulo']); ?>
                                            </a>
                                        </h3>
                                        
                                        <!-- Categoria -->
                                        <div class="service-category">
                                            <i class="<?php echo $cat_icon; ?>"></i>
                                            <?php echo htmlspecialchars($service['categoria_nome']); ?>
                                        </div>
                                        
                                        <!-- Descrição -->
                                        <p class="service-description">
                                            <?php 
                                            $descricao = htmlspecialchars($service['descricao'] ?? '');
                                            echo strlen($descricao) > 120 ? substr($descricao, 0, 120) . '...' : $descricao;
                                            ?>
                                        </p>
                                        
                                        <!-- Tags -->
                                        <?php if ($service['tags']): ?>
                                            <div class="service-tags">
                                                <?php
                                                $tags = explode(',', $service['tags']);
                                                $tag_count = 0;
                                                foreach ($tags as $tag):
                                                    if ($tag_count < 3):
                                                ?>
                                                    <span class="tag"><?php echo trim($tag); ?></span>
                                                <?php 
                                                    endif;
                                                    $tag_count++;
                                                endforeach; 
                                                ?>
                                                <?php if (count($tags) > 3): ?>
                                                    <span class="tag-more">+<?php echo count($tags) - 3; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Avaliação -->
                                        <?php if ($service['media_avaliacao']): ?>
                                            <div class="service-rating">
                                                <div class="stars">
                                                    <?php
                                                    $rating = round($service['media_avaliacao']);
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
                                                    <?php echo number_format($service['media_avaliacao'], 1, ',', '.'); ?>
                                                    <small>(<?php echo $service['total_avaliacoes']; ?>)</small>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Preço -->
                                        <div class="service-pricing">
                                            <?php if ($service['preco_base']): ?>
                                                <div class="service-price">
                                                    <span class="price-label">A partir de</span>
                                                    <span class="price-amount">
                                                        MT <?php echo number_format($service['preco_base'], 2, ',', '.'); ?>
                                                    </span>
                                                    <?php if ($service['tipo_preco'] == 'hora'): ?>
                                                        <span class="price-unit">/hora</span>
                                                    <?php elseif ($service['tipo_preco'] == 'projeto'): ?>
                                                        <span class="price-unit">/projeto</span>
                                                    <?php else: ?>
                                                        <span class="price-unit">/serviço</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($service['preco_promocional'] && $service['preco_promocional'] < $service['preco_base']): ?>
                                                <div class="service-discount">
                                                    <span class="original-price">
                                                        MT <?php echo number_format($service['preco_base'], 2, ',', '.'); ?>
                                                    </span>
                                                    <span class="promo-price">
                                                        MT <?php echo number_format($service['preco_promocional'], 2, ',', '.'); ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Duração -->
                                        <?php if ($service['duracao_estimada']): ?>
                                            <div class="service-duration">
                                                <i class="fas fa-clock"></i>
                                                <span><?php echo htmlspecialchars($service['duracao_estimada']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Disponibilidade -->
                                        <div class="service-availability">
                                            <div class="availability-status <?php echo $service['disponibilidade'] == 'imediata' ? 'available' : 'busy'; ?>">
                                                <i class="fas fa-circle"></i>
                                                <span>
                                                    <?php 
                                                    $status_text = [
                                                        'imediata' => 'Disponível Imediatamente',
                                                        'agendamento' => 'Por Agendamento',
                                                        'indisponivel' => 'Indisponível'
                                                    ];
                                                    echo $status_text[$service['disponibilidade']] ?? 'Verificar disponibilidade';
                                                    ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <!-- Ações -->
                                        <div class="service-actions">
                                            <button class="btn-contact-service" 
                                                    data-service-id="<?php echo $service['id']; ?>"
                                                    onclick="contactService(this)">
                                                <i class="fas fa-comments"></i>
                                                Contatar
                                            </button>
                                            <button class="btn-schedule-service" 
                                                    data-service-id="<?php echo $service['id']; ?>"
                                                    onclick="scheduleService(this)">
                                                <i class="fas fa-calendar-alt"></i>
                                                Agendar
                                            </button>
                                            <button class="btn-save-service" 
                                                    data-service-id="<?php echo $service['id']; ?>"
                                                    onclick="saveService(this)">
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
            <div class="popular-categories">
                <div class="section-header">
                    <h2><i class="fas fa-chart-line"></i> Categorias Populares</h2>
                    <a href="categorias-servicos.php" class="view-all">Ver todas</a>
                </div>
                
                <div class="categories-grid">
                    <?php
                    // Buscar categorias mais populares
                    if ($conn) {
                        $query = "SELECT cs.id, cs.nome, cs.icone, cs.descricao,
                                         COUNT(s.id) as total_servicos,
                                         AVG(s.preco_base) as preco_medio
                                  FROM categorias_servicos cs
                                  LEFT JOIN servicos s ON cs.id = s.categoria_id
                                  WHERE cs.ativo = TRUE
                                  GROUP BY cs.id
                                  ORDER BY total_servicos DESC
                                  LIMIT 6";
                        
                        $stmt = $conn->query($query);
                        $popular_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($popular_categories as $category):
                    ?>
                        <a href="servicos.php?categoria=<?php echo $category['id']; ?>" class="category-card">
                            <div class="category-icon">
                                <i class="<?php echo $category['icone']; ?>"></i>
                            </div>
                            <div class="category-info">
                                <h3><?php echo htmlspecialchars($category['nome']); ?></h3>
                                <p class="category-desc"><?php echo htmlspecialchars($category['descricao']); ?></p>
                                <div class="category-stats">
                                    <span class="service-count">
                                        <i class="fas fa-briefcase"></i>
                                        <?php echo $category['total_servicos']; ?> serviços
                                    </span>
                                    <?php if ($category['preco_medio']): ?>
                                        <span class="avg-price">
                                            <i class="fas fa-tag"></i>
                                            MT <?php echo number_format($category['preco_medio'], 2, ',', '.'); ?> em média
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; } ?>
                </div>
            </div>
            
            <!-- Como Funciona -->
            <div class="how-it-works-services">
                <div class="section-header">
                    <h2><i class="fas fa-question-circle"></i> Como Funciona</h2>
                </div>
                
                <div class="steps-grid">
                    <div class="step">
                        <div class="step-number">1</div>
                        <div class="step-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h3>Encontre o Serviço</h3>
                        <p>Busque por categoria ou profissional</p>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h3>Contate o Profissional</h3>
                        <p>Discuta detalhes e orçamento</p>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h3>Agende o Serviço</h3>
                        <p>Defina data e horário</p>
                    </div>
                    <div class="step">
                        <div class="step-number">4</div>
                        <div class="step-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <h3>Avalie o Serviço</h3>
                        <p>Compartilhe sua experiência</p>
                    </div>
                </div>
            </div>
            
            <!-- Cadastro de Profissionais -->
            <div class="professional-registration">
                <div class="registration-content">
                    <div class="registration-text">
                        <h2><i class="fas fa-user-tie"></i> Ofereça Seus Serviços</h2>
                        <p>Cadastre-se como profissional e comece a receber clientes:</p>
                        <ul class="benefits-list">
                            <li><i class="fas fa-check-circle"></i> Alcance milhares de clientes</li>
                            <li><i class="fas fa-check-circle"></i> Receba pagamentos seguros</li>
                            <li><i class="fas fa-check-circle"></i> Gerencie sua agenda online</li>
                            <li><i class="fas fa-check-circle"></i> Construa sua reputação</li>
                            <li><i class="fas fa-check-circle"></i> Suporte dedicado</li>
                        </ul>
                        <div class="registration-actions">
                            <a href="registro.php?tipo=profissional" class="btn-register">
                                <i class="fas fa-user-plus"></i>
                                Cadastrar como Profissional
                            </a>
                            <a href="login.php" class="btn-login">
                                <i class="fas fa-sign-in-alt"></i>
                                Já tenho conta
                            </a>
                        </div>
                    </div>
                    <div class="registration-image">
                        <img src="https://images.unsplash.com/photo-1551836026-d5c2c5af78e4" alt="Profissional">
                    </div>
                </div>
            </div>
            
            <!-- FAQ -->
            <div class="faq-services">
                <div class="section-header">
                    <h2><i class="fas fa-question-circle"></i> Perguntas Frequentes</h2>
                </div>
                
                <div class="faq-grid">
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Como contato um profissional?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Clique no botão "Contatar" no serviço desejado. Você será direcionado para uma conversa direta com o profissional.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Os preços são fixos?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Os preços são base para negociação. Entre em contato com o profissional para discutir o orçamento específico do seu projeto.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Como funciona o pagamento?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>O pagamento é feito através da nossa plataforma segura. Você só paga quando o serviço for concluído e aprovado.</p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>E se não ficar satisfeito?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Temos uma política de garantia. Se não ficar satisfeito, você pode solicitar ajustes ou, em último caso, solicitar reembolso.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Alternar visualização
        document.querySelectorAll('.services-view .view-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const view = this.dataset.view;
                const container = document.getElementById('servicesView');
                
                // Atualizar botões ativos
                document.querySelectorAll('.services-view .view-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Alterar visualização
                container.dataset.view = view;
                container.classList.remove('grid-view', 'list-view');
                container.classList.add(view + '-view');
            });
        });
        
        // Contatar serviço
        function contactService(button) {
            const serviceId = button.dataset.serviceId;
            
            // Abrir modal de contato
            openServiceContactModal(serviceId);
        }
        
        // Agendar serviço
        function scheduleService(button) {
            const serviceId = button.dataset.serviceId;
            
            // Redirecionar para página de agendamento
            window.location.href = `agendar-servico.php?id=${serviceId}`;
        }
        
        // Salvar serviço
        function saveService(button) {
            const serviceId = button.dataset.serviceId;
            const isSaved = button.classList.contains('saved');
            
            <?php if (!$isLoggedIn): ?>
                showNotification('Faça login para salvar serviços', 'error');
                return;
            <?php endif; ?>
            
            fetch('includes/toggle_saved_service.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ service_id: serviceId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (isSaved) {
                        button.classList.remove('saved');
                        button.innerHTML = '<i class="far fa-heart"></i>';
                        button.title = 'Salvar serviço';
                    } else {
                        button.classList.add('saved');
                        button.innerHTML = '<i class="fas fa-heart"></i>';
                        button.title = 'Remover dos salvos';
                    }
                    
                    showNotification(data.message, 'success');
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro ao salvar serviço', 'error');
            });
        }
        
        // Abrir modal de contato
        function openServiceContactModal(serviceId) {
            // Criar modal
            const modal = document.createElement('div');
            modal.className = 'modal service-contact-modal';
            modal.innerHTML = `
                <div class="modal-content">
                    <button class="close-modal">&times;</button>
                    <h2><i class="fas fa-comments"></i> Contatar Profissional</h2>
                    
                    <div class="contact-form">
                        <div class="form-group">
                            <label>Assunto</label>
                            <input type="text" id="serviceSubject" placeholder="Interesse no serviço" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Mensagem</label>
                            <textarea id="serviceMessage" rows="5" required>
Olá, estou interessado no seu serviço.
Serviço ID: ${serviceId}

Por favor, entre em contato para discutirmos:
1. Detalhes do serviço necessário
2. Disponibilidade de horário
3. Orçamento estimado
4. Local de execução

Aguardo seu retorno.
                            </textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Data preferencial</label>
                            <input type="date" id="serviceDate" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Orçamento esperado (opcional)</label>
                            <input type="number" id="serviceBudget" placeholder="MT">
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" class="btn-cancel" onclick="closeServiceModal(this)">Cancelar</button>
                            <button type="button" class="btn-send" onclick="sendServiceMessage(${serviceId})">Enviar Mensagem</button>
                        </div>
                    </div>
                </div>
            `;
            
            // Definir data mínima para amanhã
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const dateInput = modal.querySelector('#serviceDate');
            dateInput.min = tomorrow.toISOString().split('T')[0];
            
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
            
            // Fechar modal
            modal.querySelector('.close-modal').addEventListener('click', () => {
                modal.remove();
                document.body.style.overflow = '';
            });
        }
        
        // Enviar mensagem de serviço
        function sendServiceMessage(serviceId) {
            const subject = document.getElementById('serviceSubject').value;
            const message = document.getElementById('serviceMessage').value;
            const date = document.getElementById('serviceDate').value;
            const budget = document.getElementById('serviceBudget').value;
            
            fetch('includes/send_service_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    service_id: serviceId,
                    subject: subject,
                    message: message,
                    preferred_date: date,
                    budget: budget
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Mensagem enviada com sucesso!', 'success');
                    document.querySelector('.service-contact-modal')?.remove();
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
        function closeServiceModal(button) {
            const modal = button.closest('.modal');
            modal.remove();
            document.body.style.overflow = '';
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
            
            // Verificar serviços salvos
            <?php if ($isLoggedIn): ?>
                const serviceIds = Array.from(document.querySelectorAll('.btn-save-service'))
                    .map(btn => btn.dataset.serviceId)
                    .filter(id => id);
                
                if (serviceIds.length > 0) {
                    fetch('includes/check_saved_services.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ service_ids: serviceIds })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            data.saved_services.forEach(serviceId => {
                                const button = document.querySelector(`.btn-save-service[data-service-id="${serviceId}"]`);
                                if (button) {
                                    button.classList.add('saved');
                                    button.innerHTML = '<i class="fas fa-heart"></i>';
                                    button.title = 'Remover dos salvos';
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