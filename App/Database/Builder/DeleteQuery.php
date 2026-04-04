<?php

declare(strict_types=1);

namespace App\Database\Builder;

use Exception;
use PDOException;

/**
 * ============================================
 * CLASSE: DeleteQuery
 * ============================================
 * 
 * Responsabilidade:
 *   Construir e executar queries DELETE
 *   Retorna número de linhas afetadas
 * 
 * Exemplo:
 *   DeleteQuery::table('user')
 *     ->where('id', '=', 1)
 *     ->delete();
 * 
 * Nota Importante:
 *   SEMPRE use WHERE clause para evitar deletar tudo!
 * 
 * @package App\Database\Builder
 * @extends Builder
 * @author Sistema
 * @version 1.0
 */

class DeleteQuery extends Builder
{
    /**
     * @var string Nome da tabela
     */
    private string $table;

    /**
     * ============================================
     * MÉTODO ESTÁTICO: table
     * ============================================
     * 
     * Objetivo:
     *   Iniciar query DELETE especificando tabela
     * 
     * Parâmetros:
     *   @param string $table Nome da tabela
     * 
     * Retorna:
     *   @return static Nova instância de DeleteQuery
     * 
     * Exemplo:
     *   DeleteQuery::table('user')
     *   DeleteQuery::table('orders')
     */
    public static function table(string $table): static
    {
        $instance = new static();
        $instance->table = $table;
        return $instance;
    }

    /**
     * ============================================
     * MÉTODO ESTÁTICO: from
     * ============================================
     * 
     * Objetivo:
     *   Alias para table() para consistência com ReadQuery
     * 
     * Parâmetros:
     *   @param string $table Nome da tabela
     * 
     * Retorna:
     *   @return static Nova instância de DeleteQuery
     * 
     * Exemplo:
     *   DeleteQuery::from('user')
     */
    public static function from(string $table): static
    {
        return static::table($table);
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: createQuery
     * ============================================
     * 
     * Objetivo:
     *   Montar a query DELETE final
     * 
     * Retorna:
     *   @return string Query SQL completa
     * 
     * Exceções:
     *   @throws Exception Se tabela não definida
     */
    private function createQuery(): string
    {
        if (empty($this->table)) {
            throw new Exception('A query precisa chamar o método table (ou from) para deletar.');
        }

        $query = "DELETE FROM {$this->table}";

        if (!empty($this->where)) {
            $query .= ' WHERE ' . implode(' ', $this->where);
        }

        return $query;
    }

    /**
     * ============================================
     * MÉTODO: delete
     * ============================================
     * 
     * Objetivo:
     *   Executar DELETE e retornar linhas afetadas
     * 
     * Retorna:
     *   @return int Número de linhas deletadas
     * 
     * Exceções:
     *   @throws PDOException Se erro no banco
     * 
     * Exemplo:
     *   $rowsDeleted = DeleteQuery::table('user')
     *     ->where('id', '=', 1)
     *     ->delete();
     */
    public function delete(): int
    {
        $query = $this->createQuery();

        try {
            return (int)$this->executeQuery($query, true);
        } catch (PDOException $e) {
            throw $e;
        }
    }
}
