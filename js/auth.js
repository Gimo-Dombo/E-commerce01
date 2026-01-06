// auth.js - Funcionalidades principais de autenticação

// Configurações globais
const AuthConfig = {
    minPasswordLength: 8,
    maxPasswordLength: 128,
    passwordRequirements: {
        minLength: 8,
        requireUppercase: true,
        requireLowercase: true,
        requireNumbers: true,
        requireSpecial: true
    },
    sessionTimeout: 30 * 60 * 1000, // 30 minutos
    rememberMeDays: 30,
    recaptchaSiteKey: '6LcK7XUpAAAAAFk4XHj_oQEQT9nGm0f0I9w6xY0B'
};

// Classe AuthManager
class AuthManager {
    constructor() {
        this.currentStep = 1;
        this.totalSteps = 3;
        this.formData = new FormData();
        this.errors = [];
        this.recaptchaVerified = false;
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadSavedData();
        this.initRecaptcha();
        this.setupPasswordValidation();
        this.setupPhoneInput();
        this.setupDatePicker();
    }

    bindEvents() {
        // Navegação entre passos
        document.querySelectorAll('.btn-next').forEach(btn => {
            btn.addEventListener('click', (e) => this.nextStep());
        });

        document.querySelectorAll('.btn-prev').forEach(btn => {
            btn.addEventListener('click', (e) => this.prevStep());
        });

        // Submit do formulário
        const form = document.getElementById('registerForm');
        if (form) {
            form.addEventListener('submit', (e) => this.handleSubmit(e));
        }

        // Input de senha
        const passwordInput = document.getElementById('senha');
        if (passwordInput) {
            passwordInput.addEventListener('input', (e) => this.validatePassword(e.target.value));
        }

        // Input de telefone
        const phoneInput = document.getElementById('telefone');
        if (phoneInput) {
            phoneInput.addEventListener('input', (e) => this.formatPhoneNumber(e.target));
        }

        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(btn => {
            btn.addEventListener('click', (e) => this.togglePasswordVisibility(e.target));
        });
    }

    // Navegação entre passos
    nextStep() {
        if (this.validateCurrentStep()) {
            this.saveStepData();
            this.currentStep++;
            this.showStep(this.currentStep);
            this.updateProgressBar();
            this.scrollToTop();
        }
    }

    prevStep() {
        if (this.currentStep > 1) {
            this.currentStep--;
            this.showStep(this.currentStep);
            this.updateProgressBar();
            this.scrollToTop();
        }
    }

    showStep(step) {
        // Esconder todos os passos
        document.querySelectorAll('.form-step').forEach(el => {
            el.classList.remove('active');
            el.style.display = 'none';
        });

        // Mostrar passo atual
        const stepEl = document.getElementById('step' + step);
        if (stepEl) {
            stepEl.style.display = 'block';
            setTimeout(() => {
                stepEl.classList.add('active');
                this.focusFirstInput(stepEl);
            }, 10);
        }
    }

    validateCurrentStep() {
        const stepEl = document.getElementById('step' + this.currentStep);
        const inputs = stepEl.querySelectorAll('input[required], select[required], textarea[required]');
        
        this.clearErrors();
        let isValid = true;

        inputs.forEach(input => {
            if (!this.validateInput(input)) {
                isValid = false;
                this.showInputError(input, 'Este campo é obrigatório');
            } else {
                // Validações específicas
                if (input.type === 'email' && !this.isValidEmail(input.value)) {
                    isValid = false;
                    this.showInputError(input, 'Email inválido');
                }

                if (input.id === 'telefone' && !this.isValidPhone(input.value)) {
                    isValid = false;
                    this.showInputError(input, 'Número de telefone inválido');
                }

                if (input.id === 'confirmar_senha') {
                    const password = document.getElementById('senha')?.value;
                    if (password && input.value !== password) {
                        isValid = false;
                        this.showInputError(input, 'As senhas não coincidem');
                    }
                }
            }
        });

        return isValid;
    }

    validateInput(input) {
        if (input.type === 'checkbox') {
            return input.checked;
        }
        
        if (input.type === 'file') {
            return input.files.length > 0 || !input.hasAttribute('required');
        }
        
        return input.value.trim() !== '';
    }

    // Validação de email
    isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    // Validação de telefone
    isValidPhone(phone) {
        const cleaned = phone.replace(/\D/g, '');
        return cleaned.length >= 9;
    }

