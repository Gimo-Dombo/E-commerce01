<?php
// carrinho.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$isLoggedIn = $auth->isLoggedIn();

if (!$isLoggedIn) {
    $_SESSION['redirect_to'] = 'carrinho.php';
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Obter itens do carrinho
$db = new Database();
$conn = $db->getConnection();

$cart_items = [];
$subtotal = 0;
$total_items = 0;

if ($conn) {
    try {
        $query = "SELECT c.*, 
                         p.nome, 
                         p.slug, 
                         p.preco, 
                         p.preco_original,
                         p.quantidade as estoque,
                         p.status as produto_status,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem,
                         l.nome_loja,
                         u.nome_completo as vendedor_nome
                  FROM carrinho c
                  JOIN produtos p ON c.produto_id = p.id
                  JOIN usuarios u ON p.vendedor_id = u.id
                  LEFT JOIN lojas l ON p.vendedor_id = l.vendedor_id
                  WHERE c.usuario_id = :user_id
                  ORDER BY c.adicionado_em DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calcular subtotal
        foreach ($cart_items as $item) {
            $item_total = $item['quantidade'] * $item['preco'];
            $subtotal += $item_total;
            $total_items += $item['quantidade'];
        }
        
    } catch(PDOException $e) {
        error_log("Erro ao carregar carrinho: " . $e->getMessage());
    }
}

// Processar ações do carrinho
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        switch ($action) {
            case 'update':
                $quantity = isset($_POST['quantity']) ? max(1, intval($_POST['quantity'])) : 1;
                updateCartItem($user_id, $product_id, $quantity, $conn);
                break;
                
            case 'remove':
                removeCartItem($user_id, $product_id, $conn);
                break;
                
            case 'clear':
                clearCart($user_id, $conn);
                break;
        }
        
        // Recarregar página
        header('Location: carrinho.php');
        exit;
    }
}

function updateCartItem($user_id, $product_id, $quantity, $conn) {
    try {
        // Verificar estoque
        $query = "SELECT quantidade FROM produtos WHERE id = :product_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product && $quantity <= $product['quantidade']) {
            $query = "UPDATE carrinho 
                     SET quantidade = :quantity 
                     WHERE usuario_id = :user_id AND produto_id = :product_id";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':quantity', $quantity);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            
            $_SESSION['cart_message'] = 'Quantidade atualizada!';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['cart_message'] = 'Quantidade indisponível em estoque!';
            $_SESSION['message_type'] = 'error';
        }
    } catch(PDOException $e) {
        error_log("Erro ao atualizar carrinho: " . $e->getMessage());
        $_SESSION['cart_message'] = 'Erro ao atualizar carrinho!';
        $_SESSION['message_type'] = 'error';
    }
}

function removeCartItem($user_id, $product_id, $conn) {
    try {
        $query = "DELETE FROM carrinho 
                 WHERE usuario_id = :user_id AND produto_id = :product_id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        
        $_SESSION['cart_message'] = 'Item removido do carrinho!';
        $_SESSION['message_type'] = 'success';
    } catch(PDOException $e) {
        error_log("Erro ao remover item do carrinho: " . $e->getMessage());
        $_SESSION['cart_message'] = 'Erro ao remover item!';
        $_SESSION['message_type'] = 'error';
    }
}

