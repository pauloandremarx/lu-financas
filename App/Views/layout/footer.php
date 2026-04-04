<footer class="bg-gray-800 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <p class="text-center text-sm">
            &copy; <?= date('Y') ?> Todos os direitos reservados.
            <span class="mx-2 text-gray-400">|</span>
            <span class="text-gray-300">Versão <?= htmlspecialchars($_ENV['APP_VERSION'] ?? '2.34', ENT_QUOTES, 'UTF-8') ?></span>
        </p>
    </div>
</footer>
