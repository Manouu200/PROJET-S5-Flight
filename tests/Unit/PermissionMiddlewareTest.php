<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\PermissionMiddleware;
use App\Service\AuthorizationService;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

class PermissionMiddlewareTest extends TestCase
{
    public function testAllowedRoutesPassForGrantedPermissions(): void
    {
        $db = $this->createDatabase();
        $auth = new AuthorizationService($db);

        $allowedCases = [
            ['GET', '/employe', 'utilisateur'],
            ['GET', '/employe/clients?page=2', 'utilisateur'],
            ['GET', '/employe/clients/nouveau', 'utilisateur'],
            ['POST', '/employe/clients', 'utilisateur'],
            ['GET', '/employe/clients/12', 'utilisateur'],
            ['GET', '/employe/clients/12/modifier', 'utilisateur'],
            ['POST', '/employe/clients/12', 'utilisateur'],
            ['POST', '/employe/clients/12/supprimer', 'utilisateur'],
            ['GET', '/gestionaire/clients', 'gestionnaire'],
            ['GET', '/administrateur', 'administrateur'],
        ];

        foreach ($allowedCases as [$method, $url, $role]) {
            $app = $this->createAppMock($method, $url, $role);
            $app->expects($this->never())->method('halt');

            $middleware = new PermissionMiddleware($app, $this->createSessionMock(null), $auth);
            $middleware->before([]);
        }
    }

    public function testRevokedPermissionBlocksSpecificRouteWith403(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            "DELETE FROM ROLE_PERMISSION
             WHERE id_role = 1
               AND id_permission = (SELECT id_permission FROM PERMISSION WHERE code = 'customer.delete')"
        );

        $auth = new AuthorizationService($db);

        $readApp = $this->createAppMock('GET', '/employe/clients', 'utilisateur');
        $readApp->expects($this->never())->method('halt');
        (new PermissionMiddleware($readApp, $this->createSessionMock(1), $auth))->before([]);

        $deleteApp = $this->createAppMock('POST', '/employe/clients/5/supprimer', 'utilisateur');
        $deleteApp->expects($this->once())->method('halt')->with(403, 'Accès refusé : permission insuffisante.');
        (new PermissionMiddleware($deleteApp, $this->createSessionMock(1), $auth))->before([]);
    }

    public function testUnmappedProtectedRouteFailsClosedWith403(): void
    {
        $db = $this->createDatabase();
        $auth = new AuthorizationService($db);

        $app = $this->createAppMock('GET', '/administrateur/inconnu', 'administrateur');
        $app->expects($this->once())->method('halt')->with(403, 'Accès refusé : permission insuffisante.');

        (new PermissionMiddleware($app, $this->createSessionMock(3), $auth))->before([]);
    }

    public function testRoleWorkspaceActionsRequireTheirSpecificPermissions(): void
    {
        $middleware = new PermissionMiddleware(
            $this->createAppMock('GET', '/', null),
            $this->createSessionMock(null),
            new AuthorizationService($this->createDatabase())
        );

        self::assertSame('order.create', $middleware->requiredPermissionFor('POST', '/employe/commandes'));
        self::assertSame('order.status.update', $middleware->requiredPermissionFor('POST', '/employe/commandes/42/avancer'));
        self::assertSame('order.payment.update', $middleware->requiredPermissionFor('POST', '/employe/commandes/42/encaisser'));
        self::assertSame('catalog.manage', $middleware->requiredPermissionFor('POST', '/gestionaire/menu/produit/12'));
        self::assertSame('expense.manage', $middleware->requiredPermissionFor('POST', '/gestionaire/finances/depenses'));
        self::assertSame('user.manage', $middleware->requiredPermissionFor('POST', '/administrateur/comptes/5'));
    }

    public function testAdministrateurWithoutCustomerReadIsDeniedOnClientsRoute(): void
    {
        $db = $this->createDatabase();
        $auth = new AuthorizationService($db);

        $app = $this->createAppMock('GET', '/employe/clients', 'administrateur');
        $app->expects($this->once())->method('halt')->with(403, 'Accès refusé : permission insuffisante.');

        (new PermissionMiddleware($app, $this->createSessionMock(3), $auth))->before([]);
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createAppMock(string $method, string $url, ?string $cachedRole): object
    {
        $request = $this->getMockBuilder(Request::class)
            ->disableOriginalConstructor()
            ->getMock();
        $request->method = $method;
        $request->url = $url;

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->with('auth.role')->willReturn($cachedRole);

        return $app;
    }

    private function createSessionMock(?int $userId): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->method('get')->willReturn($userId);
        return $session;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, description TEXT)');
        $db->runQuery('CREATE TABLE PERMISSION (id_permission INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL UNIQUE, description TEXT)');
        $db->runQuery('CREATE TABLE ROLE_PERMISSION (id_role INTEGER NOT NULL, id_permission INTEGER NOT NULL, PRIMARY KEY (id_role, id_permission))');
        $db->runQuery('CREATE TABLE USERS (id_user INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, id_role INTEGER NOT NULL)');

        $db->runQuery("INSERT INTO ROLE (id_role, name) VALUES (1, 'utilisateur'), (2, 'gestionnaire'), (3, 'administrateur')");
        $db->runQuery("INSERT INTO PERMISSION (id_permission, code) VALUES (1, 'dashboard.read'), (2, 'customer.read'), (3, 'customer.create'), (4, 'customer.update'), (5, 'customer.delete'), (6, 'user.read')");

        foreach ([1, 2] as $roleId) {
            foreach ([1, 2, 3, 4, 5] as $permId) {
                $db->runQuery('INSERT INTO ROLE_PERMISSION (id_role, id_permission) VALUES (?, ?)', [$roleId, $permId]);
            }
        }
        $db->runQuery('INSERT INTO ROLE_PERMISSION (id_role, id_permission) VALUES (3, 6)');

        $db->runQuery("INSERT INTO USERS (id_user, full_name, email, password_hash, is_active, id_role) VALUES (1, 'Employé', 'e@example.com', 'h', 1, 1), (2, 'Gestionnaire', 'g@example.com', 'h', 1, 2), (3, 'Admin', 'a@example.com', 'h', 1, 3)");

        return $db;
    }
}
