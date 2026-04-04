<?php

/**
 * ============================================
 * CLASSE ABSTRATA: Builder
 * ============================================
 * 
 * Responsabilidade:
 *   Classe base para todas as query builders (SELECT, INSERT, UPDATE, DELETE).
 *   Centraliza lógica comum: binds, where, execução, validações de segurança.
 * 
 * Recursos de Segurança:
 *   - Prepared statements obrigatórios
 *   - Whitelist de operadores SQL
 *   - Validação de nomes de campos (anti SQL injection)
 *   - Validação de nomes de banco
 *   - Binding seguro de valores
 * 
 * Herança:
 *   ReadQuery, InsertQuery, UpdateQuery, DeleteQuery estendem esta classe
 * 
 * @package App\Database\Builder
 * @abstract
 * @author Sistema
 * @version 1.0
 */

declare(strict_types=1);

namespace App\Database\Builder;

use App\Database\Connection;
use PDO;
use PDOException;
use Exception;

abstract class Builder
{
    /**
     * @var array<string, mixed> Valores para prepared statements
     * Exemplo: ['email' => 'teste@email.com', 'id' => 1]
     */
    protected array $binds = [];

    /**
     * @var array<string> Condições WHERE montadas
     * Exemplo: ['email = :email', 'AND status = :status']
     */
    protected array $where = [];

    /**
     * @var array<string> Array auxiliar para debug de queries
     */
    protected array $query = [];

    /**
     * @var string|null Nome do banco específico (null = padrão)
     */
    protected ?string $databaseName = null;

    /**
     * @var array<string> Operadores SQL permitidos (whitelist)
     */
    private const ALLOWED_OPERATORS = [
        '=',
        '!=',
        '<>',
        '<',
        '>',
        '<=',
        '>=',
        'LIKE',
        'NOT LIKE',
        'IN',
        'NOT IN',
        'IS',
        'IS NOT',
        'BETWEEN'
    ];

    /**
     * @var array<string> Operadores lógicos permitidos
     */
    private const ALLOWED_LOGIC = ['AND', 'OR'];

    /**
     * ============================================
     * MÉTODO: useDefaultDatabase
     * ============================================
     * 
     * Objetivo:
     *   Usar banco padrão definido em .env (DB_DATABASE)
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exemplo:
     *   ReadQuery::select('*')->from('user')->useDefaultDatabase()->first();
     */
    public function useDefaultDatabase(): static
    {
        $this->databaseName = null;
        return $this;
    }

    /**
     * ============================================
     * MÉTODO: useDecidPlayDatabase
     * ============================================
     * 
     * Objetivo:
     *   Usar banco DecidPlay (padrão)
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     */
    public function useDecidPlayDatabase(): static
    {
        $this->databaseName = null;
        return $this;
    }

    /**
     * ============================================
     * MÉTODO: useFilasDatabase
     * ============================================
     * 
     * Objetivo:
     *   Usar banco 'luciane' para filas
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     */
    public function useFilasDatabase(): static
    {
        $this->databaseName = 'luciane';
        return $this;
    }

    /**
     * ============================================
     * MÉTODO: useDatabase
     * ============================================
     * 
     * Objetivo:
     *   Especificar banco customizado
     * 
     * Parâmetros:
     *   @param string $databaseName Nome do banco
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exceções:
     *   @throws Exception Se nome do banco é inválido
     * 
     * Exemplo:
     *   ->useDatabase('meu_banco_secundario')
     */
    public function useDatabase(string $databaseName): static
    {
        if (!self::isValidDatabaseName($databaseName)) {
            throw new Exception("Invalid database name: {$databaseName}");
        }

        $this->databaseName = $databaseName;
        return $this;
    }

