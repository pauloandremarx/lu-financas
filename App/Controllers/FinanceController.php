<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Database\Builder\ReadQuery;
use App\Database\Builder\InsertQuery;
use App\Database\Builder\UpdateQuery;
use App\Database\Builder\DeleteQuery;
use App\Classes\FlashStore;
use App\Services\LogService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FinanceController extends BaseController
{
    private $title = 'Finanças';
    protected $container;
    private LogService $logService;

    public function __construct($render, $container)
    {
        parent::__construct($render);
        $this->container = $container;
        $this->logService = new LogService();
    }

    public function index(Request $request, Response $response, array $args): Response
    {
        try {
            $query = ReadQuery::select('*')
                ->from('financas')
                ->order('data', 'DESC')
                ->get();

            $financas = $query && isset($query->rows) ? array_map(function ($row) {
                return is_object($row) ? $row : (object)$row;
            }, $query->rows) : [];

            $currentPath = $request->getUri()->getPath();

            $this->logService->adicionarLog('info', 'Listagem de finanças acessada por ' . ($_SESSION['user_email'] ?? 'usuário desconhecido'));

            return ($this->render)($response, 'financas/index', [
                'title'       => $this->title . ' - Finanças',
                'currentPath' => $currentPath,
                'financas'    => $financas,
            ]);
        } catch (\Exception $e) {
            error_log('Erro ao listar finanças: ' . $e->getMessage());
            $this->logService->adicionarLog('erro', 'Erro ao listar finanças: ' . $e->getMessage());

            FlashStore::set('message', 'Erro ao carregar finanças: ' . $e->getMessage(), 'danger');
            return ($this->render)($response, 'financas/index', [
                'title'       => $this->title . ' - Finanças',
                'currentPath' => $request->getUri()->getPath(),
                'financas'    => [],
            ]);
        }
    }

    private function processFormData(array $data): array
    {
        $nome_cliente = trim($data['nome_cliente'] ?? '');
        $divida = isset($data['divida']) ? (float)$data['divida'] : 0.00;
        $data_divida = $data['data'] ?? date('Y-m-d');
        $pago = isset($data['pago']) ? (int)$data['pago'] : 0;
        $descricao = trim($data['descricao'] ?? '');

        $errors = [];
        if (empty($nome_cliente)) {
            $errors[] = 'O nome do cliente é obrigatório.';
        }
        if ($divida < 0) {
            $errors[] = 'A dívida não pode ser negativa.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_divida)) {
            $errors[] = 'A data deve estar no formato AAAA-MM-DD.';
        }

        return [
            'nome_cliente' => $nome_cliente,
            'divida'       => $divida,
            'data'         => $data_divida,
            'pago'         => $pago,
            'descricao'    => $descricao,
            'errors'       => $errors,
        ];
    }

    private function renderForm(Response $response, Request $request, ?object $financa, string $action, string $submitText): Response
    {
        $currentPath = $request->getUri()->getPath();
        $actionUrl = $action === 'create'
            ? $this->path_for($request, 'adm_financas.create')
            : $this->path_for($request, 'adm_financas.update', ['id' => $financa->id]);

        return ($this->render)($response, 'financas/formulario', [
            'title'       => $this->title . ' - ' . ($action === 'create' ? 'Criar Finança' : 'Editar Finança'),
            'currentPath' => $currentPath,
            'action_url'  => $actionUrl,
            'method'      => 'POST',
            'financa'     => $financa,
            'submit_text' => $submitText,
            'errors'      => FlashStore::get('errors', []),
        ]);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        if ($request->getMethod() === 'GET') {
            return $this->renderForm($response, $request, null, 'create', 'Criar Finança');
        } elseif ($request->getMethod() === 'POST') {
            try {
                $data = $request->getParsedBody();
                $processedData = $this->processFormData($data);

                if (!empty($processedData['errors'])) {
                    FlashStore::set('errors', $processedData['errors']);
                    FlashStore::set('message', 'Por favor, corrija os erros no formulário.', 'danger');
                    return $this->renderForm($response, $request, (object)$processedData, 'create', 'Criar Finança');
                }

                unset($processedData['errors']);

                $processedData['created'] = date('Y-m-d H:i:s');
                $processedData['updated'] = $processedData['created'];

                InsertQuery::into('financas')
                    ->insert($processedData);

                $this->logService->adicionarLog('info', 'Finança criada para cliente: ' . $processedData['nome_cliente'] . ' | Valor: R$ ' . number_format($processedData['divida'], 2, ',', '.'));

                FlashStore::set('message', 'Finança criada com sucesso!', 'success');
                return redirect($response, $this->path_for($request, 'adm_financas'));
            } catch (\Exception $e) {
                error_log('Erro ao criar finança: ' . $e->getMessage());
                $this->logService->adicionarLog('erro', 'Erro ao criar finança: ' . $e->getMessage());

                FlashStore::set('message', 'Erro ao criar a finança: ' . $e->getMessage(), 'danger');
                return $this->renderForm($response, $request, (object)$processedData, 'create', 'Criar Finança');
            }
        }
        return $response->withStatus(405);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'] ?? null;
        if (!$id) {
            FlashStore::set('message', 'Finança não encontrada.', 'danger');
            return redirect($response, $this->path_for($request, 'adm_financas'));
        }

        if ($request->getMethod() === 'GET') {
            try {
                $query = ReadQuery::select('*')
                    ->from('financas')
                    ->where('id', '=', $id)
                    ->first();

                $financa = $query ? (object)($query instanceof \stdClass ? (array)$query : $query) : null;

                if (!$financa) {
                    FlashStore::set('message', 'Finança não encontrada.', 'danger');
                    return redirect($response, $this->path_for($request, 'adm_financas'));
                }

                return $this->renderForm($response, $request, $financa, 'update', 'Atualizar Finança');
            } catch (\Exception $e) {
                error_log('Erro ao buscar finança: ' . $e->getMessage());
                FlashStore::set('message', 'Erro ao buscar finança: ' . $e->getMessage(), 'danger');
                return redirect($response, $this->path_for($request, 'adm_financas'));
            }
        } elseif ($request->getMethod() === 'POST') {
            try {
                $data = $request->getParsedBody();
                $processedData = $this->processFormData($data);

                if (!empty($processedData['errors'])) {
                    FlashStore::set('errors', $processedData['errors']);
                    FlashStore::set('message', 'Por favor, corrija os erros no formulário.', 'danger');
                    $processedData['id'] = $id;
                    return $this->renderForm($response, $request, (object)$processedData, 'update', 'Atualizar Finança');
                }

                unset($processedData['errors']);
                $processedData['updated'] = date('Y-m-d H:i:s');

                UpdateQuery::table('financas')
                    ->where('id', '=', $id)
                    ->set($processedData)
                    ->update();

                $this->logService->adicionarLog('info', 'Finança atualizada (ID: ' . $id . ') | Cliente: ' . $processedData['nome_cliente']);

                FlashStore::set('message', 'Finança atualizada com sucesso!', 'success');
                return redirect($response, $this->path_for($request, 'adm_financas'));
            } catch (\Exception $e) {
                error_log('Erro ao atualizar finança: ' . $e->getMessage());
                $this->logService->adicionarLog('erro', 'Erro ao atualizar finança (ID: ' . $id . '): ' . $e->getMessage());

                FlashStore::set('message', 'Erro ao atualizar a finança: ' . $e->getMessage(), 'danger');
                $processedData['id'] = $id;
                return $this->renderForm($response, $request, (object)$processedData, 'update', 'Atualizar Finança');
            }
        }
        return $response->withStatus(405);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'] ?? null;
        if (!$id) {
            FlashStore::set('message', 'ID inválido para exclusão.', 'danger');
            return redirect($response, $this->path_for($request, 'adm_financas'));
        }

        try {
            $financa = ReadQuery::select('*')
                ->from('financas')
                ->where('id', '=', $id)
                ->first();

            DeleteQuery::from('financas')
                ->where('id', '=', $id)
                ->delete();

            $this->logService->adicionarLog('info', 'Finança deletada (ID: ' . $id . ')');

            FlashStore::set('message', 'Finança removida com sucesso!', 'success');
            return redirect($response, $this->path_for($request, 'adm_financas'));
        } catch (\Exception $e) {
            error_log('Erro ao remover finança: ' . $e->getMessage());
            $this->logService->adicionarLog('erro', 'Erro ao remover finança (ID: ' . $id . '): ' . $e->getMessage());

            FlashStore::set('message', 'Erro ao remover a finança: ' . $e->getMessage(), 'danger');
            return redirect($response, $this->path_for($request, 'adm_financas'));
        }
    }
}
