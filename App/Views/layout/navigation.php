<nav class="bg-indigo-600 text-white shadow-md sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <!-- Logo -->
            <div class="flex-shrink-0 flex items-center">
                <a href="<?= $this->path_for('home') ?>" class="text-xl font-bold hover:opacity-80 transition-opacity">Financeiro</a>
            </div>

            <!-- Menu Desktop -->
            <div class="hidden md:flex md:space-x-8">
                <div id="userLoggedIn" class="hidden flex items-center space-x-4">
                    <a href="<?= $this->path_for('admin') ?>" class="border-indigo-500 text-white hover:bg-indigo-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium transition-colors">Dashboard</a>
                    <a href="<?= $this->path_for('adm_financas') ?>" class="border-transparent text-white hover:bg-indigo-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium transition-colors">Finanças</a>
                    <a href="<?= $this->path_for('profile.edit') ?>" class="border-transparent text-white hover:bg-indigo-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium transition-colors">Meu Perfil</a>
                    <a href="<?= $this->path_for('adm_financas.create') ?>" class="bg-indigo-500 text-white hover:bg-indigo-800 inline-flex items-center px-3 py-1.5 rounded text-sm font-medium transition-colors">+ Adicionar</a>
                </div>
            </div>

            <!-- Logout / Login - Desktop -->
            <div class="hidden md:flex md:items-center md:space-x-4">
                <div id="authButtons">
                    <button
                        type="button"
                        id="logoutBtn"
                        class="hidden text-white hover:bg-indigo-700 px-4 py-2 rounded-md text-sm font-medium transition-colors cursor-pointer">
                        Sair
                    </button>
                    <div id="notLoggedIn" class="hidden flex space-x-4">
                        <a href="<?= $this->path_for('login') ?>" class="text-white hover:bg-indigo-700 px-3 py-2 rounded-md text-sm font-medium transition-colors">Entrar</a>
                        <a href="<?= $this->path_for('register') ?>" class="text-white hover:bg-indigo-700 px-3 py-2 rounded-md text-sm font-medium transition-colors">Registrar</a>
                    </div>
                </div>
            </div>

            <!-- Hamburger Menu - Mobile -->
            <button
                id="mobileMenuBtn"
                class="md:hidden inline-flex items-center justify-center p-2 rounded-md text-white hover:bg-indigo-700 transition-colors"
                aria-label="Menu">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Menu Mobile -->
    <div id="mobileMenu" class="hidden md:hidden bg-indigo-700 shadow-lg">
        <div class="px-2 pt-2 pb-3 space-y-1">
            <div id="mobileUserMenu" class="hidden space-y-1">
                <a href="<?= $this->path_for('admin') ?>" class="text-white hover:bg-indigo-600 block px-3 py-2 rounded-md text-base font-medium transition-colors">Dashboard</a>
                <a href="<?= $this->path_for('adm_financas') ?>" class="text-white hover:bg-indigo-600 block px-3 py-2 rounded-md text-base font-medium transition-colors">Finanças</a>
                <a href="<?= $this->path_for('profile.edit') ?>" class="text-white hover:bg-indigo-600 block px-3 py-2 rounded-md text-base font-medium transition-colors">Meu Perfil</a>
                <a href="<?= $this->path_for('adm_financas.create') ?>" class="text-white hover:bg-indigo-600 block px-3 py-2 rounded-md text-base font-medium transition-colors bg-indigo-500 font-semibold">+ Adicionar Finanças</a>
                <hr class="border-indigo-500 my-2">
                <button
                    type="button"
                    id="logoutBtnMobile"
                    class="w-full text-left text-white hover:bg-indigo-600 px-3 py-2 rounded-md text-base font-medium transition-colors cursor-pointer">
                    Sair
                </button>
            </div>

            <div id="mobileNotLoggedIn" class="hidden space-y-1">
                <a href="<?= $this->path_for('login') ?>" class="text-white hover:bg-indigo-600 block px-3 py-2 rounded-md text-base font-medium transition-colors">Entrar</a>
                <a href="<?= $this->path_for('register') ?>" class="text-white hover:bg-indigo-600 block px-3 py-2 rounded-md text-base font-medium transition-colors">Registrar</a>
            </div>
        </div>
    </div>
</nav>

<!-- Logout Form -->
<form id="logoutForm" action="<?= $this->path_for('login.destroy') ?>" method="POST" style="display: none;">
    <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
</form>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Mobile Menu Toggle
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');

    mobileMenuBtn.addEventListener('click', () => {
        mobileMenu.classList.toggle('hidden');
    });

    // Close mobile menu when clicking on a link
    const mobileLinks = mobileMenu.querySelectorAll('a');
    mobileLinks.forEach(link => {
        link.addEventListener('click', () => {
            mobileMenu.classList.add('hidden');
        });
    });

    // Logout handlers
    const setupLogout = () => {
        const logoutBtn = document.getElementById('logoutBtn');
        const logoutBtnMobile = document.getElementById('logoutBtnMobile');

        [logoutBtn, logoutBtnMobile].forEach(btn => {
            if (btn) {
                btn.addEventListener('click', () => {
                    Swal.fire({
                        title: 'Tem certeza?',
                        text: 'Você será desconectado da sua conta.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Sim, sair!',
                        cancelButtonText: 'Cancelar',
                        backdrop: true,
                        allowOutsideClick: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Swal.fire({
                                title: 'Desconectando...',
                                text: 'Por favor aguarde',
                                icon: 'info',
                                allowOutsideClick: false,
                                allowEscapeKey: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                    document.getElementById('logoutForm').submit();
                                }
                            });
                        }
                    });
                });
            }
        });
    };

    // Initialize
    document.addEventListener('DOMContentLoaded', () => {
        // Verificar se usuário está logado
        const isLoggedIn = <?= isset($_SESSION['user']) ? 'true' : 'false' ?>;

        const userLoggedIn = document.getElementById('userLoggedIn');
        const notLoggedIn = document.getElementById('notLoggedIn');
        const mobileUserMenu = document.getElementById('mobileUserMenu');
        const mobileNotLoggedIn = document.getElementById('mobileNotLoggedIn');
        const logoutBtn = document.getElementById('logoutBtn');

        if (isLoggedIn) {
            userLoggedIn.classList.remove('hidden');
            notLoggedIn.classList.add('hidden');
            mobileUserMenu.classList.remove('hidden');
            mobileNotLoggedIn.classList.add('hidden');
            logoutBtn.classList.remove('hidden');
        } else {
            userLoggedIn.classList.add('hidden');
            notLoggedIn.classList.remove('hidden');
            mobileUserMenu.classList.add('hidden');
            mobileNotLoggedIn.classList.remove('hidden');
            logoutBtn.classList.add('hidden');
        }

        setupLogout();
    });
</script>