    /**
     * ============================================
     * MÉTODO PROTEGIDO: getConnection
     * ============================================
     * 
     * Objetivo:
     *   Obter conexão PDO para o banco configurado
     * 
     * Retorna:
     *   @return PDO Conexão preparada
     * 
     * Exceções:
     *   @throws Exception Se conexão falhar
     * 
     * Nota:
     *   NÃO retorna null - lança exceção em caso de erro
     */
    protected function getConnection(): ?PDO
    {
        try {
            return Connection::getConnection($this->databaseName);
        } catch (Exception $e) {
            error_log('Database connection error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * ============================================
     * MÉTODO: where
     * ============================================
     * 
     * Objetivo:
     *   Adicionar condição WHERE com validações de segurança
     * 
     * Parâmetros:
     *   @param string $field Nome do campo (validado)
     *   @param string $operator Operador SQL (whitelist)
     *   @param string|int|null $value Valor para bind
     *   @param string $logic Operador lógico (AND/OR)
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exceções:
     *   @throws Exception Se campo/operador/lógica inválidos
     * 
     * Exemplo:
     *   ->where('email', '=', 'test@test.com')
     *   ->where('status', '=', 1, 'AND')
     *   ->where('role', 'IN', '(1,2,3)')
     *   ->where('deleted_at', 'IS', null)
     */
    public function where(
        string $field,
        string $operator,
        string|int|null $value,
        string $logic = 'AND'
    ): static {
        // Validar nome do campo
        if (!self::isValidFieldName($field)) {
            throw new Exception("Invalid field name: {$field}");
        }

        // Validar operador SQL
        $operator = strtoupper(trim($operator));
        if (!in_array($operator, self::ALLOWED_OPERATORS, true)) {
            throw new Exception("Invalid operator: {$operator}");
        }

        // Validar operador lógico
        $logic = strtoupper(trim($logic));
        if (!in_array($logic, self::ALLOWED_LOGIC, true)) {
            throw new Exception("Invalid logic operator: {$logic}");
        }

        // Gerar placeholder seguro
        $placeholderBase = str_replace(['.', '-'], '', $field);
        $placeholder = $placeholderBase;
        $i = 1;
        while (array_key_exists($placeholder, $this->binds)) {
            $placeholder = $placeholderBase . '_' . $i;
            $i++;
        }

        // Validar placeholder gerado
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $placeholder)) {
            throw new Exception("Invalid placeholder generated from field: {$field}");
        }

        // Tratar operadores especiais (IS NULL)
        if (in_array($operator, ['IS', 'IS NOT'])) {
            $this->where[] = (empty($this->where) ? '' : " {$logic} ") . "{$field} {$operator} NULL";
        } else {
            // Adicionar condição com placeholder
            $this->where[] = (empty($this->where) ? '' : " {$logic} ") . "{$field} {$operator} :{$placeholder}";
            // Sanitizar e armazenar valor para bind
            $this->binds[$placeholder] = $value;
        }

        return $this;
    }

    /**
     * ============================================
     * MÉTODO PROTEGIDO: executeQuery
     * ============================================
     * 
     * Objetivo:
     *   Executar query preparada com proteções
     * 
     * Parâmetros:
     *   @param string $query SQL query montada
     *   @param bool $returnExecute Se true, retorna rowCount()
     * 
     * Retorna:
     *   @return mixed PDOStatement ou int (rowCount)
     * 
     * Exceções:
     *   @throws Exception Se validação de binds falha
     *   @throws Exception Se table não encontrada
     *   @throws Exception Se query falha
     * 
     * Nota:
     *   Valida todos os binds antes de executar
     */
    protected function executeQuery(string $query, bool $returnExecute = false): mixed
    {
        $connection = $this->getConnection();
        if (!$connection) {
            throw new Exception("Database connection unavailable");
        }

        try {
            // Log seguro (sem expor valores)
            error_log("Executing query: " . substr($query, 0, 100) . "...");

            $stmt = $connection->prepare($query);

            // Validar que todos os binds são escalares
            foreach ($this->binds as $key => $value) {
                if (!is_scalar($value) && $value !== null) {
                    throw new Exception("Bind value must be scalar or null, got " . gettype($value));
                }
            }

            // Executar com binds
            $stmt->execute($this->binds);
            return $returnExecute ? $stmt->rowCount() : $stmt;
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());

            // Tratar erro específico de table not found
            if ($e->getCode() === '42S02') {
                throw new Exception("Table not found");
            }

            throw new Exception("Database query failed: " . $e->getMessage());
        }
    }

    /**
     * ============================================
     * MÉTODO PRIVADO ESTÁTICO: isValidFieldName
     * ============================================
     * 
     * Objetivo:
     *   Validar nome de campo contra SQL injection
     * 
     * Parâmetros:
     *   @param string $field Nome do campo
     * 
     * Retorna:
     *   @return bool True se válido
     * 
     * Padrão:
     *   Permite apenas: [a-zA-Z0-9_.*,\s`]
     */
    private static function isValidFieldName(string $field): bool
    {
        return (bool)preg_match('/^[a-zA-Z0-9_.*,\s`]+$/', $field);
    }

    /**
     * ============================================
     * MÉTODO PRIVADO ESTÁTICO: isValidDatabaseName
     * ============================================
     * 
     * Objetivo:
     *   Validar nome de banco contra SQL injection
     * 
     * Parâmetros:
     *   @param string $databaseName Nome do banco
     * 
     * Retorna:
     *   @return bool True se válido (max 64 caracteres)
     * 
     * Padrão:
     *   Permite apenas: [a-zA-Z0-9_-] até 64 chars
     */
    private static function isValidDatabaseName(string $databaseName): bool
    {
        return (bool)preg_match('/^[a-zA-Z0-9_-]+$/', $databaseName) &&
            strlen($databaseName) <= 64;
    }

    /**
     * ============================================
     * MÉTODO PROTEGIDO: clearBinds
     * ============================================
     * 
     * Objetivo:
     *   Limpar array de binds para reutilizar builder
     * 
     * Uso:
     *   $query->clearBinds();
     */
    protected function clearBinds(): void
    {
        $this->binds = [];
    }

    /**
     * ============================================
     * MÉTODO PROTEGIDO: getBindCount
     * ============================================
     * 
     * Objetivo:
     *   Obter quantidade de binds (para debug)
     * 
     * Retorna:
     *   @return int Quantidade de binds
     */
    protected function getBindCount(): int
    {
        return count($this->binds);
    }
}
