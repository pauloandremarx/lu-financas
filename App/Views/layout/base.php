<?php
// App/Views/layout/base.php
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Sistema de Gestão LGPD e Cookies">
    <meta name="author" content="Sistema LGPD">

    <title><?= $this->e($title ?? 'Sistema LGPD') ?></title>

    <!-- ============================================ -->
    <!-- CSS FRAMEWORKS -->
    <!-- ============================================ -->

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Tailwind CSS Config (opcional - para customização) -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#4F46E5',
                        secondary: '#6B7280',
                    }
                }
            }
        }
    </script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Custom CSS (se houver) -->
    <link rel="stylesheet" href="<?= $this->base_path() ?>css/style.css">

    <!-- font-awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- ============================================ -->
    <!-- JAVASCRIPT LIBRARIES (HEAD) -->
    <!-- ============================================ -->

    <!-- jQuery 3.7.1 (Slim version sem AJAX - mais leve) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
        crossorigin="anonymous"></script>

    <!-- SweetAlert2 11.x -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Font Awesome 6.x (Ícones) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
        integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer" />

    <!-- Alpine.js 3.x (se usar) - Framework JS leve -->
    <!-- <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script> -->

    <!-- Seção customizável para scripts no HEAD -->
    <?= $this->section('javascript_header') ?>

    <!-- ============================================ -->
    <!-- CUSTOM STYLES -->
    <!-- ============================================ -->
    <style>
        /* Scroll suave */
        html {
            scroll-behavior: smooth;
        }

        /* Esconder scrollbar mas manter funcionalidade (opcional) */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Animação de fade-in */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.3s ease-in-out;
        }

        /* Loader spinner (se precisar) */
        .loader {
            border: 4px solid #f3f4f6;
            border-top: 4px solid #4F46E5;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>

    <!-- Seção customizável para CSS -->
    <?= $this->section('custom_css') ?>
</head>

<body class="bg-gray-50 text-gray-900 antialiased">

    <!-- ============================================ -->
    <!-- NAVEGAÇÃO -->
    <!-- ============================================ -->
    <?php $this->insert('layout/navigation') ?>

    <!-- ============================================ -->
    <!-- CONTEÚDO PRINCIPAL -->
    <!-- ============================================ -->
    <main class="min-h-screen">
        <?= $this->section('mainContent') ?>
    </main>

    <!-- ============================================ -->
    <!-- RODAPÉ -->
    <!-- ============================================ -->
    <?php $this->insert('layout/footer') ?>

    <!-- ============================================ -->
    <!-- JAVASCRIPT LIBRARIES (FOOTER) -->
    <!-- ============================================ -->

    <!-- Axios (para requisições HTTP) - Opcional -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/axios@1.6.0/dist/axios.min.js"></script> -->

    <!-- Chart.js (para gráficos) - Opcional -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script> -->

    <!-- Moment.js (manipulação de datas) - Opcional -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script> -->

    <!-- DataTables (tabelas avançadas) - Opcional -->
    <!-- <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script> -->

    <!-- ============================================ -->
    <!-- CUSTOM SCRIPTS -->
    <!-- ============================================ -->

    <!-- Script customizado do projeto -->
    <script src="<?= $this->base_path() ?>js/script.js" type="module"></script>

    <!-- Global JavaScript Config -->
    <script>
        // Configurações globais
        const APP_CONFIG = {
            basePath: '<?= $this->base_path() ?>',
            baseUrl: '<?= $this->base_path() ?>',
            environment: '<?= getenv('APP_ENV') ?: 'production' ?>',
            csrfToken: '<?= $_SESSION['csrf_token'] ?? '' ?>'
        };

        // Helper global para requisições
        const apiRequest = async (url, method = 'GET', data = null) => {
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': APP_CONFIG.csrfToken
                }
            };

            if (data && method !== 'GET') {
                options.body = JSON.stringify(data);
            }

            try {
                const response = await fetch(url, options);
                return await response.json();
            } catch (error) {
                console.error('API Request Error:', error);
                throw error;
            }
        };

        // Helper global para SweetAlert padronizado
        const showAlert = (type, title, text) => {
            const icons = {
                success: 'success',
                error: 'error',
                warning: 'warning',
                info: 'info'
            };

            Swal.fire({
                icon: icons[type] || 'info',
                title: title,
                text: text,
                confirmButtonColor: '#4F46E5',
                confirmButtonText: 'OK'
            });
        };

        // Helper para confirmação
        const confirmAction = async (title, text) => {
            const result = await Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Sim, confirmar!',
                cancelButtonText: 'Cancelar'
            });

            return result.isConfirmed;
        };

        // Console log apenas em desenvolvimento
        const devLog = (...args) => {
            if (APP_CONFIG.environment !== 'production') {
                console.log('[DEV]', ...args);
            }
        };

        // Log de início
        devLog('Sistema LGPD carregado', APP_CONFIG);
    </script>

    <!-- Seção customizável para JavaScript -->
    <?= $this->section('javascript') ?>

    <!-- Seção customizável para JavaScript no footer -->
    <?= $this->section('javascript_footer') ?>

    <!-- ============================================ -->
    <!-- GLOBAL ERROR HANDLER -->
    <!-- ============================================ -->
    <script>
        // Capturar erros JavaScript globais (apenas em desenvolvimento)
        if (APP_CONFIG.environment !== 'production') {
            window.addEventListener('error', (event) => {
                console.error('Global Error:', {
                    message: event.message,
                    source: event.filename,
                    line: event.lineno,
                    column: event.colno,
                    error: event.error
                });
            });

            // Capturar promessas rejeitadas
            window.addEventListener('unhandledrejection', (event) => {
                console.error('Unhandled Promise Rejection:', event.reason);
            });
        }
    </script>

</body>

</html>