<?php
//lufinancas-login
$message = $this->getFlashModal('message') ?? '';
$error = $this->getFlashModal('error') ?? '';
$success = $this->getFlashModal('success') ?? '';

// ============================================
// SEGURANÇA: Obter CSRF token da sessão
// ============================================
$csrf_token = $_SESSION['csrf_token'] ?? '';
?>

<?= $this->layout('layout/base', ['title' => 'Entrar']) ?>

<!-- Main Content -->
<?= $this->start('mainContent') ?>
<section class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 py-12 px-4 sm:px-6 lg:px-8 flex items-center justify-center">
    <div class="w-full max-w-md">
        <!-- Header -->
        <div class="text-center mb-8">
            <h2 class="text-4xl font-bold text-gray-900 mb-2">Bem-vindo de volta!</h2>
            <p class="text-gray-600 text-base">Faça login na sua conta</p>
        </div>

        <!-- Alerts -->
        <?php if (!empty($error)): ?>
            <div class="mb-6 bg-red-100 border-l-4 border-red-500 p-4 rounded">
                <p class="text-red-700 font-semibold text-sm"><?= htmlspecialchars(is_array($error) ? implode(', ', $error) : $error) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="mb-6 bg-green-100 border-l-4 border-green-500 p-4 rounded">
                <p class="text-green-700 font-semibold text-sm"><?= htmlspecialchars($success) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($message) && empty($error) && empty($success)): ?>
            <div class="mb-6 bg-blue-100 border-l-4 border-blue-500 p-4 rounded">
                <p class="text-blue-700 font-semibold text-sm"><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="bg-white rounded-xl shadow-lg p-8">
            <form action="<?= $this->path_for('login.store') ?>" method="POST" class="space-y-6" novalidate>

                <!-- ============================================
                     SEGURANÇA: CSRF Token
                     ============================================ -->
                <input type="hidden" name="_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

                <!-- Email Field -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-800 mb-2">Email</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 text-base placeholder-gray-500 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200"
                        placeholder="seu@email.com"
                        required
                        autocomplete="email"
                        maxlength="255"
                        spellcheck="false">
                    <small class="text-gray-500 text-xs mt-1 block">Seu endereço de email</small>
                </div>

                <!-- Password Field -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-800 mb-2">Senha</label>
                    <div class="relative">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 text-base placeholder-gray-500 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200 pr-12"
                            placeholder="Sua senha"
                            required
                            autocomplete="current-password"
                            maxlength="255">
                        <button
                            type="button"
                            id="togglePassword"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 transition-colors duration-200 focus:outline-none focus:text-blue-600"
                            aria-label="Mostrar/ocultar senha"
                            tabindex="0">
                            <svg id="eyeIcon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center gap-2">
                    <input
                        type="checkbox"
                        name="remember"
                        id="remember"
                        class="w-4 h-4 border-2 border-gray-300 rounded cursor-pointer text-blue-600 focus:outline-none"
                        value="1">
                    <label for="remember" class="text-sm text-gray-700 cursor-pointer">Lembrar-me neste dispositivo</label>
                </div>

                <!-- Submit Button -->
                <button
                    type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg text-base transition-all duration-200 transform hover:shadow-lg active:scale-95 mt-2 disabled:opacity-50 disabled:cursor-not-allowed"
                    id="submitBtn">
                    Entrar
                </button>
            </form>

            <!-- ============================================
                 SEGURANÇA: Link desabilitado (rota não existe)
                 ============================================ -->
            <p class="mt-6 text-center text-sm">
                <a href="<?= $this->path_for('password.request') ?>" class="text-blue-600 hover:text-blue-700 font-semibold">Esqueceu sua senha?</a>
            </p>
        </div>

        <!-- Footer Text -->
        <p class="mt-6 text-center text-sm text-gray-600">
            Ao entrar, você concorda com nossos <a href="#" class="text-blue-600 hover:text-blue-700 font-semibold">Termos de Serviço</a>
        </p>
    </div>
</section>
<?= $this->end() ?>

<!-- Javascript Footer -->
<?= $this->start('javascript_footer') ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // ============================================
        // SEGURANÇA: Toggle Password Visibility
        // ============================================
        const togglePasswordBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        if (togglePasswordBtn && passwordInput) {
            togglePasswordBtn.addEventListener('click', () => {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                eyeIcon.innerHTML = isPassword ?
                    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>' :
                    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>';
                togglePasswordBtn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            });

            // Toggle com Enter
            togglePasswordBtn.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    togglePasswordBtn.click();
                }
            });
        }

        // ============================================
        // SEGURANÇA: Validação de formulário
        // ============================================
        const form = document.querySelector('form');
        const submitBtn = document.getElementById('submitBtn');

        if (form) {
            form.addEventListener('submit', function(e) {
                // Validação básica client-side
                const email = document.getElementById('email').value.trim();
                const password = document.getElementById('password').value;

                if (!email || !password) {
                    e.preventDefault();
                    alert('Por favor, preencha todos os campos');
                    return false;
                }

                // Desabilitar botão durante envio
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Entrando...';
                }
            });
        }

        // ============================================
        // SEGURANÇA: SweetAlert para mensagens
        // ============================================
        <?php if ($error): ?>
            Swal.fire({
                icon: 'error',
                title: 'Erro!',
                text: '<?= htmlspecialchars(is_array($error) ? implode(', ', $error) : $error, ENT_QUOTES, 'UTF-8') ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php elseif ($success): ?>
            Swal.fire({
                icon: 'success',
                title: 'Sucesso!',
                text: '<?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php elseif ($message): ?>
            Swal.fire({
                icon: 'info',
                title: 'Informação!',
                text: '<?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php endif; ?>
    });
</script>
<?= $this->end() ?>
