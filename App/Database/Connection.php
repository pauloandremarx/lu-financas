<?php

/**
 * ============================================
 * CLASSE: Connection
 * ============================================
 * 
 * Responsabilidade:
 *   Gerenciar conexões PDO seguras com múltiplos bancos de dados.
 *   Implementa singleton pattern para reutilizar conexões.
 * 
 * Recursos de Segurança:
 *   - Whitelist de bancos de dados permitidos
 *   - Validação de variáveis de ambiente
 *   - Prepared statements obrigatórios
 *   - Tratamento seguro de exceções
 * 
 * Uso:
 *   $pdo = Connection::getConnection();           // Banco padrão
 *   $pdo = Connection::getConnection('luciane');  // Banco específico
 *   $pdo = Connection::use('lu-financas');        // Alias
 * 
 * @package App\Database
 * @author Sistema
 * @version 1.0
 */

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;

class Connection
{
    /**
     * @var PDO|null Conexão padrão (singleton)
     */
    private static ?PDO $defaultConnection = null;

    /**
     * @var array<string, PDO> Pool de conexões nomeadas
     */
    private static array $connections = [];

    /**
     * @var int Limite máximo de conexões simultâneas (produção)
     */
    private static int $maxConnections = 10;

    /**
     * @var array<string> Whitelist de bancos permitidos
     */
    private static array $allowedDatabases = [
        'lu-financas',
        'luciane',
        'decidplayfilas'
    ];

