<?php
//App/Services/AuthenticationService.php
// Objetivo: Serviço responsável pela lógica de autenticação com logging

namespace App\Services;

use App\Database\Builder\ReadQuery;
use App\Classes\FlashStore;

class AuthenticationService
{
    private LogService $logService;

    public function __construct()
    {
        $this->logService = new LogService();
    }

    /**
     * Realiza o login do usuário
     */
    public function login(string $email, string $password): bool
    {
        try {
            error_log('Login attempt for: ' . $email);

            // Buscar usuário pelo email
            $user = ReadQuery::select('*')
                ->from('user')
                ->where('email', '=', $email)
                ->first();

            // Verificar se usuário existe
            if (!$user) {
                error_log('User not found: ' . $email);
                $this->logService->adicionarLog('warning', "Login attempt with non-existent email: {$email}");
                return false;
            }

            // Converter stdObject para array se necessário
            $userData = is_object($user) ? (array)$user : $user;

            // Verificar se usuário está ativo (se a coluna existir)
            if (isset($userData['active']) && !$userData['active']) {
                error_log('Inactive account: ' . $email);
                $this->logService->adicionarLog('warning', "Login attempt with inactive account: {$email}");
                return false;
            }

            // Verificar senha com password_verify
            if (!password_verify($password, $userData['password'])) {
                error_log('Invalid password for: ' . $email);
                $this->logService->adicionarLog('warning', "Failed login with invalid password: {$email}");
                return false;
            }

            // Criar sessão
            $this->createUserSession($userData);
            error_log('Login successful for: ' . $email);
            $this->logService->adicionarLog('info', "Successful login: {$email} (ID: {$userData['id']})");
            return true;
        } catch (\Exception $e) {
            error_log('Login error: ' . $e->getMessage());
            $this->logService->adicionarLog('erro', 'Login error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Cria a sessão do usuário
     */
    private function createUserSession(array $user): void
    {
        $_SESSION['user'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'] ?? 'MASTER';
        $_SESSION['is_logged_in'] = true;

        // Regenerar ID da sessão por segurança
        session_regenerate_id(true);
    }

    /**
     * Verifica se o usuário está logado
     */
    public function isLoggedIn(): bool
    {
        return isset($_SESSION['user']) &&
            isset($_SESSION['is_logged_in']) &&
            $_SESSION['is_logged_in'] === true;
    }

    /**
     * Retorna o usuário logado
     */
    public function getLoggedUser(): ?array
    {
        if (!$this->isLoggedIn()) {
            return null;
        }

        try {
            $user = ReadQuery::select('*')
                ->from('user')
                ->where('id', '=', $_SESSION['user'])
                ->first();

            return is_object($user) ? (array)$user : $user;
        } catch (\Exception $e) {
            error_log('Error fetching logged user: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Verifica se o usuário tem uma role específica
     */
    public function hasRole(string $role): bool
    {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
    }

    /**
     * Verifica se o usuário é MASTER
     */
    public function isMaster(): bool
    {
        return $this->hasRole('MASTER');
    }

    /**
     * Verifica se o usuário é CLIENT
     */
    public function isClient(): bool
    {
        return $this->hasRole('CLIENT');
    }

    /**
     * Realiza logout do usuário
     */
    public function logout(): void
    {
        try {
            $userEmail = $_SESSION['user_email'] ?? 'unknown';
            error_log('Logout for: ' . $userEmail);

            // Registrar logout
            $this->logService->adicionarLog('info', "Logout: {$userEmail}");

            // Limpar variáveis de sessão
            $_SESSION = [];

            // Destruir cookie se usar cookies
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params["path"],
                    $params["domain"],
                    $params["secure"],
                    $params["httponly"]
                );
            }

            // Destruir sessão
            session_destroy();
        } catch (\Exception $e) {
            error_log('Logout error: ' . $e->getMessage());
        }
    }
}
