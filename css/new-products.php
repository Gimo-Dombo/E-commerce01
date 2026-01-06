/* ===========================================
   CSS PARA PÁGINA DE NOVIDADES
   =========================================== */

/* Variáveis específicas */
.new-products-page {
    padding: var(--space-xl) 0;
    background: var(--bg-light);
}

/* Header da Página */
.page-header h1 i {
    color: var(--warning);
}

/* Banner de Lançamentos */
.launch-banner {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: var(--radius-xl);
    padding: var(--space-xl);
    margin-bottom: var(--space-xl);
    color: var(--white);
    text-align: center;
    position: relative;
    overflow: hidden;
}

.launch-banner::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E");
    opacity: 0.3;
}

.banner-content {
    position: relative;
    z-index: 1;
}

.banner-content h2 {
    color: var(--white);
    margin-bottom: var(--space-sm);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-size: 2.2rem;
}

.banner-content p {
    color: rgba(255, 255, 255, 0.9);
    font-size: 1.2rem;
    margin-bottom: var(--space-lg);
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
}

.banner-tags {
    display: flex;
    justify-content: center;
    gap: var(--space-sm);
    flex-wrap: wrap;
}

.tag {
    background: rgba(255, 255, 255, 0.2);
    color: var(--white);
    padding: 8px 20px;
    border-radius: var(--radius-full);
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 8px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    transition: var(--transition-fast);
}

.tag:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-2px);
}

/* Visualização */
.featured-new .section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-lg);
}

.view-tabs {
    display: flex;
    gap: 5px;
    background: var(--light);
    padding: 5px;
    border-radius: var(--radius-md);
}

.view-btn {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    border: none;
    border-radius: var(--radius-sm);
    color: var(--gray);
    cursor: pointer;
    transition: var(--transition-fast);
}

.view-btn:hover,
.view-btn.active {
    background: var(--white);
    color: var(--primary);
    box-shadow: var(--shadow-sm);
}

/* Container de Produtos */
.products-container {
    margin-bottom: var(--space-xl);
}

.products-container.grid-view .products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: var(--space-lg);
}

.products-container.list-view .products-grid {
    display: flex;
    flex-direction: column;
    gap: var(--space-lg);
}

/* Cartões de Produto */
.product-card.new {
    background: var(--white);
    border-radius: var(--radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    transition: var(--transition-normal);
    border: 2px solid transparent;
    position: relative;
}

.product-card.new.featured {
    border-color: var(--warning);
    box-shadow: 0 0 0 1px var(--warning), var(--shadow-md);
}

.product-card.new:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary);
}

.new-badge {
    position: absolute;
    top: 15px;
    left: 15px;
    background: linear-gradient(135deg, var(--warning) 0%, #ff9800 100%);
    color: var(--white);
    padding: 6px 15px;
    border-radius: var(--radius-full);
    font-size: 0.8rem;
    font-weight: 700;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 5px;
    box-shadow: var(--shadow-sm);
}

.days-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: var(--primary);
    color: var(--white);
    padding: 5px 12px;
    border-radius: var(--radius-full);
    font-size: 0.8rem;
    font-weight: 600;
    z-index: 2;
}

/* Layout Grid */
.products-container.grid-view .product-card.new {
    display: flex;
    flex-direction: column;
}

.products-container.grid-view .product-image {
    height: 200px;
}

.products-container.grid-view .product-info {
    padding: var(--space-md);
    flex: 1;
    display: flex;
    flex-direction: column;
}

.products-container.grid-view .product-description {
    display: none;
}

/* Layout Lista */
.products-container.list-view .product-card.new {
    display: flex;
    gap: var(--space-lg);
}

.products-container.list-view .product-image {
    width: 200px;
    height: 200px;
    flex-shrink: 0;
}

.products-container.list-view .product-info {
    flex: 1;
    padding: var(--space-md);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.products-container.list-view .product-actions {
    align-self: flex-start;
}

/* Imagem do Produto */
.product-image {
    overflow: hidden;
    position: relative;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: var(--transition-normal);
}

.product-card.new:hover .product-image img {
    transform: scale(1.1);
}

/* Informações do Produto */
.product-store {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: var(--space-xs);
}

.store-logo {
    width: 30px;
    height: 30px;
    border-radius: var(--radius-full);
    overflow: hidden;
}

.store-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.store-info {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 5px;
}

.store-name {
    font-size: 0.9rem;
    color: var(--gray-dark);
    font-weight: 500;
}

.verified-badge {
    color: var(--primary);
    font-size: 0.8rem;
}

.product-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: var(--space-xs);
    line-height: 1.4;
}

.product-title a {
    color: var(--dark);
    text-decoration: none;
}

.product-title a:hover {
    color: var(--primary);
}

.product-category {
    font-size: 0.85rem;
    color: var(--gray);
    margin-bottom: var(--space-xs);
}

.product-description {
    color: var(--gray-dark);
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: var(--space-sm);
    flex: 1;
}

