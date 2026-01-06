/* best-sellers.css */
.best-sellers-page {
    padding: 20px 0;
}

.page-header {
    text-align: center;
    margin-bottom: 30px;
    padding: 20px;
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    border-radius: 12px;
    color: white;
}

.page-header h1 {
    font-size: 2.5rem;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.page-header p {
    font-size: 1.1rem;
    opacity: 0.9;
}

.header-stats {
    display: flex;
    justify-content: center;
    gap: 30px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.stat {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1rem;
}

.stat i {
    font-size: 1.5rem;
    color: #ffd700;
}

.period-filters {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.1);
}

.period-tabs {
    display: flex;
    gap: 10px;
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 20px;
}

.period-tab {
    padding: 10px 20px;
    background: #f8f9fa;
    border-radius: 8px;
    text-decoration: none;
    color: #666;
    white-space: nowrap;
    transition: all 0.3s;
    border: 2px solid transparent;
}

.period-tab:hover,
.period-tab.active {
    background: #667eea;
    color: white;
    border-color: #667eea;
}

.filters-section {
    margin-top: 20px;
}

.filters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    align-items: end;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.filter-group select,
.filter-group input {
    padding: 10px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.filter-group select:focus,
.filter-group input:focus {
    outline: none;
    border-color: #f5576c;
}

.search-box {
    position: relative;
}

.search-box i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #666;
}

.search-box input {
    padding-left: 45px;
    width: 100%;
}

.filter-actions {
    display: flex;
    gap: 10px;
}

.btn-filter,
.btn-clear {
    padding: 10px 20px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
}

.btn-filter {
    background: #f5576c;
    color: white;
}

.btn-clear {
    background: #f8f9fa;
    color: #666;
    text-decoration: none;
}

.btn-filter:hover {
    background: #e44d62;
    transform: translateY(-2px);
}

.btn-clear:hover {
    background: #e9ecef;
}

.top-products-section {
    background: white;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 40px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.1);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.section-header h2 {
    font-size: 1.8rem;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #333;
}

.ranking-toggle {
    display: flex;
    gap: 5px;
    background: #f8f9fa;
    padding: 5px;
    border-radius: 8px;
}

.toggle-btn {
    padding: 8px 15px;
    border: none;
    background: none;
    border-radius: 6px;
    cursor: pointer;
    color: #666;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.toggle-btn.active {
    background: white;
    color: #f5576c;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.top-products-list {
    min-height: 300px;
}

.top-product-item {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px;
    margin-bottom: 15px;
    background: #f8f9fa;
    border-radius: 10px;
    transition: all 0.3s;
    position: relative;
}

.top-product-item:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.top-product-item[data-rank="1"] {
    background: linear-gradient(135deg, rgba(255, 215, 0, 0.1) 0%, rgba(255, 215, 0, 0.2) 100%);
    border: 2px solid #ffd700;
}

.top-product-item[data-rank="2"] {
    background: linear-gradient(135deg, rgba(192, 192, 192, 0.1) 0%, rgba(192, 192, 192, 0.2) 100%);
    border: 2px solid #c0c0c0;
}

.top-product-item[data-rank="3"] {
    background: linear-gradient(135deg, rgba(205, 127, 50, 0.1) 0%, rgba(205, 127, 50, 0.2) 100%);
    border: 2px solid #cd7f32;
}

.product-rank {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 60px;
}

.rank-number {
    font-size: 2rem;
    font-weight: bold;
    color: #333;
}

.top-product-item[data-rank="1"] .rank-number {
    color: #ffd700;
}

.top-product-item[data-rank="2"] .rank-number {
    color: #c0c0c0;
}

.top-product-item[data-rank="3"] .rank-number {
    color: #cd7f32;
}

.rank-change i.gold {
    color: #ffd700;
}

.rank-change i.silver {
    color: #c0c0c0;
}

.rank-change i.bronze {
    color: #cd7f32;
}

.product-image {
    width: 100px;
    height: 100px;
    border-radius: 10px;
    overflow: hidden;
    flex-shrink: 0;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-info {
    flex: 1;
}

.product-header {
    margin-bottom: 10px;
}

.product-title {
    margin: 0 0 5px 0;
    font-size: 1.2rem;
}

.product-title a {
    color: #333;
    text-decoration: none;
    transition: color 0.3s;
}

.product-title a:hover {
    color: #f5576c;
}

.product-store {
    font-size: 0.9rem;
    color: #666;
    display: flex;
    align-items: center;
    gap: 5px;
}

.sales-stats {
    display: flex;
    gap: 20px;
    margin-bottom: 15px;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.9rem;
    color: #666;
}

.stat-item i {
    color: #f5576c;
}

.product-price {
    font-size: 1.2rem;
    font-weight: bold;
    color: #333;
}

.original-price {
    font-size: 0.9rem;
    color: #999;
    text-decoration: line-through;
    margin-left: 10px;
}

.product-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-width: 120px;
}

.btn-add-to-cart,
.btn-wishlist {
    padding: 10px 15px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 0.9rem;
}

.btn-add-to-cart {
    background: #f5576c;
    color: white;
    font-weight: 600;
}

.btn-wishlist {
    background: #f8f9fa;
    color: #666;
}

.btn-add-to-cart:hover {
    background: #e44d62;
}

.btn-wishlist:hover,
.btn-wishlist.active {
    background: #ffe0e0;
    color: #f5576c;
}

.all-products-section {
    background: white;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 40px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.1);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.total-count {
    font-size: 1.1rem;
    color: #666;
    background: #f8f9fa;
    padding: 5px 15px;
    border-radius: 20px;
}

.products-table {
    overflow-x: auto;
}

.products-table table {
    width: 100%;
    border-collapse: collapse;
}

.products-table th {
    background: #f8f9fa;
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: #333;
    border-bottom: 2px solid #e0e0e0;
}

.products-table td {
    padding: 15px;
    border-bottom: 1px solid #eee;
}

.products-table tr:hover {
    background: #f8f9fa;
}

.rank-cell {
    text-align: center;
    font-weight: bold;
    color: #666;
}

.rank-number {
    display: inline-block;
    width: 30px;
    height: 30px;
    line-height: 30px;
    background: #f0f0f0;
    border-radius: 50%;
    text-align: center;
}

.product-cell .product-info-compact {
    display: flex;
    align-items: center;
    gap: 15px;
}

.product-info-compact .product-image {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    overflow: hidden;
    flex-shrink: 0;
}

.product-info-compact .product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-details h4 {
    margin: 0 0 5px 0;
}

.product-details h4 a {
    color: #333;
    text-decoration: none;
    transition: color 0.3s;
}

.product-details h4 a:hover {
    color: #f5576c;
}

.product-meta {
    font-size: 0.85rem;
    color: #666;
}

.sales-badge {
    background: #fff3cd;
    color: #856404;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    display: inline-flex;
    align-items: center;
    gap: 3px;
}

.store-cell .store-info-compact {
    display: flex;
    align-items: center;
    gap: 10px;
}

.store-info-compact .store-logo {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    overflow: hidden;
    flex-shrink: 0;
}

.store-info-compact .store-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.sales-cell .sales-count,
.revenue-cell .revenue-amount {
    display: flex;
    align-items: center;
    gap: 5px;
}

.sales-cell i,
.revenue-cell i {
    color: #f5576c;
}

.rating-cell .rating-stars {
    color: #ffd700;
    font-size: 0.9rem;
    margin-bottom: 3px;
}

.rating-value {
    font-size: 0.9rem;
    color: #666;
}

.rating-value small {
    font-size: 0.8rem;
    color: #999;
}

.no-rating {
    color: #999;
    font-style: italic;
}

.price-cell .price-amount {
    font-weight: bold;
    color: #333;
}

.price-cell .original-price {
    font-size: 0.85rem;
    color: #999;
    text-decoration: line-through;
}

.actions-cell .table-actions {
    display: flex;
    gap: 5px;
}

.btn-table-action {
    width: 35px;
    height: 35px;
    border: none;
    border-radius: 6px;
    background: #f8f9fa;
    color: #666;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-table-action:hover {
    background: #f5576c;
    color: white;
}

.insights-section {
    background: white;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 40px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.1);
}

.insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.insight-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 20px;
    color: white;
    display: flex;
    align-items: flex-start;
    gap: 15px;
}

.insight-icon {
    font-size: 2rem;
    color: rgba(255, 255, 255, 0.8);
}

.insight-content h3 {
    margin: 0 0 10px 0;
    font-size: 1.2rem;
}

.insight-value {
    font-size: 1.8rem;
    font-weight: bold;
    margin: 0 0 5px 0;
}

.insight-desc {
    margin: 0;
    opacity: 0.9;
    font-size: 0.9rem;
}

/* Responsividade */
@media (max-width: 992px) {
    .top-product-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .product-info {
        width: 100%;
    }
    
    .product-actions {
        width: 100%;
        flex-direction: row;
    }
    
    .btn-add-to-cart,
    .btn-wishlist {
        flex: 1;
    }
}

@media (max-width: 768px) {
    .filters-grid {
        grid-template-columns: 1fr;
    }
    
    .period-tabs {
        flex-wrap: wrap;
    }
    
    .ranking-toggle {
        flex-direction: column;
    }
    
    .sales-stats {
        flex-direction: column;
        gap: 10px;
    }
    
    .insights-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .product-image {
        width: 80px;
        height: 80px;
    }
    
    .table-actions {
        flex-direction: column;
    }
    
    .btn-table-action {
        width: 30px;
        height: 30px;
    }
}