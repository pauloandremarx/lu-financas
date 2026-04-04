<?php
//App/Controllers/AdminDashboardController.php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\LogService;
use App\Database\Builder\ReadQuery;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AdminDashboardController extends BaseController
{
    private $title = 'Admin';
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
            $currentPath = $request->getUri()->getPath();

            $this->logService->adicionarLog('info', 'Acesso ao dashboard administrativo por ' . ($_SESSION['user_email'] ?? 'usuário desconhecido'));

            $globalMetrics = $this->getGlobalMetrics();
            $monthlyMetrics = $this->getMonthlyMetrics();

            $logStats = $this->logService->getEstatisticasLogs();
            $logsRecentes = $this->logService->getLogsRecentes(20);

            return ($this->render)($response, 'admin', [
                'title' => $this->title . ' - Dashboard',
                'currentPath' => $currentPath,
                'globalMetrics' => $globalMetrics,
                'monthlyMetrics' => $monthlyMetrics,
                'logStats' => $logStats,
                'logsRecentes' => $logsRecentes,
            ]);
        } catch (\Exception $e) {
            $errorMessage = 'Erro no Admin index: ' . $e->getMessage();
            error_log($errorMessage);
            error_log($e->getTraceAsString());

            $this->logService->adicionarLog('erro', $errorMessage . ' | Stack: ' . $e->getTraceAsString());

            return ($this->render)($response, 'admin', [
                'title' => $this->title . ' - Dashboard',
                'currentPath' => $request->getUri()->getPath(),
                'globalMetrics' => [
                    'total_owed' => 0,
                    'total_paid' => 0,
                    'debtor_count' => 0,
                    'payer_count' => 0,
                ],
                'monthlyMetrics' => [],
                'logStats' => ['total_logs' => 0, 'logs_hoje' => 0, 'logs_por_nivel' => []],
                'logsRecentes' => [],
            ]);
        }
    }

    private function getGlobalMetrics(): array
    {
        $totalOwed = 0;
        $totalPaid = 0;
        $debtors = [];
        $payers = [];

        try {
            $result = ReadQuery::select('*')
                ->from('financas')
                ->get();

            if ($result && isset($result->rows) && is_array($result->rows)) {
                foreach ($result->rows as $row) {
                    $row = is_object($row) ? (array)$row : $row;

                    $divida = (float)($row['divida'] ?? 0);
                    $pago = (int)($row['pago'] ?? 0);
                    $cliente = $row['nome_cliente'] ?? 'Desconhecido';

                    if ($pago == 1) {
                        $totalPaid += $divida;
                        $payers[$cliente] = true;
                    } else {
                        $totalOwed += $divida;
                        $debtors[$cliente] = true;
                    }
                }
            }
        } catch (\Exception $e) {
            error_log('Erro ao obter métricas globais: ' . $e->getMessage());
        }

        return [
            'total_owed' => $totalOwed,
            'total_paid' => $totalPaid,
            'debtor_count' => count($debtors),
            'payer_count' => count($payers),
        ];
    }

    private function getMonthlyMetrics(): array
    {
        $monthlyData = [];

        try {
            $result = ReadQuery::select('*')
                ->from('financas')
                ->order('data', 'DESC')
                ->get();

            if ($result && isset($result->rows) && is_array($result->rows)) {
                foreach ($result->rows as $row) {
                    $row = is_object($row) ? (array)$row : $row;

                    $data = $row['data'] ?? '';
                    $yearMonth = substr($data, 0, 7);
                    $divida = (float)($row['divida'] ?? 0);
                    $pago = (int)($row['pago'] ?? 0);
                    $cliente = $row['nome_cliente'] ?? 'Desconhecido';

                    if (!isset($monthlyData[$yearMonth])) {
                        $monthlyData[$yearMonth] = [
                            'total_owed' => 0.0,
                            'total_paid' => 0.0,
                            'debtors' => [],
                            'payers' => [],
                        ];
                    }

                    if ($pago == 1) {
                        $monthlyData[$yearMonth]['total_paid'] += $divida;
                        $monthlyData[$yearMonth]['payers'][$cliente] = true;
                    } else {
                        $monthlyData[$yearMonth]['total_owed'] += $divida;
                        $monthlyData[$yearMonth]['debtors'][$cliente] = true;
                    }
                }
            }
        } catch (\Exception $e) {
            error_log('Erro ao obter métricas mensais: ' . $e->getMessage());
        }

        $metrics = [];
        foreach ($monthlyData as $yearMonth => $data) {
            $metrics[] = [
                'year_month' => $yearMonth,
                'total_owed' => $data['total_owed'],
                'total_paid' => $data['total_paid'],
                'debtor_count' => count($data['debtors']),
                'payer_count' => count($data['payers']),
            ];
        }

        return $metrics;
    }
}