    /**
     * ============================================
     * MÉTODO: getConnection
     * ============================================
     * 
     * Objetivo:
     *   Obter conexão PDO para banco padrão ou específico.
     * 
     * Parâmetros:
     *   @param string|null $databaseName Nome do banco (null = usa padrão)
     * 
     * Retorna:
     *   @return PDO Conexão PDO preparada
     * 
     * Exceções:
     *   @throws Exception Se banco não está na whitelist
     *   @throws Exception Se variáveis de ambiente faltam
     *   @throws Exception Se conexão falhar
     * 
     * Exemplo:
     *   $pdo = Connection::getConnection();
     *   $pdo = Connection::getConnection('luciane');
     */
    public static function getConnection(string $databaseName = null): PDO
    {
        if ($databaseName === null) {
            return self::getDefaultConnection();
        }

        if (!self::isDatabaseAllowed($databaseName)) {
            throw new \Exception("Database '{$databaseName}' is not allowed");
        }

        return self::getNamedConnection($databaseName);
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: getDefaultConnection
     * ============================================
     * 
     * Objetivo:
     *   Obter/criar conexão padrão usando DB_DATABASE do .env
     * 
     * Retorna:
     *   @return PDO Conexão padrão (singleton)
     */
    private static function getDefaultConnection(): PDO
    {
        if (self::$defaultConnection === null) {
            self::validateEnvironmentVariables();

            $host = $_ENV['DB_HOST'];
            $port = $_ENV['DB_PORT'] ?? '3306';
            $dbname = $_ENV['DB_DATABASE'];
            $username = $_ENV['DB_USERNAME'];
            $password = $_ENV['DB_PASSWORD'] ?? '';

            self::$defaultConnection = self::createConnection($host, $port, $dbname, $username, $password);
        }

        return self::$defaultConnection;
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: getNamedConnection
     * ============================================
     * 
     * Objetivo:
     *   Obter/criar conexão específica para banco nomeado
     * 
     * Parâmetros:
     *   @param string $databaseName Nome do banco
     * 
     * Retorna:
     *   @return PDO Conexão específica
     */
    private static function getNamedConnection(string $databaseName): PDO
    {
        if (!isset(self::$connections[$databaseName])) {
            // ============================================
            // SEGURANÇA: Verificar limite de conexões
            // ============================================
            self::enforceConnectionLimit();

            self::validateEnvironmentVariables();

            $host = $_ENV['DB_HOST'];
            $port = $_ENV['DB_PORT'] ?? '3306';
            $username = $_ENV['DB_USERNAME'];
            $password = $_ENV['DB_PASSWORD'] ?? '';

            self::$connections[$databaseName] = self::createConnection(
                $host,
                $port,
                $databaseName,
                $username,
                $password
            );
        }

        return self::$connections[$databaseName];
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: createConnection
     * ============================================
     * 
     * Objetivo:
     *   Criar conexão PDO com configurações de segurança
     * 
     * Parâmetros:
     *   @param string $host Host do servidor
     *   @param string $port Porta do servidor
     *   @param string $dbname Nome do banco
     *   @param string $username Usuário
     *   @param string $password Senha
     * 
     * Retorna:
     *   @return PDO Conexão configurada e testada
     * 
     * Exceções:
     *   @throws Exception Se porta é inválida
     *   @throws Exception Se conexão falha
     */
    private static function createConnection(
        string $host,
        string $port,
        string $dbname,
        string $username,
        string $password
    ): PDO {
        $host = self::parseHost($host, $port);

        if (!is_numeric($port) || (int)$port < 1 || (int)$port > 65535) {
            throw new \Exception('Invalid database port');
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        try {
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 30,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
            ]);

            error_log("Database connection established to '{$dbname}'");
            return $pdo;
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new \Exception("Database connection failed");
        }
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: parseHost
     * ============================================
     * 
     * Objetivo:
     *   Fazer parse do host separando porta se incluída
     *   Valida contra SQL injection
     * 
     * Parâmetros:
     *   @param string $host Host com ou sem porta
     *   @param string &$port Referência para atualizar porta
     * 
     * Retorna:
     *   @return string Host limpo
     * 
     * Exceções:
     *   @throws Exception Se host contém caracteres suspeitos
     */
    private static function parseHost(string $host, string &$port): string
    {
        if (strpos($host, ';') !== false || strpos($host, "'") !== false || strpos($host, '"') !== false) {
            throw new \Exception('Invalid host format');
        }

        if (strpos($host, ':') !== false) {
            $parts = explode(':', $host, 2);
            if (count($parts) !== 2) {
                throw new \Exception('Invalid host format');
            }

            list($cleanHost, $hostPort) = $parts;
            $port = $hostPort;
            return $cleanHost;
        }

        return $host;
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: enforceConnectionLimit
     * ============================================
     * 
     * Objetivo:
     *   Garantir que não ultrapassamos limite de conexões em produção
     *   Em desenvolvimento (localhost), limite é ignorado
     * 
     * Exceções:
     *   @throws Exception Se limite foi atingido em produção
     */
    private static function enforceConnectionLimit(): void
    {
        $env = $_ENV['APP_ENV'] ?? 'development';
        $isProduction = strtolower($env) === 'production';

        // Só aplicar limite em produção
        if (!$isProduction) {
            return;
        }

        // Obter limite do .env ou usar padrão
        $maxConnections = (int)($_ENV['DB_MAX_CONNECTIONS'] ?? '10');
        $currentConnections = count(self::$connections);

        if (self::$defaultConnection !== null) {
            $currentConnections++;
        }

        if ($currentConnections >= $maxConnections) {
            error_log("Connection limit reached: {$currentConnections}/{$maxConnections}");
            throw new \Exception("Database connection limit exceeded ({$currentConnections}/{$maxConnections})");
        }
    }
    private static function validateEnvironmentVariables(): void
    {
        $required = ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME'];

        foreach ($required as $var) {
            if (empty($_ENV[$var])) {
                throw new \Exception("Missing required environment variable: {$var}");
            }
        }

        // DB_PASSWORD é opcional (pode ser vazio em localhost, preenchido em servidor)
        if (!isset($_ENV['DB_PASSWORD'])) {
            $_ENV['DB_PASSWORD'] = '';
        }
    }

    /**
     * ============================================
     * MÉTODO PRIVADO: isDatabaseAllowed
     * ============================================
     * 
     * Objetivo:
     *   Validar se banco está na whitelist
     * 
     * Parâmetros:
     *   @param string $databaseName Nome do banco
     * 
     * Retorna:
     *   @return bool True se permitido
     */
    private static function isDatabaseAllowed(string $databaseName): bool
    {
        if (!in_array($databaseName, self::$allowedDatabases, true)) {
            error_log("Attempt to connect to unauthorized database: {$databaseName}");
            return false;
        }

        return true;
    }

    /**
     * ============================================
     * MÉTODO: addAllowedDatabase
     * ============================================
     * 
     * Objetivo:
     *   Adicionar banco à whitelist em runtime
     * 
     * Parâmetros:
     *   @param string $databaseName Nome do banco
     */
    public static function addAllowedDatabase(string $databaseName): void
    {
        if (!in_array($databaseName, self::$allowedDatabases, true)) {
            self::$allowedDatabases[] = $databaseName;
        }
    }

    /**
     * ============================================
     * MÉTODO: getDecidPlayConnection
     * ============================================
     * 
     * Objetivo:
     *   Conveniência para banco padrão
     * 
     * Retorna:
     *   @return PDO Conexão padrão
     */
    public static function getDecidPlayConnection(): PDO
    {
        return self::getConnection();
    }

    /**
     * ============================================
     * MÉTODO: getFilasConnection
     * ============================================
     * 
     * Objetivo:
     *   Conveniência para banco 'luciane'
     * 
     * Retorna:
     *   @return PDO Conexão para 'luciane'
     */
    public static function getFilasConnection(): PDO
    {
        return self::getConnection('luciane');
    }

    /**
     * ============================================
     * MÉTODO: use
     * ============================================
     * 
     * Objetivo:
     *   Alias flexível para trocar banco
     * 
     * Parâmetros:
     *   @param string $databaseName Nome do banco
     * 
     * Retorna:
     *   @return PDO Conexão
     */
    public static function use(string $databaseName): PDO
    {
        return self::getConnection($databaseName);
    }

    /**
     * ============================================
     * MÉTODO: closeAll
     * ============================================
     * 
     * Objetivo:
     *   Fechar todas as conexões (cleanup)
     * 
     * Uso:
     *   Connection::closeAll();
     */
    public static function closeAll(): void
    {
        self::$defaultConnection = null;
        self::$connections = [];
    }
}
