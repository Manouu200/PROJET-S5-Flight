<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AdminController;
use App\Controller\CustomerController;
use App\Controller\HomeController;
use App\Controller\InscriptionController;
use App\Controller\LoginController;
use App\Controller\MenuController;
use App\Controller\OrderController;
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
        $router->get('/administrateur/comptes', [AdminController::class, 'accounts']);
        $router->post('/administrateur/comptes/@id:[0-9]+', [AdminController::class, 'updateRole']);
        $router->get('/administrateur/inscriptions', [AdminController::class, 'registrations']);
        $router->post('/administrateur/inscriptions/@id:[0-9]+/accepter', [AdminController::class, 'approveRegistration']);
        $router->post('/administrateur/inscriptions/@id:[0-9]+/refuser', [AdminController::class, 'rejectRegistration']);
        $router->get('/gestionnaire', [CustomerController::class, 'redirectGestionnaire']);
        $router->get('/gestionaire/menu', [MenuController::class, 'index']);
        $router->get('/gestionaire/menu/produit/@id:[0-9]+', [MenuController::class, 'detail']);
        $router->post('/gestionaire/menu/produit', [MenuController::class, 'storeProduct']);
        $router->post('/gestionaire/menu/produit/@id:[0-9]+', [MenuController::class, 'updateProduct']);
        $router->post('/gestionaire/menu/produit/@id:[0-9]+/supprimer', [MenuController::class, 'deleteProduct']);
        $router->get('/employe/commandes/nouvelle', [CustomerController::class, 'newOrder']);
        $router->post('/employe/commandes/nouvelle', [CustomerController::class, 'storeOrder']);
        $router->get('/employe/commandes', [OrderController::class, 'employeeIndex']);
        $router->get('/employe/historique', [OrderController::class, 'employeeHistory']);
        $router->get('/employe/commandes/@id:[0-9]+', [OrderController::class, 'employeeDetail']);
        $router->get('/employe/commandes/@id:[0-9]+/modifier', [OrderController::class, 'editOwn']);
        $router->post('/employe/commandes/@id:[0-9]+/modifier', [OrderController::class, 'updateOwn']);
        $router->post('/employe/commandes/@id:[0-9]+/statut', [OrderController::class, 'advanceOwn']);
        $router->get('/gestionaire/commandes', [OrderController::class, 'managerIndex']);
        $router->get('/gestionaire/commandes/@id:[0-9]+', [OrderController::class, 'managerDetail']);
        $router->post('/gestionaire/commandes/@id:[0-9]+/annuler', [OrderController::class, 'cancelAsManager']);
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
    }, [RoleMiddleware::class, PermissionMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
