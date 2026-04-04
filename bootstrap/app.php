<?php
// public/index.php
// Reporte de erros configurado apÃ³s carregar o ambiente

// ============================================
// 1. SEGURANÇA: Session Hardening
// ============================================
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 1 : 0);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.gc_maxlifetime', 3600); // 1 hora

session_start();

date_default_timezone_set('America/Sao_Paulo');

$bootstrapLogDir = __DIR__ . '/../storage/logs';
if (!is_dir($bootstrapLogDir)) {
    @mkdir($bootstrapLogDir, 0755, true);
}
$bootstrapLogFile = $bootstrapLogDir . '/php_fatal.log';
$bootstrapLogger = static function (string $message) use ($bootstrapLogFile): void {
    @file_put_contents(
        $bootstrapLogFile,
        '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL,
        FILE_APPEND
    );
};

set_exception_handler(static function (\Throwable $e) use ($bootstrapLogger): void {
    $bootstrapLogger('UNCAUGHT EXCEPTION: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $bootstrapLogger($e->getTraceAsString());
    http_response_code(500);
});

register_shutdown_function(static function () use ($bootstrapLogger): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $bootstrapLogger('FATAL ERROR: ' . ($error['message'] ?? 'unknown') . ' in ' . ($error['file'] ?? 'unknown') . ':' . ($error['line'] ?? 0));
    }
});

// ============================================
// 2. SEGURANÇA: Headers de Proteção
// ============================================
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// ============================================
// 3. SEGURANÇA: Bloquear Path Traversal
// ============================================
if (
    strpos($_SERVER['REQUEST_URI'] ?? '', '..') !== false ||
    strpos($_SERVER['REQUEST_URI'] ?? '', '//') !== false
) {
    http_response_code(400);
    die('Bad Request');
}

require __DIR__ . '/../vendor/autoload.php';

use Slim\Factory\AppFactory;
use DI\Container;
use Dotenv\Dotenv;
use Psr\Http\Message\ServerRequestInterface;

// Carrega as variáveis de ambiente antes de resolver o base path
$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

require_once __DIR__ . '/../App/Helpers/AppPaths.php';
require_once __DIR__ . '/../App/Helpers/Helpers.php';
require_once __DIR__ . '/../App/Helpers/Flash.php';

$bootstrapLogger('BOOTSTRAP: request=' . ($_SERVER['REQUEST_URI'] ?? '') . ' script=' . ($_SERVER['SCRIPT_NAME'] ?? '') . ' base_path=' . BASE_PATH);

// ============================================
// 0. ERROS: Configurar exibiÃ§Ã£o por ambiente
// ============================================
$isDev = ($_ENV['APP_ENV'] ?? 'production') === 'development'
    || ($_ENV['APP_DEBUG'] ?? '0') === '1';
error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('display_startup_errors', $isDev ? '1' : '0');

$container = new Container();
AppFactory::setContainer($container);
$app = AppFactory::create();

// Define o servidor de requisições para o Slim
$container->set(ServerRequestInterface::class, function () {
    return \Slim\Psr7\Factory\ServerRequestFactory::createFromGlobals();
});

$app->setBasePath(BASE_PATH);

// Limpa o prefixo /public da URL quando alguém acessa o front controller diretamente
$app->add(function ($request, $handler) {
    $uri = $request->getUri();
    $path = $uri->getPath();
    $publicPrefix = PUBLIC_PATH_PREFIX;

    if ($publicPrefix !== '/public' && str_starts_with($path, $publicPrefix . '/')) {
        $cleanPath = substr($path, strlen($publicPrefix));
    } elseif ($path === $publicPrefix || str_starts_with($path, '/public/')) {
        $cleanPath = preg_replace('#^/public#', '', $path) ?: '/';
    } else {
        $cleanPath = null;
    }

    if ($cleanPath !== null) {
        $targetPath = (BASE_PATH === '' ? '' : BASE_PATH) . ($cleanPath === '' ? '/' : $cleanPath);
        $query = $uri->getQuery();
        if ($query !== '') {
            $targetPath .= '?' . $query;
        }

        $response = new \Slim\Psr7\Response();
        return $response
            ->withHeader('Location', $targetPath)
            ->withStatus(301);
    }

    return $handler->handle($request);
});

// Normaliza URLs com barra final para evitar rotas duplicadas em produção
$app->add(function ($request, $handler) {
    $uri = $request->getUri();
    $path = $uri->getPath();
    $trimmedPath = rtrim($path, '/');

    if ($trimmedPath === '') {
        $trimmedPath = '/';
    }

    if (
        $path !== '/'
        && $path !== BASE_PATH_URL
        && str_ends_with($path, '/')
    ) {
        $targetPath = $trimmedPath;
        $query = $uri->getQuery();
        if ($query !== '') {
            $targetPath .= '?' . $query;
        }

        $response = new \Slim\Psr7\Response();
        return $response
            ->withHeader('Location', $targetPath)
            ->withStatus(301);
    }

    return $handler->handle($request);
});

// Configuração do RouteParser
$container->set('routeParser', function () use ($app) {
    return $app->getRouteCollector()->getRouteParser();
});

// Função para incluir arquivos com parâmetros
function requireFileWithParams($path, ...$params)
{
    // ============================================
    // 4. SEGURANÇA: Safe File Inclusion
    // ============================================
    // Bloquear path traversal
    if (strpos($path, '..') !== false || strpos($path, "\0") !== false) {
        throw new Exception('Invalid file path');
    }

    $baseDir = __DIR__ . '/../';
    $fullPath = $baseDir . $path;

    if (file_exists($fullPath)) {
        return require $fullPath;
    } else {
        $realPath = glob($baseDir . strtolower($path));
        if (!empty($realPath)) {
            return require $realPath[0];
        } else {
            throw new Exception("Arquivo não encontrado: " . $path);
        }
    }
}

// Registra o serviço de renderização
requireFileWithParams('App/Helpers/Render.php')($container);

// ============================================
// 5. SEGURANÃƒâ€¡A: CSRF simples via sessÃ£o
// ============================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$app->add(function ($request, $handler) {
    $method = strtoupper($request->getMethod());
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return $handler->handle($request);
    }

    $body = $request->getParsedBody();
    $token = '';
    if (is_array($body) && isset($body['_token'])) {
        $token = (string)$body['_token'];
    } elseif (!empty($request->getHeaderLine('X-CSRF-Token'))) {
        $token = $request->getHeaderLine('X-CSRF-Token');
    }

    if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $response = new \Slim\Psr7\Response();
        $response->getBody()->write('CSRF validation failed');
        return $response->withStatus(400);
    }

    return $handler->handle($request);
});

// Configurações adicionais (Middleware e Rotas)
requireFileWithParams('App/Config/Middleware.php')($app);
requireFileWithParams('App/Config/Routes.php')($app);

// Cria o error middleware ANTES de registrar o handler customizado
$errorMiddleware = $app->addErrorMiddleware($isDev, true, $isDev);

// Registra o manipulador de erros customizado
requireFileWithParams('App/Config/ErrorHandling.php')($app, $errorMiddleware);

// Outras configurações do container
requireFileWithParams('App/Config/RegisterContainer.php');

// Registra os controladores no container
registerControllers($container, __DIR__ . '/../App/Controllers', 'App\\Controllers');

$app->run();
