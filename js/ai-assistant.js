// ============================================================================
// XHALUNGA INC. - AI ASSISTANT
// ============================================================================

class AIAssistant {
    constructor() {
        this.isOpen = false;
        this.conversation = [];
        this.isTyping = false;
        this.speechSynthesis = null;
        this.speechRecognition = null;
        this.init();
    }

    init() {
        this.setupDOM();
        this.setupEventListeners();
        this.setupSpeech();
        this.loadConversation();
        this.addWelcomeMessage();
    }

    setupDOM() {
        // Criar elementos do DOM se não existirem
        if (!document.getElementById('aiAssistantModal')) {
            this.createModal();
        }
    }

    createModal() {
        const modal = document.createElement('div');
        modal.id = 'aiAssistantModal';
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content ai-assistant-modal glass-effect">
                <div class="ai-header">
                    <div class="ai-title">
                        <div class="ai-avatar gradient-bg">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div>
                            <h3>Assistente Xhalunga AI</h3>
                            <p>Como posso ajudá-lo hoje?</p>
                        </div>
                    </div>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="ai-content">
                    <div class="ai-conversation" id="aiConversation"></div>
                    <div class="ai-quick-questions" id="aiQuickQuestions">
                        <button class="quick-question" data-question="Como comprar?">Como comprar?</button>
                        <button class="quick-question" data-question="Como vender?">Como vender?</button>
                        <button class="quick-question" data-question="Ofertas hoje">Ofertas de hoje</button>
                        <button class="quick-question" data-question="Entrega">Entrega e envio</button>
                    </div>
                    <div class="ai-input">
                        <input type="text" id="aiInput" placeholder="Digite sua pergunta...">
                        <button id="sendAiMessage">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                        <button id="voiceInput" class="voice-btn">
                            <i class="fas fa-microphone"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
    }

