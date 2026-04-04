<?php

declare(strict_types=1);

namespace App\Database\Builder;

use Exception;
use PDOException;

class UpdateQuery extends Builder
{
    /**
     * @var string Nome da tabela
     */
    private string $table;

    /**
     * @var array<string, mixed> Dados para atualizar
     */
    private array $data = [];

    /**
     * ============================================
     * MÉTODO ESTÁTICO: table
     * ============================================
     * 
     * Objetivo:
     *   Iniciar query UPDATE especificando tabela
     * 
     * Parâmetros:
     *   @param string $table Nome da tabela
     * 
     * Retorna:
     *   @return static Nova instância de UpdateQuery
     * 
     * Exemplo:
     *   UpdateQuery::table('user')
     *   UpdateQuery::table('orders')
     */
    public static function table(string $table): static
    {
        $instance = new static();
        $instance->table = $table;
        return $instance;
    }

    /**
     * ============================================
     * MÉTODO: set
     * ============================================
     * 
     * Objetivo:
     *   Definir dados a serem atualizados
     * 
     * Parâmetros:
     *   @param array<string, mixed> $data Campos e valores
     * 
     * Retorna:
     *   @return static Para encadeamento fluente
     * 
     * Exemplo:
     *   ->set(['name' => 'João', 'updated_at' => date('Y-m-d H:i:s')])
     */
    public function set(array $data): static
    {
        $this->data = $data;
        return $this;
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: createQuery
     * ============================================
     * 
     * Objetivo:
     *   Montar a query UPDATE final
     * 
     * Retorna:
     *   @return string Query SQL completa
     * 
     * Exceções:
     *   @throws Exception Se tabela não definida
     *   @throws Exception Se nenhum dado para atualizar
     */
    private function createQuery(): string
    {
        if (empty($this->table)) {
            throw new Exception('A query precisa chamar o método table.');
        }

        if (empty($this->data)) {
            throw new Exception('A query precisa de dados para atualizar.');
        }

        $setParts = [];
        foreach ($this->data as $field => $value) {
            $setParts[] = "{$field} = :{$field}";
            $this->binds[$field] = $value;
        }

        $query = "UPDATE {$this->table} SET " . implode(', ', $setParts);
        if (!empty($this->where)) {
            $query .= ' WHERE ' . implode(' ', $this->where);
        }

        return $query;
    }

    /**
     * ============================================
     * MÉTODO: update
     * ============================================
     * 
     * Objetivo:
     *   Executar UPDATE e retornar linhas afetadas
     * 
     * Retorna:
     *   @return int Número de linhas atualizadas
     * 
     * Exceções:
     *   @throws PDOException Se erro no banco
     * 
     * Exemplo:
     *   $rowsUpdated = UpdateQuery::table('user')
     *     ->set(['name' => 'Novo Nome'])
     *     ->where('id', '=', 1)
     *     ->update();
     */
    public function update(): int
    {
        $query = $this->createQuery();

        try {
            return (int)$this->executeQuery($query, true);
        } catch (PDOException $e) {
            throw $e;
        }
    }
}
