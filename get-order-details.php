<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    exit('Acesso não autorizado');
}

$db = new Database();
$conn = $db->getConnection();
$orderId = intval($_GET['id']);

$stmt = $conn->prepare("
    SELECT p.*, u.nome_completo, u.email, u.telefone,
           e.nome as endereco_nome, e.endereco, e.cidade, e.provincia
    FROM pedidos p
    JOIN usuarios u ON p.usuario_id = u.id
    LEFT JOIN enderecos_entrega e ON p.endereco_entrega = e.id
    WHERE p.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    exit('Pedido não encontrado');
}

// Buscar itens do pedido
$stmt = $conn->prepare("
    SELECT pi.*, pr.nome, pr.imagem_principal, l.nome_loja
    FROM pedido_itens pi
    JOIN produtos pr ON pi.produto_id = pr.id
    LEFT JOIN lojas l ON pr.vendedor_id = l.usuario_id
    WHERE pi.pedido_id = ?
");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar histórico
$stmt = $conn->prepare("
    SELECT ph.*, u.nome_completo as usuario_nome
    FROM pedido_historico ph
    LEFT JOIN usuarios u ON ph.usuario_id = u.id
    WHERE ph.pedido_id = ?
    ORDER BY ph.data_alteracao DESC
");
$stmt->execute([$orderId]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div style="max-width: 800px;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
        <div>
            <h4 style="color: #667eea; margin-bottom: 10px;">Informações do Pedido</h4>
            <p><strong>Nº Pedido:</strong> <?php echo $order['numero_pedido']; ?></p>
            <p><strong>Data:</strong> <?php echo date('d/m/Y H:i', strtotime($order['data_pedido'])); ?></p>
            <p><strong>Status:</strong> <span class="status-badge status-<?php echo $order['status']; ?>">
                <?php echo $order['status']; ?>
            </span></p>
            <p><strong>Pagamento:</strong> <?php echo $order['metodo_pagamento']; ?> 
                (<span class="<?php echo $order['status_pagamento'] == 'pago' ? 'text-success' : 'text-warning'; ?>">
                    <?php echo $order['status_pagamento']; ?>
                </span>)</p>
        </div>
        
        <div>
            <h4 style="color: #667eea; margin-bottom: 10px;">Informações do Cliente</h4>
            <p><strong>Nome:</strong> <?php echo $order['nome_completo']; ?></p>
            <p><strong>Email:</strong> <?php echo $order['email']; ?></p>
            <p><strong>Telefone:</strong> <?php echo $order['telefone']; ?></p>
        </div>
    </div>
    
    <h4 style="color: #667eea; margin: 20px 0;">Itens do Pedido</h4>
    <div style="background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
        <?php foreach ($items as $item): ?>
        <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #dee2e6;">
            <div>
                <strong><?php echo $item['nome']; ?></strong><br>
                <small>Vendedor: <?php echo $item['nome_loja']; ?></small><br>
                <small>Quantidade: <?php echo $item['quantidade']; ?> x MT <?php echo number_format($item['preco_unitario'], 2); ?></small>
            </div>
            <div style="text-align: right;">
                <strong>MT <?php echo number_format($item['total'], 2); ?></strong>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div style="display: flex; justify-content: space-between; padding: 10px 0; font-weight: bold;">
            <span>Total:</span>
            <span>MT <?php echo number_format($order['total'], 2); ?></span>
        </div>
    </div>
    
    <h4 style="color: #667eea; margin: 20px 0;">Histórico do Pedido</h4>
    <div style="max-height: 200px; overflow-y: auto;">
        <?php foreach ($history as $entry): ?>
        <div style="padding: 10px; border-bottom: 1px solid #f0f0f0;">
            <strong><?php echo date('d/m/Y H:i', strtotime($entry['data_alteracao'])); ?></strong>
            <p><?php echo $entry['mensagem'] ?? 'Status alterado para: ' . $entry['status_novo']; ?></p>
            <small>Por: <?php echo $entry['usuario_nome'] ?? 'Sistema'; ?></small>
        </div>
        <?php endforeach; ?>
    </div>
</div>