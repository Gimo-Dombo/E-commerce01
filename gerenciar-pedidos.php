<?php
// gerenciar-pedidos.php
session_start();
require_once '../config/database.php';

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];

// Paginação
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtros
$status = $_GET['status'] ?? '';
$dataInicio = $_GET['data_inicio'] ?? '';
$dataFim = $_GET['data_fim'] ?? '';
$busca = $_GET['busca'] ?? '';

// Construir query base
$query = "SELECT p.*, u.nome_completo, u.email, u.telefone 
          FROM pedidos p 
          JOIN usuarios u ON p.usuario_id = u.id";
$countQuery = "SELECT COUNT(*) as total FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id";
$conditions = [];
$params = [];

// Aplicar filtros
if ($userType == 'vendedor') {
    // Vendedor vê apenas pedidos dos seus produtos
    $query = "SELECT DISTINCT p.*, u.nome_completo, u.email, u.telefone 
              FROM pedidos p 
              JOIN usuarios u ON p.usuario_id = u.id
              JOIN pedido_itens pi ON p.id = pi.pedido_id
              JOIN produtos pr ON pi.produto_id = pr.id
              WHERE pr.vendedor_id = ?";
    $countQuery = "SELECT COUNT(DISTINCT p.id) as total 
                   FROM pedidos p 
                   JOIN pedido_itens pi ON p.id = pi.pedido_id
                   JOIN produtos pr ON pi.produto_id = pr.id
                   WHERE pr.vendedor_id = ?";
    $conditions[] = "pr.vendedor_id = ?";
    $params[] = $userId;
} else if ($userType == 'cliente') {
    // Cliente vê apenas seus pedidos
    $query .= " WHERE p.usuario_id = ?";
    $countQuery .= " WHERE p.usuario_id = ?";
    $conditions[] = "p.usuario_id = ?";
    $params[] = $userId;
}

if ($status && $status != 'todos') {
    $conditions[] = "p.status = ?";
    $params[] = $status;
}

if ($dataInicio) {
    $conditions[] = "DATE(p.data_pedido) >= ?";
    $params[] = $dataInicio;
}

if ($dataFim) {
    $conditions[] = "DATE(p.data_pedido) <= ?";
    $params[] = $dataFim;
}