.product-rating {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: var(--space-sm);
}

.product-rating .stars {
    color: var(--warning);
}

.rating-count {
    font-size: 0.85rem;
    color: var(--gray);
}

.product-price {
    margin-bottom: var(--space-sm);
}

.current-price {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary);
    display: block;
}

.original-price {
    font-size: 1rem;
    color: var(--gray);
    text-decoration: line-through;
    display: block;
    margin-top: 2px;
}

.product-actions {
    display: flex;
    gap: 8px;
}

.btn-add-to-cart,
.btn-wishlist {
    padding: 10px 20px;
    border-radius: var(--radius-md);
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition-fast);
    display: flex;
    align-items: center;
    gap: 8px;
    border: none;
    font-size: 0.9rem;
}

.btn-add-to-cart {
    background: var(--primary);
    color: var(--white);
}

.btn-add-to-cart:hover {
    background: var(--primary-dark);
}

.btn-wishlist {
    background: var(--light);
    color: var(--gray-dark);
}

.btn-wishlist:hover,
.btn-wishlist.active {
    background: var(--danger);
    color: var(--white);
}

/* Categorias em Tendência */
.trending-categories {
    margin-bottom: var(--space-xl);
}

.categories-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: var(--space-lg);
}

.trending-category {
    background: var(--white);
    border-radius: var(--radius-lg);
    padding: var(--space-lg);
    display: flex;
    flex-direction: column;
    gap: var(--space-md);
    box-shadow: var(--shadow-sm);
    transition: var(--transition-normal);
    border: 2px solid transparent;
}

.trending-category:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-md);
    border-color: var(--primary);
}

.category-header {
    display: flex;
    align-items: center;
    gap: var(--space-md);
}

.category-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--white);
    font-size: 1.5rem;
}

.category-info h3 {
    font-size: 1.2rem;
    margin-bottom: var(--space-xs);
    color: var(--dark);
}

.trend-stats {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.new-count,
.avg-price {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    color: var(--gray);
}

.new-count i {
    color: var(--success);
}

.avg-price i {
    color: var(--primary);
}

.category-actions {
    margin-top: auto;
}

.btn-view-category {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: var(--primary);
    color: var(--white);
    padding: 10px 20px;
    border-radius: var(--radius-md);
    text-decoration: none;
    font-weight: 500;
    transition: var(--transition-fast);
}

.btn-view-category:hover {
    background: var(--primary-dark);
    transform: translateX(5px);
}

/* Newsletter para Novidades */
.new-products-newsletter {
    background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    border-radius: var(--radius-xl);
    padding: var(--space-xl);
    margin-bottom: var(--space-xl);
    display: flex;
    align-items: center;
    gap: var(--space-xl);
    color: var(--white);
}

.newsletter-icon {
    width: 80px;
    height: 80px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    flex-shrink: 0;
}

.newsletter-text {
    flex: 1;
}

.newsletter-text h2 {
    color: var(--white);
    margin-bottom: var(--space-sm);
    font-size: 1.8rem;
}

.newsletter-text p {
    color: rgba(255, 255, 255, 0.9);
    font-size: 1.1rem;
}

.newsletter-actions {
    flex-shrink: 0;
}

.btn-notify {
    background: var(--white);
    color: #6a11cb;
    border: none;
    padding: 15px 30px;
    border-radius: var(--radius-md);
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition-normal);
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: var(--shadow-lg);
}

.btn-notify:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-xl);
    background: var(--light);
}

/* Responsividade */
@media (max-width: 1200px) {
    .products-container.grid-view .products-grid {
        grid-template-columns: repeat(3, 1fr);
    }
    
    .categories-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 992px) {
    .products-container.grid-view .products-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .products-container.list-view .product-card.new {
        flex-direction: column;
    }
    
    .products-container.list-view .product-image {
        width: 100%;
        height: 200px;
    }
    
    .new-products-newsletter {
        flex-direction: column;
        text-align: center;
        gap: var(--space-lg);
    }
    
    .newsletter-icon {
        order: -1;
    }
}

@media (max-width: 768px) {
    .banner-content h2 {
        font-size: 1.8rem;
    }
    
    .banner-tags {
        justify-content: flex-start;
        overflow-x: auto;
        padding-bottom: 10px;
    }
    
    .tag {
        flex-shrink: 0;
    }
    
    .featured-new .section-header {
        flex-direction: column;
        align-items: flex-start;
        gap: var(--space-sm);
    }
    
    .view-tabs {
        align-self: flex-end;
    }
    
    .products-container.grid-view .products-grid {
        grid-template-columns: 1fr;
    }
    
    .categories-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 576px) {
    .product-actions {
        flex-direction: column;
    }
    
    .btn-add-to-cart,
    .btn-wishlist {
        width: 100%;
        justify-content: center;
    }
    
    .btn-notify {
        width: 100%;
        justify-content: center;
    }
}