<?php
// vendor/produtos.php
require_once '../includes/auth.php';

// Verificar se é vendedor
if (!$auth->isLoggedIn() || $_SESSION['user_type'] !== 'vendedor') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Obter produtos do vendedor
require_once '../config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Paginação
$page = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filtros
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$category = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
$search = isset($_GET['busca']) ? trim($_GET['busca']) : '';

// Construir query
$where = ["vendedor_id = :vendedor_id"];
$params = [':vendedor_id' => $user_id];

if ($status !== 'all') {
    $where[] = "status = :status";
    $params[':status'] = $status;
}

if ($category > 0) {
    $where[] = "categoria_id = :categoria_id";
    $params[':categoria_id'] = $category;
}

if (!empty($search)) {
    $where[] = "(nome LIKE :search OR descricao LIKE :search)";
    $params[':search'] = "%$search%";
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Obter produtos
$products = [];
$total_products = 0;

if ($conn) {
    try {
        // Contar total
        $count_query = "SELECT COUNT(*) as total FROM produtos $where_clause";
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
                         (SELECT COUNT(*) FROM pedido_itens pi 
                          JOIN pedidos pe ON pi.pedido_id = pe.id 
                          WHERE pi.produto_id = p.id AND pe.vendedor_id = :vendedor_id) as vendidos,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                  FROM produtos p
                  LEFT JOIN categorias c ON p.categoria_id = c.id
                  $where_clause
                  ORDER BY p.criado_em DESC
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
        error_log("Erro ao carregar produtos: " . $e->getMessage());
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

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    
    if ($product_id > 0) {
        switch ($action) {
            case 'delete':
                deleteProduct($product_id, $user_id, $conn);
                break;
            case 'toggle_featured':
                toggleFeatured($product_id, $user_id, $conn);
                break;
            case 'toggle_status':
                $new_status = $_POST['status'] ?? '';
                if (in_array($new_status, ['ativo', 'inativo', 'rascunho'])) {
                    updateStatus($product_id, $user_id, $new_status, $conn);
                }
                break;
        }
        
        // Recarregar página
        header('Location: produtos.php?' . http_build_query($_GET));
        exit;
    }
}

function deleteProduct($product_id, $user_id, $conn) {
    try {
        // Verificar se o produto pertence ao vendedor
        $query = "SELECT id FROM produtos WHERE id = :id AND vendedor_id = :vendedor_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $product_id);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            // Excluir imagens primeiro
            $query = "DELETE FROM produto_imagens WHERE produto_id = :produto_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':produto_id', $product_id);
            $stmt->execute();
            
            // Excluir o produto
            $query = "DELETE FROM produtos WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $product_id);
            $stmt->execute();
            
            $_SESSION['product_message'] = 'Produto excluído com sucesso!';
            $_SESSION['message_type'] = 'success';
        }
    } catch(PDOException $e) {
        error_log("Erro ao excluir produto: " . $e->getMessage());
        $_SESSION['product_message'] = 'Erro ao excluir produto!';
        $_SESSION['message_type'] = 'error';
    }
}

function toggleFeatured($product_id, $user_id, $conn) {
    try {
        $query = "UPDATE produtos 
                 SET em_destaque = NOT em_destaque 
                 WHERE id = :id AND vendedor_id = :vendedor_id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $product_id);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        
        $_SESSION['product_message'] = 'Status de destaque atualizado!';
        $_SESSION['message_type'] = 'success';
    } catch(PDOException $e) {
        error_log("Erro ao atualizar destaque: " . $e->getMessage());
        $_SESSION['product_message'] = 'Erro ao atualizar destaque!';
        $_SESSION['message_type'] = 'error';
    }
}

