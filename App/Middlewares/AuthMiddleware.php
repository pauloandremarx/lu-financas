<?php
//App/Middlewares/AuthMiddleware.php
// Objetivo: Middleware para proteger rotas que exigem autenticação e controle de acesso baseado em roles
declare(strict_types=1);

namespace App\Middlewares;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

/**
 * Middleware para proteger rotas que exigem autenticação.
 */
class AuthMiddleware
{
    private array $allowedRoles;

    public function __construct(array $allowedRoles = [])
    {
        $this->allowedRoles = $allowedRoles;
    }

    /**
     * Middleware invocado pelo Slim 4 para verificar se o usuário está autenticado.
     *
     * Se não estiver, redireciona para o login.
     * Se estiver mas não tiver a role necessária, redireciona para área apropriada.
     *
     * @param Request $request
     * @param RequestHandler $handler
     * @return Response
     */
    public function __invoke(Request $request, RequestHandler $handler): Response
    {
        // Verifica se a sessão possui a marcação de usuário logado.
        if (!isset($_SESSION['user']) || !isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
            $response = new SlimResponse();
            return redirect($response, app_url('login'));
        }

        // Se foram especificadas roles permitidas, verificar
        if (!empty($this->allowedRoles)) {
            $userRole = $_SESSION['user_role'] ?? null;
            if (!in_array($userRole, $this->allowedRoles)) {
                $response = new SlimResponse();
                // Redirecionar para área apropriada baseada na role do usuário
                if ($userRole === 'MASTER') {
                    return redirect($response, app_url('admin'));
                } elseif ($userRole === 'CLIENT') {
                    return redirect($response, app_url('client'));
                }
                // Se não tiver role válida, fazer logout e ir para login
                session_destroy();
                return redirect($response, app_url('login'));
            }
        }

        return $handler->handle($request);
    }

    /**
     * Middleware para redirecionar para o login caso o usuário não esteja autenticado.
     *
     * Útil para rotas públicas que eventualmente precisam revalidar a sessão.
     *
     * @param Request $request
     * @param RequestHandler $handler
     * @return Response
     */
    public function redirectToLogin(Request $request, RequestHandler $handler): Response
    {
        if (!isset($_SESSION['user']) || !isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
            $response = new SlimResponse();
            return redirect($response, app_url('login'));
        }
        return $handler->handle($request);
    }

    /**
     * Middleware estático para MASTER apenas
     */
    public static function masterOnly(): self
    {
        return new self(['MASTER']);
    }

    /**
     * Middleware estático para CLIENT apenas
     */
    public static function clientOnly(): self
    {
        return new self(['CLIENT']);
    }

    /**
     * Middleware estático para qualquer usuário logado
     */
    public static function authenticated(): self
    {
        return new self();
    }
}
