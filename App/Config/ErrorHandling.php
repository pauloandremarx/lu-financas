<?php
// App/Config/ErrorHandling.php

use Slim\App;
use Whoops\Run;
use Whoops\Handler\PrettyPageHandler;
use Slim\Psr7\Response;
use Slim\Exception\HttpNotFoundException;
use Slim\Exception\HttpMethodNotAllowedException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Retorna mensagem de erro baseada no status code
 */
function getErrorMessage(int $statusCode): string
{
    $messages = [
        400 => 'Requisição inválida',
        401 => 'Você precisa estar autenticado',
        403 => 'Você não tem permissão para acessar isso',
        404 => 'Página não encontrada',
        405 => 'Método HTTP não permitido',
        408 => 'Tempo de requisição expirado',
        429 => 'Muitas requisições. Tente novamente mais tarde',
        500 => 'Erro interno do servidor',
        502 => 'Gateway inválido',
        503 => 'Serviço indisponível',
    ];

    return $messages[$statusCode] ?? "Erro {$statusCode} - Algo deu errado";
}

/**
 * Salvar erro em arquivo apenas
 */
function logError(string $message, string $file, int $line, string $trace, string $uri, string $method, string $ip): void
{
    try {
        // ============================================
        // SALVAR APENAS EM ARQUIVO
        // ============================================
        $logDir = __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $logFile = $logDir . '/errors_' . date('Y-m-d') . '.log';

        $logMessage = "\n[{$timestamp}] ERROR\n";
        $logMessage .= "Message: {$message}\n";
        $logMessage .= "Location: {$file}:{$line}\n";
        $logMessage .= "Request: {$method} {$uri}\n";
        $logMessage .= "IP: {$ip}\n";
        $logMessage .= "Stack Trace:\n{$trace}\n";
        $logMessage .= str_repeat("=", 80) . "\n";

        @file_put_contents($logFile, $logMessage, FILE_APPEND);
    } catch (Exception $e) {
        // Silenciosamente falha se não conseguir registrar
    }
}

/**
 * Configuração de tratamento de erros
 */
