<?php

declare(strict_types=1);

namespace App\Database\Builder;

use Exception;
use PDOException;

/**
 * ============================================
 * CLASSE: InsertQuery
 * ============================================
 * 
 * Responsabilidade:
 *   Construir e executar queries INSERT
 *   Retorna número de linhas afetadas
 * 
 * Exemplo:
 *   InsertQuery::into('user')->insert([
 *     'name' => 'João',
 *     'email' => 'joao@email.com',
 *     'password' => password_hash('senha', PASSWORD_BCRYPT)
 *   ]);
 * 
 * @package App\Database\Builder
 * @extends Builder
 * @author Sistema
 * @version 1.0
 */



class InsertQuery extends Builder
{
    /**
     * @var string Nome da tabela
     */
    private string $table;

    /**
     * ============================================
     * MÉTODO ESTÁTICO: into
     * ============================================
     * 
     * Objetivo:
     *   Iniciar query INSERT especificando tabela
     * 
     * Parâmetros:
     *   @param string $table Nome da tabela
     * 
     * Retorna:
     *   @return static Nova instância de InsertQuery
     * 
     * Exemplo:
     *   InsertQuery::into('user')
     *   InsertQuery::into('orders')
     */
    public static function into(string $table): static
    {
        $instance = new static();
        $instance->table = $table;
        return $instance;
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: createQuery
     * ============================================
     * 
     * Objetivo:
     *   Montar a query INSERT final
     * 
     * Retorna:
     *   @return string Query SQL completa
     * 
     * Exceções:
     *   @throws Exception Se tabela não definida
     *   @throws Exception Se nenhum dado para inserir
     */
    private function createQuery(): string
    {
        if (empty($this->table)) {
            throw new Exception('A query precisa chamar o método into.');
        }

        if (empty($this->binds)) {
            throw new Exception('A query precisa dos dados para cadastrar.');
        }

        $fields = implode(', ', array_keys($this->binds));
        $placeholders = ':' . implode(', :', array_keys($this->binds));

        return "INSERT INTO {$this->table} ({$fields}) VALUES ({$placeholders})";
    }

    /**
     * ============================================
     * MÉTODO: insert
     * ============================================
     * 
     * Objetivo:
     *   Executar INSERT e retornar linhas afetadas
     * 
     * Parâmetros:
     *   @param array<string, mixed> $data Dados para inserir
     * 
     * Retorna:
     *   @return int Número de linhas inseridas
     * 
     * Exceções:
     *   @throws PDOException Se erro no banco
     *   @throws Exception Se dados vazios
     * 
     * Exemplo:
     *   $rowsInserted = InsertQuery::into('user')->insert([
     *     'name' => 'Maria',
     *     'email' => 'maria@email.com',
     *     'created_at' => date('Y-m-d H:i:s')
     *   ]);
     */
    public function insert(array $data): int
    {
        if (empty($data)) {
            throw new Exception('Dados para inserção não podem estar vazios.');
        }

        $this->binds = $data;
        $query = $this->createQuery();

        try {
            $result = $this->executeQuery($query, true);

            if (is_bool($result)) {
                return $result ? 1 : 0;
            }

            return (int)$result;
        } catch (PDOException $e) {
            error_log("Erro PDO na inserção: " . $e->getMessage());
            error_log("Query: " . $query);
            error_log("Dados: " . json_encode($data));
            throw $e;
        }
    }
}

/**
 * ============================================
 * CLASSE: UpdateQuery
 * ============================================
 * 
 * Responsabilidade:
 *   Construir e executar queries UPDATE
 *   Retorna número de linhas afetadas
 * 
 * Exemplo:
 *   UpdateQuery::table('user')
 *     ->set(['name' => 'Novo Nome'])
 *     ->where('id', '=', 1)
 *     ->update();
 * 
 * @package App\Database\Builder
 * @extends Builder
 * @author Sistema
 * @version 1.0
 */
