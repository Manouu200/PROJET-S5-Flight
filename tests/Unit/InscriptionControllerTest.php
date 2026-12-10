<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\InscriptionController;
use App\Service\InscriptionService;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class InscriptionControllerTest extends TestCase
{
    public function testShowRendersInscriptionFormWithCsrfToken(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock();
        $app->method('request')->willReturn($this->createRequest([], []));
        $app->expects($this->once())
            ->method('render')
            ->with(
                'inscription/inscription',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors'], $data['values'], $data['csrf_token'], $data['succes'])
                        && $data['errors'] === []
                        && $data['values'] === ['nom' => '', 'email' => '']
                        && $data['csrf_token'] === 'token-test'
                        && $data['succes'] === false;
                })
            );

        $controller = new InscriptionController($app, new InscriptionService($db), $this->createSessionMock());
        $controller->show();
    }

    public function testStoreRegistersUserAndRedirectsOnValidCsrfToken(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock();
        $app->method('request')->willReturn($this->createRequest([], [
            'csrf_token' => 'token-test',
            'nom' => 'Aina R.',
            'email' => 'aina@example.com',
            'mdp' => 'motdepasse123',
        ]));
        $app->expects($this->once())->method('redirect')->with('/inscription?envoye=1');
        $app->expects($this->never())->method('render');

        $controller = new InscriptionController($app, new InscriptionService($db), $this->createSessionMock());
        $controller->store();

        self::assertSame(1, (int) $db->runQuery('SELECT COUNT(*) FROM USERS')->fetchColumn());
    }

    public function testStoreHaltsWith403OnInvalidCsrfToken(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock();
        $app->method('request')->willReturn($this->createRequest([], [
            'csrf_token' => 'mauvais-token',
            'nom' => 'Aina R.',
            'email' => 'aina@example.com',
            'mdp' => 'motdepasse123',
        ]));
        $app->expects($this->once())->method('halt')->with(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
        $app->expects($this->never())->method('render');

        $controller = new InscriptionController($app, new InscriptionService($db), $this->createSessionMock());
        $controller->store();

        self::assertSame(0, (int) $db->runQuery('SELECT COUNT(*) FROM USERS')->fetchColumn());
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createAppMock(): object
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'redirect', 'halt'])
            ->getMock();
    }

    private function createSessionMock(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->method('get')->willReturn('token-test');
        return $session;
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $data
     */
    private function createRequest(array $query, array $data): Request
    {
        $request = $this->getMockBuilder(Request::class)
            ->disableOriginalConstructor()
            ->getMock();
        $request->query = new Collection($query);
        $request->data = new Collection($data);
        return $request;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, description TEXT)');
        $db->runQuery('CREATE TABLE USERS (id_user INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, id_role INTEGER NOT NULL, FOREIGN KEY (id_role) REFERENCES ROLE(id_role))');
        $db->runQuery("INSERT INTO ROLE (id_role, name, description) VALUES (1, 'utilisateur', 'Utilisateur')");
        return $db;
    }
}
