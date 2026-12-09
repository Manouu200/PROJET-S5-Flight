<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\CustomerController;
use App\Controller\HomeController;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/administrateur', [CustomerController::class, 'dashboard']);
    foreach (['employe', 'gestionaire'] as $section) {
        $router->get('/' . $section, [CustomerController::class, 'dashboard']);
        $router->get('/' . $section . '/clients', [CustomerController::class, 'clients']);
        $router->get('/' . $section . '/clients/nouveau', [CustomerController::class, 'newClient']);
        $router->post('/' . $section . '/clients', [CustomerController::class, 'storeClient']);
        $router->get('/' . $section . '/clients/@id:[0-9]+/modifier', [CustomerController::class, 'editClient']);
        $router->post('/' . $section . '/clients/@id:[0-9]+', [CustomerController::class, 'updateClient']);
        $router->post('/' . $section . '/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'deleteClient']);
        $router->get('/' . $section . '/clients/@id:[0-9]+', [CustomerController::class, 'detail']);
    }
}, [SecurityHeadersMiddleware::class]);
