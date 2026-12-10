<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AdminControllerTest extends TestCase
{
    public function testAccountsPageListsUsersAndTheirRoleAndStatus(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY, name TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE USERS (id_user INTEGER PRIMARY KEY, full_name TEXT, email TEXT, is_active INTEGER, created_at TEXT, id_role INTEGER)');
        $db->runQuery("INSERT INTO ROLE (id_role, name) VALUES (1, 'utilisateur'), (2, 'administrateur')");
        $db->runQuery("INSERT INTO USERS (id_user, full_name, email, is_active, created_at, id_role) VALUES (1, 'Aina R.', 'aina@example.com', 0, '2026-12-10', 1), (2, 'Admin', 'admin@example.com', 1, '2026-12-09', 2)");

        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');
        $session = $this->createSessionMock(2);
        $controller = new AdminController($app, $db, $session);

        ob_start();
        $controller->accounts();
        $html = (string) ob_get_clean();

        self::assertStringContainsString('Aina R.', $html);
        self::assertStringContainsString('aina@example.com', $html);
        self::assertStringContainsString('Employé', $html);
        self::assertStringContainsString('Désactivé', $html);
        self::assertStringContainsString('/administrateur/comptes/1', $html);
        self::assertStringNotContainsString('admin@example.com', $html);
        self::assertStringNotContainsString('/administrateur/comptes/2', $html);
        self::assertStringNotContainsString('name="is_active"', $html);
    }

    public function testDashboardShowsDatabaseCountsAndRecentActivity(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY, name TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE USERS (id_user INTEGER PRIMARY KEY, full_name TEXT, is_active INTEGER, id_role INTEGER)');
        $db->runQuery('CREATE TABLE AUDIT_LOG (id_log INTEGER PRIMARY KEY, created_at TEXT, action TEXT, entity_name TEXT, entity_id TEXT, details TEXT, id_user INTEGER)');
        $db->runQuery("INSERT INTO ROLE (id_role, name) VALUES (1, 'utilisateur'), (2, 'gestionnaire'), (3, 'administrateur')");
        $db->runQuery("INSERT INTO USERS (id_user, full_name, is_active, id_role) VALUES (1, 'Aina R.', 1, 1), (2, 'Admin', 1, 3)");
        $db->runQuery("INSERT INTO AUDIT_LOG (id_log, created_at, action, entity_name, entity_id, details, id_user) VALUES (1, '2026-12-10 10:00', 'create', 'ORDERS', '7', 'Commande #7 créée', 1)");

        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');
        $controller = new AdminController($app, $db, $this->createSessionMock());

        ob_start();
        $controller->dashboard();
        $html = (string) ob_get_clean();

        self::assertStringContainsString('Tableau de bord', $html);
        self::assertStringContainsString('Comptes actifs', $html);
        self::assertStringContainsString('Aina R.', $html);
        self::assertStringContainsString('Commande #7 créée', $html);
    }

    private function createSessionMock(?int $userId = null): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) use ($userId) {
            return $key === 'user_id' ? $userId : null;
        });

        return $session;
    }
}
