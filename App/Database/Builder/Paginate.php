<?php
declare(strict_types=1);

namespace App\Database\Builder;

use App\Database\Connection;
use Exception;
use PDO;

class Paginate
{
    private int $currentPage = 1;
    private string $pageIdentification = 'page';
    private int $itemsPerPage = 10;
    private int $linksPerPage = 5;
    private int $totalPages = 0;
    private int $offset = 0;
    private int $totalItems = 0;
    private array $binds = [];
    private string $queryCount = '';

    public function setItemsPerPage(int $itemsPerPage): void
    {
        $this->itemsPerPage = $itemsPerPage;
    }

    public function setPageIdentification(string $pageIdentification): void
    {
        $this->pageIdentification = $pageIdentification;
    }

    public function setQueryCount(string $queryCount): void
    {
        $this->queryCount = $queryCount;
    }

    public function setLinksPerPage(int $linksPerPage): void
    {
        $this->linksPerPage = $linksPerPage;
    }

    public function setBinds(array $binds): void
    {
        $this->binds = $binds;
    }

    /**
     * Inicializa os cálculos da paginação.
     */
    private function initializePagination(): void
    {
        $connection = Connection::getConnection();
        if (!$connection) {
            throw new Exception("Conexão com o banco de dados não disponível.");
        }
        $stmt = $connection->prepare($this->queryCount);
        $stmt->execute($this->binds);
        $result = $stmt->fetchObject();
        $this->totalItems = (int) ($result->count ?? 0);
        $this->currentPage = isset($_GET[$this->pageIdentification]) ? (int) $_GET[$this->pageIdentification] : 1;
        $this->offset = ($this->currentPage - 1) * $this->itemsPerPage;
        $this->totalPages = (int) ceil($this->totalItems / $this->itemsPerPage);
    }

    /**
     * Retorna a parte da query de LIMIT e OFFSET para paginação.
     */
    public function queryToPaginate(): string
    {
        $this->initializePagination();
        return " LIMIT {$this->itemsPerPage} OFFSET {$this->offset}";
    }

    /**
     * Renderiza os links de paginação.
     */
    public function render(): string
    {
        $this->initializePagination();
        $links = '<ul class="pagination">';

        if ($this->currentPage > 1) {
            $prevPage = $this->currentPage - 1;
            $firstQuery = http_build_query(array_merge($_GET, [$this->pageIdentification => 1]));
            $prevQuery = http_build_query(array_merge($_GET, [$this->pageIdentification => $prevPage]));
            $links .= "<li class='page-item'><a href='?{$firstQuery}' class='page-link'>Primeira</a></li>";
            $links .= "<li class='page-item'><a href='?{$prevQuery}' class='page-link'>Anterior</a></li>";
        }

        for ($i = max(1, $this->currentPage - $this->linksPerPage); $i <= min($this->totalPages, $this->currentPage + $this->linksPerPage); $i++) {
            $activeClass = ($this->currentPage === $i) ? 'active' : '';
            $pageQuery = http_build_query(array_merge($_GET, [$this->pageIdentification => $i]));
            $links .= "<li class='page-item {$activeClass}'><a href='?{$pageQuery}' class='page-link'>{$i}</a></li>";
        }

        if ($this->currentPage < $this->totalPages) {
            $nextPage = $this->currentPage + 1;
            $lastQuery = http_build_query(array_merge($_GET, [$this->pageIdentification => $this->totalPages]));
            $nextQuery = http_build_query(array_merge($_GET, [$this->pageIdentification => $nextPage]));
            $links .= "<li class='page-item'><a href='?{$nextQuery}' class='page-link'>Próxima</a></li>";
            $links .= "<li class='page-item'><a href='?{$lastQuery}' class='page-link'>Última</a></li>";
        }

        $links .= '</ul>';
        return $links;
    }
}