function updateStatus($product_id, $user_id, $status, $conn) {
    try {
        $query = "UPDATE produtos 
                 SET status = :status 
                 WHERE id = :id AND vendedor_id = :vendedor_id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $product_id);
        $stmt->bindParam(':vendedor_id', $user_id);
        $stmt->execute();
        
        $_SESSION['product_message'] = 'Status atualizado para ' . $status . '!';
        $_SESSION['message_type'] = 'success';
    } catch(PDOException $e) {
        error_log("Erro ao atualizar status: " . $e->getMessage());
        $_SESSION['product_message'] = 'Erro ao atualizar status!';
        $_SESSION['message_type'] = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Produtos - Xhalunga Inc.</title>
    <link rel="stylesheet" href="../css/vendor-products.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="vendor-dashboard">
        <?php include 'includes/vendor-sidebar.php'; ?>

        <main class="vendor-main">
            <!-- Header -->
            <header class="vendor-header">
                <div class="header-left">
                    <h1>Meus Produtos</h1>
                    <p>Gerencie seus produtos e estoque</p>
                </div>
                <div class="header-right">
                    <a href="adicionar-produto.php" class="btn-primary">
                        <i class="fas fa-plus"></i>
                        Adicionar Produto
                    </a>
                </div>
            </header>

            <?php if (isset($_SESSION['product_message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                    <i class="fas fa-<?php echo $_SESSION['message_type'] == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $_SESSION['product_message']; ?>
                    <?php 
                    unset($_SESSION['product_message']);
                    unset($_SESSION['message_type']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Filtros -->
            <div class="products-filters">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <input type="text" name="busca" placeholder="Buscar produtos..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <select name="status">
                                <option value="all" <?php echo $status == 'all' ? 'selected' : ''; ?>>Todos Status</option>
                                <option value="ativo" <?php echo $status == 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                                <option value="inativo" <?php echo $status == 'inativo' ? 'selected' : ''; ?>>Inativo</option>
                                <option value="rascunho" <?php echo $status == 'rascunho' ? 'selected' : ''; ?>>Rascunho</option>
                                <option value="esgotado" <?php echo $status == 'esgotado' ? 'selected' : ''; ?>>Esgotado</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <select name="categoria">
                                <option value="0" <?php echo $category == 0 ? 'selected' : ''; ?>>Todas Categorias</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn-apply-filters">
                            <i class="fas fa-filter"></i>
                            Filtrar
                        </button>
                        
                        <?php if ($status !== 'all' || !empty($search) || $category > 0): ?>
                            <a href="produtos.php" class="btn-clear-filters">
                                <i class="fas fa-times"></i>
                                Limpar
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Stats -->
            <div class="products-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_products; ?></h3>
                        <p>Total de Produtos</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php 
                        $active_count = array_reduce($products, function($carry, $item) {
                            return $carry + ($item['status'] === 'ativo' ? 1 : 0);
                        }, 0);
                        echo $active_count;
                        ?></h3>
                        <p>Produtos Ativos</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php 
                        $featured_count = array_reduce($products, function($carry, $item) {
                            return $carry + ($item['em_destaque'] ? 1 : 0);
                        }, 0);
                        echo $featured_count;
                        ?></h3>
                        <p>Em Destaque</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php 
                        $total_sold = array_reduce($products, function($carry, $item) {
                            return $carry + ($item['vendidos'] ?? 0);
                        }, 0);
                        echo $total_sold;
                        ?></h3>
                        <p>Total Vendidos</p>
                    </div>
                </div>
            </div>

            <!-- Tabela de produtos -->
            <div class="products-table-container">
                <div class="table-header">
                    <div class="table-actions">
                        <div class="bulk-actions">
                            <select id="bulkAction">
                                <option value="">Ações em Massa</option>
                                <option value="activate">Ativar</option>
                                <option value="deactivate">Desativar</option>
                                <option value="featured">Destacar</option>
                                <option value="unfeatured">Remover Destaque</option>
                                <option value="delete">Excluir</option>
                            </select>
                            <button type="button" class="btn-apply-bulk" onclick="applyBulkAction()">
                                Aplicar
                            </button>
                        </div>
                    </div>
                    
                    <div class="table-info">
                        Mostrando <?php echo count($products); ?> de <?php echo $total_products; ?> produtos
                    </div>
                </div>
                
                <div class="products-table">
                    <table>
                        <thead>
                            <tr>
                                <th width="30">
                                    <input type="checkbox" id="selectAll">
                                </th>
                                <th>Produto</th>
                                <th>Categoria</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Vendidos</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($products)): ?>
                                <tr>
                                    <td colspan="8" class="empty-table">
                                        <div class="empty-state">
                                            <i class="fas fa-box"></i>
                                            <h4>Nenhum produto encontrado</h4>
                                            <p>Comece adicionando seu primeiro produto!</p>
                                            <a href="adicionar-produto.php" class="btn-primary">
                                                <i class="fas fa-plus"></i>
                                                Adicionar Produto
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="product-checkbox" value="<?php echo $product['id']; ?>">
                                        </td>
                                        <td>
                                            <div class="product-cell">
                                                <div class="product-image">
                                                    <img src="<?php echo $product['imagem_principal'] ?: '../images/default-product.jpg'; ?>" 
                                                         alt="<?php echo htmlspecialchars($product['nome']); ?>">
                                                </div>
                                                <div class="product-info">
                                                    <h4>
                                                        <a href="../produto.php?id=<?php echo $product['id']; ?>" target="_blank">
                                                            <?php echo htmlspecialchars($product['nome']); ?>
                                                        </a>
                                                    </h4>
                                                    <p class="product-sku">SKU: <?php echo $product['codigo']; ?></p>
                                                    <?php if ($product['em_destaque']): ?>
                                                        <span class="badge featured">Destaque</span>
                                                    <?php endif; ?>
                                                    <?php if ($product['promocao_relampago']): ?>
                                                        <span class="badge flash">Oferta Relâmpago</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($product['categoria_nome'] ?? 'Sem categoria'); ?>
                                        </td>
                                        <td>
                                            <div class="price-cell">
                                                <span class="current-price">MT <?php echo number_format($product['preco'], 2, ',', '.'); ?></span>
                                                <?php if ($product['preco_original']): ?>
                                                    <span class="old-price">MT <?php echo number_format($product['preco_original'], 2, ',', '.'); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="stock-cell">
                                                <?php if ($product['quantidade'] > 0): ?>
                                                    <span class="in-stock"><?php echo $product['quantidade']; ?></span>
                                                <?php else: ?>
                                                    <span class="out-of-stock">Esgotado</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo $product['vendidos'] ?? 0; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $product['status']; ?>">
                                                <?php echo ucfirst($product['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="editar-produto.php?id=<?php echo $product['id']; ?>" 
                                                   class="btn-action edit" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                
                                                <button type="button" 
                                                        class="btn-action <?php echo $product['em_destaque'] ? 'featured' : 'unfeatured'; ?>"
                                                        onclick="toggleFeatured(<?php echo $product['id']; ?>)"
                                                        title="<?php echo $product['em_destaque'] ? 'Remover destaque' : 'Destacar'; ?>">
                                                    <i class="fas fa-star"></i>
                                                </button>
                                                
                                                <div class="dropdown">
                                                    <button class="btn-action more" title="Mais ações">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="dropdown-content">
                                                        <?php if ($product['status'] === 'ativo'): ?>
                                                            <a href="#" onclick="updateStatus(<?php echo $product['id']; ?>, 'inativo')">
                                                                <i class="fas fa-pause"></i> Desativar
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="#" onclick="updateStatus(<?php echo $product['id']; ?>, 'ativo')">
                                                                <i class="fas fa-play"></i> Ativar
                                                            </a>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($product['status'] === 'esgotado' && $product['quantidade'] > 0): ?>
                                                            <a href="#" onclick="updateStatus(<?php echo $product['id']; ?>, 'ativo')">
                                                                <i class="fas fa-check"></i> Reabastecer
                                                            </a>
                                                        <?php endif; ?>
                                                        
                                                        <a href="duplicar-produto.php?id=<?php echo $product['id']; ?>">
                                                            <i class="fas fa-copy"></i> Duplicar
                                                        </a>
                                                        
                                                        <div class="divider"></div>
                                                        
                                                        <a href="#" class="text-danger" 
                                                           onclick="confirmDelete(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars(addslashes($product['nome'])); ?>')">
                                                            <i class="fas fa-trash"></i> Excluir
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
            </div>
        </main>
    </div>

    <!-- Modal de confirmação de exclusão -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirmar Exclusão</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>Tem certeza que deseja excluir o produto "<span id="productName"></span>"?</p>
                <p class="text-danger"><i class="fas fa-exclamation-triangle"></i> Esta ação não pode ser desfeita!</p>
            </div>
            <div class="modal-footer">
                <button class="btn-cancel" onclick="closeModal()">Cancelar</button>
                <form method="POST" id="deleteForm" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="product_id" id="deleteProductId">
                    <button type="submit" class="btn-danger">Excluir</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Selecionar todos os produtos
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.product-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        // Ações em massa
        function applyBulkAction() {
            const action = document.getElementById('bulkAction').value;
            const selectedProducts = getSelectedProducts();
            
            if (selectedProducts.length === 0) {
                alert('Selecione pelo menos um produto.');
                return;
            }
            
            if (!action) {
                alert('Selecione uma ação.');
                return;
            }
            
            switch (action) {
                case 'activate':
                    if (confirm(`Ativar ${selectedProducts.length} produto(s)?`)) {
                        updateBulkStatus(selectedProducts, 'ativo');
                    }
                    break;
                    
                case 'deactivate':
                    if (confirm(`Desativar ${selectedProducts.length} produto(s)?`)) {
                        updateBulkStatus(selectedProducts, 'inativo');
                    }
                    break;
                    
                case 'featured':
                    if (confirm(`Destacar ${selectedProducts.length} produto(s)?`)) {
                        bulkToggleFeatured(selectedProducts, true);
                    }
                    break;
                    
                case 'unfeatured':
                    if (confirm(`Remover destaque de ${selectedProducts.length} produto(s)?`)) {
                        bulkToggleFeatured(selectedProducts, false);
                    }
                    break;
                    
                case 'delete':
                    if (confirm(`Excluir ${selectedProducts.length} produto(s)? Esta ação não pode ser desfeita!`)) {
                        deleteBulkProducts(selectedProducts);
                    }
                    break;
            }
        }
        
        function getSelectedProducts() {
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            return Array.from(checkboxes).map(cb => cb.value);
        }
        
        function updateBulkStatus(productIds, status) {
            fetch('bulk_update.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'update_status',
                    product_ids: productIds,
                    status: status
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erro: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao processar ação');
            });
        }
        
        function bulkToggleFeatured(productIds, featured) {
            fetch('bulk_update.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'toggle_featured',
                    product_ids: productIds,
                    featured: featured
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erro: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao processar ação');
            });
        }
        
        function deleteBulkProducts(productIds) {
            fetch('bulk_update.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'delete',
                    product_ids: productIds
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erro: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao processar ação');
            });
        }
        
        // Ações individuais
        function toggleFeatured(productId) {
            fetch('toggle_featured.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ product_id: productId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erro: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao processar ação');
            });
        }
        
        function updateStatus(productId, status) {
            if (confirm(`Alterar status do produto para "${status}"?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'toggle_status';
                form.appendChild(actionInput);
                
                const productInput = document.createElement('input');
                productInput.type = 'hidden';
                productInput.name = 'product_id';
                productInput.value = productId;
                form.appendChild(productInput);
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = status;
                form.appendChild(statusInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Modal de exclusão
        function confirmDelete(productId, productName) {
            document.getElementById('productName').textContent = productName;
            document.getElementById('deleteProductId').value = productId;
            document.getElementById('deleteModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Fechar modal ao clicar fora
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target === modal) {
                closeModal();
            }
        };
        
        // Dropdown actions
        document.querySelectorAll('.dropdown').forEach(dropdown => {
            const button = dropdown.querySelector('.btn-action.more');
            const content = dropdown.querySelector('.dropdown-content');
            
            button.addEventListener('click', function(e) {
                e.stopPropagation();
                content.classList.toggle('show');
            });
            
            // Fechar outros dropdowns
            document.addEventListener('click', function() {
                content.classList.remove('show');
            });
        });
        
        // Ordenação da tabela
        document.querySelectorAll('th[data-sort]').forEach(header => {
            header.addEventListener('click', function() {
                const sortBy = this.dataset.sort;
                const currentOrder = this.dataset.order || 'asc';
                const newOrder = currentOrder === 'asc' ? 'desc' : 'asc';
                
                // Atualizar URL com parâmetros de ordenação
                const url = new URL(window.location.href);
                url.searchParams.set('ordenar', sortBy);
                url.searchParams.set('direcao', newOrder);
                
                window.location.href = url.toString();
            });
        });
    </script>
</body>
</html>