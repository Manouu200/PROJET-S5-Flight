<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class AdminControllerTest extends TestCase
{
    public function testRegistrationQueueShowsPendingRequestsAndSidebarCount(): void
    {
        $db = $this->createDatabase();
        $db->runQuery("INSERT INTO USERS (id_user, full_name, email, password_hash, id_role, registration_status, is_active) VALUES (3, 'Admin', 'admin@example.com', 'hash', 3, 'accepted', 1), (4, 'Sitraka Andry', 'sitraka@example.com', 'hash', 1, 'pending', 0)");
        $app = $this->createViewApp();
        $controller = new AdminController($app, $db, $this->createSessionMock());

        ob_start();
        $controller->registrations();
        $html = (string) ob_get_clean();

        self::assertStringContainsString('Sitraka Andry', $html);
        self::assertStringContainsString('sitraka@example.com', $html);
        self::assertStringContainsString('Accepter', $html);
        self::assertStringContainsString('Refuser', $html);
        self::assertStringContainsString('name="id_role"', $html);
        self::assertStringContainsString('nav-count">1</span>', $html);
    }

    public function testAccountsPageContainsAcceptedUsersButNotPendingOrCurrentAdmin(): void
    {
        $db = $this->createDatabase();
        $db->runQuery("INSERT INTO USERS (id_user, full_name, email, password_hash, id_role, registration_status, is_active) VALUES (3, 'Admin', 'admin@example.com', 'hash', 3, 'accepted', 1), (4, 'Employée acceptée', 'accepted@example.com', 'hash', 1, 'accepted', 1), (5, 'En attente', 'pending@example.com', 'hash', 1, 'pending', 0)");
        $controller = new AdminController($this->createViewApp(), $db, $this->createSessionMock());

        ob_start();
        $controller->accounts();
        $html = (string) ob_get_clean();

        self::assertStringContainsString('Employée acceptée', $html);
        self::assertStringContainsString('accepted@example.com', $html);
        self::assertStringNotContainsString('pending@example.com', $html);
        self::assertStringNotContainsString('admin@example.com', $html);
    }

    public function testApprovalAssignsRoleActivatesAccountAndRecordsAudit(): void
    {
        $db = $this->createDatabase();
        $db->runQuery("INSERT INTO USERS (id_user, full_name, email, password_hash, id_role, registration_status, is_active) VALUES (3, 'Admin', 'admin@example.com', 'hash', 3, 'accepted', 1), (4, 'Sitraka Andry', 'sitraka@example.com', 'hash', 1, 'pending', 0)");
        $app = $this->createActionApp(['csrf_token' => 'token-test', 'id_role' => '2']);
        $app->expects(self::once())->method('redirect')->with('/administrateur/inscriptions');
        $controller = new AdminController($app, $db, $this->createSessionMock());

        $controller->approveRegistration('4');

        $user = $db->runQuery('SELECT registration_status, is_active, id_role FROM USERS WHERE id_user = 4')->fetch();
        self::assertSame('accepted', $user['registration_status']);
        self::assertSame(1, (int) $user['is_active']);
        self::assertSame(2, (int) $user['id_role']);
        self::assertSame('Inscription validée avec le rôle gestionnaire', $db->runQuery('SELECT details FROM AUDIT_LOG')->fetchColumn());
    }

    public function testRejectionKeepsRequestOutOfAccountsAndStoresRejectedState(): void
    {
        $db = $this->createDatabase();
        $db->runQuery("INSERT INTO USERS (id_user, full_name, email, password_hash, id_role, registration_status, is_active) VALUES (3, 'Admin', 'admin@example.com', 'hash', 3, 'accepted', 1), (4, 'Sitraka Andry', 'sitraka@example.com', 'hash', 1, 'pending', 0)");
        $app = $this->createActionApp(['csrf_token' => 'token-test']);
        $app->expects(self::once())->method('redirect')->with('/administrateur/inscriptions');
        $controller = new AdminController($app, $db, $this->createSessionMock());

        $controller->rejectRegistration('4');

        $user = $db->runQuery('SELECT registration_status, is_active FROM USERS WHERE id_user = 4')->fetch();
        self::assertSame('rejected', $user['registration_status']);
        self::assertSame(0, (int) $user['is_active']);
        self::assertSame('Inscription refusée', $db->runQuery('SELECT details FROM AUDIT_LOG')->fetchColumn());
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY, name TEXT NOT NULL)');
        $db->runQuery("CREATE TABLE USERS (id_user INTEGER PRIMARY KEY, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, registration_status TEXT NOT NULL DEFAULT 'accepted', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, id_role INTEGER NOT NULL)");
        $db->runQuery('CREATE TABLE AUDIT_LOG (id_log INTEGER PRIMARY KEY AUTOINCREMENT, action TEXT, entity_name TEXT, entity_id TEXT, details TEXT, id_user INTEGER)');
        $db->runQuery("INSERT INTO ROLE (id_role, name) VALUES (1, 'utilisateur'), (2, 'gestionnaire'), (3, 'administrateur')");
        return $db;
    }

    private function createViewApp(): Engine
    {
        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');
        $app->set('flight.base_url', '/');
        return $app;
    }

    /**
     * @param array<string, string> $data
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createActionApp(array $data): object
    {
        $request = $this->getMockBuilder(Request::class)->disableOriginalConstructor()->getMock();
        $request->data = new Collection($data);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    private function createSessionMock(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) {
            if ($key === 'user_id') {
                return 3;
            }
            if ($key === 'user_name') {
                return 'Admin';
            }
            if ($key === 'admin_csrf_token') {
                return 'token-test';
            }
            return null;
        });
        return $session;
    }
}
