<?php

namespace app\traits;

use PDOException;
use Psr\Log\LoggerInterface;

trait Read
{
    protected $logger;

    public function setLogger(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function find($fetchAll = true)
    {
        try {
            $query = $this->connection->query("SELECT * FROM {$this->table}");
            return $fetchAll ? $query->fetchAll() : $query->fetch();
        } catch (PDOException $e) {
            if ($this->logger) {
                $this->logger->error('Database query error: ' . $e->getMessage());
            }
            throw new \RuntimeException('An error occurred while fetching data.');
        }
    }

    public function findBy($field, $value, $fetchAll = false)
    {
        try {
            $prepared = $this->connection->prepare("SELECT * FROM {$this->table} WHERE {$field} = :{$field}");
            $prepared->bindValue(":{$field}", $value);
            $prepared->execute();
            return $fetchAll ? $prepared->fetchAll() : $prepared->fetch();
        } catch (PDOException $e) {
            if ($this->logger) {
                $this->logger->error('Database query error: ' . $e->getMessage());
            }
            throw new \RuntimeException('An error occurred while fetching data.');
        }
    }
}