    // Validação de senha
    validatePassword(password) {
        const requirements = AuthConfig.passwordRequirements;
        const errors = [];

        if (password.length < requirements.minLength) {
            errors.push('Mínimo de 8 caracteres');
        }

        if (requirements.requireUppercase && !/[A-Z]/.test(password)) {
            errors.push('Pelo menos uma letra maiúscula');
        }

        if (requirements.requireLowercase && !/[a-z]/.test(password)) {
            errors.push('Pelo menos uma letra minúscula');
        }

        if (requirements.requireNumbers && !/\d/.test(password)) {
            errors.push('Pelo menos um número');
        }

        if (requirements.requireSpecial && !/[^A-Za-z0-9]/.test(password)) {
            errors.push('Pelo menos um caractere especial');
        }

        this.updatePasswordStrength(password);
        this.updatePasswordRequirements(errors);

        return errors.length === 0;
    }

    updatePasswordStrength(password) {
        const strengthBar = document.querySelector('.strength-bar .strength-fill');
        const strengthText = document.querySelector('.strength-text');
        
        if (!strengthBar || !strengthText) return;

        let strength = 0;
        if (password.length >= 8) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;

        const percent = (strength / 5) * 100;
        strengthBar.style.width = percent + '%';

        // Atualizar classe e texto
        strengthBar.className = 'strength-fill';
        if (strength <= 1) {
            strengthBar.classList.add('weak');
            strengthText.textContent = 'Força: Muito fraca';
        } else if (strength <= 2) {
            strengthBar.classList.add('fair');
            strengthText.textContent = 'Força: Fraca';
        } else if (strength <= 3) {
            strengthBar.classList.add('good');
            strengthText.textContent = 'Força: Razoável';
        } else if (strength <= 4) {
            strengthBar.classList.add('strong');
            strengthText.textContent = 'Força: Forte';
        } else {
            strengthBar.classList.add('excellent');
            strengthText.textContent = 'Força: Excelente';
        }
    }

    updatePasswordRequirements(errors) {
        document.querySelectorAll('.requirement').forEach(req => {
            const type = req.dataset.requirement;
            const icon = req.querySelector('i');
            const isMet = !errors.some(error => {
                if (type === 'length') return error.includes('8 caracteres');
                if (type === 'uppercase') return error.includes('maiúscula');
                if (type === 'lowercase') return error.includes('minúscula');
                if (type === 'number') return error.includes('número');
                if (type === 'special') return error.includes('caractere especial');
                return false;
            });

            req.classList.toggle('met', isMet);
            icon.className = isMet ? 'fas fa-check-circle' : 'fas fa-circle';
            icon.style.color = isMet ? '#28a745' : '#dc3545';
        });
    }

    // Formatar número de telefone
    formatPhoneNumber(input) {
        let value = input.value.replace(/\D/g, '');
        
        if (value.length > 9) {
            value = value.substring(0, 9);
        }
        
        if (value.length > 0) {
            value = value.replace(/(\d{2})(\d{3})(\d{4})/, '$1 $2 $3');
        }
        
        input.value = value;
    }

    // Setup de validação de senha
    setupPasswordValidation() {
        const passwordInput = document.getElementById('senha');
        const confirmInput = document.getElementById('confirmar_senha');
        
        if (passwordInput && confirmInput) {
            passwordInput.addEventListener('input', () => {
                this.validatePasswordMatch();
            });
            
            confirmInput.addEventListener('input', () => {
                this.validatePasswordMatch();
            });
        }
    }

    validatePasswordMatch() {
        const password = document.getElementById('senha')?.value;
        const confirm = document.getElementById('confirmar_senha')?.value;
        const matchDiv = document.getElementById('passwordMatch');
        
        if (!matchDiv) return;
        
        if (!password || !confirm) {
            matchDiv.innerHTML = '';
            return;
        }
        
        if (password === confirm) {
            matchDiv.innerHTML = '<span class="success-text"><i class="fas fa-check-circle"></i> As senhas coincidem</span>';
        } else {
            matchDiv.innerHTML = '<span class="error-text"><i class="fas fa-times-circle"></i> As senhas não coincidem</span>';
        }
    }

    // Setup de input de telefone
    setupPhoneInput() {
        const phoneInput = document.getElementById('telefone');
        if (phoneInput) {
            phoneInput.addEventListener('keydown', (e) => {
                // Permitir apenas números e teclas de controle
                if (!/[\d\b\t\n]/.test(e.key) && 
                    !e.key.includes('Arrow') && 
                    e.key !== 'Delete' && 
                    e.key !== 'Backspace') {
                    e.preventDefault();
                }
            });
        }
    }

