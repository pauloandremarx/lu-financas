<?php

namespace App\Routes;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use App\Middlewares\AuthMiddleware;
use App\Controllers\{
    AdminDashboardController,
    AuthController,
    ErrorController,
    FinanceController,
    ProfileController,
    UserRegistrationController,
    PasswordResetController
};

class Web
{
    // ============================================
    // SEGURANÇA: Constantes de rotas públicas
    // ============================================
    private const PUBLIC_ROUTES = [
        'home',
        'login',
        'login.store',
        'login.destroy',
        'register',
        'register.store',
        'error'
    ];

    // ============================================
    // SEGURANÇA: Constantes de rotas protegidas
    // ============================================
    private const PROTECTED_ROUTES = [
        'admin',
        'admin.dashboard',
        'adm_financas',
        'adm_financas.create',
        'adm_financas.update',
        'adm_financas.delete',
        'profile.edit',
        'profile.update',
        'profile.password.update'
    ];

    public static function setupRoutes(App $app): void
    {
        // ============================================
        // ROTAS PÚBLICAS (Sem autenticação)
        // ============================================

        // Rota da página inicial
        $app->get('/', AuthController::class . ':index')
            ->setName('home');

        // Rotas de login
        $app->get('/login', AuthController::class . ':index')
            ->setName('login');

        $app->post('/login', AuthController::class . ':store')
            ->setName('login.store');

        // ============================================
        // SEGURANÇA: Logout com GET e POST
        // ============================================
        $app->map(['GET', 'POST'], '/logout', AuthController::class . ':destroy')
            ->setName('login.destroy');

        // Rotas de registro
        $app->get('/register', UserRegistrationController::class . ':index')
            ->setName('register');

        $app->post('/register', UserRegistrationController::class . ':store')
            ->setName('register.store');


        // Rotas de recuperacao de senha
        $app->get('/forgot-password', PasswordResetController::class . ':showRequestForm')
            ->setName('password.request');

        $app->post('/forgot-password', PasswordResetController::class . ':sendResetLink')
            ->setName('password.email');

        $app->get('/reset-password/{token}', PasswordResetController::class . ':showResetForm')
            ->setName('password.reset');

        $app->post('/reset-password', PasswordResetController::class . ':resetPassword')
            ->setName('password.update');

        // ============================================
        // ROTAS PROTEGIDAS (Requerem autenticação)
        // ============================================
        $app->group('/admin', function (RouteCollectorProxy $group) {

            // Rota raiz do admin
            $group->get('[/]', AdminDashboardController::class . ':index')
                ->setName('admin');

            // Dashboard (redundante mas deixado para compatibilidade)
            $group->group('/dashboard', function (RouteCollectorProxy $group) {
                $group->get('', AdminDashboardController::class . ':index')
                    ->setName('admin.dashboard');
            });

            $group->get('/perfil', ProfileController::class . ':edit')
                ->setName('profile.edit');

            $group->post('/perfil', ProfileController::class . ':update')
                ->setName('profile.update');

            $group->post('/perfil/senha', ProfileController::class . ':updatePassword')
                ->setName('profile.password.update');

            // ============================================
            // SEGURANÇA: Rotas de Finanças
            // ============================================
            $group->group('/financas', function (RouteCollectorProxy $group) {
                // Listagem
                $group->get('', FinanceController::class . ':index')
                    ->setName('adm_financas');

                // Criar (GET para formulário, POST para envio)
                $group->map(['GET', 'POST'], '/create', FinanceController::class . ':create')
                    ->setName('adm_financas.create');

                // Editar (GET para formulário, POST para envio)
                // ============================================
                // SEGURANÇA: Validar ID com regex [0-9]+
                // ============================================
                $group->map(['GET', 'POST'], '/edit/{id:[0-9]+}', FinanceController::class . ':update')
                    ->setName('adm_financas.update');

                // Deletar (POST seria mais seguro, mas mantém GET por compatibilidade)
                // ============================================
                // SEGURANÇA: Usar POST para delete seria melhor
                // $group->post('/delete/{id:[0-9]+}', FinancasController::class . ':delete')
                // Por enquanto, mantém GET mas valida ID
                // ============================================
                $group->post('/delete/{id:[0-9]+}', FinanceController::class . ':delete')
                    ->setName('adm_financas.delete');
            });
        })->add(AuthMiddleware::authenticated()); // ============================================
        // SEGURANÇA: Middleware de autenticação
        // ============================================

        // ============================================
        // ROTA FALLBACK para URLs não mapeadas
        // DEVE ser a última rota
        // ============================================
        $app->any('/{routes:.+}', ErrorController::class . ':index')
            ->setName('error');
    }

    /**
     * Obter lista de rotas públicas
     * Útil para whitelist em middlewares
     */
    public static function getPublicRoutes(): array
    {
        return self::PUBLIC_ROUTES;
    }

    /**
     * Obter lista de rotas protegidas
     * Útil para auditoria
     */
    public static function getProtectedRoutes(): array
    {
        return self::PROTECTED_ROUTES;
    }

    /**
     * Verificar se uma rota é pública
     */
    public static function isPublicRoute(string $routeName): bool
    {
        return in_array($routeName, self::PUBLIC_ROUTES, true);
    }

    /**
     * Verificar se uma rota é protegida
     */
    public static function isProtectedRoute(string $routeName): bool
    {
        return in_array($routeName, self::PROTECTED_ROUTES, true);
    }
}
