<?php

namespace App\Controllers;

use App\Classes\FlashStore;
use App\Database\Builder\ReadQuery;
use App\Database\Builder\UpdateQuery;
use App\Services\AuthenticationService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ProfileController extends BaseController
{
    private AuthenticationService $authService;

    public function __construct($render, $container)
    {
        parent::__construct($render);
        $this->authService = new AuthenticationService();
    }

    public function edit(Request $request, Response $response): Response
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $user = $this->authService->getLoggedUser();

        if (!$user) {
            FlashStore::set('message', 'Usuário não encontrado.', 'danger');
            return redirect($response, $this->path_for($request, 'login'));
        }

        return $this->render($response, 'profile/edit', [
            'title' => 'Meu perfil',
            'user' => $user,
        ]);
    }

    public function update(Request $request, Response $response): Response
    {
        $user = $this->authService->getLoggedUser();
        if (!$user) {
            FlashStore::set('message', 'Sessão inválida. Faça login novamente.', 'danger');
            return redirect($response, $this->path_for($request, 'login'));
        }

        $data = $request->getParsedBody();
        if (!$this->validateCsrfToken($data['_token'] ?? '')) {
            FlashStore::set('message', 'Requisição inválida. Tente novamente.', 'danger');
            return redirect($response, $this->path_for($request, 'profile.edit'));
        }

        $name = trim($data['name'] ?? '');
        $email = filter_var(trim($data['email'] ?? ''), FILTER_SANITIZE_EMAIL);

        if ($name === '' || mb_strlen($name) < 3 || mb_strlen($name) > 255) {
            FlashStore::set('message', 'Informe um nome válido com 3 a 255 caracteres.', 'danger');
            return redirect($response, $this->path_for($request, 'profile.edit'));
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            FlashStore::set('message', 'Informe um email válido.', 'danger');
            return redirect($response, $this->path_for($request, 'profile.edit'));
        }

        $emailInUse = ReadQuery::select('id')
            ->from('user')
            ->where('email', '=', $email)
            ->where('id', '!=', (int) $user['id'])
            ->first();

        if ($emailInUse) {
            FlashStore::set('message', 'Este email já está em uso por outro usuário.', 'danger');
            return redirect($response, $this->path_for($request, 'profile.edit'));
        }

        UpdateQuery::table('user')
            ->set([
                'name' => $name,
                'email' => $email,
                'updated_at' => date('Y-m-d H:i:s'),
            ])
            ->where('id', '=', (int) $user['id'])
            ->update();

        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;

        FlashStore::set('success', 'Perfil atualizado com sucesso.', 'success');
        return redirect($response, $this->path_for($request, 'profile.edit'));
    }

    public function updatePassword(Request $request, Response $response): Response
    {
        $user = $this->authService->getLoggedUser();
        if (!$user) {
            FlashStore::set('message', 'Sessão inválida. Faça login novamente.', 'danger');
            return redirect($response, $this->path_for($request, 'login'));
        }

        $data = $request->getParsedBody();
        if (!$this->validateCsrfToken($data['_token'] ?? '')) {
            FlashStore::set('message', 'Requisição inválida. Tente novamente.', 'danger');
            return redirect($response, $this->path_for($request, 'profile.edit'));
        }

        $currentPassword = $data['current_password'] ?? '';
        $newPassword = $data['password'] ?? '';
        $confirmation = $data['password_confirmation'] ?? '';

        if (!password_verify($currentPassword, $user['password'] ?? '')) {
            FlashStore::set('error', 'A senha atual está incorreta.', 'danger');
            return redirect($response, $this->path_for($request, 'profile.edit'));
        }

        if (strlen($newPassword) < 6 || strlen($newPassword) > 255) {
            FlashStore::set('error', 'A nova senha deve ter entre 6 e 255 caracteres.', 'danger');
            return redirect($response, $this->path_for($request, 'profile.edit'));
        }

        if ($newPassword !== $confirmation) {
            FlashStore::set('error', 'A confirmação da nova senha não confere.', 'danger');
            return redirect($response, $this->path_for($request, 'profile.edit'));
        }

        if (password_verify($newPassword, $user['password'] ?? '')) {
            FlashStore::set('error', 'A nova senha deve ser diferente da atual.', 'danger');
            return redirect($response, $this->path_for($request, 'profile.edit'));
        }

        UpdateQuery::table('user')
            ->set([
                'password' => password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]),
                'updated_at' => date('Y-m-d H:i:s'),
            ])
            ->where('id', '=', (int) $user['id'])
            ->update();

        FlashStore::set('success', 'Senha alterada com sucesso.', 'success');
        return redirect($response, $this->path_for($request, 'profile.edit'));
    }

    private function validateCsrfToken(string $token): bool
    {
        return !empty($token)
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