if ($busca) {
    $conditions[] = "(p.numero_pedido LIKE ? OR u.nome_completo LIKE ? OR u.email LIKE ?)";
    $searchTerm = "%{$busca}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Adicionar condições
if (!empty($conditions)) {
    $whereClause = " WHERE " . implode(" AND ", $conditions);
    $query .= $whereClause;
    $countQuery .= $whereClause;
}

// Ordenação e paginação
$query .= " ORDER BY p.data_pedido DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

// Executar query
$stmt = $conn->prepare($query);
$stmt->execute($params);
$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Contar total
$stmtCount = $conn->prepare($countQuery);
$stmtCount->execute(array_slice($params, 0, count($params) - 2));
$totalResultados = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'];
$totalPaginas = ceil($totalResultados / $limit);

// Status disponíveis
$statusOptions = [
    'pendente' => 'Pendente',
    'processando' => 'Processando',
    'confirmado' => 'Confirmado',
    'enviado' => 'Enviado',
    'entregue' => 'Entregue',
    'cancelado' => 'Cancelado',
    'reembolsado' => 'Reembolsado'
];
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Pedidos - Xhalunga Marketplace</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
   
     <!-- CSS Global -->
    <link rel="stylesheet" href="css/global.css">
    
    <!-- CSS Específico -->
    <link rel="stylesheet" href="css/orders-management.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

   <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fa;
            color: #333;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .header h1 {
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .stat-card.pendente i { color: #ffc107; }
        .stat-card.processando i { color: #17a2b8; }
        .stat-card.enviado i { color: #007bff; }
        .stat-card.entregue i { color: #28a745; }
        .stat-card.cancelado i { color: #dc3545; }
        
        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        .filter-control {
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .filter-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #212529;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 14px;
        }
        
        .orders-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f8f9fa;
            padding: 20px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #e0e0e0;
        }
        
        td {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-pendente { background: #fff3cd; color: #856404; }
        .status-processando { background: #d1ecf1; color: #0c5460; }
        .status-confirmado { background: #d4edda; color: #155724; }
        .status-enviado { background: #cce5ff; color: #004085; }
        .status-entregue { background: #d1e7dd; color: #0f5132; }
        .status-cancelado { background: #f8d7da; color: #721c24; }
        .status-reembolsado { background: #e2e3e5; color: #383d41; }
        
        .actions-cell {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
            padding: 20px;
        }
        
        .page-link {
            padding: 10px 18px;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .page-link:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .page-link.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .page-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #e0e0e0;
            margin-bottom: 20px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .modal-header h3 {
            font-size: 1.5rem;
            color: #333;
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-cards {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .actions-cell {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <div>
                    <h1><i class="fas fa-shopping-cart"></i> Gerenciar Pedidos</h1>
                    <p>Visualize e gerencie todos os pedidos do seu <?php echo $userType == 'vendedor' ? 'negócio' : 'histórico'; ?></p>
                </div>
                <div>
                    <a href="../index.php" class="btn btn-secondary">
                        <i class="fas fa-home"></i> Voltar ao Site
                    </a>
                    <?php if ($userType == 'vendedor'): ?>
                        <a href="dashboard.php" class="btn btn-success">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Estatísticas Rápidas -->
        <?php if ($userType == 'vendedor'): ?>
        <div class="stats-cards">
            <?php
            $statusCounts = [];
            foreach ($statusOptions as $key => $label) {
                $query = "SELECT COUNT(DISTINCT p.id) as total 
                         FROM pedidos p 
                         JOIN pedido_itens pi ON p.id = pi.pedido_id
                         JOIN produtos pr ON pi.produto_id = pr.id
                         WHERE pr.vendedor_id = ? AND p.status = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$userId, $key]);
                $statusCounts[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            }
            
            $icons = [
                'pendente' => 'fas fa-clock',
                'processando' => 'fas fa-cogs',
                'enviado' => 'fas fa-shipping-fast',
                'entregue' => 'fas fa-check-circle',
                'cancelado' => 'fas fa-times-circle'
            ];
            
            foreach (['pendente', 'processando', 'enviado', 'entregue', 'cancelado'] as $stat): ?>
            <div class="stat-card <?php echo $stat; ?>">
                <i class="<?php echo $icons[$stat]; ?>"></i>
                <h3><?php echo $statusCounts[$stat]; ?></h3>
                <p><?php echo $statusOptions[$stat]; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Filtros -->
        <div class="filters-section">
            <form method="GET" class="filters-form">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="filter-control">
                            <option value="todos">Todos os Status</option>
                            <?php foreach ($statusOptions as $key => $label): ?>
                                <option value="<?php echo $key; ?>" <?php echo $status == $key ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="data_inicio">Data Início</label>
                        <input type="date" id="data_inicio" name="data_inicio" 
                               class="filter-control" value="<?php echo $dataInicio; ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="data_fim">Data Fim</label>
                        <input type="date" id="data_fim" name="data_fim" 
                               class="filter-control" value="<?php echo $dataFim; ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="busca">Buscar</label>
                        <input type="text" id="busca" name="busca" 
                               class="filter-control" placeholder="Nº pedido, nome, email..."
                               value="<?php echo htmlspecialchars($busca); ?>">
                    </div>
                </div>
                
                <div style="margin-top: 20px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filtrar
                    </button>
                    <a href="gerenciar-pedidos.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Limpar Filtros
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Tabela de Pedidos -->
        <div class="orders-table">
            <?php if (empty($pedidos)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Nenhum pedido encontrado</h3>
                    <p>Não há pedidos que correspondam aos seus filtros.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Nº Pedido</th>
                                <th>Cliente</th>
                                <th>Data</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Pagamento</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pedidos as $pedido): ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo htmlspecialchars($pedido['numero_pedido']); ?></strong>
                                    <?php if ($pedido['codigo_rastreio']): ?>
                                        <br><small>Rastreio: <?php echo htmlspecialchars($pedido['codigo_rastreio']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($pedido['nome_completo']); ?></strong>
                                    <br><small><?php echo htmlspecialchars($pedido['email']); ?></small>
                                    <?php if ($pedido['telefone']): ?>
                                        <br><small><?php echo htmlspecialchars($pedido['telefone']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($pedido['data_pedido'])); ?>
                                    <br><small><?php echo date('H:i', strtotime($pedido['data_pedido'])); ?></small>
                                </td>
                                <td>
                                    <strong>MT <?php echo number_format($pedido['total'], 2, ',', '.'); ?></strong>
                                    <?php if ($pedido['desconto_pedido'] > 0): ?>
                                        <br><small class="text-success">-MT <?php echo number_format($pedido['desconto_pedido'], 2, ',', '.'); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $pedido['status']; ?>">
                                        <?php echo $statusOptions[$pedido['status']]; ?>
                                    </span>
                                    <?php if ($pedido['data_entrega_estimada']): ?>
                                        <br><small>Entrega: <?php echo date('d/m/Y', strtotime($pedido['data_entrega_estimada'])); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $pedido['status_pagamento'] == 'pago' ? 'status-entregue' : 'status-pendente'; ?>">
                                        <?php echo ucfirst($pedido['status_pagamento']); ?>
                                    </span>
                                    <?php if ($pedido['metodo_pagamento']): ?>
                                        <br><small><?php echo ucfirst($pedido['metodo_pagamento']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="actions-cell">
                                    <button class="btn btn-sm btn-primary" onclick="viewOrderDetails(<?php echo $pedido['id']; ?>)">
                                        <i class="fas fa-eye"></i> Detalhes
                                    </button>
                                    
                                    <?php if ($userType == 'vendedor' || $userType == 'admin'): ?>
                                        <button class="btn btn-sm btn-warning" onclick="updateOrderStatus(<?php echo $pedido['id']; ?>)">
                                            <i class="fas fa-edit"></i> Status
                                        </button>
                                        
                                        <?php if ($pedido['status'] == 'pendente'): ?>
                                            <button class="btn btn-sm btn-success" onclick="confirmOrder(<?php echo $pedido['id']; ?>)">
                                                <i class="fas fa-check"></i> Confirmar
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($pedido['status'] == 'confirmado'): ?>
                                            <button class="btn btn-sm btn-primary" onclick="shipOrder(<?php echo $pedido['id']; ?>)">
                                                <i class="fas fa-shipping-fast"></i> Enviar
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if (in_array($pedido['status'], ['pendente', 'processando'])): ?>
                                            <button class="btn btn-sm btn-danger" onclick="cancelOrder(<?php echo $pedido['id']; ?>)">
                                                <i class="fas fa-times"></i> Cancelar
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Paginação -->
        <?php if ($totalPaginas > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $status; ?>&busca=<?php echo urlencode($busca); ?>" 
                   class="page-link">
                    <i class="fas fa-chevron-left"></i> Anterior
                </a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                <?php if ($i == 1 || $i == $totalPaginas || abs($i - $page) <= 2): ?>
                    <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&busca=<?php echo urlencode($busca); ?>" 
                       class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php elseif (abs($i - $page) == 3): ?>
                    <span class="page-link disabled">...</span>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $totalPaginas): ?>
                <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $status; ?>&busca=<?php echo urlencode($busca); ?>" 
                   class="page-link">
                    Próxima <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal de Detalhes do Pedido -->
    <div class="modal" id="orderDetailsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Detalhes do Pedido</h3>
                <button class="close-modal" onclick="closeModal('orderDetailsModal')">&times;</button>
            </div>
            <div id="orderDetailsContent">
                <!-- Conteúdo carregado via AJAX -->
            </div>
        </div>
    </div>
    
    <!-- Modal de Atualização de Status -->
    <div class="modal" id="updateStatusModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Atualizar Status do Pedido</h3>
                <button class="close-modal" onclick="closeModal('updateStatusModal')">&times;</button>
            </div>
            <form id="updateStatusForm" method="POST" action="atualizar-status-pedido.php">
                <input type="hidden" name="pedido_id" id="pedido_id">
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="novo_status">Novo Status</label>
                    <select name="novo_status" id="novo_status" class="filter-control" required>
                        <?php foreach ($statusOptions as $key => $label): ?>
                            <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="mensagem">Mensagem/Justificativa</label>
                    <textarea name="mensagem" id="mensagem" class="filter-control" rows="3" 
                              placeholder="Informe o motivo da alteração..."></textarea>
                </div>
                
                <div class="form-group" id="trackingFields" style="display: none; margin-bottom: 20px;">
                    <label for="codigo_rastreio">Código de Rastreio</label>
                    <input type="text" name="codigo_rastreio" id="codigo_rastreio" 
                           class="filter-control" placeholder="Código de rastreio">
                    
                    <label for="transportadora" style="margin-top: 10px; display: block;">Transportadora</label>
                    <input type="text" name="transportadora" id="transportadora" 
                           class="filter-control" placeholder="Nome da transportadora">
                    
                    <label for="data_envio" style="margin-top: 10px; display: block;">Data de Envio</label>
                    <input type="datetime-local" name="data_envio" id="data_envio" class="filter-control">
                </div>
                
                <div class="form-group" id="deliveryFields" style="display: none; margin-bottom: 20px;">
                    <label for="data_entrega_real">Data de Entrega</label>
                    <input type="datetime-local" name="data_entrega_real" id="data_entrega_real" class="filter-control">
                    
                    <label for="entregue_por" style="margin-top: 10px; display: block;">Entregue por</label>
                    <input type="text" name="entregue_por" id="entregue_por" 
                           class="filter-control" placeholder="Nome do entregador">
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Atualizar Status
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('updateStatusModal')">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Funções para modais
        function viewOrderDetails(orderId) {
            fetch(`get-order-details.php?id=${orderId}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('orderDetailsContent').innerHTML = html;
                    document.getElementById('orderDetailsModal').style.display = 'flex';
                });
        }
        
        function updateOrderStatus(orderId) {
            document.getElementById('pedido_id').value = orderId;
            document.getElementById('updateStatusModal').style.display = 'flex';
        }
        
        function confirmOrder(orderId) {
            if (confirm('Confirmar este pedido?')) {
                updateOrderStatusDirect(orderId, 'confirmado');
            }
        }
        
        function shipOrder(orderId) {
            if (confirm('Marcar pedido como enviado?')) {
                updateOrderStatusDirect(orderId, 'enviado');
            }
        }
        
        function cancelOrder(orderId) {
            if (confirm('Cancelar este pedido?')) {
                updateOrderStatusDirect(orderId, 'cancelado');
            }
        }
        
        function updateOrderStatusDirect(orderId, status) {
            const formData = new FormData();
            formData.append('pedido_id', orderId);
            formData.append('novo_status', status);
            
            fetch('atualizar-status-pedido.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Status atualizado com sucesso!');
                    location.reload();
                } else {
                    alert('Erro: ' + data.message);
                }
            });
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Mostrar campos extras baseados no status
        document.getElementById('novo_status').addEventListener('change', function() {
            const trackingFields = document.getElementById('trackingFields');
            const deliveryFields = document.getElementById('deliveryFields');
            
            if (this.value === 'enviado') {
                trackingFields.style.display = 'block';
                deliveryFields.style.display = 'none';
            } else if (this.value === 'entregue') {
                trackingFields.style.display = 'none';
                deliveryFields.style.display = 'block';
            } else {
                trackingFields.style.display = 'none';
                deliveryFields.style.display = 'none';
            }
        });
        
        // Fechar modais ao clicar fora
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>