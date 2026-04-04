<?php
$message = $message ?? '';
$error = $error ?? '';
$success = $success ?? '';
$errors = $errors ?? [];
$oldName = $oldName ?? '';
$oldEmail = $oldEmail ?? '';
?>

<?= $this->layout('layout/base', ['title' => $title ?? 'Registro']) ?>

<!-- Main Content -->
<?= $this->start('mainContent') ?>
<section class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 py-12 px-4 sm:px-6 lg:px-8 flex items-center justify-center">
    <div class="w-full max-w-md">
        <!-- Header -->
        <div class="text-center mb-8">
            <h2 class="text-4xl font-bold text-gray-900 mb-2">Bem-vindo!</h2>
            <p class="text-gray-600 text-base">Crie sua conta para continuar</p>
        </div>

        <!-- Alerts -->
        <?php if (!empty($error)): ?>
            <div class="mb-6 bg-red-100 border-l-4 border-red-500 p-4 rounded">
                <p class="text-red-700 font-semibold text-sm"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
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
            <form action="<?= $this->path_for('register.store') ?>" method="POST" class="space-y-6" novalidate>
                <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <!-- Nome Field -->
                <div>
                    <label for="name" class="block text-sm font-semibold text-gray-800 mb-2">Nome Completo</label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="<?= htmlspecialchars($oldName, ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 text-base placeholder-gray-500 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200 <?= isset($errors['name']) ? 'border-red-500 focus:border-red-500' : '' ?>"
                        placeholder="Seu nome completo"
                        required
                        maxlength="255">
                    <?php if (isset($errors['name'])): ?>
                        <p class="mt-2 text-sm text-red-600 font-medium"><?= htmlspecialchars($errors['name']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Email Field -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-800 mb-2">Email</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 text-base placeholder-gray-500 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200 <?= isset($errors['email']) ? 'border-red-500 focus:border-red-500' : '' ?>"
                        placeholder="seu@email.com"
                        required
                        maxlength="255">
                    <?php if (isset($errors['email'])): ?>
                        <p class="mt-2 text-sm text-red-600 font-medium"><?= htmlspecialchars($errors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Password Field -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-800 mb-2">Senha</label>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 text-base placeholder-gray-500 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200 <?= isset($errors['password']) ? 'border-red-500 focus:border-red-500' : '' ?>"
                        placeholder="Mínimo 6 caracteres"
                        required
                        maxlength="255">
                    <?php if (isset($errors['password'])): ?>
                        <p class="mt-2 text-sm text-red-600 font-medium"><?= htmlspecialchars($errors['password']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Password Confirmation Field -->
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-gray-800 mb-2">Confirmar Senha</label>
                    <input
                        type="password"
                        name="password_confirmation"
                        id="password_confirmation"
                        class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 text-base placeholder-gray-500 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200 <?= isset($errors['password_confirmation']) ? 'border-red-500 focus:border-red-500' : '' ?>"
                        placeholder="Confirme sua senha"
                        required
                        maxlength="255">
                    <?php if (isset($errors['password_confirmation'])): ?>
                        <p class="mt-2 text-sm text-red-600 font-medium"><?= htmlspecialchars($errors['password_confirmation']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Submit Button -->
                <button
                    type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg text-base transition-all duration-200 transform hover:shadow-lg active:scale-95 mt-2 disabled:opacity-50 disabled:cursor-not-allowed"
                    id="submitBtn">
                    Registrar
                </button>
            </form>

            <!-- Divider -->
            <div class="my-6 flex items-center gap-3">
                <div class="flex-grow border-t border-gray-300"></div>
                <span class="text-gray-500 text-sm font-medium">Já tem uma conta?</span>
                <div class="flex-grow border-t border-gray-300"></div>
            </div>

            <!-- Login Link -->
            <a href="<?= $this->path_for('login') ?>" class="w-full block text-center px-4 py-3 border-2 border-blue-600 text-blue-600 font-bold rounded-lg text-base hover:bg-blue-50 transition-all duration-200">
                Entrar
            </a>
        </div>

        <!-- Footer Text -->
        <p class="mt-6 text-center text-sm text-gray-600">
            Ao se registrar, você concorda com nossos <a href="#" class="text-blue-600 hover:text-blue-700 font-semibold">Termos de Serviço</a>
        </p>
    </div>
</section>
<?= $this->end() ?>

<!-- Javascript Footer -->
<?= $this->start('javascript_footer') ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('form');
        const submitBtn = document.getElementById('submitBtn');

        if (form) {
            form.addEventListener('submit', function(e) {
                const name = document.getElementById('name').value.trim();
                const email = document.getElementById('email').value.trim();
                const password = document.getElementById('password').value;
                const passwordConfirmation = document.getElementById('password_confirmation').value;

                if (!name || !email || !password || !passwordConfirmation) {
                    e.preventDefault();
                    alert('Por favor, preencha todos os campos');
                    return false;
                }

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Registrando...';
                }
            });
        }

        <?php if (!empty($error)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Erro!',
                text: '<?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php elseif (!empty($success)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Sucesso!',
                text: '<?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php elseif (!empty($message)): ?>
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
