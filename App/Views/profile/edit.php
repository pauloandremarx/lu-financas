<?php
$message = $this->getFlashModal('message') ?? '';
$error = $this->getFlashModal('error') ?? '';
$success = $this->getFlashModal('success') ?? '';
$csrfToken = $_SESSION['csrf_token'] ?? '';
?>

<?= $this->layout('layout/base', ['title' => 'Meu perfil']) ?>

<?= $this->start('mainContent') ?>
<section class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 py-12">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-4xl font-bold text-gray-900">Meu perfil</h1>
            <p class="mt-2 text-gray-600">Atualize seus dados e altere sua senha com segurança.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="mb-6 bg-blue-100 border-l-4 border-blue-500 p-4 rounded-lg">
                <p class="text-blue-700 font-semibold text-sm"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="mb-6 bg-red-100 border-l-4 border-red-500 p-4 rounded-lg">
                <p class="text-red-700 font-semibold text-sm"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="mb-6 bg-green-100 border-l-4 border-green-500 p-4 rounded-lg">
                <p class="text-green-700 font-semibold text-sm"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Dados do perfil</h2>
                <p class="text-gray-500 mb-6">Edite nome e email usados no login.</p>

                <form action="<?= $this->path_for('profile.update') ?>" method="POST" class="space-y-5">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <div>
                        <label for="name" class="block text-sm font-semibold text-gray-800 mb-2">Nome</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="<?= htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200"
                            maxlength="255"
                            required>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-gray-800 mb-2">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200"
                            maxlength="255"
                            required>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition-all duration-200">
                            Salvar perfil
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Alterar senha</h2>
                <p class="text-gray-500 mb-6">Use sua senha atual para definir uma nova senha.</p>

                <form action="<?= $this->path_for('profile.password.update') ?>" method="POST" class="space-y-5">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <div>
                        <label for="current_password" class="block text-sm font-semibold text-gray-800 mb-2">Senha atual</label>
                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200"
                            maxlength="255"
                            required>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-800 mb-2">Nova senha</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200"
                            maxlength="255"
                            required>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-gray-800 mb-2">Confirmar nova senha</label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200"
                            maxlength="255"
                            required>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-lg transition-all duration-200">
                            Atualizar senha
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
<?= $this->end() ?>
