// ============================================================================
// XHALUNGA INC. - CART MANAGEMENT
// ============================================================================

class CartManager {
    constructor() {
        this.cart = [];
        this.storageKey = 'xhalunga_cart';
        this.init();
    }

    init() {
        this.loadCart();
        this.setupEventListeners();
        this.updateCartUI();
    }

    loadCart() {
        try {
            const savedCart = localStorage.getItem(this.storageKey);
            if (savedCart) {
                this.cart = JSON.parse(savedCart);
            }
        } catch (error) {
            console.error('Erro ao carregar carrinho:', error);
            this.cart = [];
        }
    }

    saveCart() {
        try {
            localStorage.setItem(this.storageKey, JSON.stringify(this.cart));
        } catch (error) {
            console.error('Erro ao salvar carrinho:', error);
        }
    }

    setupEventListeners() {
        // Adicionar ao carrinho
        document.addEventListener('click', (e) => {
            if (e.target.closest('.add-to-cart')) {
                e.preventDefault();
                const button = e.target.closest('.add-to-cart');
                this.handleAddToCart(button);
            }
        });

        // Quick add (produto)
        document.addEventListener('click', (e) => {
            if (e.target.closest('.quick-add')) {
                e.preventDefault();
                const button = e.target.closest('.quick-add');
                this.handleQuickAdd(button);
            }
        });

        // Wishlist
        document.addEventListener('click', (e) => {
            if (e.target.closest('.add-to-wishlist')) {
                e.preventDefault();
                const button = e.target.closest('.add-to-wishlist');
                this.handleAddToWishlist(button);
            }
        });

        // Comparar
        document.addEventListener('click', (e) => {
            if (e.target.closest('.add-to-compare')) {
                e.preventDefault();
                const button = e.target.closest('.add-to-compare');
                this.handleAddToCompare(button);
            }
        });
    }

    async handleAddToCart(button) {
        const productId = button.dataset.productId;
        const quantity = parseInt(button.dataset.quantity) || 1;
        const options = this.getProductOptions(button);

        if (!productId) {
            console.error('ID do produto não encontrado');
            return;
        }

        // Mostrar loading
        this.showButtonLoading(button);

        try {
            const success = await Xhalunga.addToCart(productId, quantity, options);
            
            if (success) {
                // Feedback visual
                this.showAddToCartAnimation(button);
                
                // Atualizar contador
                this.updateCartCount();
            }
        } finally {
            // Remover loading
            this.hideButtonLoading(button);
        }
    }

    handleQuickAdd(button) {
        const productId = button.dataset.productId;
        if (!productId) return;

        // Adicionar sem redirecionar
        Xhalunga.addToCart(productId, 1, {})
            .then(success => {
                if (success) {
                    this.showQuickAddNotification();
                }
            });
    }

