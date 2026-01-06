<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['vendedor', 'admin'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acesso não autorizado']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

$pedidoId = intval($_POST['pedido_id'] ?? 0);
$novoStatus = $_POST['novo_status'] ?? '';
$mensagem = $_POST['mensagem'] ?? '';

if (!$pedidoId || !$novoStatus) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
    exit();
}

$conn->beginTransaction();

try {
    // Buscar status atual
    $stmt = $conn->prepare("SELECT status FROM pedidos WHERE id = ?");
    $stmt->execute([$pedidoId]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pedido) {
        throw new Exception('Pedido não encontrado');
    }
    
    $statusAnterior = $pedido['status'];
    
    // Atualizar pedido
    $updateData = ['status' => $novoStatus];
    
    // Adicionar dados extras baseados no status
    if ($novoStatus === 'enviado') {
        $updateData['codigo_rastreio'] = $_POST['codigo_rastreio'] ?? '';
        $updateData['data_envio'] = $_POST['data_envio'] ?? date('Y-m-d H:i:s');
        $updateData['data_entrega_estimada'] = date('Y-m-d', strtotime('+3 days'));
    } elseif ($novoStatus === 'entregue') {
        $updateData['data_entrega_real'] = $_POST['data_entrega_real'] ?? date('Y-m-d H:i:s');
        $updateData['entregue_por'] = $_POST['entregue_por'] ?? '';
        $updateData['status_pagamento'] = 'pago';
    } elseif ($novoStatus === 'cancelado') {
        // Devolver estoque
        $stmt = $conn->prepare("
            SELECT pi.produto_id, pi.quantidade, p.quantidade as estoque_atual
            FROM pedido_itens pi
            JOIN produtos p ON pi.produto_id = p.id
            WHERE pi.pedido_id = ?
        ");
        $stmt->execute([$pedidoId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($items as $item) {
            $conn->prepare("UPDATE produtos SET quantidade = quantidade + ? WHERE id = ?")
                ->execute([$item['quantidade'], $item['produto_id']]);
            
            // Registrar movimentação de estoque
            $conn->prepare("
                INSERT INTO estoque_movimentacoes 
                (produto_id, tipo_movimento, quantidade, quantidade_anterior, quantidade_atual,
                 motivo, referencia_id, referencia_tipo, usuario_id)
                VALUES (?, 'devolucao', ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $item['produto_id'],
                $item['quantidade'],
                $item['estoque_atual'],
                $item['estoque_atual'] + $item['quantidade'],
                'Cancelamento do pedido',
                $pedidoId,
                'pedido',
                $_SESSION['user_id']
            ]);
        }
    }
    
    // Construir query de update
    $updateFields = [];
    $updateValues = [];
    foreach ($updateData as $field => $value) {
        $updateFields[] = "{$field} = ?";
        $updateValues[] = $value;
    }
    $updateValues[] = $pedidoId;
    
    $sql = "UPDATE pedidos SET " . implode(', ', $updateFields) . ", data_atualizacao = NOW() WHERE id = ?";
    $conn->prepare($sql)->execute($updateValues);
    
    // Registrar histórico
    $stmt = $conn->prepare("
        INSERT INTO pedido_historico 
        (pedido_id, status_anterior, status_novo, mensagem, usuario_id, ip_address)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $pedidoId,
        $statusAnterior,
        $novoStatus,
        $mensagem,
        $_SESSION['user_id'],
        $_SERVER['REMOTE_ADDR']
    ]);
    
    // Enviar notificação ao cliente
    if (in_array($novoStatus, ['confirmado', 'enviado', 'entregue', 'cancelado'])) {
        $stmt = $conn->prepare("SELECT usuario_id FROM pedidos WHERE id = ?");
        $stmt->execute([$pedidoId]);
        $clienteId = $stmt->fetchColumn();
        
        $mensagensStatus = [
            'confirmado' => 'Seu pedido foi confirmado e está sendo preparado!',
            'enviado' => 'Seu pedido foi enviado! Acompanhe pelo código de rastreio.',
            'entregue' => 'Seu pedido foi entregue com sucesso!',
            'cancelado' => 'Seu pedido foi cancelado conforme sua solicitação.'
        ];
        
        $mensagemNotificacao = $mensagensStatus[$novoStatus] ?? 'Status do seu pedido foi atualizado.';
        
        $conn->prepare("
            INSERT INTO notificacoes 
            (usuario_id, titulo, mensagem, icone, url_acao, tipo)
            VALUES (?, 'Atualização do Pedido', ?, 'bell', ?, 'pedido')
        ")->execute([$clienteId, $mensagemNotificacao, "pedido.php?id={$pedidoId}"]);
    }
    
    // Registrar log
    $conn->prepare("
        INSERT INTO logs (usuario_id, acao, descricao, ip_address)
        VALUES (?, 'atualizou_status_pedido', ?, ?)
    ")->execute([
        $_SESSION['user_id'],
        "Pedido #{$pedidoId}: {$statusAnterior} → {$novoStatus}",
        $_SERVER['REMOTE_ADDR']
    ]);
    
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'Status atualizado com sucesso']);
    
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}