<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ErrorController extends BaseController
{
    private $title = 'Site IPQ';

    protected $render;
    protected $container;

    public function __construct($render, $container)
    {
        parent::__construct($render);
        $this->container = $container;
    }

    public function index(Request $request, Response $response, array $args): Response
    {
        $currentPath = $request->getUri()->getPath();
        return ($this->render)($response, 'error', [
            'title' => $this->title . ' - Pagina nao encontrada',
            'currentPath' => $currentPath,
        ]);
    }
}
