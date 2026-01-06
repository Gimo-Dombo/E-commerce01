<?php
// checkout.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();

if (!$isLoggedIn) {
    $_SESSION['redirect_to'] = 'checkout.php';
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Obter itens do carrinho
$db = new Database();
$conn = $db->getConnection();

$cart_items = [];
$subtotal = 0;
$shipping_cost = 350; // Custo padrão de envio
$total = 0;

if ($conn) {
    try {
        $query = "SELECT c.*, 
                         p.nome, 
                         p.slug, 
                         p.preco, 
                         p.quantidade as estoque,
                         p.vendedor_id,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem,
                         l.nome_loja
                  FROM carrinho c
                  JOIN produtos p ON c.produto_id = p.id
                  LEFT JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  WHERE c.usuario_id = :user_id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calcular subtotal
        foreach ($cart_items as $item) {
            $item_total = $item['quantidade'] * $item['preco'];
            $subtotal += $item_total;
        }
        
        $total = $subtotal + $shipping_cost;
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar carrinho: " . $e->getMessage());
    }
}

// Obter endereço do usuário
$user_address = null;
if ($conn) {
    $query = "SELECT endereco, cidade, provincia, telefone FROM usuarios WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $user_address = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Processar checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_method = $_POST['shipping_method'] ?? 'standard';
    $payment_method = $_POST['payment_method'] ?? 'mpesa';
    $notes = $_POST['notes'] ?? '';
    
    // Calcular custo de envio baseado no método
    switch ($shipping_method) {
        case 'express':
            $shipping_cost = 500;
            break;
        case 'pickup':
            $shipping_cost = 0;
            break;
        default:
            $shipping_cost = 350;
    }
    
    // Criar pedido
    try {
        $conn->beginTransaction();
        
        // Gerar número do pedido
        $order_number = 'ORD' . date('Ymd') . strtoupper(uniqid());
        
        // Agrupar itens por vendedor
        $items_by_seller = [];
        foreach ($cart_items as $item) {
            $seller_id = $item['vendedor_id'];
            if (!isset($items_by_seller[$seller_id])) {
                $items_by_seller[$seller_id] = [];
            }
            $items_by_seller[$seller_id][] = $item;
        }
        
        // Criar pedido para cada vendedor
        foreach ($items_by_seller as $seller_id => $seller_items) {
            // Calcular subtotal do vendedor
            $seller_subtotal = 0;
            foreach ($seller_items as $item) {
                $seller_subtotal += $item['quantidade'] * $item['preco'];
            }
            
            // Criar pedido
            $query = "INSERT INTO pedidos (
                        numero_pedido, usuario_id, vendedor_id, 
                        subtotal, taxa_envio, total, metodo_pagamento,
                        endereco_entrega, cidade_entrega, provincia_entrega, notas
                      ) VALUES (
                        :numero_pedido, :usuario_id, :vendedor_id,
                        :subtotal, :taxa_envio, :total, :metodo_pagamento,
                        :endereco_entrega, :cidade_entrega, :provincia_entrega, :notas
                      )";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':numero_pedido', $order_number);
            $stmt->bindParam(':usuario_id', $user_id);
            $stmt->bindParam(':vendedor_id', $seller_id);
            $stmt->bindParam(':subtotal', $seller_subtotal);
            $stmt->bindParam(':taxa_envio', $shipping_cost);
            $stmt->bindParam(':total', $seller_subtotal); // Sem taxa de envio por vendedor
            $stmt->bindParam(':metodo_pagamento', $payment_method);
            $stmt->bindParam(':endereco_entrega', $user_address['endereco']);
            $stmt->bindParam(':cidade_entrega', $user_address['cidade']);
            $stmt->bindParam(':provincia_entrega', $user_address['provincia']);
            $stmt->bindParam(':notas', $notes);
            $stmt->execute();
            
            $order_id = $conn->lastInsertId();
            
            // Adicionar itens ao pedido
            foreach ($seller_items as $item) {
                $item_total = $item['quantidade'] * $item['preco'];
                
                $query = "INSERT INTO pedido_itens (
                            pedido_id, produto_id, quantidade, preco_unitario, total
                          ) VALUES (
                            :pedido_id, :produto_id, :quantidade, :preco_unitario, :total
                          )";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':pedido_id', $order_id);
                $stmt->bindParam(':produto_id', $item['produto_id']);
                $stmt->bindParam(':quantidade', $item['quantidade']);
                $stmt->bindParam(':preco_unitario', $item['preco']);
                $stmt->bindParam(':total', $item_total);
                $stmt->execute();
                
                // Atualizar estoque
                $query = "UPDATE produtos 
                         SET quantidade = quantidade - :quantidade 
                         WHERE id = :produto_id";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':quantidade', $item['quantidade']);
                $stmt->bindParam(':produto_id', $item['produto_id']);
                $stmt->execute();
            }
        }
        
        // Limpar carrinho
        $query = "DELETE FROM carrinho WHERE usuario_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $conn->commit();
        
        // Redirecionar para confirmação
        header('Location: pedido-confirmacao.php?order=' . $order_number);
        exit;
        
    } catch(PDOException $e) {
        $conn->rollBack();
        error_log("Erro ao processar checkout: " . $e->getMessage());
        $_SESSION['checkout_error'] = 'Erro ao processar seu pedido. Tente novamente.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Xhalunga Inc.</title>
    <link rel="stylesheet" href="css/checkout.css">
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
                    <li><a href="carrinho.php">Carrinho</a></li>
                    <li class="active">Checkout</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="checkout-page">
        <div class="container">
            <?php if (empty($cart_items)): ?>
                <div class="empty-cart">
                    <div class="empty-cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h2>Seu carrinho está vazio</h2>
                    <p>Adicione alguns produtos para começar a comprar!</p>
                    <a href="produtos.php" class="btn-primary">
                        <i class="fas fa-shopping-bag"></i>
                        Continuar Comprando
                    </a>
                </div>
            <?php else: ?>
                <div class="checkout-header">
                    <h1>Finalizar Compra</h1>
                    <div class="checkout-steps">
                        <div class="step active">
                            <div class="step-number">1</div>
                            <div class="step-text">
                                <span class="step-title">Carrinho</span>
                                <span class="step-desc">Revise seus itens</span>
                            </div>
                        </div>
                        <div class="step active">
                            <div class="step-number">2</div>
                            <div class="step-text">
                                <span class="step-title">Checkout</span>
                                <span class="step-desc">Detalhes & Pagamento</span>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-number">3</div>
                            <div class="step-text">
                                <span class="step-title">Confirmação</span>
                                <span class="step-desc">Pedido Confirmado</span>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" action="checkout.php" class="checkout-form">
                    <div class="checkout-layout">
                        <!-- Coluna esquerda: Informações -->
                        <div class="checkout-left">
                            <?php if (isset($_SESSION['checkout_error'])): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo $_SESSION['checkout_error']; ?>
                                    <?php unset($_SESSION['checkout_error']); ?>
                                </div>
                            <?php endif; ?>

                            <!-- Informações de entrega -->
                            <div class="checkout-section">
                                <h2 class="section-title">
                                    <i class="fas fa-truck"></i>
                                    Informações de Entrega
                                </h2>
                                
                                <div class="address-section">
                                    <div class="address-header">
                                        <h3>Endereço de Entrega</h3>
                                        <button type="button" class="btn-edit-address" onclick="editAddress()">
                                            <i class="fas fa-edit"></i> Editar
                                        </button>
                                    </div>
                                    
                                    <div class="address-display" id="addressDisplay">
                                        <?php if ($user_address && $user_address['endereco']): ?>
                                            <div class="address-card active">
                                                <div class="address-content">
                                                    <h4>Endereço Principal</h4>
                                                    <p><?php echo htmlspecialchars($user_address['endereco']); ?></p>
                                                    <p><?php echo htmlspecialchars($user_address['cidade']); ?>, 
                                                       <?php echo htmlspecialchars($user_address['provincia']); ?></p>
                                                    <p>Telefone: <?php echo htmlspecialchars($user_address['telefone']); ?></p>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="address-empty">
                                                <p>Nenhum endereço cadastrado</p>
                                                <button type="button" class="btn-add-address" onclick="editAddress()">
                                                    <i class="fas fa-plus"></i> Adicionar Endereço
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="address-form" id="addressForm" style="display: none;">
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="address">Endereço *</label>
                                                <input type="text" id="address" name="address" 
                                                       value="<?php echo htmlspecialchars($user_address['endereco'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                        
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="city">Cidade *</label>
                                                <input type="text" id="city" name="city" 
                                                       value="<?php echo htmlspecialchars($user_address['cidade'] ?? ''); ?>" required>
                                            </div>
                                            <div class="form-group">
                                                <label for="province">Província *</label>
                                                <select id="province" name="province" required>
                                                    <option value="">Selecione</option>
                                                    <option value="Maputo" <?php echo ($user_address['provincia'] ?? '') == 'Maputo' ? 'selected' : ''; ?>>Maputo</option>
                                                    <option value="Gaza" <?php echo ($user_address['provincia'] ?? '') == 'Gaza' ? 'selected' : ''; ?>>Gaza</option>
                                                    <option value="Inhambane" <?php echo ($user_address['provincia'] ?? '') == 'Inhambane' ? 'selected' : ''; ?>>Inhambane</option>
                                                    <option value="Sofala" <?php echo ($user_address['provincia'] ?? '') == 'Sofala' ? 'selected' : ''; ?>>Sofala</option>
                                                    <option value="Manica" <?php echo ($user_address['provincia'] ?? '') == 'Manica' ? 'selected' : ''; ?>>Manica</option>
                                                    <option value="Tete" <?php echo ($user_address['provincia'] ?? '') == 'Tete' ? 'selected' : ''; ?>>Tete</option>
                                                    <option value="Zambezia" <?php echo ($user_address['provincia'] ?? '') == 'Zambezia' ? 'selected' : ''; ?>>Zambezia</option>
                                                    <option value="Nampula" <?php echo ($user_address['provincia'] ?? '') == 'Nampula' ? 'selected' : ''; ?>>Nampula</option>
                                                    <option value="Cabo Delgado" <?php echo ($user_address['provincia'] ?? '') == 'Cabo Delgado' ? 'selected' : ''; ?>>Cabo Delgado</option>
                                                    <option value="Niassa" <?php echo ($user_address['provincia'] ?? '') == 'Niassa' ? 'selected' : ''; ?>>Niassa</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="phone">Telefone *</label>
                                                <input type="tel" id="phone" name="phone" 
                                                       value="<?php echo htmlspecialchars($user_address['telefone'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                        
                                        <div class="form-actions">
                                            <button type="button" class="btn-cancel" onclick="cancelEditAddress()">
                                                Cancelar
                                            </button>
                                            <button type="button" class="btn-save" onclick="saveAddress()">
                                                Salvar Endereço
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Método de envio -->
                            <div class="checkout-section">
                                <h2 class="section-title">
                                    <i class="fas fa-shipping-fast"></i>
                                    Método de Envio
                                </h2>
                                
                                <div class="shipping-methods">
                                    <label class="shipping-method active">
                                        <input type="radio" name="shipping_method" value="standard" checked>
                                        <div class="method-content">
                                            <div class="method-header">
                                                <h4>Entrega Padrão</h4>
                                                <span class="method-price">MT 350.00</span>
                                            </div>
                                            <p class="method-desc">Entrega em 3-7 dias úteis</p>
                                            <p class="method-info">Rastreamento disponível</p>
                                        </div>
                                    </label>
                                    
                                    <label class="shipping-method">
                                        <input type="radio" name="shipping_method" value="express">
                                        <div class="method-content">
                                            <div class="method-header">
                                                <h4>Entrega Expressa</h4>
                                                <span class="method-price">MT 500.00</span>
                                            </div>
                                            <p class="method-desc">Entrega em 1-3 dias úteis</p>
                                            <p class="method-info">Prioridade máxima</p>
                                        </div>
                                    </label>
                                    
                                    <label class="shipping-method">
                                        <input type="radio" name="shipping_method" value="pickup">
                                        <div class="method-content">
                                            <div class="method-header">
                                                <h4>Retirada na Loja</h4>
                                                <span class="method-price">Grátis</span>
                                            </div>
                                            <p class="method-desc">Retire seu pedido</p>
                                            <p class="method-info">Sem custo de envio</p>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- Método de pagamento -->
                            <div class="checkout-section">
                                <h2 class="section-title">
                                    <i class="fas fa-credit-card"></i>
                                    Método de Pagamento
                                </h2>
                                
                                <div class="payment-methods">
                                    <label class="payment-method active">
                                        <input type="radio" name="payment_method" value="mpesa" checked>
                                        <div class="method-content">
                                            <div class="method-icon">
                                                <i class="fas fa-mobile-alt"></i>
                                            </div>
                                            <div class="method-details">
                                                <h4>M-Pesa</h4>
                                                <p>Pague com M-Pesa</p>
                                            </div>
                                        </div>
                                    </label>
                                    
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="emola">
                                        <div class="method-content">
                                            <div class="method-icon">
                                                <i class="fas fa-university"></i>
                                            </div>
                                            <div class="method-details">
                                                <h4>e-Mola</h4>
                                                <p>Transferência bancária</p>
                                            </div>
                                        </div>
                                    </label>
                                    
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="visa">
                                        <div class="method-content">
                                            <div class="method-icon">
                                                <i class="fab fa-cc-visa"></i>
                                            </div>
                                            <div class="method-details">
                                                <h4>Cartão Visa</h4>
                                                <p>Pague com Visa</p>
                                            </div>
                                        </div>
                                    </label>
                                    
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="mastercard">
                                        <div class="method-content">
                                            <div class="method-icon">
                                                <i class="fab fa-cc-mastercard"></i>
                                            </div>
                                            <div class="method-details">
                                                <h4>Cartão Mastercard</h4>
                                                <p>Pague com Mastercard</p>
                                            </div>
                                        </div>
                                    </label>
                                    
                                    <label class="payment-method">
                                        <input type="radio" name="payment_method" value="dinheiro">
                                        <div class="method-content">
                                            <div class="method-icon">
                                                <i class="fas fa-money-bill-wave"></i>
                                            </div>
                                            <div class="method-details">
                                                <h4>Dinheiro</h4>
                                                <p>Pague na entrega</p>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                                
                                <!-- Detalhes do cartão (aparece quando selecionado) -->
                                <div class="card-details" id="cardDetails" style="display: none;">
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="cardNumber">Número do Cartão</label>
                                            <input type="text" id="cardNumber" placeholder="1234 5678 9012 3456">
                                        </div>
                                    </div>
                                    
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="cardName">Nome no Cartão</label>
                                            <input type="text" id="cardName" placeholder="Seu Nome">
                                        </div>
                                        <div class="form-group">
                                            <label for="cardExpiry">Validade</label>
                                            <input type="text" id="cardExpiry" placeholder="MM/AA">
                                        </div>
                                        <div class="form-group">
                                            <label for="cardCVC">CVC</label>
                                            <input type="text" id="cardCVC" placeholder="123">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Notas do pedido -->
                            <div class="checkout-section">
                                <h2 class="section-title">
                                    <i class="fas fa-sticky-note"></i>
                                    Notas do Pedido
                                </h2>
                                
                                <div class="order-notes">
                                    <textarea name="notes" id="orderNotes" rows="4" 
                                              placeholder="Instruções especiais para entrega, pedidos personalizados, etc."></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Coluna direita: Resumo -->
                        <div class="checkout-right">
                            <div class="order-summary">
                                <h2 class="summary-title">Resumo do Pedido</h2>
                                
                                <div class="order-items">
                                    <?php foreach ($cart_items as $item): ?>
                                        <div class="order-item">
                                            <div class="item-image">
                                                <img src="<?php echo $item['imagem'] ?: 'images/default-product.jpg'; ?>" 
                                                     alt="<?php echo htmlspecialchars($item['nome']); ?>">
                                            </div>
                                            <div class="item-details">
                                                <h4><?php echo htmlspecialchars($item['nome']); ?></h4>
                                                <div class="item-meta">
                                                    <span class="item-qty">Qtd: <?php echo $item['quantidade']; ?></span>
                                                    <span class="item-seller"><?php echo htmlspecialchars($item['nome_loja']); ?></span>
                                                </div>
                                            </div>
                                            <div class="item-price">
                                                MT <?php echo number_format($item['quantidade'] * $item['preco'], 2, ',', '.'); ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="summary-totals">
                                    <div class="total-row">
                                        <span>Subtotal</span>
                                        <span class="subtotal-amount">MT <?php echo number_format($subtotal, 2, ',', '.'); ?></span>
                                    </div>
                                    
                                    <div class="total-row">
                                        <span>Taxa de Envio</span>
                                        <span class="shipping-amount" id="shippingAmount">MT 350.00</span>
                                    </div>
                                    
                                    <div class="total-row discount">
                                        <span>Desconto</span>
                                        <span class="discount-amount">- MT 0.00</span>
                                    </div>
                                    
                                    <div class="total-row total">
                                        <span>Total</span>
                                        <span class="total-amount" id="totalAmount">
                                            MT <?php echo number_format($subtotal + 350, 2, ',', '.'); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="summary-actions">
                                    <button type="submit" class="btn-place-order">
                                        <i class="fas fa-lock"></i>
                                        Finalizar Pedido
                                    </button>
                                    
                                    <a href="carrinho.php" class="btn-back-to-cart">
                                        <i class="fas fa-arrow-left"></i>
                                        Voltar ao Carrinho
                                    </a>
                                </div>
                                
                                <div class="security-guarantee">
                                    <div class="security-item">
                                        <i class="fas fa-shield-alt"></i>
                                        <span>Compra 100% Segura</span>
                                    </div>
                                    <div class="security-item">
                                        <i class="fas fa-lock"></i>
                                        <span>Dados Protegidos</span>
                                    </div>
                                    <div class="security-item">
                                        <i class="fas fa-undo"></i>
                                        <span>Devolução Garantida</span>
                                    </div>
                                </div>
                                
                                <div class="accept-terms">
                                    <label class="checkbox">
                                        <input type="checkbox" required>
                                        <span>Eu concordo com os <a href="termos.php">Termos e Condições</a> e 
                                              <a href="privacidade.php">Política de Privacidade</a></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Mostrar/ocultar formulário de endereço
        function editAddress() {
            document.getElementById('addressDisplay').style.display = 'none';
            document.getElementById('addressForm').style.display = 'block';
        }
        
        function cancelEditAddress() {
            document.getElementById('addressForm').style.display = 'none';
            document.getElementById('addressDisplay').style.display = 'block';
        }
        
        function saveAddress() {
            // Aqui você implementaria a lógica para salvar o endereço via AJAX
            // Por enquanto, apenas mostra uma mensagem
            alert('Endereço salvo com sucesso!');
            cancelEditAddress();
        }
        
        // Atualizar total quando método de envio mudar
        document.querySelectorAll('input[name="shipping_method"]').forEach(radio => {
            radio.addEventListener('change', updateTotals);
        });
        
        // Mostrar detalhes do cartão quando selecionado
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const cardDetails = document.getElementById('cardDetails');
                if (this.value === 'visa' || this.value === 'mastercard') {
                    cardDetails.style.display = 'block';
                } else {
                    cardDetails.style.display = 'none';
                }
            });
        });
        
        function updateTotals() {
            const subtotal = <?php echo $subtotal; ?>;
            let shippingCost = 350;
            
            // Obter método de envio selecionado
            const shippingMethod = document.querySelector('input[name="shipping_method"]:checked');
            if (shippingMethod) {
                switch(shippingMethod.value) {
                    case 'express':
                        shippingCost = 500;
                        break;
                    case 'pickup':
                        shippingCost = 0;
                        break;
                }
            }
            
            // Atualizar valores na interface
            document.getElementById('shippingAmount').textContent = 
                shippingCost === 0 ? 'Grátis' : `MT ${shippingCost.toFixed(2).replace('.', ',')}`;
            
            const total = subtotal + shippingCost;
            document.getElementById('totalAmount').textContent = 
                `MT ${total.toFixed(2).replace('.', ',')}`;
        }
        
        // Validação do formulário antes de enviar
        document.querySelector('.checkout-form').addEventListener('submit', function(e) {
            // Verificar se há endereço
            const address = document.getElementById('addressDisplay').querySelector('.address-card');
            if (!address) {
                e.preventDefault();
                alert('Por favor, adicione um endereço de entrega.');
                editAddress();
                return false;
            }
            
            // Verificar termos aceitos
            const termsCheckbox = document.querySelector('.accept-terms input[type="checkbox"]');
            if (!termsCheckbox.checked) {
                e.preventDefault();
                alert('Você precisa aceitar os termos e condições para continuar.');
                return false;
            }
            
            return true;
        });
        
        // Formatar número do cartão
        document.getElementById('cardNumber')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
            e.target.value = value;
        });
        
        // Formatar validade do cartão
        document.getElementById('cardExpiry')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });
    </script>
</body>                      
</html>