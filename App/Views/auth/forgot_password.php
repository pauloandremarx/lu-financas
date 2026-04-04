<?php
$message = $this->getFlashModal('message') ?? '';
?>

<?= $this->layout('layout/base', ['title' => 'Esqueceu a senha']) ?>

<?= $this->start('mainContent') ?>
<section class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 py-12 px-4 sm:px-6 lg:px-8 flex items-center justify-center">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-gray-900 mb-2">Esqueceu sua senha?</h2>
            <p class="text-gray-600 text-base">Informe seu email para receber o link de redefinição</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="mb-6 bg-blue-100 border-l-4 border-blue-500 p-4 rounded">
                <p class="text-blue-700 font-semibold text-sm"><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-lg p-8">
            <form action="<?= $this->path_for('password.email') ?>" method="POST" class="space-y-6" novalidate>
                <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-800 mb-2">Email</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="w-full px-4 py-3 bg-gray-50 border-2 border-gray-300 rounded-lg text-gray-900 text-base placeholder-gray-500 focus:outline-none focus:border-blue-500 focus:bg-white transition-all duration-200"
                        placeholder="seu@email.com"
                        required
                        autocomplete="email"
                        maxlength="255">
                </div>
                <button
                    type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg text-base transition-all duration-200">
                    Enviar link
                </button>
            </form>
            <p class="mt-6 text-center text-sm text-gray-600">
                <a href="<?= $this->path_for('login') ?>" class="text-blue-600 hover:text-blue-700 font-semibold">Voltar para login</a>
            </p>
        </div>
    </div>
</section>
<?= $this->end() ?>
