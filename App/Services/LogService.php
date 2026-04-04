<?php
// App/Services/LogService.php
// Objetivo: Service para gerenciar logs com fallback em arquivo

namespace App\Services;

use App\Database\Builder\ReadQuery;
use App\Database\Builder\InsertQuery;
use App\Database\Builder\DeleteQuery;

class LogService
{
    private string $logDir = '';
    private string $fallbackLogFile = '';

    public function __construct()
    {
        $this->logDir = __DIR__ . '/../../storage/logs';
        $this->fallbackLogFile = $this->logDir . '/fallback_logs_' . date('Y-m-d') . '.log';

        // Criar diretório se não existir
        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0755, true);
        }
    }

    /**
     * Adicionar novo log (COM FALLBACK EM ARQUIVO)
     */
    public function adicionarLog(string $nivel, string $mensagem): bool
    {
        try {
            // ============================================
            // VALIDAÇÃO BÁSICA
            // ============================================
            if (empty($mensagem)) {
                $this->logToFile('WARN', 'Empty log message attempted');
                return false;
            }

            $nivel = strtolower(trim($nivel));
            if (!in_array($nivel, ['info', 'warning', 'erro'], true)) {
                $nivel = 'info';
            }

            // Truncar mensagem
            $mensagem = substr(trim($mensagem), 0, 5000);

            // ============================================
            // TENTAR SALVAR NO BANCO
            // ============================================
            try {
                InsertQuery::into('logs')
                    ->insert([
                        'nivel' => $nivel,
                        'mensagem' => $mensagem,
                        'criado_em' => date('Y-m-d H:i:s')
                    ]);

                error_log("Log saved to database: {$nivel} - {$mensagem}");
                return true;
            } catch (\Exception $dbError) {
                // ============================================
                // SE FALHAR NO BANCO, SALVAR EM ARQUIVO
                // ============================================
                error_log('Database log failed, saving to file: ' . $dbError->getMessage());
                $this->logToFile($nivel, $mensagem);
                return true; // Retorna true porque salvou em arquivo
            }
        } catch (\Exception $e) {
            // Última tentativa: salvar em arquivo
            $this->logToFile('ERROR', 'Exception in adicionarLog: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Salvar log em arquivo (FALLBACK)
     */
    private function logToFile(string $nivel, string $mensagem): bool
    {
        try {
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[{$timestamp}] [{$nivel}] {$mensagem}\n";

            @file_put_contents($this->fallbackLogFile, $logMessage, FILE_APPEND);
            return true;
        } catch (\Exception $e) {
            // Falha silenciosa
            return false;
        }
    }

    /**
     * Buscar logs por nível (info, erro, warning)
     */
    public function getLogsByNivel(string $nivel, int $limit = 100): array
    {
        try {
            $result = ReadQuery::select('*')
                ->from('logs')
                ->where('nivel', '=', $nivel)
                ->order('criado_em', 'DESC')
                ->limit($limit)
                ->get();

            return $result->rows ?? [];
        } catch (\Exception $e) {
            $this->logToFile('ERROR', 'getLogsByNivel failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Buscar logs recentes (últimas 24 horas)
     */
    public function getLogsRecentes(int $limit = 50): array
    {
        try {
            $ontem = date('Y-m-d H:i:s', strtotime('-24 hours'));

            $result = ReadQuery::select('*')
                ->from('logs')
                ->where('criado_em', '>=', $ontem)
                ->order('criado_em', 'DESC')
                ->limit($limit)
                ->get();

            return $result->rows ?? [];
        } catch (\Exception $e) {
            $this->logToFile('ERROR', 'getLogsRecentes failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Buscar todos os logs
     */
    public function getTodosLogs(int $limit = 100): array
    {
        try {
            $result = ReadQuery::select('*')
                ->from('logs')
                ->order('criado_em', 'DESC')
                ->limit($limit)
                ->get();

            return $result->rows ?? [];
        } catch (\Exception $e) {
            $this->logToFile('ERROR', 'getTodosLogs failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Obter estatísticas de logs
     */
    public function getEstatisticasLogs(): array
    {
        try {
            // Total de logs
            $totalQuery = ReadQuery::select('COUNT(*) as total')
                ->from('logs')
                ->first();
            $total = (int)($totalQuery->total ?? 0);

            // Logs por nível
            $nivelResult = ReadQuery::select('nivel, COUNT(*) as total')
                ->from('logs')
                ->group('nivel')
                ->get();

            $porNivel = [
                'info' => 0,
                'warning' => 0,
                'erro' => 0
            ];

            if ($nivelResult && isset($nivelResult->rows)) {
                foreach ($nivelResult->rows as $row) {
                    $row = is_object($row) ? (array)$row : $row;
                    $nivel = $row['nivel'] ?? 'info';
                    $porNivel[$nivel] = (int)($row['total'] ?? 0);
                }
            }

            // Logs hoje
            $hojeQuery = ReadQuery::select('COUNT(*) as total')
                ->from('logs')
                ->where('criado_em', '>=', date('Y-m-d') . ' 00:00:00')
                ->first();
            $hoje = (int)($hojeQuery->total ?? 0);

            return [
                'total_logs' => $total,
                'logs_por_nivel' => $porNivel,
                'logs_hoje' => $hoje,
                'logs_por_fila' => []
            ];
        } catch (\Exception $e) {
            $this->logToFile('ERROR', 'getEstatisticasLogs failed: ' . $e->getMessage());
            return [
                'total_logs' => 0,
                'logs_por_nivel' => ['info' => 0, 'warning' => 0, 'erro' => 0],
                'logs_hoje' => 0,
                'logs_por_fila' => []
            ];
        }
    }

    /**
     * Limpar logs antigos (mais de X dias)
     */
    public function limparLogsAntigos(int $diasParaManter = 30): int
    {
        try {
            $dataLimite = date('Y-m-d H:i:s', strtotime("-{$diasParaManter} days"));

            $result = DeleteQuery::from('logs')
                ->where('criado_em', '<', $dataLimite)
                ->delete();

            $this->logToFile('INFO', "Deleted logs older than {$diasParaManter} days");
            return $result ?? 0;
        } catch (\Exception $e) {
            $this->logToFile('ERROR', 'limparLogsAntigos failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Contar total de logs
     */
    public function contarLogs(): int
    {
        try {
            return ReadQuery::select('*')
                ->from('logs')
                ->count();
        } catch (\Exception $e) {
            $this->logToFile('ERROR', 'contarLogs failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Limpar TODOS os logs (cuidado!)
     */
    public function limparTodosLogs(): bool
    {
        try {
            DeleteQuery::from('logs')->delete();
            $this->logToFile('WARNING', 'All logs cleared!');
            return true;
        } catch (\Exception $e) {
            $this->logToFile('ERROR', 'limparTodosLogs failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Obter caminho do arquivo de fallback (para debug)
     */
    public function getFallbackLogFile(): string
    {
        return $this->fallbackLogFile;
    }
}