    setupEventListeners() {
        // Abrir/fechar modal
        document.getElementById('aiAssistantBtn')?.addEventListener('click', () => this.open());
        document.getElementById('aiAssistantTrigger')?.addEventListener('click', () => this.open());
        
        // Enviar mensagem
        document.getElementById('sendAiMessage')?.addEventListener('click', () => this.sendMessage());
        
        // Enviar com Enter
        document.getElementById('aiInput')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.sendMessage();
            }
        });
        
        // Perguntas rápidas
        document.addEventListener('click', (e) => {
            if (e.target.closest('.quick-question')) {
                const question = e.target.closest('.quick-question').dataset.question;
                this.handleQuickQuestion(question);
            }
        });
        
        // Entrada por voz
        document.getElementById('voiceInput')?.addEventListener('click', () => this.toggleVoiceInput());
        
        // Fechar modal
        document.querySelector('#aiAssistantModal .close-modal')?.addEventListener('click', () => this.close());
    }

    setupSpeech() {
        // Verificar suporte a Web Speech API
        if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            this.speechRecognition = new SpeechRecognition();
            this.speechRecognition.lang = 'pt-PT';
            this.speechRecognition.continuous = false;
            this.speechRecognition.interimResults = false;
            
            this.speechRecognition.onresult = (event) => {
                const transcript = event.results[0][0].transcript;
                document.getElementById('aiInput').value = transcript;
                this.sendMessage();
            };
            
            this.speechRecognition.onerror = (event) => {
                console.error('Erro no reconhecimento de voz:', event.error);
                Xhalunga.showToast('Erro no reconhecimento de voz', 'error');
            };
        }
        
        // Configurar síntese de voz
        if ('speechSynthesis' in window) {
            this.speechSynthesis = window.speechSynthesis;
        }
    }

    loadConversation() {
        const saved = localStorage.getItem('ai_conversation');
        if (saved) {
            this.conversation = JSON.parse(saved);
            this.renderConversation();
        }
    }

    saveConversation() {
        // Manter apenas as últimas 50 mensagens
        if (this.conversation.length > 50) {
            this.conversation = this.conversation.slice(-50);
        }
        
        localStorage.setItem('ai_conversation', JSON.stringify(this.conversation));
    }

    addWelcomeMessage() {
        if (this.conversation.length === 0) {
            this.addMessage({
                type: 'ai',
                content: 'Olá! Sou seu assistente virtual da Xhalunga Inc. Posso ajudar você a encontrar produtos, comparar preços, explicar como funciona nosso sistema e muito mais. O que você gostaria de saber?',
                timestamp: new Date().toISOString()
            });
        }
    }

    open() {
        const modal = document.getElementById('aiAssistantModal');
        if (modal) {
            modal.style.display = 'flex';
            this.isOpen = true;
            
            // Focar no input
            setTimeout(() => {
                document.getElementById('aiInput').focus();
            }, 100);
            
            // Rolar para o final da conversa
            this.scrollToBottom();
        }
    }

    close() {
        const modal = document.getElementById('aiAssistantModal');
        if (modal) {
            modal.style.display = 'none';
            this.isOpen = false;
        }
    }

    async sendMessage() {
        const input = document.getElementById('aiInput');
        const message = input.value.trim();
        
        if (!message) return;
        
        // Adicionar mensagem do usuário
        this.addUserMessage(message);
        
        // Limpar input
        input.value = '';
        
        // Mostrar indicador de digitação
        this.showTypingIndicator();
        
        try {
            // Buscar resposta da API
            const response = await this.getAIResponse(message);
            
            // Remover indicador de digitação
            this.hideTypingIndicator();
            
            // Adicionar resposta do assistente
            this.addAIMessage(response);
            
            // Falar resposta (se permitido)
            this.speakResponse(response);
            
        } catch (error) {
            console.error('Erro ao obter resposta do assistente:', error);
            this.hideTypingIndicator();
            this.addAIMessage('Desculpe, ocorreu um erro ao processar sua solicitação. Por favor, tente novamente.');
            Xhalunga.showToast('Erro ao conectar com o assistente', 'error');
        }
    }

    async getAIResponse(message) {
        // Verificar se é uma pergunta comum
        const quickResponse = this.getQuickResponse(message);
        if (quickResponse) {
            return quickResponse;
        }
        
        // Chamar API de IA
        try {
            const response = await fetch('/api/ai/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    message: message,
                    context: this.getContext(),
                    conversation: this.conversation.slice(-10) // Últimas 10 mensagens
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                return data.response;
            } else {
                throw new Error(data.message || 'Erro na resposta da API');
            }
            
        } catch (error) {
            // Fallback para respostas pré-definidas
            return this.getFallbackResponse(message);
        }
    }

    getQuickResponse(message) {
        const lowerMessage = message.toLowerCase();
        
        const responses = {
            'ola': 'Olá! Como posso ajudá-lo hoje?',
            'oi': 'Oi! Em que posso ser útil?',
            'como comprar': 'Para comprar na Xhalunga: 1) Encontre produtos usando a busca, 2) Adicione ao carrinho, 3) Finalize a compra com pagamento seguro. Precisa de ajuda com algo específico?',
            'como vender': 'Para vender na Xhalunga: 1) Crie sua conta de vendedor, 2) Cadastre seus produtos, 3) Configure sua loja. Temos suporte dedicado para novos vendedores!',
            'ofertas': 'Confira as ofertas em destaque na seção "Ofertas Relâmpago" ou use a busca com filtro de desconto. Posso ajudar a encontrar algo específico?',
            'entrega': 'Entregamos em todo Moçambique. Prazo: 2-5 dias úteis para capitais, 5-10 dias para interior. Frete calculado no checkout.',
            'pagamento': 'Aceitamos: M-Pesa, e-Mola, Visa, Mastercard, PayPal e dinheiro na entrega. Todos os pagamentos são 100% seguros.',
            'devolucao': 'Política de devolução: 15 dias para produtos não usados. Processo simples pelo seu painel.',
            'contato': 'Nosso suporte: WhatsApp: +258 84 886 0487, Email: suporte@xhalunga.mz, Chat online: 24/7',
            'obrigado': 'De nada! Estou aqui para ajudar. Precisa de mais alguma coisa?',
            'adeus': 'Até logo! Volte sempre que precisar de ajuda.'
        };
        
        for (const [key, response] of Object.entries(responses)) {
            if (lowerMessage.includes(key)) {
                return response;
            }
        }
        
        return null;
    }

    getFallbackResponse(message) {
        const responses = [
            'Entendi sua pergunta sobre "' + message + '". Posso ajudar você a encontrar informações sobre produtos, vendas, entregas ou outras dúvidas sobre nossa plataforma.',
            'Sua questão é importante! Para obter uma resposta precisa, você pode: 1) Verificar nossa FAQ, 2) Contactar nosso suporte, 3) Buscar por produtos específicos. Posso ajudar em algo mais?',
            'Estou aprendendo a responder melhor cada dia! No momento, posso ajudar com: compras, vendas, ofertas, entregas e informações gerais sobre a Xhalunga.',
            'Para uma resposta mais completa sobre "' + message + '", recomendo verificar nossa Central de Ajuda ou entrar em contato com nosso time de suporte.'
        ];
        
        return responses[Math.floor(Math.random() * responses.length)];
    }

    getContext() {
        return {
            page: window.location.pathname,
            user: Xhalunga.state.user ? {
                type: Xhalunga.state.user.type,
                name: Xhalunga.state.user.name
            } : null,
            cart: Xhalunga.state.cart.length > 0 ? {
                items: Xhalunga.state.cart.length,
                total: Xhalunga.getCartTotal()
            } : null,
            timestamp: new Date().toISOString()
        };
    }

    handleQuickQuestion(question) {
        document.getElementById('aiInput').value = question;
        this.sendMessage();
    }

    toggleVoiceInput() {
        if (!this.speechRecognition) {
            Xhalunga.showToast('Navegador não suporta reconhecimento de voz', 'error');
            return;
        }
        
        const voiceBtn = document.getElementById('voiceInput');
        const isListening = voiceBtn.classList.contains('listening');
        
        if (isListening) {
            this.stopVoiceInput();
        } else {
            this.startVoiceInput();
        }
    }

    startVoiceInput() {
        const voiceBtn = document.getElementById('voiceInput');
        
        try {
            this.speechRecognition.start();
            voiceBtn.classList.add('listening');
            voiceBtn.innerHTML = '<i class="fas fa-stop"></i>';
            Xhalunga.showToast('Ouvindo... fale agora', 'info');
        } catch (error) {
            console.error('Erro ao iniciar reconhecimento de voz:', error);
            Xhalunga.showToast('Erro ao iniciar microfone', 'error');
        }
    }

    stopVoiceInput() {
        const voiceBtn = document.getElementById('voiceInput');
        
        try {
            this.speechRecognition.stop();
            voiceBtn.classList.remove('listening');
            voiceBtn.innerHTML = '<i class="fas fa-microphone"></i>';
        } catch (error) {
            console.error('Erro ao parar reconhecimento de voz:', error);
        }
    }

    addUserMessage(content) {
        const message = {
            type: 'user',
            content: content,
            timestamp: new Date().toISOString()
        };
        
        this.conversation.push(message);
        this.renderMessage(message);
        this.saveConversation();
    }

    addAIMessage(content) {
        const message = {
            type: 'ai',
            content: content,
            timestamp: new Date().toISOString()
        };
        
        this.conversation.push(message);
        this.renderMessage(message);
        this.saveConversation();
    }

    addMessage(message) {
        this.conversation.push(message);
        this.renderMessage(message);
        this.saveConversation();
    }

    renderMessage(message) {
        const container = document.getElementById('aiConversation');
        if (!container) return;
        
        const messageElement = document.createElement('div');
        messageElement.className = `ai-message ${message.type}`;
        
        const time = new Date(message.timestamp).toLocaleTimeString('pt-MZ', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        messageElement.innerHTML = `
            <div class="message-avatar">
                <i class="fas fa-${message.type === 'user' ? 'user' : 'robot'}"></i>
            </div>
            <div class="message-content">
                <p>${this.escapeHTML(message.content)}</p>
                <span class="message-time">${time}</span>
            </div>
        `;
        
        container.appendChild(messageElement);
        this.scrollToBottom();
        
        // Animar entrada
        messageElement.style.opacity = '0';
        messageElement.style.transform = 'translateY(10px)';
        
        setTimeout(() => {
            messageElement.style.transition = 'all 0.3s ease';
            messageElement.style.opacity = '1';
            messageElement.style.transform = 'translateY(0)';
        }, 10);
    }

    renderConversation() {
        const container = document.getElementById('aiConversation');
        if (!container) return;
        
        container.innerHTML = '';
        this.conversation.forEach(message => this.renderMessage(message));
    }

    showTypingIndicator() {
        const container = document.getElementById('aiConversation');
        if (!container) return;
        
        this.isTyping = true;
        
        const indicator = document.createElement('div');
        indicator.className = 'ai-message ai typing';
        indicator.innerHTML = `
            <div class="message-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div class="message-content">
                <div class="typing-indicator">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        `;
        
        container.appendChild(indicator);
        this.scrollToBottom();
    }

    hideTypingIndicator() {
        const container = document.getElementById('aiConversation');
        if (!container) return;
        
        this.isTyping = false;
        const indicator = container.querySelector('.typing');
        if (indicator) {
            indicator.remove();
        }
    }

    scrollToBottom() {
        const container = document.getElementById('aiConversation');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    }

    speakResponse(text) {
        if (!this.speechSynthesis || !Xhalunga.state.user?.settings?.ai_voice) {
            return;
        }
        
        // Cancelar fala anterior
        this.speechSynthesis.cancel();
        
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'pt-PT';
        utterance.rate = 1.0;
        utterance.pitch = 1.0;
        utterance.volume = 1.0;
        
        this.speechSynthesis.speak(utterance);
    }

    escapeHTML(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ============================================================================
    // ADVANCED FEATURES
    // ============================================================================
    async searchProducts(query) {
        try {
            const response = await fetch(`/api/search?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            
            if (data.success && data.products.length > 0) {
                const products = data.products.slice(0, 3);
                let response = `Encontrei ${data.total} produtos para "${query}":\n\n`;
                
                products.forEach((product, index) => {
                    response += `${index + 1}. ${product.name} - ${Xhalunga.formatCurrency(product.price)}\n`;
                    response += `   ⭐ ${product.rating} (${product.review_count} avaliações)\n`;
                    response += `   🔗 ${product.url}\n\n`;
                });
                
                if (data.total > 3) {
                    response += `Mostrando 3 de ${data.total} produtos. Use a busca para ver todos.`;
                }
                
                return response;
            } else {
                return `Não encontrei produtos para "${query}". Tente usar termos diferentes ou verifique a ortografia.`;
            }
        } catch (error) {
            console.error('Erro na busca de produtos:', error);
            return `Não consegui buscar produtos no momento. Por favor, tente usar a busca manual na página principal.`;
        }
    }

    async getOrderStatus(orderId) {
        if (!Xhalunga.state.user) {
            return 'Para verificar o status do pedido, você precisa estar logado.';
        }
        
        try {
            const response = await fetch(`/api/orders/${orderId}`, {
                headers: {
                    'Authorization': `Bearer ${Xhalunga.state.user.token}`
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                const order = data.order;
                let response = `Pedido #${order.id}\n`;
                response += `Status: ${order.status}\n`;
                response += `Data: ${new Date(order.created_at).toLocaleDateString('pt-MZ')}\n`;
                response += `Total: ${Xhalunga.formatCurrency(order.total)}\n`;
                response += `Itens: ${order.items.length} produtos\n`;
                
                if (order.tracking_code) {
                    response += `Código de rastreio: ${order.tracking_code}\n`;
                }
                
                return response;
            } else {
                return `Não encontrei o pedido #${orderId}. Verifique o número do pedido.`;
            }
        } catch (error) {
            console.error('Erro ao buscar status do pedido:', error);
            return 'Não consegui verificar o status do pedido no momento. Por favor, tente mais tarde.';
        }
    }

    async getRecommendations() {
        if (!Xhalunga.state.user) {
            return 'Para receber recomendações personalizadas, você precisa estar logado.';
        }
        
        try {
            const response = await fetch('/api/recommendations', {
                headers: {
                    'Authorization': `Bearer ${Xhalunga.state.user.token}`
                }
            });
            
            const data = await response.json();
            
            if (data.success && data.recommendations.length > 0) {
                let response = 'Baseado no seu histórico, recomendo:\n\n';
                
                data.recommendations.slice(0, 3).forEach((product, index) => {
                    response += `${index + 1}. ${product.name} - ${Xhalunga.formatCurrency(product.price)}\n`;
                    response += `   ⭐ ${product.rating} (${product.review_count} avaliações)\n`;
                    response += `   🔗 ${product.url}\n\n`;
                });
                
                return response;
            } else {
                return 'Ainda não tenho recomendações personalizadas para você. Continue explorando nossos produtos!';
            }
        } catch (error) {
            console.error('Erro ao buscar recomendações:', error);
            return 'Não consegui buscar recomendações no momento.';
        }
    }

    clearConversation() {
        this.conversation = [];
        this.saveConversation();
        this.renderConversation();
        this.addWelcomeMessage();
        Xhalunga.showToast('Conversa limpa', 'success');
    }

    exportConversation() {
        const content = this.conversation.map(msg => {
            const time = new Date(msg.timestamp).toLocaleString('pt-MZ');
            const sender = msg.type === 'user' ? 'Você' : 'Assistente';
            return `[${time}] ${sender}: ${msg.content}`;
        }).join('\n\n');
        
        const blob = new Blob([content], { type: 'text/plain' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `conversa-xhalunga-${new Date().toISOString().split('T')[0]}.txt`;
        a.click();
        URL.revokeObjectURL(url);
    }
}

// Inicializar assistente IA
const aiAssistant = new AIAssistant();

// Adicionar estilos CSS para o assistente
const aiStyles = document.createElement('style');
aiStyles.textContent = `
    .ai-assistant-modal {
        max-width: 600px;
        height: 80vh;
        display: flex;
        flex-direction: column;
    }
    
    .ai-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 1.5rem;
    }
    
    .ai-conversation {
        flex: 1;
        overflow-y: auto;
        margin-bottom: 1.5rem;
        padding-right: 0.5rem;
    }
    
    .ai-conversation::-webkit-scrollbar {
        width: 6px;
    }
    
    .ai-conversation::-webkit-scrollbar-track {
        background: var(--bg-secondary);
        border-radius: 3px;
    }
    
    .ai-conversation::-webkit-scrollbar-thumb {
        background: var(--text-tertiary);
        border-radius: 3px;
    }
    
    .ai-message {
        display: flex;
        gap: 1rem;
        margin-bottom: 1.5rem;
        animation: messageAppear 0.3s ease;
    }
    
    @keyframes messageAppear {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .ai-message.user {
        flex-direction: row-reverse;
    }
    
    .ai-message.user .message-content {
        background: var(--primary-color);
        color: white;
    }
    
    .message-avatar {
        width: 2.5rem;
        height: 2.5rem;
        border-radius: var(--radius-full);
        background: var(--bg-secondary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    
    .ai-message .message-avatar {
        background: var(--gradient-primary);
        color: white;
    }
    
    .message-content {
        max-width: 70%;
        background: var(--bg-secondary);
        padding: 1rem;
        border-radius: var(--radius-lg);
        font-size: 0.875rem;
        line-height: 1.5;
        word-wrap: break-word;
    }
    
    .message-time {
        display: block;
        font-size: 0.75rem;
        color: var(--text-tertiary);
        margin-top: 0.5rem;
        text-align: right;
    }
    
    .ai-message.user .message-time {
        color: rgba(255, 255, 255, 0.8);
    }
    
    .typing-indicator {
        display: flex;
        gap: 0.25rem;
        padding: 0.5rem;
    }
    
    .typing-indicator span {
        width: 0.5rem;
        height: 0.5rem;
        background: var(--text-tertiary);
        border-radius: 50%;
        animation: typingBounce 1.4s infinite ease-in-out;
    }
    
    .typing-indicator span:nth-child(1) { animation-delay: -0.32s; }
    .typing-indicator span:nth-child(2) { animation-delay: -0.16s; }
    
    @keyframes typingBounce {
        0%, 80%, 100% { transform: scale(0); }
        40% { transform: scale(1); }
    }
    
    .ai-quick-questions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
    }
    
    .quick-question {
        padding: 0.5rem 1rem;
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-full);
        color: var(--text-primary);
        font-size: 0.875rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .quick-question:hover {
        background: var(--primary-color);
        color: white;
        border-color: var(--primary-color);
        transform: translateY(-2px);
    }
    
    .ai-input {
        display: flex;
        gap: 0.5rem;
    }
    
    .ai-input input {
        flex: 1;
        padding: 0.875rem 1rem;
        border: 1px solid var(--border-color);
        border-radius: var(--radius-full);
        background: var(--bg-primary);
        color: var(--text-primary);
        font-size: 0.875rem;
    }
    
    .ai-input input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }
    
    .ai-input button {
        width: 3rem;
        height: 3rem;
        border-radius: var(--radius-full);
        background: var(--gradient-primary);
        color: white;
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }
    
    .ai-input button:hover {
        opacity: 0.9;
        transform: scale(1.05);
    }
    
    .ai-input button.voice-btn.listening {
        background: var(--danger-color);
        animation: pulse 1.5s infinite;
    }
    
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
        100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }
`;

document.head.appendChild(aiStyles);

// Expor para uso global
window.AIAssistant = aiAssistant;