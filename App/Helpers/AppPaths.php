<?php

if (!function_exists('app_normalize_url_path')) {
    function app_normalize_url_path(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $path = preg_replace('#/+#', '/', $path) ?: '/';

        if ($path === '') {
            return '/';
        }

        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        return $path;
    }
}

if (!function_exists('app_server_path_to_url_path')) {
    function app_server_path_to_url_path(string $path): string
    {
        $path = app_normalize_url_path($path);

        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        if ($documentRoot !== '') {
            $normalizedDocumentRoot = app_normalize_url_path($documentRoot);
            if ($normalizedDocumentRoot !== '/' && str_starts_with($path, $normalizedDocumentRoot)) {
                $path = substr($path, strlen($normalizedDocumentRoot));
                $path = $path === '' ? '/' : app_normalize_url_path($path);
            }
        }

        if (preg_match('#^/[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)+\.php$#', $path) && !str_contains($path, '/public/')) {
            return '/index.php';
        }

        return $path;
    }
}

if (!function_exists('app_detect_base_path')) {
    function app_detect_base_path(): string
    {
        $configuredBasePath = $_ENV['APP_BASE_PATH'] ?? getenv('APP_BASE_PATH') ?: '';
        if ((!is_string($configuredBasePath) || trim($configuredBasePath) === '') && defined('ROOT')) {
            $envFile = ROOT . '/.env';
            if (is_file($envFile) && is_readable($envFile)) {
                $envValues = @parse_ini_file($envFile, false, INI_SCANNER_RAW);
                if (is_array($envValues) && !empty($envValues['APP_BASE_PATH'])) {
                    $configuredBasePath = (string) $envValues['APP_BASE_PATH'];
                }
            }
        }

        if (is_string($configuredBasePath) && trim($configuredBasePath) !== '') {
            $configuredBasePath = app_normalize_url_path($configuredBasePath);
            return $configuredBasePath === '/' ? '' : rtrim($configuredBasePath, '/');
        }

        $scriptName = app_server_path_to_url_path($_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $requestPath = app_normalize_url_path((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

        if (str_ends_with($scriptName, '/public/index.php')) {
            $basePath = dirname(dirname($scriptName));
            return $basePath === '/' ? '' : rtrim($basePath, '/');
        }

        if ($scriptName === '/index.php') {
            if (str_contains($requestPath, '/public/')) {
                $publicPos = strpos($requestPath, '/public/');
                $basePath = substr($requestPath, 0, $publicPos);
                return $basePath === '/' ? '' : rtrim($basePath, '/');
            }

            return '';
        }

        $scriptDir = dirname($scriptName);
        return $scriptDir === '/' ? '' : rtrim($scriptDir, '/');
    }
}

if (!function_exists('app_base_path_url')) {
    function app_base_path_url(): string
    {
        $basePath = app_detect_base_path();
        return $basePath === '' ? '/' : $basePath . '/';
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        $base = app_base_path_url();
        $path = ltrim($path, '/');

        if ($path === '') {
            return $base;
        }

        return $base . $path;
    }
}

if (!defined('ROOT')) {
    define('ROOT', dirname(__FILE__, 3));
}

if (!defined('DIR_VIEWS')) {
    define('DIR_VIEWS', ROOT . '/App/Views/');
}

if (!defined('EXT_VIEWS')) {
    define('EXT_VIEWS', '.html');
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', app_detect_base_path());
}

if (!defined('BASE_PATH_URL')) {
    define('BASE_PATH_URL', app_base_path_url());
}

if (!defined('PUBLIC_PATH_PREFIX')) {
    define('PUBLIC_PATH_PREFIX', rtrim(BASE_PATH, '/') . '/public');
}

if (!defined('PROTOCOL')) {
    define('PROTOCOL', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
}

if (!defined('HOST')) {
    define('HOST', $_SERVER['HTTP_HOST'] ?? 'localhost');
}

if (!defined('BASE_URL')) {
    define('BASE_URL', PROTOCOL . '://' . HOST . (BASE_PATH === '' ? '' : BASE_PATH));
}

if (!defined('ASSETS_PATH')) {
    define('ASSETS_PATH', app_url('assets/'));
}

if (!defined('ASSETS_URL')) {
    define('ASSETS_URL', BASE_URL . '/assets/');
}
