<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Classes\FlashStore;
use App\Database\Builder\ReadQuery;
use App\Database\Builder\InsertQuery;
use App\Services\AuthenticationService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class UserRegistrationController extends BaseController
{
    private string $title = 'Cadastro';
    protected $container;
    private AuthenticationService $authService;

    public function __construct($render, $container)
    {
        parent::__construct($render);
        $this->container = $container;
        $this->authService = new AuthenticationService();
    }

    public function index(Request $request, Response $response): Response
    {
        $currentPath = $request->getUri()->getPath();

        $errors = FlashStore::get('errors', []);
        $message = FlashStore::get('message', '');
        $success = FlashStore::get('success', '');
        $error = FlashStore::get('error', '');

        if (is_array($error)) {
            $error = implode(', ', $error);
        }

        return ($this->render)($response, 'register', [
            'title' => $this->title,
            'currentPath' => $currentPath,
            'errors' => is_array($errors) ? $errors : [],
            'oldName' => FlashStore::get('old_name', ''),
            'oldEmail' => FlashStore::get('old_email', ''),
            'message' => $message,
            'error' => $error,
            'success' => $success,
        ]);
    }

    private function processFormData(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $email = filter_var($data['email'] ?? '', FILTER_SANITIZE_EMAIL);
        $password = $data['password'] ?? '';
        $passwordConfirmation = $data['password_confirmation'] ?? '';

        $errors = [];

        if (empty($name)) {
            $errors['name'] = 'O nome é obrigatório.';
        } elseif (strlen($name) < 3) {
            $errors['name'] = 'O nome deve ter pelo menos 3 caracteres.';
        } elseif (strlen($name) > 255) {
            $errors['name'] = 'O nome não pode ter mais de 255 caracteres.';
        }

        if (empty($email)) {
            $errors['email'] = 'O email é obrigatório.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'O email fornecido não é válido.';
        } elseif (strlen($email) > 255) {
            $errors['email'] = 'O email não pode ter mais de 255 caracteres.';
        }

        if (empty($password)) {
            $errors['password'] = 'A senha é obrigatória.';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'A senha deve ter pelo menos 6 caracteres.';
        } elseif (strlen($password) > 255) {
            $errors['password'] = 'A senha não pode ter mais de 255 caracteres.';
        }

        if (empty($passwordConfirmation)) {
            $errors['password_confirmation'] = 'A confirmação de senha é obrigatória.';
        } elseif ($password !== $passwordConfirmation) {
            $errors['password_confirmation'] = 'As senhas não conferem.';
        }

        return [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
            'errors' => $errors,
        ];
    }

    private function checkIfUserExists(string $email): bool
    {
        try {
            $query = ReadQuery::select('id')
                ->from('user')
                ->where('email', '=', $email)
                ->first();

            return $query !== false && $query !== null;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function createUser(string $name, string $email, string $password): bool
    {
        try {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

            $userData = [
                'name' => $name,
                'email' => $email,
                'password' => $hashedPassword,
                'role' => 'CLIENT',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            InsertQuery::into('user')
                ->insert($userData);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function store(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();
            $processedData = $this->processFormData($data);
            $errors = $processedData['errors'];
            $url = $this->path_for($request, 'register');

            if (!empty($errors)) {
                FlashStore::set('errors', $errors);
                FlashStore::set('old_name', $processedData['name']);
                FlashStore::set('old_email', $processedData['email']);
                FlashStore::set('message', 'Por favor, corrija os erros no formulário.', 'danger');

                return redirect($response, $url);
            }

            if ($this->checkIfUserExists($processedData['email'])) {
                FlashStore::set('errors', ['email' => 'Este email já está cadastrado']);
                FlashStore::set('message', 'Este email já está cadastrado', 'danger');
                FlashStore::set('old_name', $processedData['name']);
                FlashStore::set('old_email', $processedData['email']);

                return redirect($response, $url);
            }

            $userCreated = $this->createUser(
                $processedData['name'],
                $processedData['email'],
                $processedData['password']
            );

            if ($userCreated) {
                FlashStore::set('message', 'Cadastro realizado com sucesso! Faça login para continuar.', 'success');
                return redirect($response, $this->path_for($request, 'login'));
            }

            FlashStore::set('message', 'Ocorreu um erro ao criar sua conta. Tente novamente.', 'danger');
            FlashStore::set('old_name', $processedData['name']);
            FlashStore::set('old_email', $processedData['email']);

            return redirect($response, $url);
        } catch (\Exception $e) {
            FlashStore::set('message', 'Erro ao processar cadastro. Tente novamente.', 'danger');
            return redirect($response, $this->path_for($request, 'register'));
        }
    }

    protected function getFlashModal($key)
    {
        return FlashStore::get($key) ?? null;
    }
}