function clearCart($user_id, $conn) {
    try {
        $query = "DELETE FROM carrinho WHERE usuario_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $_SESSION['cart_message'] = 'Carrinho esvaziado!';
        $_SESSION['message_type'] = 'success';
    } catch(PDOException $e) {
        error_log("Erro ao esvaziar carrinho: " . $e->getMessage());
        $_SESSION['cart_message'] = 'Erro ao esvaziar carrinho!';
        $_SESSION['message_type'] = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrinho de Compras - Xhalunga Inc.</title>
    <link rel="stylesheet" href="css/cart.css">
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
                    <li class="active">Carrinho de Compras</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="cart-page">
        <div class="container">
            <?php if (isset($_SESSION['cart_message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                    <i class="fas fa-<?php echo $_SESSION['message_type'] == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $_SESSION['cart_message']; ?>
                    <?php 
                    unset($_SESSION['cart_message']);
                    unset($_SESSION['message_type']);
                    ?>
                </div>
            <?php endif; ?>

            <h1 class="page-title">Carrinho de Compras</h1>
            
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
                <div class="cart-layout">
                    <!-- Lista de itens -->
                    <div class="cart-items">
                        <div class="cart-header">
                            <div class="cart-header-left">
                                <h3>Seus Itens (<?php echo $total_items; ?>)</h3>
                            </div>
                            <div class="cart-header-right">
                                <form method="POST" onsubmit="return confirm('Tem certeza que deseja esvaziar o carrinho?');">
                                    <input type="hidden" name="action" value="clear">
                                    <button type="submit" class="btn-clear-cart">
                                        <i class="fas fa-trash"></i>
                                        Esvaziar Carrinho
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="items-list">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="cart-item">
                                    <div class="item-image">
                                        <a href="produto.php?id=<?php echo $item['produto_id']; ?>">
                                            <img src="<?php echo $item['imagem'] ?: 'images/default-product.jpg'; ?>" 
                                                 alt="<?php echo htmlspecialchars($item['nome']); ?>">
                                        </a>
                                    </div>
                                    
                                    <div class="item-details">
                                        <h3 class="item-title">
                                            <a href="produto.php?id=<?php echo $item['produto_id']; ?>">
                                                <?php echo htmlspecialchars($item['nome']); ?>
                                            </a>
                                        </h3>
                                        
                                        <div class="item-seller">
                                            <i class="fas fa-store"></i>
                                            <a href="loja.php?id=<?php echo $item['vendedor_id']; ?>">
                                                <?php echo htmlspecialchars($item['nome_loja'] ?: $item['vendedor_nome']); ?>
                                            </a>
                                        </div>
                                        
                                        <?php if ($item['produto_status'] !== 'ativo'): ?>
                                            <div class="item-unavailable">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Produto indisponível
                                            </div>
                                        <?php elseif ($item['quantidade'] > $item['estoque']): ?>
                                            <div class="item-unavailable">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Apenas <?php echo $item['estoque']; ?> disponíveis
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="item-price">
                                            <span class="current-price">MT <?php echo number_format($item['preco'], 2, ',', '.'); ?></span>
                                            <?php if ($item['preco_original'] && $item['preco_original'] > $item['preco']): ?>
                                                <span class="old-price">MT <?php echo number_format($item['preco_original'], 2, ',', '.'); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="item-quantity">
                                        <form method="POST" class="quantity-form">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?php echo $item['produto_id']; ?>">
                                            
                                            <div class="quantity-selector">
                                                <button type="button" class="qty-btn minus" 
                                                        onclick="updateQuantity(this, -1)" 
                                                        <?php echo $item['quantidade'] <= 1 ? 'disabled' : ''; ?>>
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                                <input type="number" name="quantity" 
                                                       value="<?php echo $item['quantidade']; ?>" 
                                                       min="1" 
                                                       max="<?php echo min($item['estoque'], 99); ?>"
                                                       class="qty-input"
                                                       onchange="this.form.submit()">
                                                <button type="button" class="qty-btn plus" 
                                                        onclick="updateQuantity(this, 1)"
                                                        <?php echo $item['quantidade'] >= min($item['estoque'], 99) ? 'disabled' : ''; ?>>
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                    
                                    <div class="item-total">
                                        <span class="total-amount">
                                            MT <?php echo number_format($item['quantidade'] * $item['preco'], 2, ',', '.'); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="item-actions">
                                        <form method="POST" onsubmit="return confirm('Remover este item do carrinho?');">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?php echo $item['produto_id']; ?>">
                                            <button type="submit" class="btn-remove-item" title="Remover item">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Resumo do pedido -->
                    <div class="cart-summary">
                        <div class="summary-card">
                            <h3>Resumo do Pedido</h3>
                            
                            <div class="summary-details">
                                <div class="summary-row">
                                    <span>Subtotal (<?php echo $total_items; ?> itens)</span>
                                    <span>MT <?php echo number_format($subtotal, 2, ',', '.'); ?></span>
                                </div>
                                
                                <div class="summary-row">
                                    <span>Taxa de Envio</span>
                                    <span class="shipping-option">
                                        <select id="shipping-method">
                                            <option value="standard">Entrega Padrão - MT 350.00</option>
                                            <option value="express">Entrega Expressa - MT 500.00</option>
                                            <option value="pickup">Retirada na Loja - Grátis</option>
                                        </select>
                                    </span>
                                </div>
                                
                                <div class="summary-row">
                                    <span>Descontos</span>
                                    <span class="discount-amount">- MT 0.00</span>
                                </div>
                                
                                <div class="summary-row total">
                                    <span>Total</span>
                                    <span class="total-amount" id="orderTotal">
                                        MT <?php echo number_format($subtotal, 2, ',', '.'); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="summary-actions">
                                <a href="checkout.php" class="btn-checkout">
                                    <i class="fas fa-lock"></i>
                                    Finalizar Compra
                                </a>
                                
                                <a href="produtos.php" class="btn-continue-shopping">
                                    <i class="fas fa-arrow-left"></i>
                                    Continuar Comprando
                                </a>
                            </div>
                            
                            <div class="payment-methods">
                                <h4>Pagamentos Aceitos</h4>
                                <div class="methods-grid">
                                    <div class="method-item">
                                        <i class="fas fa-mobile-alt"></i>
                                        <span>M-Pesa</span>
                                    </div>
                                    <div class="method-item">
                                        <i class="fas fa-university"></i>
                                        <span>e-Mola</span>
                                    </div>
                                    <div class="method-item">
                                        <i class="fab fa-cc-visa"></i>
                                        <span>Visa</span>
                                    </div>
                                    <div class="method-item">
                                        <i class="fab fa-cc-mastercard"></i>
                                        <span>Mastercard</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="promo-code">
                            <h4>Código Promocional</h4>
                            <div class="promo-form">
                                <input type="text" id="promoCode" placeholder="Digite o código">
                                <button type="button" id="applyPromo" class="btn-apply-promo">
                                    Aplicar
                                </button>
                            </div>
                        </div>
                        
                        <div class="security-info">
                            <div class="security-item">
                                <i class="fas fa-shield-alt"></i>
                                <div>
                                    <h5>Compra Segura</h5>
                                    <p>Pagamento 100% seguro</p>
                                </div>
                            </div>
                            <div class="security-item">
                                <i class="fas fa-undo"></i>
                                <div>
                                    <h5>Devolução Fácil</h5>
                                    <p>15 dias para devolução</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Atualizar quantidade
        function updateQuantity(button, change) {
            const form = button.closest('.quantity-form');
            const input = form.querySelector('.qty-input');
            let value = parseInt(input.value);
            const max = parseInt(input.max);
            const min = parseInt(input.min);
            
            value += change;
            value = Math.max(min, Math.min(max, value));
            
            input.value = value;
            
            // Atualizar botões
            const minusBtn = form.querySelector('.qty-btn.minus');
            const plusBtn = form.querySelector('.qty-btn.plus');
            
            minusBtn.disabled = value <= min;
            plusBtn.disabled = value >= max;
            
            // Enviar formulário
            form.submit();
        }
        
        // Calcular total com envio
        function calculateTotal() {
            const subtotal = <?php echo $subtotal; ?>;
            const shippingSelect = document.getElementById('shipping-method');
            let shippingCost = 0;
            
            switch(shippingSelect.value) {
                case 'standard':
                    shippingCost = 350;
                    break;
                case 'express':
                    shippingCost = 500;
                    break;
                case 'pickup':
                    shippingCost = 0;
                    break;
            }
            
            const total = subtotal + shippingCost;
            document.getElementById('orderTotal').textContent = 
                'MT ' + total.toFixed(2).replace('.', ',');
        }
        
        // Aplicar código promocional
        document.getElementById('applyPromo')?.addEventListener('click', function() {
            const promoCode = document.getElementById('promoCode').value.trim();
            
            if (!promoCode) {
                alert('Por favor, digite um código promocional.');
                return;
            }
            
            fetch('includes/apply_promo.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ code: promoCode })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Código promocional aplicado!', 'success');
                    // Atualizar total
                    calculateTotal();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro ao aplicar código', 'error');
            });
        });
        
        // Atualizar total quando método de envio mudar
        document.getElementById('shipping-method')?.addEventListener('change', calculateTotal);
        
        // Inicializar cálculo
        document.addEventListener('DOMContentLoaded', calculateTotal);
        
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>
</body>
</html>