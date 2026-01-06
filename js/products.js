// products.js - Gerenciamento de produtos

class ProductManager {
    constructor() {
        this.currency = 'MZN';
        this.currencySymbol = 'MT';
        this.currencyRate = 1;
    }

    // Carregar produtos em destaque
    async loadFeaturedProducts(category = 'all') {
        try {
            const response = await fetch(`includes/get_products.php?category=${category}&featured=1`);
            const data = await response.json();
            
            if (data.success) {
                this.displayProducts(data.products, 'featuredProducts');
            }
        } catch (error) {
            console.error('Erro ao carregar produtos:', error);
        }
    }

    // Carregar ofertas relâmpago
    async loadFlashDeals() {
        try {
            const response = await fetch('includes/get_flash_deals.php');
            const data = await response.json();
            
            if (data.success) {
                this.displayProducts(data.products, 'flashDealsContainer');
            }
        } catch (error) {
            console.error('Erro ao carregar ofertas:', error);
        }
    }

    // Exibir produtos
    displayProducts(products, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;

        if (products.length === 0) {
            container.innerHTML = '<div class="empty-state">Nenhum produto encontrado</div>';
            return;
        }

        let html = '';
        products.forEach(product => {
            const price = this.convertCurrency(product.preco);
            const oldPrice = product.preco_original ? this.convertCurrency(product.preco_original) : null;
            
            html += `
                <div class="product-card">
                    <div class="product-badges">
                        ${product.promocao_relampago ? '<span class="badge flash">Oferta Relâmpago</span>' : ''}
                        ${product.em_destaque ? '<span class="badge featured">Destaque</span>' : ''}
                    </div>
                    <div class="product-image">
                        <img src="${product.imagem_principal || 'images/default-product.jpg'}" 
                             alt="${product.nome}">
                        <div class="product-actions">
                            <button class="action-btn wishlist" data-product-id="${product.id}">
                                <i class="fas fa-heart"></i>
                            </button>
                            <button class="action-btn quick-view" data-product-id="${product.id}">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">
                            <a href="produto.php?id=${product.id}">${product.nome}</a>
                        </h3>
                        <div class="product-rating">
                            ${this.generateStars(product.avaliacao)}
                            <span class="rating-count">(${product.total_avaliacoes})</span>
                        </div>
                        <div class="product-price">
                            <span class="current-price">${this.currencySymbol} ${price.toFixed(2)}</span>
                            ${oldPrice ? `<span class="old-price">${this.currencySymbol} ${oldPrice.toFixed(2)}</span>` : ''}
                        </div>
                        <div class="product-stock">
                            ${product.quantidade > 0 ? 
                                `<span class="in-stock">${product.quantidade} em estoque</span>` : 
                                '<span class="out-of-stock">Esgotado</span>'}
                        </div>
                        <button class="btn-add-to-cart" data-product-id="${product.id}" 
                                ${product.quantidade === 0 ? 'disabled' : ''}>
                            <i class="fas fa-shopping-cart"></i>
                            Adicionar ao Carrinho
                        </button>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
        this.attachProductEvents();
    }

    // Gerar estrelas para avaliação
    generateStars(rating) {
        let stars = '';
        const fullStars = Math.floor(rating);
        const hasHalfStar = rating % 1 >= 0.5;
        
        for (let i = 1; i <= 5; i++) {
            if (i <= fullStars) {
                stars += '<i class="fas fa-star"></i>';
            } else if (i === fullStars + 1 && hasHalfStar) {
                stars += '<i class="fas fa-star-half-alt"></i>';
            } else {
                stars += '<i class="far fa-star"></i>';
            }
        }
        
        return stars;
    }

    // Converter moeda
    convertCurrency(amount) {
        return amount * this.currencyRate;
    }

    // Atualizar moeda
    updateCurrency(currency, symbol, rate) {
        this.currency = currency;
        this.currencySymbol = symbol;
        this.currencyRate = rate;
        
        // Recarregar produtos para atualizar preços
        this.loadFeaturedProducts();
        this.loadFlashDeals();
    }

    // Anexar eventos aos produtos
    attachProductEvents() {
        // Botão de favoritos
        document.querySelectorAll('.wishlist').forEach(button => {
            button.addEventListener('click', (e) => {
                const productId = e.currentTarget.dataset.productId;
                this.toggleWishlist(productId);
            });
        });

        // Visualização rápida
        document.querySelectorAll('.quick-view').forEach(button => {
            button.addEventListener('click', (e) => {
                const productId = e.currentTarget.dataset.productId;
                this.showQuickView(productId);
            });
        });

        // Adicionar ao carrinho
        document.querySelectorAll('.btn-add-to-cart').forEach(button => {
            button.addEventListener('click', (e) => {
                const productId = e.currentTarget.dataset.productId;
                this.addToCart(productId);
            });
        });
    }

    // Alternar favoritos
    async toggleWishlist(productId) {
        try {
            const response = await fetch('includes/toggle_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ product_id: productId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification(data.message, 'success');
                // Atualizar ícone do botão
                const button = document.querySelector(`.wishlist[data-product-id="${productId}"]`);
                if (button) {
                    const icon = button.querySelector('i');
                    if (data.is_favorited) {
                        icon.classList.remove('far');
                        icon.classList.add('fas');
                        button.classList.add('active');
                    } else {
                        icon.classList.remove('fas');
                        icon.classList.add('far');
                        button.classList.remove('active');
                    }
                }
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Erro ao alternar favoritos:', error);
            this.showNotification('Erro ao processar solicitação', 'error');
        }
    }

    // Mostrar visualização rápida
    async showQuickView(productId) {
        try {
            const response = await fetch(`includes/get_product_details.php?id=${productId}`);
            const data = await response.json();
            
            if (data.success) {
                this.displayQuickViewModal(data.product);
            }
        } catch (error) {
            console.error('Erro ao carregar detalhes do produto:', error);
        }
    }

    // Adicionar ao carrinho
    async addToCart(productId, quantity = 1) {
        try {
            const response = await fetch('includes/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    product_id: productId, 
                    quantity: quantity 
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification('Produto adicionado ao carrinho!', 'success');
                // Atualizar contador do carrinho
                this.updateCartCount(data.cart_count);
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Erro ao adicionar ao carrinho:', error);
            this.showNotification('Erro ao adicionar produto', 'error');
        }
    }

    // Atualizar contador do carrinho
    async updateCartCount() {
        try {
            const response = await fetch('includes/get_cart_count.php');
            const data = await response.json();
            
            if (data.success) {
                const cartCountElement = document.getElementById('cartCount');
                if (cartCountElement) {
                    cartCountElement.textContent = data.count;
                }
            }
        } catch (error) {
            console.error('Erro ao atualizar contador do carrinho:', error);
        }
    }

    // Mostrar notificação
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
            <button class="close-notification">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Remover após 3 segundos
        setTimeout(() => {
            notification.remove();
        }, 3000);
        
        // Fechar manualmente
        notification.querySelector('.close-notification').addEventListener('click', () => {
            notification.remove();
        });
    }

    // Exibir modal de visualização rápida
    displayQuickViewModal(product) {
        const price = this.convertCurrency(product.preco);
        const oldPrice = product.preco_original ? this.convertCurrency(product.preco_original) : null;
        
        const modalHTML = `
            <div class="quick-view-modal">
                <div class="modal-content">
                    <button class="close-modal">&times;</button>
                    <div class="product-quick-view">
                        <div class="product-images">
                            <img src="${product.imagem_principal}" alt="${product.nome}">
                        </div>
                        <div class="product-details">
                            <h2>${product.nome}</h2>
                            <div class="product-meta">
                                <div class="product-rating">
                                    ${this.generateStars(product.avaliacao)}
                                    <span>(${product.total_avaliacoes} avaliações)</span>
                                </div>
                                <div class="product-sku">SKU: ${product.codigo}</div>
                            </div>
                            <div class="product-price">
                                <span class="current-price">${this.currencySymbol} ${price.toFixed(2)}</span>
                                ${oldPrice ? `<span class="old-price">${this.currencySymbol} ${oldPrice.toFixed(2)}</span>` : ''}
                            </div>
                            <div class="product-description">
                                <h3>Descrição</h3>
                                <p>${product.descricao}</p>
                            </div>
                            <div class="product-actions">
                                <div class="quantity-selector">
                                    <button class="qty-minus">-</button>
                                    <input type="number" value="1" min="1" max="${product.quantidade}" class="qty-input">
                                    <button class="qty-plus">+</button>
                                </div>
                                <button class="btn-add-to-cart" data-product-id="${product.id}">
                                    <i class="fas fa-shopping-cart"></i>
                                    Adicionar ao Carrinho
                                </button>
                                <button class="btn-wishlist" data-product-id="${product.id}">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Remover modal anterior se existir
        const existingModal = document.querySelector('.quick-view-modal');
        if (existingModal) existingModal.remove();
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        const modal = document.querySelector('.quick-view-modal');
        const closeButton = modal.querySelector('.close-modal');
        
        // Fechar modal
        closeButton.addEventListener('click', () => modal.remove());
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.remove();
        });
        
        // Adicionar funcionalidade aos botões do modal
        this.attachModalEvents(product.id);
    }