    async handleAddToWishlist(button) {
        const productId = button.dataset.productId;
        if (!productId) return;

        try {
            const response = await fetch('/api/wishlist/add', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ productId })
            });

            const data = await response.json();

            if (data.success) {
                this.showWishlistNotification(button);
                this.updateWishlistUI();
            } else {
                Xhalunga.showToast(data.message || 'Erro ao adicionar à lista de desejos', 'error');
            }
        } catch (error) {
            console.error('Erro ao adicionar à lista de desejos:', error);
            Xhalunga.showToast('Erro de conexão', 'error');
        }
    }

    async handleAddToCompare(button) {
        const productId = button.dataset.productId;
        if (!productId) return;

        try {
            const response = await fetch('/api/compare/add', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ productId })
            });

            const data = await response.json();

            if (data.success) {
                this.showCompareNotification(button);
                this.updateCompareUI();
            } else {
                Xhalunga.showToast(data.message || 'Erro ao adicionar para comparar', 'error');
            }
        } catch (error) {
            console.error('Erro ao adicionar para comparar:', error);
            Xhalunga.showToast('Erro de conexão', 'error');
        }
    }

    getProductOptions(button) {
        const options = {};
        const form = button.closest('form');
        
        if (form) {
            const formData = new FormData(form);
            for (const [key, value] of formData.entries()) {
                if (key.startsWith('option_')) {
                    options[key] = value;
                }
            }
        }

        return options;
    }

    showButtonLoading(button) {
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        button.dataset.originalText = originalText;
    }

    hideButtonLoading(button) {
        if (button.dataset.originalText) {
            button.innerHTML = button.dataset.originalText;
            delete button.dataset.originalText;
        }
        button.disabled = false;
    }

    showAddToCartAnimation(button) {
        // Criar elemento de confirmação
        const confirmation = document.createElement('div');
        confirmation.className = 'add-to-cart-confirmation';
        confirmation.innerHTML = '<i class="fas fa-check"></i> Adicionado!';
        
        // Posicionar
        const rect = button.getBoundingClientRect();
        confirmation.style.position = 'fixed';
        confirmation.style.top = `${rect.top}px`;
        confirmation.style.left = `${rect.left}px`;
        confirmation.style.zIndex = '9999';
        
        document.body.appendChild(confirmation);
        
        // Animação
        confirmation.animate([
            { transform: 'scale(0.5)', opacity: 0 },
            { transform: 'scale(1.2)', opacity: 1, offset: 0.3 },
            { transform: 'scale(1)', opacity: 1, offset: 0.6 },
            { transform: 'translateY(-20px)', opacity: 0 }
        ], {
            duration: 1000,
            easing: 'ease-out'
        });
        
        // Remover após animação
        setTimeout(() => confirmation.remove(), 1000);
    }

    showQuickAddNotification() {
        Xhalunga.showToast('Produto adicionado ao carrinho', 'success');
    }

    showWishlistNotification(button) {
        // Alternar ícone
        const icon = button.querySelector('i');
        if (icon.classList.contains('far')) {
            icon.classList.remove('far');
            icon.classList.add('fas');
            Xhalunga.showToast('Adicionado aos favoritos', 'success');
        } else {
            icon.classList.remove('fas');
            icon.classList.add('far');
            Xhalunga.showToast('Removido dos favoritos', 'info');
        }
    }

    showCompareNotification(button) {
        // Alternar ícone
        const icon = button.querySelector('i');
        if (icon.classList.contains('far')) {
            icon.classList.remove('far');
            icon.classList.add('fas');
            Xhalunga.showToast('Adicionado para comparação', 'success');
        } else {
            icon.classList.remove('fas');
            icon.classList.add('far');
            Xhalunga.showToast('Removido da comparação', 'info');
        }
    }

    updateCartCount() {
        const count = this.getTotalItems();
        const cartBtn = document.getElementById('cartBtn');
        
        if (cartBtn) {
            if (count > 0) {
                cartBtn.setAttribute('data-count', count);
            } else {
                cartBtn.removeAttribute('data-count');
            }
        }

        // Atualizar todos os contadores
        document.querySelectorAll('.cart-count').forEach(el => {
            el.textContent = count;
        });
    }

    updateWishlistUI() {
        // Atualizar contador da lista de desejos
        const wishlistCount = document.querySelector('.wishlist-count');
        if (wishlistCount) {
            // Buscar contagem atualizada
            fetch('/api/wishlist/count')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        wishlistCount.textContent = data.count;
                        if (data.count > 0) {
                            wishlistCount.style.display = 'inline-block';
                        } else {
                            wishlistCount.style.display = 'none';
                        }
                    }
                });
        }
    }

    updateCompareUI() {
        // Atualizar contador de comparação
        const compareCount = document.querySelector('.compare-count');
        if (compareCount) {
            // Buscar contagem atualizada
            fetch('/api/compare/count')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        compareCount.textContent = data.count;
                        if (data.count > 0) {
                            compareCount.style.display = 'inline-block';
                        } else {
                            compareCount.style.display = 'none';
                        }
                    }
                });
        }
    }

    getTotalItems() {
        return Xhalunga.state.cart.reduce((total, item) => total + item.quantity, 0);
    }

    getSubtotal() {
        return Xhalunga.state.cart.reduce((total, item) => {
            return total + (item.price * item.quantity);
        }, 0);
    }

    clearCart() {
        Xhalunga.state.cart = [];
        Xhalunga.saveState();
        this.updateCartUI();
        Xhalunga.showToast('Carrinho esvaziado', 'info');
    }

    updateCartUI() {
        this.updateCartCount();
        
        // Atualizar sidebar se estiver aberto
        const sidebar = document.getElementById('quickCartSidebar');
        if (sidebar && sidebar.classList.contains('active')) {
            Xhalunga.updateCartSidebar();
        }
        
        // Atualizar dropdown
        const dropdown = document.getElementById('cartDropdown');
        if (dropdown && dropdown.classList.contains('show')) {
            Xhalunga.updateCartDropdown();
        }
    }

    // Métodos auxiliares para páginas específicas
    initProductPage() {
        // Configurar seletores de quantidade
        this.setupQuantitySelectors();
        
        // Configurar seletores de opções
        this.setupOptionSelectors();
        
        // Configurar botão de compra rápida
        this.setupBuyNowButton();
    }

    setupQuantitySelectors() {
        document.querySelectorAll('.quantity-selector').forEach(selector => {
            const minus = selector.querySelector('.quantity-minus');
            const plus = selector.querySelector('.quantity-plus');
            const input = selector.querySelector('.quantity-input');
            
            if (!minus || !plus || !input) return;
            
            minus.addEventListener('click', () => {
                let value = parseInt(input.value) || 1;
                if (value > 1) {
                    value--;
                    input.value = value;
                    input.dispatchEvent(new Event('change'));
                }
            });
            
            plus.addEventListener('click', () => {
                let value = parseInt(input.value) || 1;
                const max = parseInt(input.dataset.max) || 99;
                if (value < max) {
                    value++;
                    input.value = value;
                    input.dispatchEvent(new Event('change'));
                }
            });
            
            input.addEventListener('change', () => {
                let value = parseInt(input.value) || 1;
                const min = parseInt(input.dataset.min) || 1;
                const max = parseInt(input.dataset.max) || 99;
                
                if (value < min) value = min;
                if (value > max) value = max;
                
                input.value = value;
            });
        });
    }

    setupOptionSelectors() {
        document.querySelectorAll('.product-option').forEach(option => {
            option.addEventListener('change', () => {
                this.updateProductPrice();
                this.updateProductAvailability();
            });
        });
    }

    setupBuyNowButton() {
        const buyNowBtn = document.querySelector('.btn-buy-now');
        if (buyNowBtn) {
            buyNowBtn.addEventListener('click', async (e) => {
                e.preventDefault();
                
                const productId = buyNowBtn.dataset.productId;
                const quantity = parseInt(document.querySelector('.quantity-input')?.value) || 1;
                const options = this.getProductOptions(buyNowBtn);
                
                // Adicionar ao carrinho
                const success = await Xhalunga.addToCart(productId, quantity, options);
                
                if (success) {
                    // Redirecionar para checkout
                    window.location.href = '/checkout.php';
                }
            });
        }
    }

    updateProductPrice() {
        // Implementar lógica de atualização de preço baseado nas opções
        const basePrice = parseFloat(document.querySelector('[data-base-price]')?.dataset.basePrice) || 0;
        let totalPrice = basePrice;
        
        // Calcular preços adicionais das opções
        document.querySelectorAll('.product-option:checked').forEach(option => {
            const priceModifier = parseFloat(option.dataset.priceModifier) || 0;
            totalPrice += priceModifier;
        });
        
        // Atualizar exibição do preço
        const priceElement = document.querySelector('.current-price');
        if (priceElement) {
            priceElement.textContent = Xhalunga.formatCurrency(totalPrice);
        }
    }

    updateProductAvailability() {
        // Implementar lógica de verificação de disponibilidade
        const selectedOptions = Array.from(document.querySelectorAll('.product-option:checked'))
            .map(option => option.value);
        
        // Verificar combinação de opções
        // TODO: Implementar chamada à API para verificar disponibilidade
    }
}

// Inicializar gerenciador do carrinho
const cartManager = new CartManager();

// Expor para uso global
window.CartManager = cartManager;