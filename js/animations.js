// ============================================================================
// XHALUNGA INC. - ANIMATIONS MANAGER
// ============================================================================

class AnimationManager {
    constructor() {
        this.animations = new Map();
        this.intersectionObserver = null;
        this.scrollObserver = null;
        this.init();
    }

    init() {
        this.setupIntersectionObserver();
        this.setupScrollObserver();
        this.setupEventListeners();
        this.setupParallaxEffects();
        this.setupLazyAnimations();
    }

    setupIntersectionObserver() {
        this.intersectionObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    this.animateOnScroll(entry.target);
                    this.intersectionObserver.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '50px'
        });
    }

    setupScrollObserver() {
        let ticking = false;
        
        window.addEventListener('scroll', () => {
            if (!ticking) {
                window.requestAnimationFrame(() => {
                    this.handleScrollAnimations();
                    ticking = false;
                });
                ticking = true;
            }
        });
    }

    setupEventListeners() {
        // Hover animations
        document.addEventListener('mouseover', (e) => {
            const target = e.target;
            if (target.matches('.hover-animate')) {
                this.triggerHoverAnimation(target);
            }
        });

        // Click animations
        document.addEventListener('click', (e) => {
            const target = e.target;
            if (target.matches('.click-animate')) {
                this.triggerClickAnimation(target);
            }
        });

        // Load animations
        window.addEventListener('load', () => {
            this.animateOnLoad();
        });
    }

    setupParallaxEffects() {
        const parallaxElements = document.querySelectorAll('.parallax');
        
        parallaxElements.forEach(element => {
            this.intersectionObserver.observe(element);
            
            // Configurar velocidade do parallax
            const speed = parseFloat(element.dataset.speed) || 0.5;
            element.style.transform = `translateY(${window.scrollY * speed}px)`;
        });
    }

    setupLazyAnimations() {
        // Observar elementos com classes de animação
        const animatedElements = document.querySelectorAll('[class*="animate-"]');
        
        animatedElements.forEach(element => {
            if (!element.classList.contains('animated')) {
                this.intersectionObserver.observe(element);
            }
        });
    }

    animateOnScroll(element) {
        // Verificar tipo de animação
        if (element.classList.contains('fade-in')) {
            this.fadeIn(element);
        } else if (element.classList.contains('slide-up')) {
            this.slideUp(element);
        } else if (element.classList.contains('slide-left')) {
            this.slideLeft(element);
        } else if (element.classList.contains('slide-right')) {
            this.slideRight(element);
        } else if (element.classList.contains('zoom-in')) {
            this.zoomIn(element);
        } else if (element.classList.contains('rotate-in')) {
            this.rotateIn(element);
        }
        
        // Marcar como animado
        element.classList.add('animated');
    }

    handleScrollAnimations() {
        // Parallax
        document.querySelectorAll('.parallax').forEach(element => {
            const speed = parseFloat(element.dataset.speed) || 0.5;
            const yPos = -(window.scrollY * speed);
            element.style.transform = `translateY(${yPos}px)`;
        });

        // Sticky elements
        document.querySelectorAll('.sticky-animate').forEach(element => {
            const rect = element.getBoundingClientRect();
            const isSticky = rect.top <= 0;
            
            if (isSticky) {
                element.classList.add('sticky-active');
            } else {
                element.classList.remove('sticky-active');
            }
        });

        // Progress bars
        document.querySelectorAll('.progress-animate').forEach(element => {
            const rect = element.getBoundingClientRect();
            const isVisible = rect.top < window.innerHeight && rect.bottom >= 0;
            
            if (isVisible && !element.classList.contains('animated')) {
                this.animateProgressBar(element);
                element.classList.add('animated');
            }
        });
    }

    triggerHoverAnimation(element) {
        const animationType = element.dataset.hoverAnimation || 'pulse';
        
        switch (animationType) {
            case 'pulse':
                this.pulse(element);
                break;
            case 'shake':
                this.shake(element);
                break;
            case 'bounce':
                this.bounce(element);
                break;
            case 'float':
                this.float(element);
                break;
            case 'glow':
                this.glow(element);
                break;
        }
    }

    triggerClickAnimation(element) {
        const animationType = element.dataset.clickAnimation || 'ripple';
        
        switch (animationType) {
            case 'ripple':
                this.rippleEffect(element);
                break;
            case 'bounce':
                this.clickBounce(element);
                break;
            case 'spin':
                this.spin(element);
                break;
        }
    }

    animateOnLoad() {
        // Animar elementos principais
        this.fadeIn(document.querySelector('header'), 300);
        this.slideUp(document.querySelector('.hero-slider'), 500);
        
        // Animar stats com delay
        setTimeout(() => {
            document.querySelectorAll('.stat-card').forEach((card, index) => {
                setTimeout(() => {
                    this.fadeIn(card);
                }, index * 200);
            });
        }, 1000);
    }

    // ============================================================================
    // ANIMATION EFFECTS
    // ============================================================================
    fadeIn(element, delay = 0) {
        element.style.opacity = '0';
        element.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            element.animate([
                { opacity: 0, transform: 'translateY(20px)' },
                { opacity: 1, transform: 'translateY(0)' }
            ], {
                duration: 600,
                easing: 'ease-out',
                fill: 'forwards'
            });
        }, delay);
    }

    slideUp(element) {
        element.animate([
            { transform: 'translateY(50px)', opacity: 0 },
            { transform: 'translateY(0)', opacity: 1 }
        ], {
            duration: 800,
            easing: 'ease-out',
            fill: 'forwards'
        });
    }

    slideLeft(element) {
        element.animate([
            { transform: 'translateX(-50px)', opacity: 0 },
            { transform: 'translateX(0)', opacity: 1 }
        ], {
            duration: 800,
            easing: 'ease-out',
            fill: 'forwards'
        });
    }

    slideRight(element) {
        element.animate([
            { transform: 'translateX(50px)', opacity: 0 },
            { transform: 'translateX(0)', opacity: 1 }
        ], {
            duration: 800,
            easing: 'ease-out',
            fill: 'forwards'
        });
    }

    zoomIn(element) {
        element.animate([
            { transform: 'scale(0.8)', opacity: 0 },
            { transform: 'scale(1)', opacity: 1 }
        ], {
            duration: 600,
            easing: 'ease-out',
            fill: 'forwards'
        });
    }

    rotateIn(element) {
        element.animate([
            { transform: 'rotate(-180deg) scale(0.5)', opacity: 0 },
            { transform: 'rotate(0) scale(1)', opacity: 1 }
        ], {
            duration: 800,
            easing: 'ease-out',
            fill: 'forwards'
        });
    }

    pulse(element) {
        element.animate([
            { transform: 'scale(1)' },
            { transform: 'scale(1.05)' },
            { transform: 'scale(1)' }
        ], {
            duration: 300,
            easing: 'ease-in-out'
        });
    }

    shake(element) {
        element.animate([
            { transform: 'translateX(0)' },
            { transform: 'translateX(-5px)' },
            { transform: 'translateX(5px)' },
            { transform: 'translateX(-5px)' },
            { transform: 'translateX(5px)' },
            { transform: 'translateX(0)' }
        ], {
            duration: 500,
            easing: 'ease-in-out'
        });
    }

    bounce(element) {
        element.animate([
            { transform: 'translateY(0)' },
            { transform: 'translateY(-10px)' },
            { transform: 'translateY(0)' },
            { transform: 'translateY(-5px)' },
            { transform: 'translateY(0)' }
        ], {
            duration: 600,
            easing: 'ease-in-out'
        });
    }

    float(element) {
        element.animate([
            { transform: 'translateY(0)' },
            { transform: 'translateY(-10px)' },
            { transform: 'translateY(0)' }
        ], {
            duration: 2000,
            easing: 'ease-in-out',
            iterations: Infinity
        });
    }

    glow(element) {
        element.animate([
            { boxShadow: '0 0 0 0 rgba(79, 70, 229, 0.7)' },
            { boxShadow: '0 0 20px 10px rgba(79, 70, 229, 0)' }
        ], {
            duration: 1000,
            easing: 'ease-out'
        });
    }

    rippleEffect(element) {
        const ripple = document.createElement('span');
        const rect = element.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = event.clientX - rect.left - size / 2;
        const y = event.clientY - rect.top - size / 2;
        
        ripple.style.cssText = `
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.7);
            transform: scale(0);
            animation: ripple 0.6s linear;
            width: ${size}px;
            height: ${size}px;
            top: ${y}px;
            left: ${x}px;
            pointer-events: none;
        `;
        
        element.style.position = 'relative';
        element.style.overflow = 'hidden';
        element.appendChild(ripple);
        
        setTimeout(() => ripple.remove(), 600);
    }

    clickBounce(element) {
        element.animate([
            { transform: 'scale(1)' },
            { transform: 'scale(0.9)' },
            { transform: 'scale(1.1)' },
            { transform: 'scale(1)' }
        ], {
            duration: 300,
            easing: 'ease-in-out'
        });
    }

    spin(element) {
        element.animate([
            { transform: 'rotate(0deg)' },
            { transform: 'rotate(360deg)' }
        ], {
            duration: 500,
            easing: 'ease-in-out'
        });
    }

    animateProgressBar(element) {
        const progress = element.querySelector('.progress-fill');
        if (!progress) return;
        
        const percentage = progress.dataset.percentage || '100%';
        const duration = parseInt(progress.dataset.duration) || 1000;
        
        progress.animate([
            { width: '0%' },
            { width: percentage }
        ], {
            duration: duration,
            easing: 'ease-out',
            fill: 'forwards'
        });
    }

    // ============================================================================
    // ADVANCED ANIMATIONS
    // ============================================================================
    createParticleEffect(element, options = {}) {
        const defaults = {
            count: 20,
            colors: ['#4F46E5', '#10B981', '#F59E0B', '#EF4444'],
            size: { min: 2, max: 8 },
            speed: { min: 1, max: 3 },
            spread: 100
        };
        
        const config = { ...defaults, ...options };
        const rect = element.getBoundingClientRect();
        
        for (let i = 0; i < config.count; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            
            // Posição aleatória
            const x = rect.left + rect.width / 2 + (Math.random() - 0.5) * config.spread;
            const y = rect.top + rect.height / 2 + (Math.random() - 0.5) * config.spread;
            
            // Configurações visuais
            const size = Math.random() * (config.size.max - config.size.min) + config.size.min;
            const color = config.colors[Math.floor(Math.random() * config.colors.length)];
            const speed = Math.random() * (config.speed.max - config.speed.min) + config.speed.min;
            const angle = Math.random() * Math.PI * 2;
            
            particle.style.cssText = `
                position: fixed;
                width: ${size}px;
                height: ${size}px;
                background: ${color};
                border-radius: 50%;
                left: ${x}px;
                top: ${y}px;
                pointer-events: none;
                z-index: 9999;
            `;
            
            document.body.appendChild(particle);
            
            // Animação
            particle.animate([
                {
                    transform: `translate(0, 0) scale(1)`,
                    opacity: 1
                },
                {
                    transform: `translate(${Math.cos(angle) * speed * 100}px, ${Math.sin(angle) * speed * 100}px) scale(0)`,
                    opacity: 0
                }
            ], {
                duration: 1000,
                easing: 'ease-out'
            });
            
            // Remover após animação
            setTimeout(() => particle.remove(), 1000);
        }
    }

    createConfetti(element, options = {}) {
        const defaults = {
            count: 100,
            colors: ['#4F46E5', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
            shapes: ['circle', 'square', 'triangle'],
            size: { min: 5, max: 15 }
        };
        
        const config = { ...defaults, ...options };
        const rect = element.getBoundingClientRect();
        
        for (let i = 0; i < config.count; i++) {
            const confetti = document.createElement('div');
            const shape = config.shapes[Math.floor(Math.random() * config.shapes.length)];
            const size = Math.random() * (config.size.max - config.size.min) + config.size.min;
            const color = config.colors[Math.floor(Math.random() * config.colors.length)];
            const x = rect.left + Math.random() * rect.width;
            const y = rect.top;
            
            confetti.className = 'confetti';
            
            let shapeStyle = '';
            switch (shape) {
                case 'circle':
                    shapeStyle = 'border-radius: 50%';
                    break;
                case 'square':
                    shapeStyle = 'border-radius: 2px';
                    break;
                case 'triangle':
                    shapeStyle = 'clip-path: polygon(50% 0%, 0% 100%, 100% 100%)';
                    break;
            }
            
            confetti.style.cssText = `
                position: fixed;
                width: ${size}px;
                height: ${size}px;
                background: ${color};
                left: ${x}px;
                top: ${y}px;
                ${shapeStyle}
                pointer-events: none;
                z-index: 9999;
                transform: rotate(0deg);
            `;
            
            document.body.appendChild(confetti);
            
            // Animação
            const animation = confetti.animate([
                {
                    transform: `translate(0, 0) rotate(0deg)`,
                    opacity: 1
                },
                {
                    transform: `translate(${(Math.random() - 0.5) * 200}px, ${window.innerHeight}px) rotate(${Math.random() * 720}deg)`,
                    opacity: 0
                }
            ], {
                duration: 2000 + Math.random() * 1000,
                easing: 'cubic-bezier(0.1, 0.8, 0.3, 1)'
            });
            
            animation.onfinish = () => confetti.remove();
        }
    }

    createTypingEffect(element, text, options = {}) {
        const defaults = {
            speed: 50,
            cursor: '|',
            cursorBlink: true
        };
        
        const config = { ...defaults, ...options };
        let i = 0;
        
        element.textContent = '';
        
        if (config.cursorBlink) {
            const cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            cursor.textContent = config.cursor;
            cursor.style.animation = 'blink 1s infinite';
            element.appendChild(cursor);
        }
        
        const typeChar = () => {
            if (i < text.length) {
                element.insertBefore(document.createTextNode(text.charAt(i)), element.lastChild);
                i++;
                setTimeout(typeChar, config.speed);
            } else if (config.cursorBlink) {
                // Remover cursor após terminar
                setTimeout(() => {
                    const cursor = element.querySelector('.typing-cursor');
                    if (cursor) cursor.remove();
                }, 1000);
            }
        };
        
        typeChar();
    }

    createCounterAnimation(element, target, options = {}) {
        const defaults = {
            duration: 2000,
            separator: '.',
            prefix: '',
            suffix: '',
            easing: 'easeOutExpo'
        };
        
        const config = { ...defaults, ...options };
        const start = 0;
        const startTime = performance.now();
        
        const easeOutExpo = (t) => t === 1 ? 1 : 1 - Math.pow(2, -10 * t);
        
        const updateCounter = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / config.duration, 1);
            const eased = easeOutExpo(progress);
            const current = Math.floor(eased * target);
            
            element.textContent = config.prefix + 
                current.toLocaleString('pt-MZ').replace(',', config.separator) + 
                config.suffix;
            
            if (progress < 1) {
                requestAnimationFrame(updateCounter);
            }
        };
        
        requestAnimationFrame(updateCounter);
    }

    // ============================================================================
    // ANIMATION CONTROLS
    // ============================================================================
    pauseAnimations() {
        document.querySelectorAll('*').forEach(element => {
            const animations = element.getAnimations();
            animations.forEach(animation => animation.pause());
        });
    }

    resumeAnimations() {
        document.querySelectorAll('*').forEach(element => {
            const animations = element.getAnimations();
            animations.forEach(animation => animation.play());
        });
    }

    cancelAnimations() {
        document.querySelectorAll('*').forEach(element => {
            const animations = element.getAnimations();
            animations.forEach(animation => animation.cancel());
        });
    }

    getAnimationState(element) {
        const animations = element.getAnimations();
        return {
            playing: animations.some(a => a.playState === 'running'),
            paused: animations.some(a => a.playState === 'paused'),
            finished: animations.some(a => a.playState === 'finished'),
            pending: animations.some(a => a.playState === 'pending')
        };
    }
}

// Inicializar gerenciador de animações
const animationManager = new AnimationManager();

// Adicionar estilos CSS para animações
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    @keyframes blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0; }
    }
    
    .typing-cursor {
        display: inline-block;
        margin-left: 2px;
    }
    
    .particle, .confetti {
        will-change: transform, opacity;
    }
    
    .animated {
        animation-fill-mode: both;
    }
    
    .sticky-active {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 1000;
        animation: slideDown 0.3s ease-out;
    }
    
    @keyframes slideDown {
        from {
            transform: translateY(-100%);
        }
        to {
            transform: translateY(0);
        }
    }
`;

document.head.appendChild(style);

// Expor para uso global
window.AnimationManager = animationManager;