    // Anexar eventos ao modal
    attachModalEvents(productId) {
        // Seletor de quantidade
        const qtyInput = document.querySelector('.qty-input');
        const qtyMinus = document.querySelector('.qty-minus');
        const qtyPlus = document.querySelector('.qty-plus');
        
        qtyMinus?.addEventListener('click', () => {
            let value = parseInt(qtyInput.value);
            if (value > 1) qtyInput.value = value - 1;
        });
        
        qtyPlus?.addEventListener('click', () => {
            let value = parseInt(qtyInput.value);
            const max = parseInt(qtyInput.max);
            if (value < max) qtyInput.value = value + 1;
        });
        
        // Adicionar ao carrinho do modal
        const addToCartBtn = document.querySelector('.modal .btn-add-to-cart');
        addToCartBtn?.addEventListener('click', () => {
            const quantity = parseInt(qtyInput.value);
            this.addToCart(productId, quantity);
        });
        
        // Botão de favoritos do modal
        const wishlistBtn = document.querySelector('.modal .btn-wishlist');
        wishlistBtn?.addEventListener('click', () => {
            this.toggleWishlist(productId);
        });
    }
}

// Inicializar gerenciador de produtos
const productManager = new ProductManager();

// Exportar para uso global
window.ProductManager = productManager;