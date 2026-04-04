<?php
// Recupera mensagens Flash - TUDO COMO STRING
$message = isset($message) && !empty($message) ? (is_array($message) ? implode(', ', $message) : trim((string)$message)) : '';
$error = isset($error) && !empty($error) ? (is_array($error) ? implode(', ', $error) : trim((string)$error)) : '';
$success = isset($success) && !empty($success) ? (is_array($success) ? implode(', ', $success) : trim((string)$success)) : '';
$exception = isset($exception) ? $exception : null;

// Remove qualquer texto de tipo que possa estar junto
$error = str_replace([', success', ', error', ', danger'], '', $error);
$message = str_replace([', success', ', error', ', danger'], '', $message);
$success = str_replace([', success', ', error', ', danger'], '', $success);

// Prioriza dados vindos do error handler
$error_title = isset($errorTitle) && !empty($errorTitle) ? trim((string)$errorTitle) : 'Oops! Algo deu errado';
$error_message = isset($errorMessage) && !empty($errorMessage)
    ? trim((string)$errorMessage)
    : (!empty($error) ? $error : (!empty($message) ? $message : 'Ocorreu um erro inesperado'));
$error_code = isset($errorCode) && $errorCode !== '' ? (string)$errorCode : '500';
$error_reference = isset($errorReference) && $errorReference !== '' ? (string)$errorReference : strtoupper(substr(hash('sha256', $error_message), 0, 12));
$request_uri = isset($requestUri) ? (string)$requestUri : '';
$request_method = isset($requestMethod) ? (string)$requestMethod : '';

// Verifica o ambiente
$is_dev = isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'development';
?>

<?= $this->layout('layout/base', ['title' => 'Erro ' . $error_code]) ?>

<!-- Main Content -->
<?= $this->start('mainContent') ?>
<section class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 py-12 px-4 sm:px-6 lg:px-8 flex items-center justify-center">
    <div class="w-full max-w-2xl">
        <!-- Header -->
        <div class="text-center mb-8">
            <svg class="w-16 h-16 mx-auto text-red-500 mb-4" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
            </svg>
            <h2 class="text-4xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($error_title) ?></h2>
            <p class="text-gray-600 text-base"><?= htmlspecialchars($error_message) ?></p>
        </div>

        <!-- Error Card -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-6">
            <!-- Error Message -->
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
                <p class="text-red-700 font-semibold text-base"><?= htmlspecialchars($error_message) ?></p>
            </div>

            <div class="mb-6 bg-gray-50 border border-gray-200 p-4 rounded">
                <p class="text-sm text-gray-700"><strong>Código:</strong> <?= htmlspecialchars($error_code) ?></p>
                <p class="text-sm text-gray-700"><strong>Referência:</strong> <?= htmlspecialchars($error_reference) ?></p>
                <?php if ($request_method !== '' || $request_uri !== ''): ?>
                    <p class="text-sm text-gray-700"><strong>Requisição:</strong> <?= htmlspecialchars(trim($request_method . ' ' . $request_uri)) ?></p>
                <?php endif; ?>
            </div>

            <!-- Development Details -->
            <?php if ($is_dev && $exception): ?>
                <div class="mb-6 bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded">
                    <h3 class="text-yellow-800 font-bold mb-3">🔧 Detalhes do Erro (Desenvolvimento)</h3>

                    <div class="space-y-2 text-sm text-yellow-800">
                        <div class="bg-white p-3 rounded border border-yellow-200">
                            <strong>Tipo:</strong><br>
                            <code class="text-xs bg-gray-100 p-1 rounded"><?= htmlspecialchars(get_class($exception)) ?></code>
                        </div>

                        <div class="bg-white p-3 rounded border border-yellow-200">
                            <strong>Mensagem:</strong><br>
                            <code class="text-xs bg-gray-100 p-1 rounded overflow-auto block"><?= htmlspecialchars(is_string($exception->getMessage()) ? $exception->getMessage() : 'N/A') ?></code>
                        </div>

                        <div class="bg-white p-3 rounded border border-yellow-200">
                            <strong>Linha:</strong><br>
                            <code class="text-xs bg-gray-100 p-1 rounded"><?= $exception->getLine() ?></code>
                        </div>

                        <div class="bg-white p-3 rounded border border-yellow-200">
                            <strong>Stack Trace:</strong><br>
                            <pre class="text-xs bg-gray-100 p-2 rounded overflow-auto max-h-48"><?= htmlspecialchars($exception->getTraceAsString()) ?></pre>
                        </div>
                    </div>
                </div>
            <?php elseif ($is_dev): ?>
                <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                    <p class="text-blue-700 font-semibold">ℹ️ Nenhuma exceção fornecida. Verifique os logs.</p>
                </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="flex gap-4 mt-8">
                <a href="<?= $this->path_for('home') ?? '/' ?>" class="flex-1 text-center bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition-all duration-200 transform hover:shadow-lg">
                    Voltar para Home
                </a>
                <button onclick="history.back()" class="flex-1 text-center bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-4 rounded-lg transition-all duration-200 transform hover:shadow-lg">
                    Voltar
                </button>
            </div>
        </div>

        <!-- Support Info -->
        <div class="text-center text-sm text-gray-600">
            <p>Se o problema persistir, <a href="mailto:suporte@financas.com" class="text-blue-600 hover:text-blue-700 font-semibold">entre em contato com o suporte</a></p>
        </div>
    </div>
</section>
<?= $this->end() ?>

<!-- Javascript Footer -->
<?= $this->start('javascript_footer') ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        <?php if (!empty($error) || !empty($message)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Erro!',
                text: '<?= addslashes($error_message) ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php elseif (!empty($success)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Sucesso!',
                text: '<?= addslashes($success) ?>',
                confirmButtonColor: '#2563eb'
            });
        <?php endif; ?>
    });
</script>
<?= $this->end() ?>