    // Setup de datepicker
    setupDatePicker() {
        const dateInput = document.getElementById('data_nascimento');
        if (dateInput) {
            // Configurar data máxima (18 anos atrás)
            const today = new Date();
            const maxDate = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
            dateInput.max = maxDate.toISOString().split('T')[0];
            
            // Configurar data mínima (100 anos atrás)
            const minDate = new Date(today.getFullYear() - 100, today.getMonth(), today.getDate());
            dateInput.min = minDate.toISOString().split('T')[0];
        }
    }

    // Manipulação de erros
    showInputError(input, message) {
        input.classList.add('error');
        
        let errorDiv = input.parentElement.querySelector('.error-message');
        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.className = 'error-message';
            input.parentElement.appendChild(errorDiv);
        }
        
        errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        this.errors.push({ input, message });
    }

    clearErrors() {
        this.errors.forEach(error => {
            error.input.classList.remove('error');
            const errorDiv = error.input.parentElement.querySelector('.error-message');
            if (errorDiv) {
                errorDiv.remove();
            }
        });
        this.errors = [];
    }

    // Atualizar barra de progresso
    updateProgressBar() {
        document.querySelectorAll('.progress-step').forEach((step, index) => {
            if (index < this.currentStep) {
                step.classList.add('active');
            } else {
                step.classList.remove('active');
            }
        });
    }

    // Salvar dados do passo atual
    saveStepData() {
        const stepEl = document.getElementById('step' + this.currentStep);
        const inputs = stepEl.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            if (input.name && input.type !== 'password') {
                this.formData.set(input.name, input.value);
            }
        });
        
        this.saveToLocalStorage();
    }

    saveToLocalStorage() {
        const data = {};
        this.formData.forEach((value, key) => {
            data[key] = value;
        });
        localStorage.setItem('registration_data', JSON.stringify(data));
    }

    loadSavedData() {
        const savedData = localStorage.getItem('registration_data');
        if (savedData) {
            const data = JSON.parse(savedData);
            Object.keys(data).forEach(key => {
                const input = document.querySelector(`[name="${key}"]`);
                if (input && input.type !== 'password') {
                    input.value = data[key];
                }
            });
        }
    }

    // Inicializar Recaptcha
    initRecaptcha() {
        if (typeof grecaptcha !== 'undefined') {
            grecaptcha.ready(() => {
                grecaptcha.execute(AuthConfig.recaptchaSiteKey, { action: 'register' })
                    .then(token => {
                        document.getElementById('recaptchaToken').value = token;
                        this.recaptchaVerified = true;
                        this.enableSubmitButton();
                    })
                    .catch(error => {
                        console.error('Recaptcha error:', error);
                    });
            });
        }
    }

    // Habilitar botão de submit
    enableSubmitButton() {
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('disabled');
        }
    }

    // Manipular submit do formulário
    handleSubmit(e) {
        e.preventDefault();
        
        if (!this.validateCurrentStep()) {
            this.showAlert('Por favor, corrija os erros no formulário', 'error');
            return;
        }
        
        if (!this.recaptchaVerified) {
            this.showAlert('Por favor, complete a verificação de segurança', 'warning');
            return;
        }
        
        const terms = document.getElementById('termos');
        if (terms && !terms.checked) {
            this.showAlert('Você deve aceitar os termos e condições', 'warning');
            return;
        }
        
        // Validar senha
        const password = document.getElementById('senha')?.value;
        if (password && !this.validatePassword(password)) {
            this.showAlert('A senha não atende aos requisitos mínimos', 'error');
            return;
        }
        
        // Mostrar loading
        this.showLoading();
        
        // Enviar formulário
        this.submitForm();
    }

    submitForm() {
        const form = document.getElementById('registerForm');
        const formData = new FormData(form);
        
        fetch(form.action, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            this.hideLoading();
            
            if (data.success) {
                this.onSuccess(data);
            } else {
                this.onError(data.errors || data.message);
            }
        })
        .catch(error => {
            this.hideLoading();
            this.onError('Erro de conexão. Tente novamente.');
        });
    }

    onSuccess(data) {
        // Limpar dados salvos
        localStorage.removeItem('registration_data');
        
        // Mostrar mensagem de sucesso
        this.showAlert('Conta criada com sucesso!', 'success');
        
        // Redirecionar após delay
        setTimeout(() => {
            window.location.href = data.redirect || 'login.php?registered=1';
        }, 2000);
    }

    onError(errors) {
        if (Array.isArray(errors)) {
            errors.forEach(error => {
                const input = document.querySelector(`[name="${error.field}"]`);
                if (input) {
                    this.showInputError(input, error.message);
                }
            });
        } else {
            this.showAlert(errors, 'error');
        }
    }

    // Utilidades de UI
    showAlert(message, type = 'info') {
        // Implementar sistema de alertas
        alert(`${type}: ${message}`);
    }

    showLoading() {
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
        }
    }

    hideLoading() {
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }
    }

    scrollToTop() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    focusFirstInput(container) {
        const firstInput = container.querySelector('input, select, textarea');
        if (firstInput) {
            firstInput.focus();
        }
    }

    togglePasswordVisibility(button) {
        const input = button.closest('.input-with-icon').querySelector('input');
        const icon = button.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'fas fa-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'fas fa-eye';
        }
    }
}

