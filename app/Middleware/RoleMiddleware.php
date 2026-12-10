<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Service\AuthorizationService;
use flight\Engine;
use flight\Session;

/**
 * Enforces authentication, active-account status, and role-to-section access.
 */
class RoleMiddleware
{
    /** @var array<string, string> */
    private const PATH_ROLE_MAP = [
        '/administrateur' => 'administrateur',
        '/gestionaire' => 'gestionnaire',
        '/gestionnaire' => 'gestionnaire',
        '/employe' => 'utilisateur',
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
        $rawUserId = $this->session->get('user_id');
        if (!is_int($rawUserId) && !(is_string($rawUserId) && ctype_digit($rawUserId))) {
            $this->redirectToLogin();
            return;
        }

        $userId = (int) $rawUserId;
        $role = $this->auth->activeUserRole($userId);
        if ($role === null || $role === '') {
            $this->session->clear();
            $this->redirectToLogin();
            return;
        }

        $this->app->set('auth.role', $role);
        if ($this->session->get('user_role') !== $role) {
            $this->session->set('user_role', $role);
        }

        $path = $this->normalizePath((string) $this->app->request()->url);
        $requiredRole = $this->requiredRoleForPath($path);
        if ($requiredRole === null || $this->normalizeRole($role) !== $requiredRole) {
            $this->app->halt(403, 'Accès refusé pour votre rôle.');
        }
    }

    private function redirectToLogin(): void
    {
        $this->app->redirect('/login');
        $this->app->halt(303);
    }

    private function normalizePath(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $normalized = is_string($path) ? $path : $url;
        return $normalized !== '/' ? rtrim($normalized, '/') : '/';
    }

    private function requiredRoleForPath(string $path): ?string
    {
        foreach (self::PATH_ROLE_MAP as $prefix => $role) {
            if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
                return $role;
            }
        }
        return null;
    }

    private function normalizeRole(string $role): string
    {
        if ($role === 'gestionaire') {
            return 'gestionnaire';
        }
        return $role;
    }
}
