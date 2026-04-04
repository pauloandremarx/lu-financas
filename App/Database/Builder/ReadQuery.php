<?php

/**
 * ============================================
 * CLASSE: ReadQuery (SELECT)
 * ============================================
 * 
 * Responsabilidade:
 *   Construir e executar queries SELECT com suporte a:
 *   - Campos customizados
 *   - WHERE conditions
 *   - JOINs
 *   - ORDER BY / GROUP BY
 *   - LIMIT / OFFSET
 *   - Paginação
 * 
 * Padrão Fluente:
 *   ReadQuery::select('*')
 *     ->from('user')
 *     ->where('role', '=', 'MASTER')
 *     ->order('created_at', 'DESC')
 *     ->first();
 * 
 * @package App\Database\Builder
 * @extends Builder
 * @author Sistema
 * @version 1.0
 */

declare(strict_types=1);

namespace App\Database\Builder;

use Exception;
use PDOException;

class ReadQuery extends Builder
{
    /**
     * @var string|null Tabela principal
     */
    private ?string $table = null;

    /**
     * @var string|null Campos a selecionar (separados por vírgula)
     */
    private ?string $fields = null;

    /**
     * @var string Cláusula ORDER BY
     */
    private string $order = '';

    /**
     * @var string Cláusula GROUP BY
     */
    private string $group = '';

    /**
     * @var array<string> JOINs adicionados
     */
    private array $join = [];

    /**
     * @var string Cláusula LIMIT/OFFSET
     */
    private string $limit = '';

    /**
     * ============================================
     * CONSTRUTOR
     * ============================================
     * 
     * Objetivo:
     *   Validar conexão ao instanciar
     * 
     * Exceções:
     *   @throws Exception Se não conseguir conectar
     */
    public function __construct()
    {
        if (!$this->getConnection()) {
            throw new Exception('Conexão com o banco de dados não disponível.');
        }
    }

    /**
     * ============================================
     * MÉTODO ESTÁTICO: select
     * ============================================
     * 
     * Objetivo:
     *   Iniciar query SELECT especificando campos
     * 
     * Parâmetros:
     *   @param string $fields Campos (padrão: '*')
     * 
     * Retorna:
     *   @return static Nova instância de ReadQuery
     * 
     * Exemplo:
     *   ReadQuery::select('id, name, email')
     *   ReadQuery::select('*')
     *   ReadQuery::select('COUNT(*) as total')
     */
    public static function select(string $fields = '*'): static
    {
        $instance = new static();
        $instance->fields = $fields;
        return $instance;
    }

    /**
     * ============================================
     * MÉTODO: from
     * ============================================
     * 
     * Objetivo:
     *   Especificar tabela principal
     * 
     * Parâmetros:
     *   @param string $table Nome da tabela
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exemplo:
     *   ->from('user')
     *   ->from('orders')
     */
    public function from(string $table): static
    {
        $this->table = $table;
        return $this;
    }

    /**
     * ============================================
     * MÉTODO: join
     * ============================================
     * 
     * Objetivo:
     *   Adicionar JOIN à query
     * 
     * Parâmetros:
     *   @param string $foreignTable Tabela para join
     *   @param string $logic Condição ON
     *   @param string $type Tipo de join (inner, left, right, full)
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exemplo:
     *   ->join('profile', 'user.id = profile.user_id', 'left')
     *   ->join('roles', 'user.role_id = roles.id')
     */
    public function join(string $foreignTable, string $logic, string $type = 'inner'): static
    {
        $this->join[] = " {$type} JOIN {$foreignTable} ON {$logic}";
        return $this;
    }

    /**
     * ============================================
     * MÉTODO: limit
     * ============================================
     * 
     * Objetivo:
     *   Adicionar LIMIT e opcionalmente OFFSET
     * 
     * Parâmetros:
     *   @param int $limit Número de registros
     *   @param int|null $offset Offset (opcional)
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exemplo:
     *   ->limit(10)           // LIMIT 10
     *   ->limit(10, 20)       // LIMIT 10 OFFSET 20
     */
    public function limit(int $limit, int $offset = null): static
    {
        $this->limit = " LIMIT {$limit}";
        if ($offset !== null) {
            $this->limit .= " OFFSET {$offset}";
        }
        return $this;
    }

