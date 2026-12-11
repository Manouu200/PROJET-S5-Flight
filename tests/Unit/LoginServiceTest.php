<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\LoginService;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class LoginServiceTest extends TestCase
{
    public function testItConnectsAnActiveUserWithCorrectPassword(): void
    {
        $db = $this->createDatabase();
        $this->seedUser($db, 'aina@example.com', 'motdepasse123', 1, 1);
        $service = new LoginService($db);

        $result = $service->connecter(' AINA@Example.COM ', 'motdepasse123');

        self::assertSame([], $result['errors']);
        self::assertNotNull($result['utilisateur']);
        self::assertSame('aina@example.com', $result['utilisateur']->email);
        self::assertSame('utilisateur', $service->roleName($result['utilisateur']));
    }

    public function testItRejectsWrongPasswordWithGenericError(): void
    {
        $db = $this->createDatabase();
        $this->seedUser($db, 'aina@example.com', 'motdepasse123', 1, 1);
        $service = new LoginService($db);

        $result = $service->connecter('aina@example.com', 'mauvais-mdp');

        self::assertNull($result['utilisateur']);
        self::assertSame(['Email ou mot de passe incorrect.'], $result['errors']);
    }

    public function testItRejectsUnknownEmailWithSameGenericError(): void
    {
        $db = $this->createDatabase();
        $service = new LoginService($db);

        $result = $service->connecter('inconnu@example.com', 'motdepasse123');

        self::assertNull($result['utilisateur']);
        self::assertSame(['Email ou mot de passe incorrect.'], $result['errors']);
    }

    public function testItRejectsInactiveUserWithGenericError(): void
    {
        $db = $this->createDatabase();
        $this->seedUser($db, 'inactive@example.com', 'motdepasse123', 0, 1);
        $service = new LoginService($db);

        $result = $service->connecter('inactive@example.com', 'motdepasse123');

        self::assertNull($result['utilisateur']);
        self::assertSame(['Email ou mot de passe incorrect.'], $result['errors']);
    }

    public function testItExplainsThatPendingRegistrationMustBeApproved(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            "INSERT INTO USERS (full_name, email, password_hash, is_active, registration_status, id_role) VALUES (?, ?, ?, 0, 'pending', 1)",
            ['Aina R.', 'pending@example.com', password_hash('motdepasse123', PASSWORD_DEFAULT)]
        );

        $result = (new LoginService($db))->connecter('pending@example.com', 'motdepasse123');

        self::assertNull($result['utilisateur']);
        self::assertSame(['Votre demande est en attente de validation par un administrateur.'], $result['errors']);
    }

    public function testItExplainsThatRejectedRegistrationCannotConnect(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            "INSERT INTO USERS (full_name, email, password_hash, is_active, registration_status, id_role) VALUES (?, ?, ?, 0, 'rejected', 1)",
            ['Aina R.', 'rejected@example.com', password_hash('motdepasse123', PASSWORD_DEFAULT)]
        );

        $result = (new LoginService($db))->connecter('rejected@example.com', 'motdepasse123');

        self::assertNull($result['utilisateur']);
        self::assertSame(["Votre demande d'inscription a été refusée."], $result['errors']);
    }

    public function testItRejectsEmptyFields(): void
    {
        $db = $this->createDatabase();
        $service = new LoginService($db);

        $result = $service->connecter('', '');

        self::assertNull($result['utilisateur']);
        self::assertCount(2, $result['errors']);
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, description TEXT)');
        $db->runQuery("CREATE TABLE USERS (id_user INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, registration_status TEXT NOT NULL DEFAULT 'accepted', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, id_role INTEGER NOT NULL, FOREIGN KEY (id_role) REFERENCES ROLE(id_role))");
        $db->runQuery("INSERT INTO ROLE (id_role, name, description) VALUES (1, 'utilisateur', 'Utilisateur'), (2, 'gestionnaire', 'Gestionnaire'), (3, 'administrateur', 'Administrateur')");
        return $db;
    }

    private function seedUser(SimplePdo $db, string $email, string $mdp, int $isActive, int $roleId): void
    {
        $db->runQuery(
            'INSERT INTO USERS (full_name, email, password_hash, is_active, id_role) VALUES (?, ?, ?, ?, ?)',
            ['Aina R.', $email, password_hash($mdp, PASSWORD_DEFAULT), $isActive, $roleId]
        );
    }
}
