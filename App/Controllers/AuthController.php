<?php
//App/Controllers/AuthController.php
// Objetivo: Controlador responsável pelo processo de login, logout e redirecionamento baseado em roles
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Classes\FlashStore;
use App\Services\AuthenticationService;
use App\Classes\InputValidator;
use Exception;

class AuthController extends BaseController
{
    private string $title = 'Financas';
    protected $render;
    protected $container;
    private AuthenticationService $authService;

    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_DURATION = 300; // 5 minutos

    public function __construct($render, $container)
    {
        parent::__construct($render);
        $this->container = $container;
        $this->authService = new AuthenticationService();
    }

    private function isProduction(): bool
    {
        $env = $_ENV['APP_ENV'] ?? 'development';
        return strtolower($env) === 'production';
    }

    public function index($request, $response)
    {
        try {
            if (isset($_SESSION['user']) && isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) {
                return $this->redirectBasedOnRole($request, $response);
            }

            if (empty($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }

            return $this->render($response, 'login', [
                'title' => $this->title,
                'csrf_token' => $_SESSION['csrf_token']
            ]);
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function store($request, $response)
    {
        try {
            $data = $request->getParsedBody();

            $csrf_token = $data['_token'] ?? '';
            if (!$this->validateCsrfToken($csrf_token)) {
                FlashStore::set('message', 'Requisição inválida. Tente novamente.', 'danger');
                return redirect($response, $this->path_for($request, 'login'));
            }

            $ip = $this->getClientIp();
            if ($this->isProduction() && $this->isRateLimited($ip)) {
                FlashStore::set('message', 'Muitas tentativas de login. Tente novamente em 5 minutos.', 'danger');
                return redirect($response, $this->path_for($request, 'login'));
            }

            $email = filter_var($data['email'] ?? '', FILTER_SANITIZE_EMAIL);
            $password = $data['password'] ?? '';

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                FlashStore::set('message', 'Email inválido.', 'danger');
                return redirect($response, $this->path_for($request, 'login'));
            }

            if (strlen($password) < 1 || strlen($password) > 255) {
                FlashStore::set('message', 'Senha inválida.', 'danger');
                return redirect($response, $this->path_for($request, 'login'));
            }

            $validate = new InputValidator;
            $validate->required(['email', 'password'])
                ->email('email', $email);

            $errors = $validate->getErrors();
            $url = $this->path_for($request, 'login');

            if ($errors) {
                FlashStore::set('email', $errors['email'] ?? '');
                FlashStore::set('password', $errors['password'] ?? '');
                return redirect($response, $url);
            }

            $logged = $this->authService->login($email, $password);

            if ($logged) {
                if ($this->isProduction()) {
                    $this->clearLoginAttempts($ip);
                }

                return $this->redirectBasedOnRole($request, $response);
            }

            if ($this->isProduction()) {
                $this->recordLoginAttempt($ip, 'invalid_credentials');
            }
            FlashStore::set('message', 'Email ou senha incorretos.', 'danger');
            return redirect($response, $url);
        } catch (Exception $e) {
            FlashStore::set('message', 'Erro ao processar login. Tente novamente.', 'danger');
            return redirect($response, $this->path_for($request, 'login'));
        }
    }

    public function destroy($request, $response)
    {
        try {
            $this->authService->logout();
            FlashStore::set('message', 'Você foi desconectado com sucesso.', 'success');
            return redirect($response, $this->path_for($request, 'login'));
        } catch (Exception $e) {
            FlashStore::set('message', 'Erro ao desconectar.', 'danger');
            return redirect($response, $this->path_for($request, 'login'));
        }
    }

    private function redirectBasedOnRole($request, $response)
    {
        return redirect($response, $this->path_for($request, 'admin'));
    }

    private function validateCsrfToken(string $token): bool
    {
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    private function getClientIp(): string
    {
        $ip = '';

        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $ip = '0.0.0.0';
        }

        return $ip;
    }

    private function isRateLimited(string $ip): bool
    {
        $key = "login_attempts_{$ip}";

        if (!isset($_SESSION[$key])) {
            return false;
        }

        $attempts = $_SESSION[$key];

        if ($attempts['count'] >= self::MAX_LOGIN_ATTEMPTS) {
            $locked_until = $attempts['locked_until'] ?? 0;
            if (time() < $locked_until) {
                return true;
            } else {
                unset($_SESSION[$key]);
                return false;
            }
        }

        return false;
    }

    private function recordLoginAttempt(string $ip, string $reason = ''): void
    {
        $key = "login_attempts_{$ip}";

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'count' => 0,
                'first_attempt' => time(),
                'locked_until' => 0,
                'reason' => $reason
            ];
        }

        $_SESSION[$key]['count']++;
        $_SESSION[$key]['last_attempt'] = time();
        $_SESSION[$key]['reason'] = $reason;

        if ($_SESSION[$key]['count'] >= self::MAX_LOGIN_ATTEMPTS) {
            $_SESSION[$key]['locked_until'] = time() + self::LOCKOUT_DURATION;
        }
    }

    private function clearLoginAttempts(string $ip): void
    {
        $key = "login_attempts_{$ip}";
        unset($_SESSION[$key]);
    }
}