return function (App $app, $errorMiddleware) {

    // ========================================
    // CONFIGURAÇÃO DO WHOOPS
    // ========================================

    $container = $app->getContainer();
    $isDev = ($_ENV['APP_ENV'] ?? 'production') === 'development';
    $debugWhoops = (int)($_ENV['DEBUGS_WHOOPS'] ?? 0);

    $whoops = new Run();
    $handler = new PrettyPageHandler();
    $handler->setPageTitle('Erro - Sistema Financeiro');

    // ========================================
    // BLACKLIST SEGURO: REMOVE VARIÁVEIS SENSÍVEIS
    // ========================================

    $envKeys = array_keys($_ENV ?? []);
    foreach ($envKeys as $key) {
        $handler->blacklist('_ENV', $key);
    }

    $serverKeys = array_keys($_SERVER ?? []);
    foreach ($serverKeys as $key) {
        $handler->blacklist('_SERVER', $key);
    }

    $postKeys = array_keys($_POST ?? []);
    foreach ($postKeys as $key) {
        $handler->blacklist('_POST', $key);
    }

    $cookieKeys = array_keys($_COOKIE ?? []);
    foreach ($cookieKeys as $key) {
        $handler->blacklist('_COOKIE', $key);
    }

    $getKeys = array_keys($_GET ?? []);
    foreach ($getKeys as $key) {
        $handler->blacklist('_GET', $key);
    }

    $filesKeys = array_keys($_FILES ?? []);
    foreach ($filesKeys as $key) {
        $handler->blacklist('_FILES', $key);
    }

    $whoops->pushHandler($handler);
    $whoops->register();

    // ========================================
    // HANDLER PERSONALIZADO DE ERROS
    // ========================================

    $errorHandler = function (
        ServerRequestInterface $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails
    ) use ($container, $isDev, $debugWhoops): ResponseInterface {

        $response = new Response();
        $statusCode = 500;
        $errorTitle = 'Erro';
        $errorMessage = 'Ocorreu um erro inesperado.';
        $errorCode = '';
        $errorReference = strtoupper(substr(hash('sha256', uniqid((string) mt_rand(), true)), 0, 12));

        // ============================================
        // OBTER INFORMAÇÕES DA REQUISIÇÃO
        // ============================================
        $uri = $request->getUri()->getPath();
        $method = $request->getMethod();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        $exceptionMessage = $exception->getMessage();
        $exceptionFile = $exception->getFile();
        $exceptionLine = $exception->getLine();
        $exceptionTrace = $exception->getTraceAsString();

        // ============================================
        // DETECÇÃO DO TIPO DE ERRO
        // ============================================

        if ($exception instanceof HttpNotFoundException) {
            $statusCode = 404;
            $errorTitle = 'Página não encontrada';
            $errorMessage = 'A página que você está procurando não existe.';
            $errorCode = '404';
        } elseif ($exception instanceof HttpMethodNotAllowedException) {
            $statusCode = 405;
            $errorTitle = 'Método não permitido';
            $errorMessage = 'Este método HTTP não é permitido para este recurso.';
            $errorCode = '405';
        } else {
            $code = $exception->getCode();

            if ($code >= 400 && $code < 600) {
                $statusCode = $code;
            } else {
                $statusCode = 500;
            }

            $errorTitle = "Erro {$statusCode}";
            $errorMessage = getErrorMessage($statusCode);
            $errorCode = (string)$statusCode;

            // ============================================
            // MENSAGENS MAIS ESPECÍFICAS
            // ============================================

            if (strpos($exceptionMessage, 'CSRF') !== false) {
                $errorTitle = 'Requisição inválida';
                $errorMessage = 'Token de segurança expirou ou inválido. Tente novamente.';
            } elseif (strpos($exceptionMessage, 'Named route does not exist') !== false) {
                $errorTitle = 'Recurso não configurado';
                $errorMessage = 'Esta funcionalidade ainda não está disponível. Voltaremos em breve!';
            } elseif (strpos($exceptionMessage, 'Table not found') !== false || strpos($exceptionMessage, 'Base table or view not found') !== false) {
                $errorTitle = 'Banco incompleto';
                $errorMessage = 'A funcionalidade foi acessada, mas a estrutura necessária no banco ainda não foi publicada.';
            } elseif (strpos($exceptionMessage, 'Class "') !== false && strpos($exceptionMessage, 'not found') !== false) {
                $errorTitle = 'Deploy incompleto';
                $errorMessage = 'O código publicado está sem uma classe/arquivo necessário. É preciso subir os arquivos novos e atualizar o autoload do Composer.';
            } elseif (strpos($exceptionMessage, 'Call to undefined method') !== false || strpos($exceptionMessage, 'Call to undefined function') !== false) {
                $errorTitle = 'Código desatualizado';
                $errorMessage = 'Há diferença entre os arquivos publicados no deploy. O servidor está executando uma versão incompleta da funcionalidade.';
            } elseif (strpos($exceptionMessage, 'Database') !== false || strpos($exceptionMessage, 'database') !== false) {
                $errorTitle = 'Erro de banco de dados';
                $errorMessage = 'Não foi possível conectar ao banco de dados. Tente novamente mais tarde.';
            } elseif (strpos($exceptionMessage, 'Resend') !== false) {
                $errorTitle = 'Falha no envio de email';
                $errorMessage = 'Não foi possível enviar o email de recuperação. Verifique a chave API, remetente e conectividade do servidor.';
            } elseif (strpos($exceptionMessage, 'Permission') !== false) {
                $errorTitle = 'Acesso negado';
                $errorMessage = 'Você não tem permissão para acessar este recurso.';
            } elseif (strpos($exceptionMessage, 'not found') !== false || strpos($exceptionMessage, 'não encontrado') !== false) {
                $statusCode = 404;
                $errorTitle = 'Recurso não encontrado';
                $errorMessage = 'O recurso solicitado não foi encontrado.';
            }
        }

        // ============================================
        // REGISTRAR ERRO
        // ============================================
        logError(
            $exceptionMessage ?: $errorMessage,
            $exceptionFile,
            $exceptionLine,
            $exceptionTrace,
            $uri,
            $method,
            $ip
        );

        // ============================================
        // MODO DESENVOLVIMENTO: WHOOPS DETALHADO
        // ============================================

        if ($isDev && $debugWhoops === 1) {
            ob_start();
            $whoops->handleException($exception);
            $content = ob_get_clean();
            $response->getBody()->write($content);
            return $response->withStatus($statusCode);
        }

        // ============================================
        // MODO PRODUÇÃO: HTML AMIGÁVEL
        // ============================================

        $data = [
            'title' => "Erro {$errorCode}",
            'statusCode' => $statusCode,
            'errorTitle' => $errorTitle,
            'errorMessage' => $errorMessage,
            'errorCode' => $errorCode,
            'errorReference' => $errorReference,
            'requestUri' => $uri,
            'requestMethod' => $method,
        ];

        if ($isDev) {
            $data['exception'] = $exception;
            $data['exceptionMessage'] = $exceptionMessage;
            $data['exceptionFile'] = $exceptionFile;
            $data['exceptionLine'] = $exceptionLine;
        }

        try {
            return $container->get('render')($response, 'error', $data)->withStatus($statusCode);
        } catch (Exception $e) {
            // Se até a view falhar, retorna HTML genérico
            $html = <<<HTML
            <!DOCTYPE html>
            <html lang="pt-BR">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Erro {$statusCode}</title>
                <style>
                    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                    .container { max-width: 600px; margin: 50px auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                    h1 { color: #dc2626; margin: 0 0 20px 0; font-size: 32px; }
                    p { color: #666; line-height: 1.6; }
                    a { color: #2563eb; text-decoration: none; }
                    a:hover { text-decoration: underline; }
                    .error-code { background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 4px; margin-top: 20px; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class="container">
                    <h1>{$errorTitle}</h1>
                    <p>{$errorMessage}</p>
                    <p><a href="/">← Voltar para home</a></p>
                    <div class="error-code">Erro {$statusCode}</div>
                </div>
            </body>
            </html>
            HTML;

            $response->getBody()->write($html);
            return $response
                ->withHeader('Content-Type', 'text/html; charset=utf-8')
                ->withStatus($statusCode);
        }
    };

    $errorMiddleware->setDefaultErrorHandler($errorHandler);
};
