<?php
// processar-pedido.php
session_start();
require_once 'config/database.php';

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$userId = $_SESSION['user_id'];

// Processar checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn->beginTransaction();
    
    try {
        // Buscar carrinho do usuário
        $stmt = $conn->prepare("
            SELECT c.*, p.nome, p.preco, p.preco_promocional, p.vendedor_id, p.quantidade as estoque
            FROM carrinho c
            JOIN produtos p ON c.produto_id = p.id
            WHERE c.usuario_id = ? AND p.ativo = TRUE
        ");
        $stmt->execute([$userId]);
        $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($cartItems)) {
            throw new Exception("Seu carrinho está vazio.");
        }
        
        // Verificar estoque
        foreach ($cartItems as $item) {
            if ($item['quantidade'] > $item['estoque']) {
                throw new Exception("Produto '{$item['nome']}' não tem estoque suficiente.");
            }
        }
        
        // Calcular totais
        $subtotal = 0;
        $taxaEntrega = floatval($_POST['taxa_entrega'] ?? 0);
        $descontoPedido = floatval($_POST['desconto'] ?? 0);
        
        foreach ($cartItems as $item) {
            $preco = $item['preco_promocional'] ?: $item['preco'];
            $subtotal += $preco * $item['quantidade'];
        }
        
        $total = $subtotal + $taxaEntrega - $descontoPedido;
        
        // Gerar número do pedido
        $numeroPedido = 'PED' . date('YmdHis') . str_pad($userId, 6, '0', STR_PAD_LEFT);
        
        // Criar pedido
        $stmt = $conn->prepare("
            INSERT INTO pedidos (
                usuario_id, numero_pedido, status, subtotal, taxa_entrega,
                desconto_pedido, total, metodo_pagamento, status_pagamento,
                endereco_entrega, notas
            ) VALUES (?, ?, 'pendente', ?, ?, ?, ?, ?, 'pendente', ?, ?)
        ");
        
        $enderecoEntrega = json_encode([
            'nome' => $_POST['nome_entrega'],
            'telefone' => $_POST['telefone_entrega'],
            'endereco' => $_POST['endereco_entrega'],
            'cidade' => $_POST['cidade_entrega'],
            'provincia' => $_POST['provincia_entrega'],
            'codigo_postal' => $_POST['codigo_postal'] ?? '',
            'ponto_referencia' => $_POST['ponto_referencia'] ?? ''
        ]);
        
        $stmt->execute([
            $userId,
            $numeroPedido,
            $subtotal,
            $taxaEntrega,
            $descontoPedido,
            $total,
            $_POST['metodo_pagamento'],
            $enderecoEntrega,
            $_POST['notas'] ?? ''
        ]);
        
        $pedidoId = $conn->lastInsertId();
        
        // Adicionar itens ao pedido
        foreach ($cartItems as $item) {
            $preco = $item['preco_promocional'] ?: $item['preco'];
            $totalItem = $preco * $item['quantidade'];
            
            $stmt = $conn->prepare("
                INSERT INTO pedido_itens (pedido_id, produto_id, quantidade, preco_unitario, total)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$pedidoId, $item['produto_id'], $item['quantidade'], $preco, $totalItem]);
            
            // Atualizar estoque
            $stmt = $conn->prepare("
                UPDATE produtos 
                SET quantidade = quantidade - ? 
                WHERE id = ? AND quantidade >= ?
            ");
            $stmt->execute([$item['quantidade'], $item['produto_id'], $item['quantidade']]);
            
            // Registrar movimentação de estoque
            $stmt = $conn->prepare("
                INSERT INTO estoque_movimentacoes 
                (produto_id, tipo_movimento, quantidade, quantidade_anterior, quantidade_atual, 
                 motivo, referencia_id, referencia_tipo, usuario_id)
                VALUES (?, 'saida', ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $item['produto_id'],
                $item['quantidade'],
                $item['estoque'],
                $item['estoque'] - $item['quantidade'],
                'Venda via pedido',
                $pedidoId,
                'pedido',
                $userId
            ]);
        }
        
        // Criar histórico do pedido
        $stmt = $conn->prepare("
            INSERT INTO pedido_historico (pedido_id, status_novo, mensagem, usuario_id)
            VALUES (?, 'pendente', 'Pedido criado com sucesso', ?)
        ");
        $stmt->execute([$pedidoId, $userId]);
        
        // Limpar carrinho
        $conn->prepare("DELETE FROM carrinho WHERE usuario_id = ?")->execute([$userId]);
        
        // Criar comissões para vendedores
        $vendedores = [];
        foreach ($cartItems as $item) {
            if (!isset($vendedores[$item['vendedor_id']])) {
                $vendedores[$item['vendedor_id']] = 0;
            }
            $preco = $item['preco_promocional'] ?: $item['preco'];
            $vendedores[$item['vendedor_id']] += $preco * $item['quantidade'];
        }
        
        foreach ($vendedores as $vendedorId => $valorVenda) {
            // Taxa de comissão padrão 10%
            $percentComissao = 10;
            $valorComissao = $valorVenda * ($percentComissao / 100);
            
            $stmt = $conn->prepare("
                INSERT INTO vendas_comissao 
                (pedido_id, vendedor_id, valor_venda, percent_comissao, valor_comissao)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$pedidoId, $vendedorId, $valorVenda, $percentComissao, $valorComissao]);
        }
        
        $conn->commit();
        
        // Registrar log
        $stmt = $conn->prepare("
            INSERT INTO logs (usuario_id, acao, descricao, ip_address)
            VALUES (?, 'realizou_pedido', ?, ?)
        ");
        $stmt->execute([$userId, "Pedido #{$numeroPedido} criado com sucesso", $_SERVER['REMOTE_ADDR']]);
        
        // Redirecionar para confirmação
        header("Location: confirmacao-pedido.php?id={$pedidoId}");
        exit();
        
    } catch (Exception $e) {
        $conn->rollBack();
        $error = $e->getMessage();
    }
}

// Buscar endereços do usuário
$enderecos = [];
$stmt = $conn->prepare("SELECT * FROM enderecos_entrega WHERE usuario_id = ? AND ativo = TRUE");
$stmt->execute([$userId]);
$enderecos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Compra - Xhalunga Marketplace</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
   
      <!-- CSS Global -->
    <link rel="stylesheet" href="css/global.css">
    
    <!-- CSS Específico -->
    <link rel="stylesheet" href="css/checkout1.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
   
   <style>
        /* Estilos similares aos anteriores, otimizados para checkout */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fa; color: #333; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        
        .checkout-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        
        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
            }
        }
        
        .checkout-step {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }
        
        .checkout-step h3 {
            color: #667eea;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .order-summary {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 20px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .order-total {
            font-size: 1.2rem;
            font-weight: bold;
            color: #667eea;
            border-top: 2px solid #667eea;
            padding-top: 10px;
            margin-top: 10px;
        }
        
        .btn-checkout {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s;
        }
        
        .btn-checkout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .payment-method {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method:hover {
            border-color: #667eea;
        }
        
        .payment-method.selected {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }
        
        .payment-method i {
            font-size: 2rem;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 style="text-align: center; margin-bottom: 30px; color: #667eea;">
            <i class="fas fa-shopping-cart"></i> Finalizar Compra
        </h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="checkout-container">
            <!-- Informações de Entrega -->
            <div class="checkout-step">
                <h3><i class="fas fa-truck"></i> Informações de Entrega</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nome_entrega">Nome Completo *</label>
                        <input type="text" id="nome_entrega" name="nome_entrega" 
                               class="form-control" required value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="telefone_entrega">Telefone *</label>
                        <input type="tel" id="telefone_entrega" name="telefone_entrega" 
                               class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="endereco_entrega">Endereço Completo *</label>
                    <input type="text" id="endereco_entrega" name="endereco_entrega" 
                           class="form-control" required placeholder="Rua, número, bairro">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="cidade_entrega">Cidade *</label>
                        <input type="text" id="cidade_entrega" name="cidade_entrega" 
                               class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="provincia_entrega">Província *</label>
                        <select id="provincia_entrega" name="provincia_entrega" class="form-control" required>
                            <option value="">Selecione</option>
                            <option value="Maputo Cidade">Maputo Cidade</option>
                            <option value="Maputo Província">Maputo Província</option>
                            <option value="Gaza">Gaza</option>
                            <option value="Inhambane">Inhambane</option>
                            <option value="Sofala">Sofala</option>
                            <option value="Manica">Manica</option>
                            <option value="Tete">Tete</option>
                            <option value="Zambézia">Zambézia</option>
                            <option value="Nampula">Nampula</option>
                            <option value="Cabo Delgado">Cabo Delgado</option>
                            <option value="Niassa">Niassa</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="codigo_postal">Código Postal</label>
                        <input type="text" id="codigo_postal" name="codigo_postal" 
                               class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="ponto_referencia">Ponto de Referência</label>
                        <input type="text" id="ponto_referencia" name="ponto_referencia" 
                               class="form-control" placeholder="Próximo a...">
                    </div>
                </div>
            </div>
            
            <!-- Método de Pagamento -->
            <div class="checkout-step">
                <h3><i class="fas fa-credit-card"></i> Método de Pagamento</h3>
                
                <div class="payment-methods">
                    <div class="payment-method" onclick="selectPayment('mpesa')">
                        <i class="fas fa-mobile-alt"></i>
                        <p>M-Pesa</p>
                    </div>
                    
                    <div class="payment-method" onclick="selectPayment('emola')">
                        <i class="fas fa-university"></i>
                        <p>e-Mola</p>
                    </div>
                    
                    <div class="payment-method" onclick="selectPayment('visa')">
                        <i class="fab fa-cc-visa"></i>
                        <p>Visa</p>
                    </div>
                    
                    <div class="payment-method" onclick="selectPayment('mastercard')">
                        <i class="fab fa-cc-mastercard"></i>
                        <p>Mastercard</p>
                    </div>
                    
                    <div class="payment-method" onclick="selectPayment('dinheiro')">
                        <i class="fas fa-money-bill-wave"></i>
                        <p>Dinheiro</p>
                    </div>
                </div>
                
                <input type="hidden" name="metodo_pagamento" id="metodo_pagamento" required>
            </div>
            
            <!-- Observações -->
            <div class="checkout-step">
                <h3><i class="fas fa-edit"></i> Observações</h3>
                <textarea name="notas" class="form-control" rows="4" 
                          placeholder="Alguma observação especial sobre a entrega..."></textarea>
            </div>
            
            <!-- Resumo do Pedido -->
            <div class="order-summary">
                <h3><i class="fas fa-receipt"></i> Resumo do Pedido</h3>
                
                <div id="order-items">
                    <!-- Itens carregados via JavaScript -->
                </div>
                
                <div class="order-item">
                    <span>Subtotal</span>
                    <span>MT <span id="subtotal">0.00</span></span>
                </div>
                
                <div class="order-item">
                    <span>Taxa de Entrega</span>
                    <span>MT <span id="taxa_entrega">0.00</span></span>
                </div>
                
                <div class="order-item">
                    <span>Desconto</span>
                    <span>-MT <span id="desconto">0.00</span></span>
                </div>
                
                <div class="order-item order-total">
                    <span>Total</span>
                    <span>MT <span id="total">0.00</span></span>
                </div>
                
                <input type="hidden" name="taxa_entrega" id="input_taxa_entrega" value="0">
                <input type="hidden" name="desconto" id="input_desconto" value="0">
                
                <button type="submit" class="btn-checkout">
                    <i class="fas fa-lock"></i> Confirmar Pedido
                </button>
                
                <p style="text-align: center; margin-top: 15px; color: #666; font-size: 0.9rem;">
                    <i class="fas fa-shield-alt"></i> Compra 100% segura
                </p>
            </div>
        </form>
    </div>
    
    <script>
        // Carregar itens do carrinho
        async function loadCartItems() {
            const response = await fetch('get-cart-items.php');
            const data = await response.json();
            
            if (data.success) {
                const container = document.getElementById('order-items');
                let subtotal = 0;
                
                container.innerHTML = '';
                
                data.items.forEach(item => {
                    const price = item.preco_promocional || item.preco;
                    const total = price * item.quantidade;
                    subtotal += total;
                    
                    container.innerHTML += `
                        <div class="order-item">
                            <span>${item.nome} x${item.quantidade}</span>
                            <span>MT ${total.toFixed(2)}</span>
                        </div>
                    `;
                });
                
                // Calcular taxa de entrega baseada na província
                const provincia = document.getElementById('provincia_entrega').value;
                const taxaEntrega = calculateShipping(provincia);
                
                // Atualizar valores
                document.getElementById('subtotal').textContent = subtotal.toFixed(2);
                document.getElementById('taxa_entrega').textContent = taxaEntrega.toFixed(2);
                document.getElementById('input_taxa_entrega').value = taxaEntrega;
                
                updateTotal();
            }
        }
        
        function calculateShipping(provincia) {
            const rates = {
                'Maputo Cidade': 150,
                'Maputo Província': 200,
                'Gaza': 250,
                'Inhambane': 300,
                'Sofala': 350,
                'Manica': 400,
                'Tete': 450,
                'Zambézia': 500,
                'Nampula': 550,
                'Cabo Delgado': 600,
                'Niassa': 650
            };
            
            return rates[provincia] || 300;
        }
        
        function updateTotal() {
            const subtotal = parseFloat(document.getElementById('subtotal').textContent) || 0;
            const taxaEntrega = parseFloat(document.getElementById('taxa_entrega').textContent) || 0;
            const desconto = parseFloat(document.getElementById('desconto').textContent) || 0;
            
            const total = subtotal + taxaEntrega - desconto;
            document.getElementById('total').textContent = total.toFixed(2);
        }
        
        function selectPayment(method) {
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            
            event.target.closest('.payment-method').classList.add('selected');
            document.getElementById('metodo_pagamento').value = method;
        }
        
        // Calcular taxa de entrega quando província mudar
        document.getElementById('provincia_entrega').addEventListener('change', function() {
            const taxa = calculateShipping(this.value);
            document.getElementById('taxa_entrega').textContent = taxa.toFixed(2);
            document.getElementById('input_taxa_entrega').value = taxa;
            updateTotal();
        });
        
        // Carregar dados iniciais
        document.addEventListener('DOMContentLoaded', function() {
            loadCartItems();
        });
    </script>
</body>
</html>