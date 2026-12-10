<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\AuthorizationService;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class AuthorizationServiceTest extends TestCase
{
    public function testActiveUserRoleAndPermissionsAreLoadedFromDatabase(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE)');
        $db->runQuery('CREATE TABLE PERMISSION (id_permission INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL UNIQUE)');
        $db->runQuery('CREATE TABLE ROLE_PERMISSION (id_role INTEGER NOT NULL, id_permission INTEGER NOT NULL, PRIMARY KEY (id_role, id_permission))');
        $db->runQuery('CREATE TABLE USERS (id_user INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, id_role INTEGER NOT NULL)');

        $db->runQuery("INSERT INTO ROLE (id_role, name) VALUES (1, 'utilisateur'), (2, 'administrateur')");
        $db->runQuery("INSERT INTO PERMISSION (id_permission, code) VALUES (1, 'customer.read'), (2, 'dashboard.read'), (3, 'user.read')");
        $db->runQuery('INSERT INTO ROLE_PERMISSION (id_role, id_permission) VALUES (1, 1), (1, 2), (2, 3)');
        $db->runQuery("INSERT INTO USERS (id_user, full_name, email, password_hash, is_active, id_role) VALUES (1, 'Actif', 'a@example.com', 'h', 1, 1), (2, 'Inactif', 'i@example.com', 'h', 0, 2)");

        $auth = new AuthorizationService($db);

        self::assertSame('utilisateur', $auth->activeUserRole(1));
        self::assertNull($auth->activeUserRole(2));
        self::assertNull($auth->activeUserRole(999));

        self::assertSame(['customer.read', 'dashboard.read'], $auth->rolePermissions('utilisateur'));
        self::assertTrue($auth->hasPermission('utilisateur', 'customer.read'));
        self::assertFalse($auth->hasPermission('utilisateur', 'user.read'));
        self::assertTrue($auth->hasPermission('administrateur', 'user.read'));
    }
}
