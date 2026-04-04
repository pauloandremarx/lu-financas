<?php
$message = $this->getFlashModal('message');
$error = $this->getFlashModal('error');
$success = $this->getFlashModal('success');
?>

<?= $this->layout('layout/base') ?>

<?= $this->start('mainContent') ?>
<section class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav class="flex mb-6" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-2 text-base">
                <li class="inline-flex items-center">
                    <a href="<?= $this->path_for('admin') ?>" class="text-gray-600 hover:text-indigo-600 font-medium transition-colors duration-200 flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
                        </svg>
                        Admin
                    </a>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                        <a href="<?= $this->path_for('adm_financas') ?>" class="ml-1 text-gray-600 hover:text-indigo-600 font-medium transition-colors duration-200">Finanças</a>
                    </div>
                </li>
                <li aria-current="page">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                        <span class="ml-1 text-gray-500 font-medium"><?= isset($financa) && $financa ? 'Editar Finança' : 'Adicionar Finança' ?></span>
                    </div>
                </li>
            </ol>
        </nav>

        <!-- Header Card -->
        <div class="bg-white rounded-2xl shadow-lg p-8 mb-6 border border-gray-100">
            <div class="flex items-center space-x-4">
                <div class="bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl p-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-3xl font-bold text-gray-900"><?= isset($financa) && $financa ? 'Editar Finança' : 'Nova Finança' ?></h2>
                    <p class="text-gray-500 mt-1">Gerencie suas transações financeiras em Yen (¥)</p>
                </div>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 rounded-r-xl p-5 mb-6 shadow-md animate-pulse" role="alert">
                <div class="flex items-start">
                    <svg class="w-6 h-6 text-red-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <p class="font-bold text-red-800 text-lg">Erro</p>
                        <p class="text-red-700"><?= htmlspecialchars(is_array($error) ? implode(', ', $error) : $error) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="bg-green-50 border-l-4 border-green-500 rounded-r-xl p-5 mb-6 shadow-md" role="alert">
                <div class="flex items-start">
                    <svg class="w-6 h-6 text-green-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <p class="font-bold text-green-800 text-lg">Sucesso</p>
                        <p class="text-green-700"><?= htmlspecialchars($success) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($message && !$error && !$success): ?>
            <div class="bg-blue-50 border-l-4 border-blue-500 rounded-r-xl p-5 mb-6 shadow-md" role="alert">
                <div class="flex items-start">
                    <svg class="w-6 h-6 text-blue-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <p class="font-bold text-blue-800 text-lg">Informação</p>
                        <p class="text-blue-700"><?= htmlspecialchars($message) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form Card -->
        <form action="<?= $action_url ?>" method="POST" class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Nome do Cliente -->
                <div class="md:col-span-2">
                    <label for="nome_cliente" class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        Nome do Cliente
                    </label>
                    <input type="text" name="nome_cliente" id="nome_cliente" value="<?= htmlspecialchars($financa->nome_cliente ?? '') ?>"
                        class="block w-full border-2 border-gray-200 rounded-xl shadow-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-base py-3 px-4 transition-all duration-200 hover:border-gray-300"
                        placeholder="Ex: Tanaka Yuki" required>
                </div>

                <!-- Dívida -->
                <div>
                    <label for="divida" class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Valor (¥)
                    </label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 font-semibold">¥</span>
                        <input type="number" name="divida" id="divida" value="<?= isset($financa->divida) ? number_format($financa->divida, 0, '', '') : '0' ?>"
                            class="block w-full pl-10 border-2 border-gray-200 rounded-xl shadow-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-base py-3 px-4 transition-all duration-200 hover:border-gray-300"
                            placeholder="0" required>
                    </div>
                </div>

                <!-- Data -->
                <div>
                    <label for="data" class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        Data da Transação
                    </label>
                    <input type="date" name="data" id="data" value="<?= $financa->data ?? date('Y-m-d') ?>"
                        class="block w-full border-2 border-gray-200 rounded-xl shadow-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-base py-3 px-4 transition-all duration-200 hover:border-gray-300" required>
                </div>

                <!-- Status -->
                <div class="md:col-span-2">
                    <label for="pago" class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Status do Pagamento
                    </label>
                    <select name="pago" id="pago"
                        class="block w-full border-2 border-gray-200 rounded-xl shadow-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-base py-3 px-4 transition-all duration-200 hover:border-gray-300">
                        <option value="0" <?= isset($financa) && $financa->pago == 0 ? 'selected' : '' ?>>❌ Pendente</option>
                        <option value="1" <?= isset($financa) && $financa->pago == 1 ? 'selected' : '' ?>>✅ Pago</option>
                    </select>
                </div>

                <!-- Descrição -->
                <div class="md:col-span-2">
                    <label for="descricao" class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path>
                        </svg>
                        Descrição / Observações
                    </label>
                    <textarea name="descricao" id="descricao" rows="5"
                        class="block w-full border-2 border-gray-200 rounded-xl shadow-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-base py-3 px-4 transition-all duration-200 hover:border-gray-300 resize-none"
                        placeholder="Adicione detalhes sobre esta transação..."><?= htmlspecialchars($financa->descricao ?? '') ?></textarea>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-4 mt-8 pt-6 border-t border-gray-200">
                <button type="submit" class="flex-1 inline-flex justify-center items-center px-6 py-4 bg-gradient-to-r from-indigo-600 to-purple-600 text-white text-base font-bold rounded-xl shadow-lg hover:shadow-xl hover:from-indigo-700 hover:to-purple-700 transform hover:-translate-y-0.5 transition-all duration-200">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Salvar Finança
                </button>
                <a href="<?= $this->path_for('adm_financas') ?>" class="flex-1 inline-flex justify-center items-center px-6 py-4 bg-gray-100 text-gray-700 text-base font-bold rounded-xl shadow-md hover:bg-gray-200 hover:shadow-lg transform hover:-translate-y-0.5 transition-all duration-200 border-2 border-gray-200">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Voltar
                </a>
            </div>
        </form>
    </div>
</section>
<?= $this->end() ?>

<?= $this->start('javascript_footer') ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        <?php if ($error): ?>
            Swal.fire({
                icon: 'error',
                title: 'Erro!',
                text: '<?= htmlspecialchars(is_array($error) ? implode(', ', $error) : $error) ?>',
                confirmButtonColor: '#6366f1',
            });
        <?php elseif ($success): ?>
            Swal.fire({
                icon: 'success',
                title: 'Sucesso!',
                text: '<?= htmlspecialchars($success) ?>',
                confirmButtonColor: '#6366f1',
            });
        <?php elseif ($message): ?>
            Swal.fire({
                icon: 'info',
                title: 'Informação!',
                text: '<?= htmlspecialchars($message) ?>',
                confirmButtonColor: '#6366f1',
            });
        <?php endif; ?>

        // Formatação de moeda Yen (sem casas decimais)
        const dividaInput = document.getElementById('divida');
        dividaInput.addEventListener('input', function() {
            // Remove qualquer caractere não numérico
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });
</script>
<?= $this->end() ?>
