<?php

/**
 * App/Config/Render.php
 * 
 * Configuração do serviço 'render' com League Plates
 * Registra funções helper para uso nos templates
 */

require_once __DIR__ . '/AppPaths.php';

use DI\Container;
use League\Plates\Engine;
use Slim\Routing\RouteParser;
use Slim\Psr7\Factory\UriFactory;
use Psr\Http\Message\ServerRequestInterface;

return function (Container $container) {

    /**
     * Registra o serviço 'render' no container DI
     * Este serviço é responsável por renderizar templates Plates
     */
    $container->set('render', function () use ($container) {
        
        // ========================================
        // INICIALIZAÇÃO DO PLATES ENGINE
        // ========================================

        /**
         * Define o caminho para os templates
         * Sobe 2 níveis: Config -> Helpers -> App -> Views
         */
        $path = dirname(__FILE__, 2);
        $templates = new Engine($path . DIRECTORY_SEPARATOR . 'Views');

        /**
         * Obtém o routeParser do container
         * Usado para gerar URLs para rotas nomeadas
         */
        $routeParser = $container->get('routeParser');
        
        // ========================================
        // REGISTRO DE FUNÇÕES HELPER
        // ========================================

        /**
         * getFlash()
         * Recupera mensagens flash da sessão
         * Mensagens flash aparecem uma vez e são removidas
         * 
         * Uso: <?php echo $this->getFlash('success'); ?>
         */
        $templates->registerFunction('getFlash', function (string $key) {
            return getFlash($key);
        });

        /**
         * fullUrlFor()
         * Gera URL completa (com protocolo e domínio) para uma rota nomeada
         * Obtém a URI atual do request para construir a URL absoluta
         * 
         * Uso: <?php echo $this->fullUrlFor('user.show', ['id' => 5]); ?>
         * Resultado: https://cadastro.conteudo-manole.com.br/decidplay_filas/users/5
         */
        $templates->registerFunction('fullUrlFor', function ($name, $params = [], $queryParams = []) use ($routeParser, $container) {
            // Obtém o request atual do container
            $request = $container->get(ServerRequestInterface::class);
            // Obtém a URI do request
            $uri = $request->getUri();
            // Retorna a URL completa para a rota especificada
            return $routeParser->fullUrlFor($uri, $name, $params, $queryParams);
        });

        /**
         * getFlashModal()
         * Recupera mensagens flash para exibir em modais
         * Similar ao getFlash mas com propósito específico para modais
         * 
         * Uso: <?php echo $this->getFlashModal('error'); ?>
         */
        $templates->registerFunction('getFlashModal', function (string $key) {
            return getFlashModal($key);
        });

        /**
         * old()
         * Recupera valores anteriores de formulários
         * Usado para preencher campos com dados já enviados em caso de erro
         * 
         * Uso: <input type="text" value="<?php echo $this->old('email', ''); ?>">
         */
        $templates->registerFunction('old', function ($key, $default = null) {
            // Verifica se há um valor armazenado na sessão para o campo fornecido
            return $_SESSION['old'][$key] ?? $default;
        });

        /**
         * safeInsert()
         * Renderiza um template com segurança
         * Se o template não existir, retorna string vazia ao invés de lançar erro
         * Ideal para templates opcionais/condicionais
         * 
         * Uso: <?php echo $this->safeInsert('partials/header', ['title' => 'Página']); ?>
         */
        $templates->registerFunction('safeInsert', function ($name, $data = []) use ($templates) {
            try {
                return $templates->render($name, $data);
            } catch (\LogicException $e) {
                // Retorna string vazia se template não for encontrado
                return '';
            }
        });

        /**
         * baseUrl()
         * Retorna o caminho base da aplicação
         * Definido dinamicamente em App/Helpers/AppPaths.php como BASE_PATH_URL
         * 
         * Exemplos:
         * - Produção: /decidplay_filas/
         * - Localhost: /projeto/public/
         * 
         * Uso: <a href="<?php echo $this->baseUrl(); ?>home">Home</a>
         * Resultado: <a href="/decidplay_filas/home">Home</a>
         */
        $templates->registerFunction('baseUrl', function () {
            if (function_exists('app_base_path_url')) {
                return app_base_path_url();
            }

            if (defined('BASE_PATH_URL')) {
                return BASE_PATH_URL;
            }

            if (defined('BASE_PATH')) {
                return rtrim((string) BASE_PATH, '/') . '/';
            }

            return '/';
        });

        /**
         * base_path()
         * Alias para baseUrl()
         * Mantém compatibilidade com código legado
         * Retorna BASE_PATH_URL do helper central
         */
        $templates->registerFunction('base_path', function () {
            if (function_exists('app_base_path_url')) {
                return app_base_path_url();
            }

            if (defined('BASE_PATH_URL')) {
                return BASE_PATH_URL;
            }

            if (defined('BASE_PATH')) {
                return rtrim((string) BASE_PATH, '/') . '/';
            }

            return '/';
        });

        /**
         * urlFor()
         * Gera URL para uma rota nomeada
         * Usa BASE_PATH automaticamente para rotas
         * 
         * Exemplo com rota: $router->get('/users/{id}', ...)->setName('user.show');
         * 
         * Uso: <a href="<?php echo $this->urlFor('user.show', ['id' => 5]); ?>">Ver Usuário</a>
         * Resultado: <a href="/decidplay_filas/users/5">Ver Usuário</a>
         */
        $templates->registerFunction('urlFor', function ($name, $params = []) use ($routeParser) {
            return $routeParser->urlFor($name, $params);
        });

        /**
         * path_for()
         * Alias para urlFor()
         * Mesmo resultado, apenas outro nome
         * Mantém compatibilidade com código antigo
         * 
         * Uso: <a href="<?php echo $this->path_for('user.show', ['id' => 5]); ?>">Ver Usuário</a>
         */
        $templates->registerFunction('path_for', function ($name, $params = []) use ($routeParser) {
            return $routeParser->urlFor($name, $params);
        });

        /**
         * formatDateToBR()
         * Formata datas para o padrão brasileiro (dd/mm/yyyy)
         * Chama função helper formatDateToBR() definida globalmente
         * 
         * Uso: <?php echo $this->formatDateToBR($user->created_at); ?>
         * Resultado: 14/11/2025
         * 
         * Com formato customizado:
         * <?php echo $this->formatDateToBR($user->created_at, 'd/m/Y H:i'); ?>
         * Resultado: 14/11/2025 10:30
         */
        $templates->registerFunction('formatDateToBR', function ($date, $format = 'd/m/Y') {
            return formatDateToBR($date, $format);
        });
        
        // ========================================
        // FUNÇÃO DE RENDERIZAÇÃO PRINCIPAL
        // ========================================

        /**
         * Retorna a função que será chamada para renderizar templates
         * 
         * Uso no controller:
         * $this->render($response, 'home/index', ['users' => $users]);
         * 
         * Onde:
         * - $response: objeto PSR-7 Response
         * - 'home/index': caminho do template (Views/home/index.html)
         * - ['users' => ...]: dados passados para o template
         */
        return function ($response, $view, array $data = []) use ($templates, $container) {

            /**
             * Adiciona cada dado como variável global no contexto do Plates
             * Permite acessar dados em templates e em templates inseridos
             * Exemplo: $data['title'] fica disponível como $title no template
             */
            foreach ($data as $key => $value) {
                $templates->addData([$key => $value]);
            }

            /**
             * Renderiza o template com os dados fornecidos
             * Retorna o HTML renderizado como string
             */
            $output = $templates->render($view, $data);

            /**
             * Escreve a saída HTML no corpo da response
             */
            $response->getBody()->write($output);

            /**
             * Retorna a response (o header Content-Type já é configurado automaticamente pelo Plates)
             */
            return $response;
        };
    });
};
