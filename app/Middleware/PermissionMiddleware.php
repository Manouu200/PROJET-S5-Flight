<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Service\AuthorizationService;
use flight\Engine;
use flight\Session;

/**
 * Enforces per-route permission checks against ROLE_PERMISSION in the database.
 */
class PermissionMiddleware
{
    /**
     * Ordered list of [httpMethod, pathRegex, requiredPermission].
     * Any protected route without an explicit match is denied (fail-closed).
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    private const ROUTE_PERMISSIONS = [
        ['GET', '#^/administrateur$#', 'user.read'],
        ['GET', '#^/administrateur/comptes$#', 'user.read'],
        ['POST', '#^/administrateur/comptes/[0-9]+$#', 'role.manage'],
        ['GET', '#^/administrateur/inscriptions$#', 'user.manage'],
        ['POST', '#^/administrateur/inscriptions/[0-9]+/accepter$#', 'user.manage'],
        ['POST', '#^/administrateur/inscriptions/[0-9]+/refuser$#', 'user.manage'],
        ['GET', '#^/gestionnaire$#', 'dashboard.read'],
        ['GET', '#^/(?:employe|gestionaire)$#', 'dashboard.read'],
        ['GET', '#^/employe/commandes/nouvelle$#', 'order.create'],
        ['POST', '#^/employe/commandes/nouvelle$#', 'order.create'],
        ['GET', '#^/employe/commandes$#', 'order.read_own'],
        ['GET', '#^/employe/historique$#', 'order.read_own'],
        ['GET', '#^/employe/commandes/[0-9]+$#', 'order.read_own'],
        ['GET', '#^/employe/commandes/[0-9]+/modifier$#', 'order.update_own'],
        ['POST', '#^/employe/commandes/[0-9]+/modifier$#', 'order.update_own'],
        ['POST', '#^/employe/commandes/[0-9]+/statut$#', 'order.status.update'],
        ['GET', '#^/gestionaire/commandes$#', 'order.read_all'],
        ['GET', '#^/gestionaire/commandes/[0-9]+$#', 'order.read_all'],
        ['POST', '#^/gestionaire/commandes/[0-9]+/annuler$#', 'order.cancel'],
        ['GET', '#^/gestionaire/menu$#', 'catalog.read'],
        ['GET', '#^/gestionaire/menu/produit/[0-9]+$#', 'catalog.read'],
        ['POST', '#^/gestionaire/menu/produit$#', 'catalog.manage'],
        ['POST', '#^/gestionaire/menu/produit/[0-9]+$#', 'catalog.manage'],
        ['POST', '#^/gestionaire/menu/produit/[0-9]+/supprimer$#', 'catalog.manage'],
        ['GET', '#^/(?:employe|gestionaire)/clients$#', 'customer.read'],
        ['GET', '#^/(?:employe|gestionaire)/clients/nouveau$#', 'customer.create'],
        ['POST', '#^/(?:employe|gestionaire)/clients$#', 'customer.create'],
        ['GET', '#^/(?:employe|gestionaire)/clients/(?:[0-9]+|@id:\[0-9\]\+)/modifier$#', 'customer.update'],
        ['POST', '#^/(?:employe|gestionaire)/clients/(?:[0-9]+|@id:\[0-9\]\+)/supprimer$#', 'customer.delete'],
        ['POST', '#^/(?:employe|gestionaire)/clients/(?:[0-9]+|@id:\[0-9\]\+)$#', 'customer.update'],
        ['GET', '#^/(?:employe|gestionaire)/clients/(?:[0-9]+|@id:\[0-9\]\+)$#', 'customer.read'],
    ];

    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var AuthorizationService */
    private $auth;

    public function __construct(Engine $app, Session $session, AuthorizationService $auth)
    {
        $this->app = $app;
        $this->session = $session;
        $this->auth = $auth;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $role = $this->resolveRole();
        if ($role === null) {
            $this->app->redirect('/login');
            $this->app->halt(303);
            return;
        }

        $method = strtoupper((string) $this->app->request()->method);
        if ($method === '' || $method === 'HEAD') {
            $method = 'GET';
        }

        $path = $this->normalizePath((string) $this->app->request()->url);
        $requiredPermission = $this->requiredPermissionFor($method, $path);
        if ($requiredPermission === null || !$this->auth->hasPermission($role, $requiredPermission)) {
            $this->app->halt(403, 'Accès refusé : permission insuffisante.');
        }
    }

    public function requiredPermissionFor(string $method, string $path): ?string
    {
        foreach (self::ROUTE_PERMISSIONS as $rule) {
            if ($rule[0] === $method && preg_match($rule[1], $path) === 1) {
                return $rule[2];
            }
        }
        return null;
    }

    private function resolveRole(): ?string
    {
        $cachedRole = $this->app->get('auth.role');
        if (is_string($cachedRole) && $cachedRole !== '') {
            return $cachedRole;
        }

        $rawUserId = $this->session->get('user_id');
        if (!is_int($rawUserId) && !(is_string($rawUserId) && ctype_digit($rawUserId))) {
            return null;
        }

        return $this->auth->activeUserRole((int) $rawUserId);
    }

    private function normalizePath(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $normalized = is_string($path) ? $path : $url;
        return $normalized !== '/' ? rtrim($normalized, '/') : '/';
    }
}
