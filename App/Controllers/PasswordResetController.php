<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Database\Builder\ReadQuery;
use App\Database\Builder\InsertQuery;
use App\Database\Builder\UpdateQuery;
use App\Classes\FlashStore;
use App\Services\ResendMailService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteContext;

class PasswordResetController extends BaseController
{
    private ResendMailService $mailService;
    private string $fromEmail;

    public function __construct($render, $container)
    {
        parent::__construct($render);
        $this->mailService = new ResendMailService();
        $this->fromEmail = $_ENV['RESEND_FROM_EMAIL'] ?? 'no-reply@resend.dev';
    }

    public function showRequestForm(Request $request, Response $response): Response
    {
        return ($this->render)($response, 'auth/forgot_password', [
            'title' => 'Esqueceu a senha',
        ]);
    }

    public function sendResetLink(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();
            $email = filter_var($data['email'] ?? '', FILTER_SANITIZE_EMAIL);

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                FlashStore::set('message', 'Email inválido.', 'danger');
                return redirect($response, $this->path_for($request, 'password.request'));
            }

            $user = ReadQuery::select('id, email')
                ->from('user')
                ->where('email', '=', $email)
                ->first();

            if (!$user) {
                FlashStore::set('message', 'Se o email existir, enviaremos um link de redefinição.', 'success');
                return redirect($response, $this->path_for($request, 'password.request'));
            }

            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            InsertQuery::into('password_resets')->insert([
                'user_id' => $user->id,
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt,
                'used_at' => null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $routeParser = RouteContext::fromRequest($request)->getRouteParser();
            $resetPath = $routeParser->urlFor('password.reset', ['token' => $token]);
            $resetLink = rtrim(BASE_URL, '/') . $resetPath;

            $html = '<p>Você solicitou a redefinição de senha.</p>'
                . '<p><a href="' . htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8') . '">Clique aqui para redefinir</a></p>'
                . '<p>Se não foi você, ignore este email.</p>';

            $sent = $this->mailService->send($email, 'Redefinição de senha', $html, $this->fromEmail);
            if (!$sent) {
                $error = $this->mailService->getLastError();
                FlashStore::set('message', 'Não foi possível enviar o email de redefinição. ' . ($error !== '' ? $error : 'Verifique a configuração do Resend e tente novamente.'), 'danger');
                return redirect($response, $this->path_for($request, 'password.request'));
            }

            FlashStore::set('message', 'Se o email existir, enviaremos um link de redefinição.', 'success');
            return redirect($response, $this->path_for($request, 'password.request'));
        } catch (\Throwable $e) {
            error_log('Password reset send failed: ' . $e->getMessage());

            if (str_contains($e->getMessage(), 'Table not found')) {
                FlashStore::set('message', 'A recuperação de senha ainda não foi finalizada no servidor. Falta publicar a tabela password_resets.', 'danger');
            } else {
                FlashStore::set('message', 'Falha ao processar a recuperação de senha. Verifique o servidor de email e a publicação do deploy.', 'danger');
            }

            return redirect($response, $this->path_for($request, 'password.request'));
        }
    }

    public function showResetForm(Request $request, Response $response, array $args): Response
    {
        $token = $args['token'] ?? '';
        return ($this->render)($response, 'auth/reset_password', [
            'title' => 'Redefinir senha',
            'token' => $token,
        ]);
    }

    public function resetPassword(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();
            $token = $data['token'] ?? '';
            $password = $data['password'] ?? '';
            $confirmation = $data['password_confirmation'] ?? '';

            if (empty($token) || empty($password) || $password !== $confirmation) {
                FlashStore::set('message', 'Dados inválidos.', 'danger');
                return redirect($response, $this->path_for($request, 'password.request'));
            }

            $tokenHash = hash('sha256', $token);

            $reset = ReadQuery::select('*')
                ->from('password_resets')
                ->where('token_hash', '=', $tokenHash)
                ->first();

            if (!$reset || !empty($reset->used_at) || strtotime($reset->expires_at) < time()) {
                FlashStore::set('message', 'Token inválido ou expirado.', 'danger');
                return redirect($response, $this->path_for($request, 'password.request'));
            }

            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

            UpdateQuery::table('user')
                ->set(['password' => $hashedPassword, 'updated_at' => date('Y-m-d H:i:s')])
                ->where('id', '=', $reset->user_id)
                ->update();

            UpdateQuery::table('password_resets')
                ->set(['used_at' => date('Y-m-d H:i:s')])
                ->where('id', '=', $reset->id)
                ->update();

            FlashStore::set('message', 'Senha atualizada com sucesso. Faça login.', 'success');
            return redirect($response, $this->path_for($request, 'login'));
        } catch (\Throwable $e) {
            error_log('Password reset update failed: ' . $e->getMessage());

            if (str_contains($e->getMessage(), 'Table not found')) {
                FlashStore::set('message', 'A redefinição não pode ser concluída porque a tabela password_resets não existe no servidor.', 'danger');
            } else {
                FlashStore::set('message', 'Falha ao redefinir a senha. Verifique se o deploy publicou banco e arquivos corretamente.', 'danger');
            }

            return redirect($response, $this->path_for($request, 'password.request'));
        }
    }
}
