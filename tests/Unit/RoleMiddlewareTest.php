<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\RoleMiddleware;
use App\Service\AuthorizationService;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

class RoleMiddlewareTest extends TestCase
{
    public function testUnauthenticatedUserIsRedirectedToLogin(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock('/employe');
        $app->expects($this->once())->method('redirect')->with('/login');
        $app->expects($this->once())->method('halt')->with(303);

        $middleware = new RoleMiddleware($app, $this->createSessionMock(null, null), new AuthorizationService($db));
        $middleware->before([]);
    }

    public function testInactiveUserClearsSessionAndRedirectsToLogin(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            "INSERT INTO USERS (id_user, full_name, email, password_hash, is_active, id_role) VALUES (10, 'Inactif', 'inactif@example.com', 'hash', 0, 1)"
        );

        $app = $this->createAppMock('/employe');
        $app->expects($this->once())->method('redirect')->with('/login');
        $app->expects($this->once())->method('halt')->with(303);

        $session = $this->createSessionMock(10, 'utilisateur');
        $session->expects($this->once())->method('clear')->willReturnSelf();

        $middleware = new RoleMiddleware($app, $session, new AuthorizationService($db));
        $middleware->before([]);
    }

    public function testUtilisateurCanAccessEmployeSection(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock('/employe/clients');
        $app->expects($this->never())->method('redirect');
        $app->expects($this->never())->method('halt');
        $app->expects($this->once())->method('set')->with('auth.role', 'utilisateur');

        $middleware = new RoleMiddleware($app, $this->createSessionMock(1, 'utilisateur'), new AuthorizationService($db));
        $middleware->before([]);
    }

    public function testUtilisateurIsDeniedOnGestionaireAndAdministrateur(): void
    {
        $db = $this->createDatabase();
        foreach (['/gestionaire', '/administrateur'] as $path) {
            $app = $this->createAppMock($path);
            $app->expects($this->never())->method('redirect');
            $app->expects($this->once())->method('halt')->with(403, 'Accès refusé pour votre rôle.');

            $middleware = new RoleMiddleware($app, $this->createSessionMock(1, 'utilisateur'), new AuthorizationService($db));
            $middleware->before([]);
        }
    }

    public function testGestionnaireCanAccessGestionaireSection(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock('/gestionaire');
        $app->expects($this->never())->method('redirect');
        $app->expects($this->never())->method('halt');
        $app->expects($this->once())->method('set')->with('auth.role', 'gestionnaire');

        $middleware = new RoleMiddleware($app, $this->createSessionMock(2, 'gestionnaire'), new AuthorizationService($db));
        $middleware->before([]);
    }

    public function testGestionnaireIsDeniedOnEmployeAndAdministrateur(): void
    {
        $db = $this->createDatabase();
        foreach (['/employe', '/administrateur'] as $path) {
            $app = $this->createAppMock($path);
            $app->expects($this->never())->method('redirect');
            $app->expects($this->once())->method('halt')->with(403, 'Accès refusé pour votre rôle.');

            $middleware = new RoleMiddleware($app, $this->createSessionMock(2, 'gestionnaire'), new AuthorizationService($db));
            $middleware->before([]);
        }
    }

    public function testAdministrateurCanAccessAdministrateurSection(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock('/administrateur');
        $app->expects($this->never())->method('redirect');
        $app->expects($this->never())->method('halt');
        $app->expects($this->once())->method('set')->with('auth.role', 'administrateur');

        $middleware = new RoleMiddleware($app, $this->createSessionMock(3, 'administrateur'), new AuthorizationService($db));
        $middleware->before([]);
    }

    public function testAdministrateurIsDeniedOnEmployeAndGestionaire(): void
    {
        $db = $this->createDatabase();
        foreach (['/employe', '/gestionaire'] as $path) {
            $app = $this->createAppMock($path);
            $app->expects($this->never())->method('redirect');
            $app->expects($this->once())->method('halt')->with(403, 'Accès refusé pour votre rôle.');

            $middleware = new RoleMiddleware($app, $this->createSessionMock(3, 'administrateur'), new AuthorizationService($db));
            $middleware->before([]);
        }
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createAppMock(string $url): object
    {
        $request = $this->getMockBuilder(Request::class)
            ->disableOriginalConstructor()
            ->getMock();
        $request->url = $url;

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['set'])
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Session
     */
    private function createSessionMock(?int $userId, ?string $role): object
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'clear'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) use ($userId, $role) {
            if ($key === 'user_id') {
                return $userId;
            }
            if ($key === 'user_role') {
                return $role;
            }
            return null;
        });
        return $session;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, description TEXT)');
        $db->runQuery('CREATE TABLE USERS (id_user INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, id_role INTEGER NOT NULL, FOREIGN KEY (id_role) REFERENCES ROLE(id_role))');
        $db->runQuery("INSERT INTO ROLE (id_role, name, description) VALUES (1, 'utilisateur', 'Employé'), (2, 'gestionnaire', 'Gestionnaire'), (3, 'administrateur', 'Administrateur')");
        $db->runQuery("INSERT INTO USERS (id_user, full_name, email, password_hash, is_active, id_role) VALUES (1, 'Employé', 'employe@example.com', 'hash', 1, 1), (2, 'Gestionnaire', 'gestionnaire@example.com', 'hash', 1, 2), (3, 'Admin', 'admin@example.com', 'hash', 1, 3)");
        return $db;
    }
}
