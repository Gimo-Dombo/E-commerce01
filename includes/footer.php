<?php
// includes/footer.php
?>
<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <!-- Company Info -->
            <div class="footer-col">
                <div class="footer-logo">
                    <div class="logo-icon">
                        <i class="fas fa-store-alt"></i>
                    </div>
                    <div class="logo-text">
                        <h3>Xhalunga Inc.</h3>
                        <p>Marketplace Moçambicano</p>
                    </div>
                </div>
                <p class="footer-description">
                    Plataforma líder de comércio eletrônico em Moçambique, conectando compradores e vendedores em todo o país.
                </p>
                <div class="developer-info">
                    <h4>Desenvolvido por:</h4>
                    <p><strong>Gimo Dombo</strong></p>
                    <div class="developer-contacts">
                        <a href="mailto:dombo1gimo@gmail.com"><i class="fas fa-envelope"></i> dombo1gimo@gmail.com</a>
                        <a href="https://wa.me/258848860487"><i class="fab fa-whatsapp"></i> +258 84 886 0487</a>
                    </div>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="footer-col">
                <h4>Links Rápidos</h4>
                <ul class="footer-links">
                    <li><a href="sobre.php">Sobre Nós</a></li>
                    <li><a href="contato.php">Contato</a></li>
                    <li><a href="faq.php">FAQ</a></li>
                    <li><a href="blog.php">Blog</a></li>
                    <li><a href="carreiras.php">Carreiras</a></li>
                </ul>
            </div>

            <!-- Customer Service -->
            <div class="footer-col">
                <h4>Serviço ao Cliente</h4>
                <ul class="footer-links">
                    <li><a href="ajuda.php">Central de Ajuda</a></li>
                    <li><a href="envio.php">Política de Envio</a></li>
                    <li><a href="devolucoes.php">Devoluções</a></li>
                    <li><a href="privacidade.php">Privacidade</a></li>
                    <li><a href="termos.php">Termos de Uso</a></li>
                </ul>
            </div>

            <!-- Payment Methods -->
            <div class="footer-col">
                <h4>Pagamentos Aceitos</h4>
                <div class="payment-methods">
                    <div class="payment-icon">
                        <i class="fas fa-mobile-alt"></i>
                        <span>M-Pesa</span>
                    </div>
                    <div class="payment-icon">
                        <i class="fas fa-university"></i>
                        <span>e-Mola</span>
                    </div>
                    <div class="payment-icon">
                        <i class="fab fa-cc-visa"></i>
                        <span>Visa</span>
                    </div>
                    <div class="payment-icon">
                        <i class="fab fa-cc-mastercard"></i>
                        <span>Mastercard</span>
                    </div>
                    <div class="payment-icon">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Dinheiro</span>
                    </div>
                </div>

                <div class="newsletter">
                    <h4>Newsletter</h4>
                    <p>Receba as melhores ofertas primeiro</p>
                    <form id="newsletterForm" method="POST" action="includes/newsletter_subscribe.php">
                        <input type="email" name="email" placeholder="Seu email" required>
                        <button type="submit">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="footer-bottom-content">
                <div class="copyright">
                    <p>&copy; <?php echo date('Y'); ?> Xhalunga Inc. Todos os direitos reservados.</p>
                    <p>Desenvolvido por Gimo Dombo | dombo1gimo@gmail.com | +258 84 886 0487</p>
                </div>
                <div class="footer-badges">
                    <span class="badge secure">
                        <i class="fas fa-lock"></i>
                        Site Seguro
                    </span>
                    <span class="badge ssl">
                        <i class="fas fa-shield-alt"></i>
                        SSL
                    </span>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Modals -->
<!-- Auth Modal -->
<div class="modal" id="authModal">
    <div class="modal-content auth-modal">
        <button class="close-modal">&times;</button>
        <div class="auth-tabs">
            <button class="auth-tab active" data-tab="login">Entrar</button>
            <button class="auth-tab" data-tab="register">Registrar</button>
        </div>
        
        <div class="auth-content">
            <!-- Login Form -->
            <form id="loginForm" class="auth-form active" method="POST" action="includes/login_handler.php">
                <div class="form-group">
                    <label for="loginEmail">Email</label>
                    <input type="email" id="loginEmail" name="email" required>
                </div>
                <div class="form-group">
                    <label for="loginPassword">Senha</label>
                    <input type="password" id="loginPassword" name="senha" required>
                </div>
                <div class="form-options">
                    <label class="checkbox">
                        <input type="checkbox" name="remember">
                        <span>Lembrar-me</span>
                    </label>
                    <a href="esqueci-senha.php" class="forgot-password">Esqueci a senha</a>
                </div>
                <button type="submit" class="btn-primary btn-block">Entrar</button>
            </form>

            <!-- Register Form -->
            <form id="registerForm" class="auth-form" method="POST" action="includes/register_handler.php">
                <div class="form-group">
                    <label for="registerName">Nome Completo</label>
                    <input type="text" id="registerName" name="nome_completo" required>
                </div>
                <div class="form-group">
                    <label for="registerEmail">Email</label>
                    <input type="email" id="registerEmail" name="email" required>
                </div>
                <div class="form-group">
                    <label for="registerPhone">Telefone</label>
                    <input type="tel" id="registerPhone" name="telefone">
                </div>
                <div class="form-group">
                    <label for="registerPassword">Senha</label>
                    <input type="password" id="registerPassword" name="senha" required>
                </div>
                <div class="form-group">
                    <label for="registerConfirm">Confirmar Senha</label>
                    <input type="password" id="registerConfirm" name="confirmar_senha" required>
                </div>
                <div class="form-group">
                    <label class="checkbox">
                        <input type="checkbox" name="tipo_usuario" value="vendedor">
                        <span>Quero ser vendedor</span>
                    </label>
                </div>
                <button type="submit" class="btn-primary btn-block">Registrar</button>
            </form>
        </div>
    </div>
</div>

<!-- Quick Cart -->
<div class="quick-cart" id="quickCart">
    <div class="cart-header">
        <h3>Carrinho de Compras</h3>
        <button class="close-cart">&times;</button>
    </div>
    <div class="cart-items" id="cartItems">
        <!-- Itens do carrinho carregados via JavaScript -->
    </div>
    <div class="cart-footer">
        <div class="cart-total">
            <span>Total:</span>
            <span class="total-amount">MT 0.00</span>
        </div>
        <a href="carrinho.php" class="btn-primary btn-block">Ver Carrinho</a>
        <a href="checkout.php" class="btn-secondary btn-block">Finalizar Compra</a>
    </div>
</div>

<!-- Back to Top -->
<button class="back-to-top" id="backToTop">
    <i class="fas fa-arrow-up"></i>
</button>