// Inicializar quando o DOM estiver pronto
document.addEventListener('DOMContentLoaded', () => {
    window.authManager = new AuthManager();
    
    // Inicializar outras funcionalidades
    initSocialLogin();
    initFileUploads();
    initModals();
    initAnimations();
});

// Social Login
function initSocialLogin() {
    document.querySelectorAll('.btn-social').forEach(btn => {
        btn.addEventListener('click', function() {
            const provider = this.classList.contains('btn-google') ? 'google' :
                           this.classList.contains('btn-facebook') ? 'facebook' :
                           this.classList.contains('btn-apple') ? 'apple' : 'microsoft';
            
            socialLogin(provider);
        });
    });
}

function socialLogin(provider) {
    // Mostrar loading
    showLoading();
    
    // Redirecionar para endpoint de login social
    window.location.href = `includes/social_login.php?provider=${provider}`;
}

// Upload de arquivos
function initFileUploads() {
    document.querySelectorAll('.file-input').forEach(input => {
        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = this.parentElement.querySelector('.file-preview');
            
            if (file) {
                if (!file.type.startsWith('image/')) {
                    alert('Por favor, selecione apenas imagens');
                    this.value = '';
                    return;
                }
                
                if (file.size > 2 * 1024 * 1024) {
                    alert('A imagem deve ter no máximo 2MB');
                    this.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(event) {
                    preview.innerHTML = `
                        <div class="preview-item">
                            <img src="${event.target.result}" alt="Preview">
                            <button type="button" class="remove-file">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    `;
                    
                    // Adicionar evento para remover
                    preview.querySelector('.remove-file').addEventListener('click', () => {
                        preview.innerHTML = '';
                        input.value = '';
                    });
                };
                reader.readAsDataURL(file);
            }
        });
    });
}

// Modais
function initModals() {
    // Termos e privacidade
    document.querySelectorAll('.terms-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const modalId = this.textContent.includes('Termos') ? 'termsModal' : 'privacyModal';
            showModal(modalId);
        });
    });
    
    // Fechar modais
    document.querySelectorAll('.close-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            modal.style.display = 'none';
        });
    });
    
    // Fechar ao clicar fora
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            e.target.style.display = 'none';
        }
    });
}

function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'flex';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
    }
}

// Animações
function initAnimations() {
    // Observador de interseção para animações scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animated');
            }
        });
    }, { threshold: 0.1 });
    
    // Observar elementos com data-animate
    document.querySelectorAll('[data-animate]').forEach(el => {
        observer.observe(el);
    });
}

// Funções utilitárias globais
function showLoading(selector = 'body') {
    const element = document.querySelector(selector);
    if (element) {
        element.classList.add('loading');
    }
}

function hideLoading(selector = 'body') {
    const element = document.querySelector(selector);
    if (element) {
        element.classList.remove('loading');
    }
}

function formatCurrency(value) {
    return new Intl.NumberFormat('pt-MZ', {
        style: 'currency',
        currency: 'MZN'
    }).format(value);
}

function formatDate(date) {
    return new Intl.DateTimeFormat('pt-MZ').format(new Date(date));
}

// Polyfills para funcionalidades antigas
if (!String.prototype.trim) {
    String.prototype.trim = function() {
        return this.replace(/^\s+|\s+$/g, '');
    };
}

// Exportar para uso global
window.AuthManager = AuthManager;
window.authUtils = {
    isValidEmail: (email) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email),
    isValidPhone: (phone) => phone.replace(/\D/g, '').length >= 9,
    formatPhone: (phone) => phone.replace(/(\d{2})(\d{3})(\d{4})/, '$1 $2 $3'),
    showAlert: (message, type) => alert(`${type}: ${message}`)
};