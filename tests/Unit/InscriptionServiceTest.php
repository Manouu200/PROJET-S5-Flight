<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\InscriptionService;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class InscriptionServiceTest extends TestCase
{
    public function testItRegistersAUserWithHashedPasswordAndDefaultRole(): void
    {
        $db = $this->createDatabase();
        $service = new InscriptionService($db);

        $result = $service->inscrire(' Aina R. ', ' AINA@Example.COM ', 'motdepasse123');

        self::assertSame([], $result['errors']);
        self::assertNotNull($result['utilisateur']);
        self::assertSame('Aina R.', $result['utilisateur']->full_name);
        self::assertSame('aina@example.com', $result['utilisateur']->email);
        self::assertNotSame('motdepasse123', $result['utilisateur']->password_hash);
        self::assertTrue(password_verify('motdepasse123', (string) $result['utilisateur']->password_hash));

        $found = $service->findByEmail('aina@EXAMPLE.com');
        self::assertNotNull($found);
        self::assertSame(1, (int) $found->id_role);
        self::assertSame(0, (int) $found->is_active);
        self::assertSame('pending', $found->registration_status);
        self::assertTrue($service->emailExists('Aina@example.com'));
        self::assertNotNull($service->find((int) $found->id_user));
        self::assertNull($service->find(999));
    }

    public function testItRejectsDuplicateEmailCaseInsensitively(): void
    {
        $db = $this->createDatabase();
        $service = new InscriptionService($db);
        $service->inscrire('Aina R.', 'aina@example.com', 'motdepasse123');

        $result = $service->inscrire('Autre personne', 'AINA@example.com', 'autre_mdp_123');

        self::assertNull($result['utilisateur']);
        self::assertNotSame([], $result['errors']);
        self::assertSame(1, (int) $db->runQuery('SELECT COUNT(*) FROM USERS')->fetchColumn());
    }

    public function testRejectedEmailCanSubmitANewRegistrationRequest(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            "INSERT INTO USERS (full_name, email, password_hash, is_active, registration_status, id_role) VALUES (?, ?, ?, 0, 'rejected', 1)",
            ['Aina R.', 'aina@example.com', password_hash('ancienmotdepasse', PASSWORD_DEFAULT)]
        );
        $service = new InscriptionService($db);

        $result = $service->inscrire('Aina R. Nouvelle', 'AINA@example.com', 'nouveaumotdepasse');

        self::assertSame([], $result['errors']);
        self::assertNotNull($result['utilisateur']);
        self::assertSame('pending', $result['utilisateur']->registration_status);
        self::assertSame('Aina R. Nouvelle', $result['utilisateur']->full_name);
        self::assertSame(1, (int) $db->runQuery('SELECT COUNT(*) FROM USERS')->fetchColumn());
    }

    public function testItRejectsInvalidInput(): void
    {
        $db = $this->createDatabase();
        $service = new InscriptionService($db);

        $result = $service->inscrire('', 'pas-un-email', '123');

        self::assertNull($result['utilisateur']);
        self::assertCount(3, $result['errors']);
        self::assertSame(0, (int) $db->runQuery('SELECT COUNT(*) FROM USERS')->fetchColumn());
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, description TEXT)');
        $db->runQuery("CREATE TABLE USERS (id_user INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, registration_status TEXT NOT NULL DEFAULT 'accepted', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, id_role INTEGER NOT NULL, FOREIGN KEY (id_role) REFERENCES ROLE(id_role))");
        $db->runQuery("INSERT INTO ROLE (id_role, name, description) VALUES (1, 'utilisateur', 'Utilisateur'), (2, 'administrateur', 'Administrateur')");
        return $db;
    }
}