    /**
     * ============================================
     * MÉTODO: order
     * ============================================
     * 
     * Objetivo:
     *   Adicionar ORDER BY
     * 
     * Parâmetros:
     *   @param string $field Campo para ordenar
     *   @param string $direction ASC ou DESC (padrão: ASC)
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exemplo:
     *   ->order('created_at', 'DESC')
     *   ->order('name', 'ASC')
     */
    public function order(string $field, string $direction = 'ASC'): static
    {
        $this->order = " ORDER BY {$field} {$direction}";
        return $this;
    }

    /**
     * ============================================
     * MÉTODO: group
     * ============================================
     * 
     * Objetivo:
     *   Adicionar GROUP BY
     * 
     * Parâmetros:
     *   @param string $field Campo para agrupar
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exemplo:
     *   ->group('role')
     *   ->group('status')
     */
    public function group(string $field): static
    {
        $this->group = " GROUP BY {$field}";
        return $this;
    }

    /**
     * ============================================
     * MÉTODO: count
     * ============================================
     * 
     * Objetivo:
     *   Executar COUNT(*) e retornar total
     * 
     * Retorna:
     *   @return int Total de registros
     * 
     * Exemplo:
     *   $total = ReadQuery::select('*')
     *     ->from('user')
     *     ->where('role', '=', 'MASTER')
     *     ->count();
     */
    public function count(): int
    {
        if (!$this->table) {
            throw new Exception('A query precisa definir uma tabela.');
        }

        $query = 'SELECT COUNT(*) as total FROM ' . $this->table;
        $query .= !empty($this->join) ? implode(' ', $this->join) : '';
        $query .= !empty($this->where) ? ' WHERE ' . implode(' ', $this->where) : '';
        $query .= $this->group;

        $this->query['count'][] = $query;

        try {
            $stmt = $this->executeQuery($query);
            $result = $stmt->fetchObject();
            return (int)($result->total ?? 0);
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /**
     * ============================================
     * MÉTODO: whereRaw
     * ============================================
     * 
     * Objetivo:
     *   Adicionar WHERE com SQL bruto (para funções como DATE(), SUM())
     * 
     * Parâmetros:
     *   @param string $rawSql SQL bruto
     *   @param array $binds Valores para binding (opcional)
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exemplo:
     *   ->whereRaw("DATE(created_at) = '2024-01-01'")
     *   ->whereRaw("SUM(amount) > ?", [1000])
     */
    public function whereRaw(string $rawSql, array $binds = []): static
    {
        $this->where[] = $rawSql;
        foreach ($binds as $bind) {
            $this->binds[] = $bind;
        }
        return $this;
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: createQuery
     * ============================================
     * 
     * Objetivo:
     *   Montar a query SELECT final
     * 
     * Parâmetros:
     *   @param bool $count Se true, monta para contagem
     * 
     * Retorna:
     *   @return string Query SQL completa
     * 
     * Exceções:
     *   @throws Exception Se campos ou tabela não definidos
     */
    private function createQuery(bool $count = false): string
    {
        if (!$this->fields) {
            throw new Exception('A query precisa chamar o método select.');
        }
        if (!$this->table) {
            throw new Exception('A query precisa chamar o método from.');
        }

        $query = $count ? 'SELECT count(*) as count ' : 'SELECT ';
        $query .= $count ? 'FROM ' : "{$this->fields} FROM ";
        $query .= $this->table;
        $query .= !empty($this->join) ? implode(' ', $this->join) : '';
        $query .= !empty($this->where) ? ' WHERE ' . implode(' ', $this->where) : '';
        $query .= $this->group;
        $query .= $this->order;
        $query .= $this->limit;

        return $query;
    }

    /**
     * ============================================
     * MÉTODO: get
     * ============================================
     * 
     * Objetivo:
     *   Executar query e retornar todos os registros
     * 
     * Retorna:
     *   @return object {rows: array, query: array}
     * 
     * Exemplo:
     *   $result = ReadQuery::select('*')
     *     ->from('user')
     *     ->get();
     *   
     *   foreach ($result->rows as $user) {
     *     echo $user['name'];
     *   }
     */
    public function get(): object
    {
        $query = $this->createQuery();
        $this->query['get'][] = $query;

        try {
            $stmt = $this->executeQuery($query);
            return (object)[
                'rows'  => $stmt->fetchAll(),
                'query' => $this->query
            ];
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /**
     * ============================================
     * MÉTODO: first
     * ============================================
     * 
     * Objetivo:
     *   Executar query e retornar APENAS o primeiro registro
     * 
     * Retorna:
     *   @return object|null Primeiro registro ou null
     * 
     * Exemplo:
     *   $user = ReadQuery::select('*')
     *     ->from('user')
     *     ->where('email', '=', 'test@test.com')
     *     ->first();
     *   
     *   if ($user) {
     *     echo $user->name;
     *   }
     */
    public function first(): ?object
    {
        $query = $this->createQuery();
        $this->query['first'][] = $query;

        try {
            $stmt = $this->executeQuery($query);
            return $stmt->fetchObject() ?: null;
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /**
     * ============================================
     * MÉTODO: all
     * ============================================
     * 
     * Objetivo:
     *   Executar query retornando registros como OBJETOS
     * 
     * Retorna:
     *   @return object {rows: array<object>, query: array}
     * 
     * Exemplo:
     *   $result = ReadQuery::select('*')
     *     ->from('user')
     *     ->all();
     *   
     *   foreach ($result->rows as $user) {
     *     echo $user->name;  // Acesso como objeto
     *   }
     */
    public function all(): object
    {
        $connection = $this->getConnection();
        if (!$connection) {
            throw new Exception('Conexão com o banco de dados não disponível.');
        }

        $query = $this->createQuery();
        $this->query['all'][] = $query;

        try {
            $stmt = $this->executeQuery($query);
            return (object)[
                'rows'  => $stmt->fetchAll(\PDO::FETCH_OBJ),
                'query' => $this->query
            ];
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /**
     * ============================================
     * MÉTODO: paginate
     * ============================================
     * 
     * Objetivo:
     *   Executar query com paginação automática
     * 
     * Parâmetros:
     *   @param int $itemsPerPage Registros por página (padrão: 10)
     * 
     * Retorna:
     *   @return object {rows: array, render: string, query: array}
     * 
     * Exemplo:
     *   $result = ReadQuery::select('*')
     *     ->from('user')
     *     ->paginate(15);
     *   
     *   foreach ($result->rows as $user) {
     *     echo $user['name'];
     *   }
     *   echo $result->render();  // Links de paginação
     */
    public function paginate(int $itemsPerPage = 10): object
    {
        $connection = $this->getConnection();
        if (!$connection) {
            throw new Exception('Conexão com o banco de dados não disponível.');
        }

        $paginate = $this->getPaginateInstanceAndConfig($itemsPerPage);
        $stmt = $this->executeQuery($this->getQueryToPaginate($paginate), false);

        return (object)[
            'rows'   => $stmt->fetchAll(),
            'render' => $paginate->render(),
            'query'  => $this->query
        ];
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: getPaginateInstanceAndConfig
     * ============================================
     * 
     * Objetivo:
     *   Criar e configurar instância Paginate
     * 
     * Parâmetros:
     *   @param int $itemsPerPage Itens por página
     * 
     * Retorna:
     *   @return Paginate Instância configurada
     */
    private function getPaginateInstanceAndConfig(int $itemsPerPage): Paginate
    {
        $query = $this->createQuery(true);
        $paginate = new Paginate();
        $paginate->setItemsPerPage($itemsPerPage);
        $paginate->setPageIdentification('page');
        $paginate->setQueryCount($query);
        $paginate->setBinds($this->binds);
        $this->query['paginate'][] = $query;
        return $paginate;
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: getQueryToPaginate
     * ============================================
     * 
     * Objetivo:
     *   Montar query com LIMIT/OFFSET para paginação
     * 
     * Parâmetros:
     *   @param Paginate $paginate Instância Paginate
     * 
     * Retorna:
     *   @return string Query com paginação
     */
    private function getQueryToPaginate(Paginate $paginate): string
    {
        $queryToPaginate = $this->createQuery();
        $queryToPaginate .= $paginate->queryToPaginate();
        $this->query['paginate'][] = $queryToPaginate;
        return $queryToPaginate;
    }
}
