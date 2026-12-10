<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\CustomerController;
use App\Controller\AdminController;
use App\Controller\HomeController;
use App\Controller\InscriptionController;
use App\Controller\LoginController;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/inscription', [InscriptionController::class, 'show']);
    $router->post('/inscription', [InscriptionController::class, 'store']);
    $router->get('/login', [LoginController::class, 'show']);
    $router->post('/login', [LoginController::class, 'store']);
    $router->get('/logout', [LoginController::class, 'logout']);

    $router->group('', function (Router $router) {
        $router->get('/administrateur', [AdminController::class, 'dashboard']);
        $router->get('/gestionnaire', [CustomerController::class, 'redirectGestionnaire']);
        foreach (['employe', 'gestionaire'] as $section) {
            $router->get('/' . $section, [CustomerController::class, 'dashboard']);
            $router->get('/' . $section . '/commandes/nouvelle', [CustomerController::class, 'workspace']);
            $router->get('/' . $section . '/commandes', [CustomerController::class, 'workspace']);
            if ($section === 'employe') {
                $router->post('/' . $section . '/commandes', [CustomerController::class, 'storeOrder']);
                $router->post('/' . $section . '/commandes/@id:[0-9]+/avancer', [CustomerController::class, 'advanceOrder']);
                $router->post('/' . $section . '/commandes/@id:[0-9]+/encaisser', [CustomerController::class, 'payOrder']);
            }
            $router->get('/' . $section . '/historique', [CustomerController::class, 'workspace']);
            if ($section === 'gestionaire') {
                $router->get('/' . $section . '/menu', [CustomerController::class, 'workspace']);
                $router->post('/' . $section . '/menu/produit', [CustomerController::class, 'createProduct']);
                $router->post('/' . $section . '/menu/produit/@id:[0-9]+', [CustomerController::class, 'updateProduct']);
                $router->get('/' . $section . '/finances', [CustomerController::class, 'workspace']);
                $router->post('/' . $section . '/finances/depenses', [CustomerController::class, 'createExpense']);
            }
            $router->get('/' . $section . '/clients', [CustomerController::class, 'clients']);
            $router->get('/' . $section . '/clients/nouveau', [CustomerController::class, 'newClient']);
            $router->post('/' . $section . '/clients', [CustomerController::class, 'storeClient']);
            $router->get('/' . $section . '/clients/@id:[0-9]+/modifier', [CustomerController::class, 'editClient']);
            $router->post('/' . $section . '/clients/@id:[0-9]+', [CustomerController::class, 'updateClient']);
            $router->post('/' . $section . '/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'deleteClient']);
            $router->get('/' . $section . '/clients/@id:[0-9]+', [CustomerController::class, 'detail']);
        }
        $router->get('/administrateur/comptes', [AdminController::class, 'accounts']);
        $router->post('/administrateur/comptes/@id:[0-9]+', [AdminController::class, 'updateAccount']);
        $router->get('/administrateur/journal', [AdminController::class, 'audit']);
    }, [RoleMiddleware::class, PermissionMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
