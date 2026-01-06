// ============================================================================
// XHALUNGA INC. - MAIN JAVASCRIPT
// ============================================================================

// Namespace principal
const Xhalunga = {
    // Configurações
    config: {
        apiUrl: '/api/v1',
        currency: 'MZN',
        theme: 'light',
        cart: {
            maxItems: 100,
            storageKey: 'xhalunga_cart'
        },
        user: {
            storageKey: 'xhalunga_user'
        }
    },

    // Estado da aplicação
    state: {
        user: null,
        cart: [],
        notifications: [],
        currency: 'MZN',
        currencyRates: {
            MZN: 1,
            USD: 64.5,
            ZAR: 3.4,
            EUR: 70.2
        },
        exchangeRate: 64.5
    },

    // Inicialização
    init() {
        console.log('🚀 Xhalunga Inc. - Sistema Inicializado');
        
        // Carregar estado salvo
        this.loadState();
        
        // Configurar listeners
        this.setupEventListeners();
        
        // Inicializar componentes
        this.initComponents();
        
        // Verificar autenticação
        this.checkAuth();
        
        // Atualizar interface
        this.updateUI();
    },

    // Carregar estado do localStorage
    loadState() {
        try {
            // Carregar tema
            const savedTheme = localStorage.getItem('xhalunga_theme');
            if (savedTheme) {
                this.config.theme = savedTheme;
                document.body.setAttribute('data-theme', savedTheme);
            }

            // Carregar usuário
            const userData = localStorage.getItem(this.config.user.storageKey);
            if (userData) {
                this.state.user = JSON.parse(userData);
            }

            // Carregar carrinho
            const cartData = localStorage.getItem(this.config.cart.storageKey);
            if (cartData) {
                this.state.cart = JSON.parse(cartData);
            }

            // Carregar moeda
            const savedCurrency = localStorage.getItem('xhalunga_currency');
            if (savedCurrency) {
                this.state.currency = savedCurrency;
            }

            console.log('✅ Estado carregado com sucesso');
        } catch (error) {
            console.error('❌ Erro ao carregar estado:', error);
            this.resetState();
        }
    },

    // Salvar estado no localStorage
    saveState() {
        try {
            localStorage.setItem('xhalunga_theme', this.config.theme);
            localStorage.setItem('xhalunga_currency', this.state.currency);
            
            if (this.state.user) {
                localStorage.setItem(this.config.user.storageKey, JSON.stringify(this.state.user));
            }
            
            localStorage.setItem(this.config.cart.storageKey, JSON.stringify(this.state.cart));
            
            console.log('💾 Estado salvo com sucesso');
        } catch (error) {
            console.error('❌ Erro ao salvar estado:', error);
        }
    },

    // Resetar estado
    resetState() {
        this.state = {
            user: null,
            cart: [],
            notifications: [],
            currency: 'MZN',
            currencyRates: {
                MZN: 1,
                USD: 64.5,
                ZAR: 3.4,
                EUR: 70.2
            },
            exchangeRate: 64.5
        };
        
        localStorage.clear();
        location.reload();
    },

    // Configurar event listeners
    setupEventListeners() {
        // Theme toggle
        document.getElementById('themeToggle')?.addEventListener('click', () => this.toggleTheme());

        // Back to top
        document.getElementById('backToTop')?.addEventListener('click', () => this.scrollToTop());

        // Mobile menu
        document.getElementById('mobileMenuToggle')?.addEventListener('click', () => this.toggleMobileMenu());
        document.getElementById('closeSidebar')?.addEventListener('click', () => this.toggleMobileMenu());
        document.getElementById('mobileMenuOverlay')?.addEventListener('click', () => this.toggleMobileMenu());

        // Search
        this.setupSearchListeners();

        // Cart
        this.setupCartListeners();

        // Notifications
        this.setupNotificationListeners();

        // Auth
        this.setupAuthListeners();

        // Modais
        this.setupModalListeners();

        // Window events
        window.addEventListener('scroll', () => this.handleScroll());
        window.addEventListener('resize', () => this.handleResize());
        window.addEventListener('beforeunload', () => this.saveState());

        // Offline/Online
        window.addEventListener('offline', () => this.showOfflineAlert());
        window.addEventListener('online', () => this.showOnlineAlert());
    },

    // Inicializar componentes
    initComponents() {
        // Inicializar Swiper
        this.initSwiper();

        // Inicializar AOS
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: 1000,
                once: true,
                offset: 100
            });
        }

        // Inicializar contadores
        this.initCounters();

        // Inicializar lazy loading
        this.initLazyLoading();

        // Inicializar tooltips
        this.initTooltips();

        // Inicializar dropdowns
        this.initDropdowns();

        // Inicializar tabs
        this.initTabs();
    },

    // ============================================================================
    // THEME MANAGEMENT
    // ============================================================================
    toggleTheme() {
        const currentTheme = document.body.getAttribute('data-theme');
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        
        document.body.setAttribute('data-theme', newTheme);
        this.config.theme = newTheme;
        
        // Atualizar ícone
        const icon = document.querySelector('.theme-toggle i');
        if (newTheme === 'dark') {
            icon.classList.remove('fa-sun');
            icon.classList.add('fa-moon');
        } else {
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
        }
        
        // Salvar preferência
        localStorage.setItem('xhalunga_theme', newTheme);
        
        // Mostrar notificação
        this.showToast(`Modo ${newTheme === 'dark' ? 'escuro' : 'claro'} ativado`, 'success');
        
        // Disparar evento
        document.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: newTheme } }));
    },

    // ============================================================================
    // SEARCH FUNCTIONS
    // ============================================================================
    setupSearchListeners() {
        const searchInput = document.getElementById('globalSearch');
        const searchForm = document.getElementById('searchForm');
        const searchClear = document.getElementById('searchClear');
        const searchByImage = document.getElementById('searchByImage');

        if (searchInput) {
            // Auto-complete
            searchInput.addEventListener('input', (e) => this.handleSearchInput(e));
            
            // Clear button
            searchClear?.addEventListener('click', () => {
                searchInput.value = '';
                searchClear.style.display = 'none';
                document.getElementById('searchSuggestions').innerHTML = '';
            });
        }

        if (searchForm) {
            searchForm.addEventListener('submit', (e) => this.handleSearchSubmit(e));
        }

        if (searchByImage) {
            searchByImage.addEventListener('click', () => this.openImageSearch());
        }

        // Voice search
        document.getElementById('voiceSearchBtn')?.addEventListener('click', () => this.startVoiceSearch());
    },

    async handleSearchInput(e) {
        const query = e.target.value.trim();
        const clearBtn = document.getElementById('searchClear');
        const suggestions = document.getElementById('searchSuggestions');

        if (clearBtn) {
            clearBtn.style.display = query ? 'block' : 'none';
        }

        if (query.length < 2) {
            suggestions.innerHTML = '';
            return;
        }

        try {
            const response = await this.api.searchSuggestions(query);
            if (response.success) {
                this.showSearchSuggestions(response.data);
            }
        } catch (error) {
            console.error('Erro ao buscar sugestões:', error);
        }
    },

    showSearchSuggestions(suggestions) {
        const container = document.getElementById('searchSuggestions');
        if (!container) return;

        if (suggestions.length === 0) {
            container.innerHTML = '<div class="no-suggestions">Nenhuma sugestão encontrada</div>';
            return;
        }

        let html = '<div class="suggestions-list">';
        
        suggestions.forEach(item => {
            html += `
                <a href="${item.url}" class="suggestion-item">
                    <i class="fas fa-${item.icon}"></i>
                    <span>${item.text}</span>
                    <small>${item.type}</small>
                </a>
            `;
        });

        html += '</div>';
        container.innerHTML = html;
    },

    async handleSearchSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const query = formData.get('q');
        const category = formData.get('categoria');
        const city = formData.get('cidade');

        if (!query.trim()) {
            this.showToast('Digite algo para pesquisar', 'warning');
            return;
        }

        // Salvar histórico de pesquisa
        this.saveSearchHistory(query);

        // Redirecionar para página de resultados
        let url = `produtos.php?q=${encodeURIComponent(query)}`;
        if (category && category !== 'all') url += `&categoria=${category}`;
        if (city && city !== 'all') url += `&cidade=${city}`;

        window.location.href = url;
    },

    saveSearchHistory(query) {
        try {
            let history = JSON.parse(localStorage.getItem('searchHistory') || '[]');
            
            // Remover se já existir
            history = history.filter(item => item !== query);
            
            // Adicionar no início
            history.unshift(query);
            
            // Manter apenas os últimos 10
            history = history.slice(0, 10);
            
            localStorage.setItem('searchHistory', JSON.stringify(history));
        } catch (error) {
            console.error('Erro ao salvar histórico:', error);
        }
    },

    async startVoiceSearch() {
        if (!('webkitSpeechRecognition' in window)) {
            this.showToast('Navegador não suporta reconhecimento de voz', 'error');
            return;
        }

        const recognition = new webkitSpeechRecognition();
        recognition.lang = 'pt-PT';
        recognition.continuous = false;
        recognition.interimResults = false;

        recognition.onstart = () => {
            this.showToast('🎤 Ouvindo... fale agora', 'info');
        };

        recognition.onresult = (event) => {
            const transcript = event.results[0][0].transcript;
            document.getElementById('globalSearch').value = transcript;
            this.showToast(`Pesquisando por: "${transcript}"`, 'success');
            
            // Submeter automaticamente após 1 segundo
            setTimeout(() => {
                document.getElementById('searchForm').submit();
            }, 1000);
        };

        recognition.onerror = (event) => {
            this.showToast('Erro no reconhecimento de voz', 'error');
        };

        recognition.start();
    },

    openImageSearch() {
        const modal = document.getElementById('imageSearchModal');
        if (modal) {
            modal.style.display = 'flex';
            this.setupImageSearch();
        }
    },

    setupImageSearch() {
        const dropzone = document.getElementById('imageDropzone');
        const fileInput = document.getElementById('imageUpload');
        const browseBtn = document.getElementById('browseImages');
        const preview = document.getElementById('imagePreview');
        const searchBtn = document.getElementById('searchByImageBtn');

        if (!dropzone || !fileInput) return;

        // Drag and drop
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, unhighlight, false);
        });

        function highlight() {
            dropzone.classList.add('highlight');
        }

        function unhighlight() {
            dropzone.classList.remove('highlight');
        }

        // Handle drop
        dropzone.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            handleFiles(files);
        }

        // Browse button
        browseBtn?.addEventListener('click', () => fileInput.click());

        // File input change
        fileInput.addEventListener('change', (e) => {
            handleFiles(e.target.files);
        });

        // Handle selected files
        const handleFiles = (files) => {
            if (files.length === 0) return;

            const file = files[0];
            if (!file.type.startsWith('image/')) {
                this.showToast('Por favor, selecione apenas imagens', 'error');
                return;
            }

            // Mostrar preview
            const reader = new FileReader();
            reader.onload = (e) => {
                preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                preview.style.display = 'block';
                searchBtn.disabled = false;
            };
            reader.readAsDataURL(file);
        };

        // Search button
        searchBtn?.addEventListener('click', () => {
            const file = fileInput.files[0];
            if (!file) return;

            this.searchByImage(file);
        });
    },

    async searchByImage(file) {
        try {
            this.showToast('Processando imagem...', 'info');
            
            const formData = new FormData();
            formData.append('image', file);

            const response = await fetch('/api/search-by-image', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.showToast(`${data.results.length} produtos similares encontrados`, 'success');
                // Redirecionar para resultados
                window.location.href = `produtos.php?image_search=${data.search_id}`;
            } else {
                this.showToast(data.message || 'Erro na pesquisa por imagem', 'error');
            }
        } catch (error) {
            console.error('Erro na pesquisa por imagem:', error);
            this.showToast('Erro ao processar imagem', 'error');
        }
    },

    // ============================================================================
    // CART FUNCTIONS
    // ============================================================================
    setupCartListeners() {
        const cartBtn = document.getElementById('cartBtn');
        const cartDropdown = document.getElementById('cartDropdown');
        const quickCart = document.getElementById('quickCartSidebar');
        const closeCart = document.querySelector('.close-sidebar-cart');

        // Toggle dropdown
        cartBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            cartDropdown?.classList.toggle('show');
            this.closeOtherDropdowns('cartDropdown');
        });

        // Abrir sidebar do carrinho
        document.addEventListener('cartUpdated', () => {
            this.openCartSidebar();
        });

        // Fechar sidebar
        closeCart?.addEventListener('click', () => {
            quickCart?.classList.remove('active');
        });

        // Fechar ao clicar fora
        document.addEventListener('click', (e) => {
            if (!cartBtn?.contains(e.target) && !cartDropdown?.contains(e.target)) {
                cartDropdown?.classList.remove('show');
            }
        });
    },

    async addToCart(productId, quantity = 1, options = {}) {
        try {
            const response = await this.api.addToCart(productId, quantity, options);
            
            if (response.success) {
                // Atualizar estado local
                this.state.cart = response.cart;
                
                // Atualizar UI
                this.updateCartUI();
                
                // Salvar estado
                this.saveState();
                
                // Disparar evento
                document.dispatchEvent(new CustomEvent('cartUpdated', {
                    detail: { cart: this.state.cart }
                }));
                
                // Mostrar notificação
                this.showToast('Produto adicionado ao carrinho', 'success');
                
                return true;
            } else {
                this.showToast(response.message || 'Erro ao adicionar ao carrinho', 'error');
                return false;
            }
        } catch (error) {
            console.error('Erro ao adicionar ao carrinho:', error);
            this.showToast('Erro de conexão', 'error');
            return false;
        }
    },

    async removeFromCart(itemId) {
        try {
            const response = await this.api.removeFromCart(itemId);
            
            if (response.success) {
                // Atualizar estado local
                this.state.cart = response.cart;
                
                // Atualizar UI
                this.updateCartUI();
                
                // Salvar estado
                this.saveState();
                
                // Disparar evento
                document.dispatchEvent(new CustomEvent('cartUpdated', {
                    detail: { cart: this.state.cart }
                }));
                
                this.showToast('Produto removido do carrinho', 'success');
                
                return true;
            } else {
                this.showToast(response.message || 'Erro ao remover do carrinho', 'error');
                return false;
            }
        } catch (error) {
            console.error('Erro ao remover do carrinho:', error);
            this.showToast('Erro de conexão', 'error');
            return false;
        }
    },

    async updateCartQuantity(itemId, quantity) {
        try {
            const response = await this.api.updateCartQuantity(itemId, quantity);
            
            if (response.success) {
                // Atualizar estado local
                this.state.cart = response.cart;
                
                // Atualizar UI
                this.updateCartUI();
                
                // Salvar estado
                this.saveState();
                
                // Disparar evento
                document.dispatchEvent(new CustomEvent('cartUpdated', {
                    detail: { cart: this.state.cart }
                }));
                
                return true;
            } else {
                this.showToast(response.message || 'Erro ao atualizar quantidade', 'error');
                return false;
            }
        } catch (error) {
            console.error('Erro ao atualizar quantidade:', error);
            this.showToast('Erro de conexão', 'error');
            return false;
        }
    },

    updateCartUI() {
        // Atualizar contador
        const totalItems = this.state.cart.reduce((sum, item) => sum + item.quantity, 0);
        const cartBtn = document.getElementById('cartBtn');
        if (cartBtn) {
            cartBtn.setAttribute('data-count', totalItems || '');
        }

        // Atualizar dropdown
        this.updateCartDropdown();

        // Atualizar sidebar
        this.updateCartSidebar();
    },

    updateCartDropdown() {
        const container = document.getElementById('cartItemsPreview');
        if (!container) return;

        if (this.state.cart.length === 0) {
            container.innerHTML = '<div class="empty-cart">Seu carrinho está vazio</div>';
            return;
        }

        let html = '';
        let subtotal = 0;

        this.state.cart.forEach(item => {
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;

            html += `
                <div class="cart-item-preview">
                    <img src="${item.image}" alt="${item.name}" loading="lazy">
                    <div class="cart-item-info">
                        <h5>${item.name}</h5>
                        <p>${item.quantity} × ${this.formatCurrency(item.price)}</p>
                    </div>
                    <button class="remove-item" data-id="${item.id}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        });

        container.innerHTML = html;

        // Atualizar total
        const totalElement = document.querySelector('.total-amount');
        if (totalElement) {
            totalElement.textContent = this.formatCurrency(subtotal);
        }

        // Adicionar event listeners para remover itens
        container.querySelectorAll('.remove-item').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const itemId = e.currentTarget.dataset.id;
                this.removeFromCart(itemId);
            });
        });
    },

    updateCartSidebar() {
        const container = document.getElementById('cartItemsList');
        if (!container) return;

        if (this.state.cart.length === 0) {
            container.innerHTML = '<div class="empty-cart">Seu carrinho está vazio</div>';
            return;
        }

        let html = '';
        let subtotal = 0;

        this.state.cart.forEach(item => {
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;

            html += `
                <div class="cart-item">
                    <div class="cart-item-image">
                        <img src="${item.image}" alt="${item.name}" loading="lazy">
                    </div>
                    <div class="cart-item-details">
                        <div class="cart-item-title">${item.name}</div>
                        <div class="cart-item-price">${this.formatCurrency(item.price)}</div>
                        <div class="cart-item-quantity">
                            <button class="quantity-btn decrease" data-id="${item.id}">-</button>
                            <span class="quantity-value">${item.quantity}</span>
                            <button class="quantity-btn increase" data-id="${item.id}">+</button>
                        </div>
                    </div>
                    <button class="cart-item-remove" data-id="${item.id}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        });

        container.innerHTML = html;

        // Atualizar totais
        const subtotalEl = document.querySelector('.subtotal-amount');
        const totalEl = document.querySelector('.total-amount');
        
        if (subtotalEl) subtotalEl.textContent = this.formatCurrency(subtotal);
        if (totalEl) totalEl.textContent = this.formatCurrency(subtotal); // TODO: Adicionar frete

        // Adicionar event listeners
        container.querySelectorAll('.decrease').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const itemId = e.currentTarget.dataset.id;
                const item = this.state.cart.find(i => i.id == itemId);
                if (item && item.quantity > 1) {
                    this.updateCartQuantity(itemId, item.quantity - 1);
                } else {
                    this.removeFromCart(itemId);
                }
            });
        });

        container.querySelectorAll('.increase').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const itemId = e.currentTarget.dataset.id;
                const item = this.state.cart.find(i => i.id == itemId);
                if (item) {
                    this.updateCartQuantity(itemId, item.quantity + 1);
                }
            });
        });

        container.querySelectorAll('.cart-item-remove').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const itemId = e.currentTarget.dataset.id;
                this.removeFromCart(itemId);
            });
        });
    },

    openCartSidebar() {
        const sidebar = document.getElementById('quickCartSidebar');
        if (sidebar) {
            sidebar.classList.add('active');
            document.body.classList.add('cart-open');
        }
    },

    closeCartSidebar() {
        const sidebar = document.getElementById('quickCartSidebar');
        if (sidebar) {
            sidebar.classList.remove('active');
            document.body.classList.remove('cart-open');
        }
    },

    getCartTotal() {
        return this.state.cart.reduce((total, item) => {
            return total + (item.price * item.quantity);
        }, 0);
    },

    getCartItemCount() {
        return this.state.cart.reduce((count, item) => count + item.quantity, 0);
    },

    // ============================================================================
    // NOTIFICATION FUNCTIONS
    // ============================================================================
    setupNotificationListeners() {
        const notifBtn = document.getElementById('notificationsBtn');
        const notifDropdown = document.getElementById('notificationsDropdown');
        const markAllRead = document.getElementById('markAllRead');

        // Toggle dropdown
        notifBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            notifDropdown?.classList.toggle('show');
            this.closeOtherDropdowns('notificationsDropdown');
        });

        // Marcar todas como lidas
        markAllRead?.addEventListener('click', () => {
            this.markAllNotificationsRead();
        });

        // Fechar ao clicar fora
        document.addEventListener('click', (e) => {
            if (!notifBtn?.contains(e.target) && !notifDropdown?.contains(e.target)) {
                notifDropdown?.classList.remove('show');
            }
        });
    },

    async loadNotifications() {
        try {
            const response = await this.api.getNotifications();
            
            if (response.success) {
                this.state.notifications = response.notifications;
                this.updateNotificationsUI();
            }
        } catch (error) {
            console.error('Erro ao carregar notificações:', error);
        }
    },

    async markAllNotificationsRead() {
        try {
            const response = await this.api.markAllNotificationsRead();
            
            if (response.success) {
                this.state.notifications = this.state.notifications.map(n => ({
                    ...n,
                    read: true
                }));
                
                this.updateNotificationsUI();
                this.showToast('Todas as notificações marcadas como lidas', 'success');
            }
        } catch (error) {
            console.error('Erro ao marcar notificações como lidas:', error);
            this.showToast('Erro ao atualizar notificações', 'error');
        }
    },

    async markNotificationRead(notificationId) {
        try {
            const response = await this.api.markNotificationRead(notificationId);
            
            if (response.success) {
                const index = this.state.notifications.findIndex(n => n.id == notificationId);
                if (index !== -1) {
                    this.state.notifications[index].read = true;
                    this.updateNotificationsUI();
                }
            }
        } catch (error) {
            console.error('Erro ao marcar notificação como lida:', error);
        }
    },

    updateNotificationsUI() {
        const container = document.getElementById('notificationsList');
        const badge = document.getElementById('notificationsBtn');
        
        if (!container) return;

        const unreadCount = this.state.notifications.filter(n => !n.read).length;

        // Atualizar badge
        if (badge) {
            badge.setAttribute('data-count', unreadCount || '');
        }

        // Atualizar lista
        if (this.state.notifications.length === 0) {
            container.innerHTML = '<div class="empty-notifications">Nenhuma notificação</div>';
            return;
        }

        let html = '';
        
        this.state.notifications.slice(0, 10).forEach(notification => {
            html += `
                <div class="notification-item ${notification.read ? '' : 'unread'}" data-id="${notification.id}">
                    <div class="notification-icon">
                        <i class="fas fa-${notification.icon || 'bell'}"></i>
                    </div>
                    <div class="notification-content">
                        <p>${notification.message}</p>
                        <span class="notification-time">${this.formatTime(notification.created_at)}</span>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;

        // Adicionar event listeners
        container.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', (e) => {
                const notificationId = e.currentTarget.dataset.id;
                if (!this.state.notifications.find(n => n.id == notificationId)?.read) {
                    this.markNotificationRead(notificationId);
                }
                
                // Navegar para a ação da notificação
                const notification = this.state.notifications.find(n => n.id == notificationId);
                if (notification?.action_url) {
                    window.location.href = notification.action_url;
                }
            });
        });
    },

    showNotification(notification) {
        // Adicionar ao estado
        this.state.notifications.unshift({
            ...notification,
            read: false,
            created_at: new Date().toISOString()
        });

        // Atualizar UI
        this.updateNotificationsUI();

        // Mostrar toast
        this.showToast(notification.message, 'info');

        // Reproduzir som (se permitido)
        if (Notification.permission === 'granted') {
            new Notification('Xhalunga Inc.', {
                body: notification.message,
                icon: '/assets/logo.png'
            });
        }
    },

    // ============================================================================
    // AUTH FUNCTIONS
    // ============================================================================
    setupAuthListeners() {
        // Login triggers
        document.querySelectorAll('#loginTrigger, #loginTriggerMenu, #loginTriggerMobile').forEach(btn => {
            btn?.addEventListener('click', (e) => {
                e.preventDefault();
                this.openAuthModal('login');
            });
        });

        // Register triggers
        document.querySelectorAll('#registerTrigger, #registerTriggerMenu, #registerTriggerMobile').forEach(btn => {
            btn?.addEventListener('click', (e) => {
                e.preventDefault();
                this.openAuthModal('register');
            });
        });

        // Logout
        document.getElementById('logoutBtn')?.addEventListener('click', (e) => {
            e.preventDefault();
            this.logout();
        });

        // Social login
        document.querySelectorAll('.btn-social').forEach(btn => {
            btn?.addEventListener('click', () => {
                const provider = btn.classList.contains('google') ? 'google' : 'facebook';
                this.socialLogin(provider);
            });
        });
    },

    async checkAuth() {
        try {
            const response = await this.api.checkAuth();
            
            if (response.success && response.user) {
                this.state.user = response.user;
                this.updateUserUI();
            } else {
                this.state.user = null;
            }
        } catch (error) {
            console.error('Erro ao verificar autenticação:', error);
        }
    },

    async login(email, password, remember = false) {
        try {
            const response = await this.api.login(email, password, remember);
            
            if (response.success) {
                this.state.user = response.user;
                this.saveState();
                this.updateUserUI();
                this.closeAuthModal();
                this.showToast('Login realizado com sucesso', 'success');
                
                // Redirecionar se necessário
                if (response.redirect) {
                    window.location.href = response.redirect;
                }
                
                return true;
            } else {
                this.showToast(response.message || 'Erro no login', 'error');
                return false;
            }
        } catch (error) {
            console.error('Erro no login:', error);
            this.showToast('Erro de conexão', 'error');
            return false;
        }
    },

    async register(userData) {
        try {
            const response = await this.api.register(userData);
            
            if (response.success) {
                this.state.user = response.user;
                this.saveState();
                this.updateUserUI();
                this.closeAuthModal();
                this.showToast('Registro realizado com sucesso', 'success');
                
                // Redirecionar se necessário
                if (response.redirect) {
                    window.location.href = response.redirect;
                }
                
                return true;
            } else {
                this.showToast(response.message || 'Erro no registro', 'error');
                return false;
            }
        } catch (error) {
            console.error('Erro no registro:', error);
            this.showToast('Erro de conexão', 'error');
            return false;
        }
    },

    async logout() {
        try {
            const response = await this.api.logout();
            
            if (response.success) {
                this.state.user = null;
                this.state.cart = [];
                this.saveState();
                this.updateUserUI();
                this.showToast('Logout realizado com sucesso', 'success');
                
                // Redirecionar para home
                window.location.href = '/';
            }
        } catch (error) {
            console.error('Erro no logout:', error);
            this.showToast('Erro ao fazer logout', 'error');
        }
    },

    async socialLogin(provider) {
        try {
            // Redirecionar para OAuth
            window.location.href = `/auth/${provider}`;
        } catch (error) {
            console.error('Erro no login social:', error);
            this.showToast(`Erro ao conectar com ${provider}`, 'error');
        }
    },

    updateUserUI() {
        const userInfo = document.getElementById('userInfo');
        const userDropdown = document.querySelector('.user-dropdown');
        
        if (!userInfo || !this.state.user) return;

        if (this.state.user) {
            // Usuário logado
            userInfo.innerHTML = `
                <div class="logged-state">
                    <div class="user-avatar">
                        <img src="${this.state.user.avatar}" alt="${this.state.user.name}">
                        ${this.state.user.type === 'vendedor' ? '<span class="verified-badge large"><i class="fas fa-check-circle"></i></span>' : ''}
                    </div>
                    <div class="user-details">
                        <h4>${this.state.user.name}</h4>
                        <p>${this.state.user.email}</p>
                        <div class="user-stats">
                            <span class="stat-item">
                                <i class="fas fa-shopping-bag"></i>
                                <span>${this.state.user.order_count || 0}</span> pedidos
                            </span>
                            <span class="stat-item">
                                <i class="fas fa-star"></i>
                                <span>${this.state.user.rating || '5.0'}</span>
                            </span>
                        </div>
                    </div>
                </div>
            `;

            // Atualizar links do dropdown
            const userLinks = userDropdown.querySelector('.user-links');
            if (userLinks) {
                userLinks.innerHTML = `
                    <a href="dashboard.php" class="user-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                        ${this.state.user.notifications > 0 ? `<span class="link-badge">${this.state.user.notifications}</span>` : ''}
                    </a>
                    <a href="pedidos.php" class="user-link">
                        <i class="fas fa-shopping-bag"></i>
                        <span>Meus Pedidos</span>
                    </a>
                    <a href="mensagens.php" class="user-link">
                        <i class="fas fa-comments"></i>
                        <span>Mensagens</span>
                        ${this.state.user.unread_messages > 0 ? `<span class="link-badge">${this.state.user.unread_messages}</span>` : ''}
                    </a>
                    <a href="favoritos.php" class="user-link">
                        <i class="fas fa-heart"></i>
                        <span>Favoritos</span>
                    </a>
                    <a href="configuracoes.php" class="user-link">
                        <i class="fas fa-cog"></i>
                        <span>Configurações</span>
                    </a>
                    ${this.state.user.type === 'vendedor' ? `
                    <a href="vendor/dashboard.php" class="user-link">
                        <i class="fas fa-store"></i>
                        <span>Minha Loja</span>
                    </a>
                    ` : ''}
                    <div class="divider"></div>
                    <a href="logout.php" class="user-link logout">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Sair</span>
                    </a>
                `;
            }
        } else {
            // Usuário não logado
            userInfo.innerHTML = `
                <div class="guest-state">
                    <div class="guest-icon">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <div class="guest-text">
                        <h4>Bem-vindo!</h4>
                        <p>Faça login para melhor experiência</p>
                    </div>
                </div>
            `;
        }
    },

    openAuthModal(tab = 'login') {
        const modal = document.getElementById('authModal');
        if (!modal) return;

        modal.style.display = 'flex';
        this.switchAuthTab(tab);

        // Focar no primeiro campo
        setTimeout(() => {
            const input = modal.querySelector(`${tab}Form input`);
            if (input) input.focus();
        }, 100);
    },

    closeAuthModal() {
        const modal = document.getElementById('authModal');
        if (modal) {
            modal.style.display = 'none';
            
            // Limpar formulários
            document.getElementById('loginForm')?.reset();
            document.getElementById('registerForm')?.reset();
        }
    },

    switchAuthTab(tab) {
        // Atualizar abas
        document.querySelectorAll('.auth-tab').forEach(t => {
            t.classList.toggle('active', t.dataset.tab === tab);
        });

        // Atualizar formulários
        document.querySelectorAll('.auth-form').forEach(form => {
            form.classList.toggle('active', form.id === `${tab}Form`);
        });
    },

    // ============================================================================
    // MODAL FUNCTIONS
    // ============================================================================
    setupModalListeners() {
        // Fechar modais
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                const modal = btn.closest('.modal');
                if (modal) {
                    modal.style.display = 'none';
                }
            });
        });

        // Fechar ao clicar fora
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.style.display = 'none';
                }
            });
        });

        // Fechar com ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal').forEach(modal => {
                    if (modal.style.display === 'flex') {
                        modal.style.display = 'none';
                    }
                });
            }
        });
    },

    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'flex';
            document.body.classList.add('modal-open');
        }
    },

    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
            document.body.classList.remove('modal-open');
        }
    },

    // ============================================================================
    // UI COMPONENTS
    // ============================================================================
    initSwiper() {
        if (typeof Swiper === 'undefined') return;

        // Hero slider
        const heroSwiper = document.querySelector('.heroSwiper');
        if (heroSwiper) {
            new Swiper(heroSwiper, {
                loop: true,
                effect: 'fade',
                speed: 1000,
                autoplay: {
                    delay: 5000,
                    disableOnInteraction: false,
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
            });
        }

        // Product sliders
        document.querySelectorAll('.product-slider').forEach(slider => {
            new Swiper(slider, {
                slidesPerView: 1,
                spaceBetween: 20,
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
                breakpoints: {
                    640: { slidesPerView: 2 },
                    768: { slidesPerView: 3 },
                    1024: { slidesPerView: 4 }
                }
            });
        });
    },

    initCounters() {
        const counters = document.querySelectorAll('.stat-number');
        counters.forEach(counter => {
            const target = +counter.getAttribute('data-count');
            const increment = target / 100;
            let current = 0;
            
            const observer = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting) {
                    const updateCounter = () => {
                        if (current < target) {
                            current += increment;
                            counter.textContent = Math.ceil(current).toLocaleString();
                            setTimeout(updateCounter, 20);
                        } else {
                            counter.textContent = target.toLocaleString();
                        }
                    };
                    updateCounter();
                    observer.unobserve(counter);
                }
            });
            
            observer.observe(counter);
        });
    },

    initLazyLoading() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.add('loaded');
                        imageObserver.unobserve(img);
                    }
                });
            });

            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        }
    },

    initTooltips() {
        const tooltips = document.querySelectorAll('[data-tooltip]');
        tooltips.forEach(element => {
            element.addEventListener('mouseenter', (e) => {
                const tooltip = document.createElement('div');
                tooltip.className = 'tooltip-text';
                tooltip.textContent = element.dataset.tooltip;
                
                document.body.appendChild(tooltip);
                
                const rect = element.getBoundingClientRect();
                tooltip.style.top = `${rect.top - tooltip.offsetHeight - 10}px`;
                tooltip.style.left = `${rect.left + rect.width / 2 - tooltip.offsetWidth / 2}px`;
                
                element._tooltip = tooltip;
            });

            element.addEventListener('mouseleave', () => {
                if (element._tooltip) {
                    element._tooltip.remove();
                    delete element._tooltip;
                }
            });
        });
    },

    initDropdowns() {
        // Fechar dropdowns ao clicar fora
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.dropdown') && !e.target.closest('.dropdown-menu')) {
                document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                    menu.classList.remove('show');
                });
            }
        });

        // Toggle dropdowns
        document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                const menu = toggle.nextElementSibling;
                if (menu && menu.classList.contains('dropdown-menu')) {
                    menu.classList.toggle('show');
                }
            });
        });
    },

    initTabs() {
        document.querySelectorAll('.tab-btn').forEach(tab => {
            tab.addEventListener('click', () => {
                const tabContainer = tab.closest('.tab-nav');
                const tabContentId = tab.dataset.tab;
                
                // Atualizar botões ativos
                tabContainer.querySelectorAll('.tab-btn').forEach(t => {
                    t.classList.remove('active');
                });
                tab.classList.add('active');
                
                // Atualizar conteúdo
                const tabContentContainer = document.querySelector('.tab-content');
                if (tabContentContainer) {
                    tabContentContainer.querySelectorAll('.tab-pane').forEach(pane => {
                        pane.classList.remove('active');
                        if (pane.id === tabContentId) {
                            pane.classList.add('active');
                        }
                    });
                }
            });
        });
    },

    closeOtherDropdowns(exceptId) {
        const dropdowns = [
            'cartDropdown',
            'notificationsDropdown',
            'messagesDropdown',
            'userDropdown'
        ];
        
        dropdowns.forEach(id => {
            if (id !== exceptId) {
                const dropdown = document.getElementById(id);
                if (dropdown) {
                    dropdown.classList.remove('show');
                }
            }
        });
    },

    // ============================================================================
    // UTILITY FUNCTIONS
    // ============================================================================
    formatCurrency(amount, currency = null) {
        const curr = currency || this.state.currency;
        const rate = this.state.currencyRates[curr] || 1;
        const converted = amount * rate;
        
        const formatter = new Intl.NumberFormat('pt-MZ', {
            style: 'currency',
            currency: curr,
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        
        return formatter.format(converted);
    },

    formatTime(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = now - date;
        
        const minutes = Math.floor(diff / 60000);
        const hours = Math.floor(diff / 3600000);
        const days = Math.floor(diff / 86400000);
        
        if (minutes < 1) return 'Agora mesmo';
        if (minutes < 60) return `${minutes} min atrás`;
        if (hours < 24) return `${hours} h atrás`;
        if (days < 7) return `${days} dias atrás`;
        
        return date.toLocaleDateString('pt-MZ');
    },

    showToast(message, type = 'info', duration = 5000) {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas fa-${this.getToastIcon(type)}"></i>
                <span>${message}</span>
            </div>
            <button class="toast-close">&times;</button>
        `;
        
        container.appendChild(toast);
        
        // Animação de entrada
        setTimeout(() => {
            toast.classList.add('show');
        }, 10);
        
        // Fechar toast
        toast.querySelector('.toast-close').addEventListener('click', () => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        });
        
        // Auto-remover
        setTimeout(() => {
            if (toast.parentNode) {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }
        }, duration);
    },

    getToastIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || 'bell';
    },

    showLoading(message = 'Carregando...') {
        const loading = document.getElementById('loadingScreen');
        if (loading) {
            loading.querySelector('p').textContent = message;
            loading.style.display = 'flex';
        }
    },

    hideLoading() {
        const loading = document.getElementById('loadingScreen');
        if (loading) {
            loading.style.display = 'none';
        }
    },

    toggleMobileMenu() {
        const sidebar = document.getElementById('mobileSidebar');
        const overlay = document.getElementById('mobileMenuOverlay');
        const toggle = document.getElementById('mobileMenuToggle');
        
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
        toggle?.classList.toggle('active');
        document.body.classList.toggle('menu-open');
    },

    scrollToTop() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    },

    handleScroll() {
        const backToTop = document.getElementById('backToTop');
        const header = document.querySelector('.header');
        
        if (backToTop) {
            if (window.scrollY > 300) {
                backToTop.classList.add('visible');
            } else {
                backToTop.classList.remove('visible');
            }
        }
        
        if (header) {
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }
    },

    handleResize() {
        // Atualizar componentes responsivos
        if (typeof AOS !== 'undefined') {
            AOS.refresh();
        }
    },

    showOfflineAlert() {
        this.showToast('Você está offline. Algumas funcionalidades podem não estar disponíveis.', 'warning', 10000);
    },

    showOnlineAlert() {
        this.showToast('Conexão restabelecida!', 'success');
    },

    updateUI() {
        // Atualizar interface baseada no estado
        this.updateCartUI();
        this.updateUserUI();
        this.updateNotificationsUI();
        
        // Atualizar moeda
        this.updateCurrencyUI();
    },

    updateCurrencyUI() {
        const rateElement = document.getElementById('currentRate');
        if (rateElement) {
            const rate = this.state.exchangeRate;
            rateElement.textContent = `1 USD ≈ ${rate.toFixed(2)} MZN`;
        }
    },

    // ============================================================================
    // API INTERFACE
    // ============================================================================
    api: {
        async request(endpoint, options = {}) {
            const url = `${Xhalunga.config.apiUrl}${endpoint}`;
            
            const defaultOptions = {
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                credentials: 'include'
            };
            
            const config = { ...defaultOptions, ...options };
            
            try {
                const response = await fetch(url, config);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                return data;
            } catch (error) {
                console.error('API Error:', error);
                throw error;
            }
        },

        // Auth endpoints
        async checkAuth() {
            return this.request('/auth/check');
        },

        async login(email, password, remember) {
            return this.request('/auth/login', {
                method: 'POST',
                body: JSON.stringify({ email, password, remember })
            });
        },

        async register(userData) {
            return this.request('/auth/register', {
                method: 'POST',
                body: JSON.stringify(userData)
            });
        },

        async logout() {
            return this.request('/auth/logout', {
                method: 'POST'
            });
        },

        // Cart endpoints
        async addToCart(productId, quantity, options) {
            return this.request('/cart/add', {
                method: 'POST',
                body: JSON.stringify({ productId, quantity, options })
            });
        },

        async removeFromCart(itemId) {
            return this.request('/cart/remove', {
                method: 'POST',
                body: JSON.stringify({ itemId })
            });
        },

        async updateCartQuantity(itemId, quantity) {
            return this.request('/cart/update', {
                method: 'POST',
                body: JSON.stringify({ itemId, quantity })
            });
        },

        // Notification endpoints
        async getNotifications() {
            return this.request('/notifications');
        },

        async markAllNotificationsRead() {
            return this.request('/notifications/read-all', {
                method: 'POST'
            });
        },

        async markNotificationRead(notificationId) {
            return this.request('/notifications/read', {
                method: 'POST',
                body: JSON.stringify({ notificationId })
            });
        },

        // Search endpoints
        async searchSuggestions(query) {
            return this.request(`/search/suggestions?q=${encodeURIComponent(query)}`);
        },

        // Product endpoints
        async getFeaturedProducts(category = 'all', page = 1) {
            return this.request(`/products/featured?category=${category}&page=${page}`);
        },

        async getProductDetails(productId) {
            return this.request(`/products/${productId}`);
        },

        // Currency endpoints
        async getExchangeRates() {
            return this.request('/currency/rates');
        },

        async updateExchangeRates() {
            return this.request('/currency/update', {
                method: 'POST'
            });
        }
    }
};

// ============================================================================
// INICIALIZAÇÃO
// ============================================================================
document.addEventListener('DOMContentLoaded', () => {
    Xhalunga.init();
});

// Expor para uso global
window.Xhalunga = Xhalunga;