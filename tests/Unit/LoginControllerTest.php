<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\LoginController;
use App\Service\LoginService;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class LoginControllerTest extends TestCase
{
    public function testShowRendersLoginFormWithCsrfTokenAndCspNonce(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock();
        $app->method('get')->willReturnCallback(static function (string $key) {
            if ($key === 'flight.base_url') {
                return '/';
            }
            if ($key === 'csp_nonce') {
                return 'nonce-test-123';
            }
            return null;
        });
        $app->expects($this->once())
            ->method('render')
            ->with(
                'login/login',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors'], $data['values'], $data['csrf_token'], $data['base_url'], $data['csp_nonce'])
                        && $data['errors'] === []
                        && $data['values'] === ['email' => '']
                        && $data['csrf_token'] === 'token-test'
                        && $data['base_url'] === '/'
                        && $data['csp_nonce'] === 'nonce-test-123';
                })
            );

        $session = $this->createSessionMock(null, 'token-test');
        $controller = new LoginController($app, new LoginService($db), $session);
        $controller->show();
    }

    public function testShowStillRendersLoginFormWhenUserAlreadyInSession(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock();
        $app->method('get')->willReturnCallback(static function (string $key) {
            if ($key === 'flight.base_url') {
                return '/';
            }
            if ($key === 'csp_nonce') {
                return 'nonce-test-456';
            }
            return null;
        });
        $app->expects($this->never())->method('redirect');
        $app->expects($this->once())->method('render')->with('login/login', $this->isType('array'));

        $session = $this->createSessionMock('1', 'token-test');
        $controller = new LoginController($app, new LoginService($db), $session);
        $controller->show();
    }

    public function testStoreRedirectsEachRoleToItsDedicatedSpace(): void
    {
        $cases = [
            ['email' => 'emp@example.com', 'role' => 'utilisateur', 'expected' => '/employe'],
            ['email' => 'gest@example.com', 'role' => 'gestionnaire', 'expected' => '/gestionaire'],
            ['email' => 'admin@example.com', 'role' => 'administrateur', 'expected' => '/administrateur'],
        ];

        foreach ($cases as $index => $case) {
            $db = $this->createDatabase();
            $roleId = (int) $db->runQuery('SELECT id_role FROM ROLE WHERE name = ?', [$case['role']])->fetchColumn();
            $db->runQuery(
                'INSERT INTO USERS (full_name, email, password_hash, is_active, id_role) VALUES (?, ?, ?, 1, ?)',
                ['Test User ' . $index, $case['email'], password_hash('Demo1234!', PASSWORD_DEFAULT), $roleId]
            );

            $stored = [];
            $app = $this->createAppMock();
            $app->method('request')->willReturn($this->createRequest([
                'csrf_token' => 'token-test',
                'email' => $case['email'],
                'mdp' => 'Demo1234!',
            ]));
            $app->expects($this->once())->method('redirect')->with($case['expected']);

            $session = $this->getMockBuilder(Session::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['get', 'set', 'regenerate'])
                ->getMock();
            $session->method('get')->willReturn('token-test');
            $session->expects($this->once())->method('regenerate')->with(true)->willReturnSelf();
            $session->method('set')->willReturnCallback(static function (string $key, $value) use (&$stored, $session) {
                $stored[$key] = $value;
                return $session;
            });

            $controller = new LoginController($app, new LoginService($db), $session);
            $controller->store();

            self::assertSame($case['role'], $stored['user_role']);
            self::assertSame('Test User ' . $index, $stored['user_name']);
        }
    }

    public function testLogoutClearsSessionAndRedirectsToLogin(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock();
        $app->expects($this->once())->method('redirect')->with('/login');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['clear', 'regenerate'])
            ->getMock();
        $session->expects($this->once())->method('clear')->willReturnSelf();
        $session->expects($this->once())->method('regenerate')->with(true)->willReturnSelf();

        $controller = new LoginController($app, new LoginService($db), $session);
        $controller->logout();
    }

    public function testRoleWelcomeViewsRenderDistinctPages(): void
    {
        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');

        $views = [
            'employe' => ['role_label' => 'Employé', 'heading' => 'Espace Employé'],
            'gestionaire' => ['role_label' => 'Gestionnaire', 'heading' => 'Espace Gestionnaire'],
            'administrateur' => ['role_label' => 'Administrateur', 'heading' => 'Espace Administrateur'],
        ];

        foreach ($views as $section => $info) {
            ob_start();
            $app->render($section . '/page/welcome', [
                'base_url' => '/',
                'role_label' => $info['role_label'],
                'user_name' => 'Test ' . $info['role_label'],
            ]);
            $pageHtml = (string) ob_get_clean();

            self::assertStringContainsString($info['heading'], $pageHtml);
            self::assertStringContainsString('Test ' . $info['role_label'], $pageHtml);

            ob_start();
            $app->render($section . '/layout', [
                'base_url' => '/',
                'section' => $section,
                'role_label' => $info['role_label'],
                'user_name' => 'Test ' . $info['role_label'],
                'csp_nonce' => 'nonce-layout',
                'content' => $pageHtml,
                'title' => 'Tableau de bord',
                'active_page' => 'dashboard',
            ]);
            $layoutHtml = (string) ob_get_clean();

            self::assertStringContainsString('href="/logout"', $layoutHtml);
            self::assertStringContainsString('<script nonce="nonce-layout" src="/js/app.js"></script>', $layoutHtml);
        }
    }

    public function testLoginViewRendersToggleButtonAndScriptWithCspNonce(): void
    {
        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');

        ob_start();
        $app->render('login/login', [
            'errors' => ['Email ou mot de passe incorrect.'],
            'values' => ['email' => 'aina@example.com'],
            'csrf_token' => 'csrf-abc',
            'base_url' => '/',
            'csp_nonce' => 'nonce-xyz',
        ]);
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('<link rel="stylesheet" href="/css/login.css" />', $html);
        $this->assertStringContainsString('Bon retour<br />en cuisine.', $html);
        $this->assertStringContainsString('id="mdp"', $html);
        $this->assertStringContainsString('id="toggle-mdp"', $html);
        $this->assertStringContainsString('data-email="employe@example.com"', $html);
        $this->assertStringContainsString('data-email="gestionnaire@example.com"', $html);
        $this->assertStringContainsString('data-email="admin@example.com"', $html);
        $this->assertStringContainsString('Email ou mot de passe incorrect.', $html);
        $this->assertStringContainsString('<script nonce="nonce-xyz" src="/js/login.js"></script>', $html);
    }

    public function testStoreHaltsWith403OnInvalidCsrfToken(): void
    {
        $db = $this->createDatabase();
        $app = $this->createAppMock();
        $app->method('request')->willReturn($this->createRequest([
            'csrf_token' => 'mauvais-token',
            'email' => 'aina@example.com',
            'mdp' => 'motdepasse123',
        ]));
        $app->expects($this->once())->method('halt')->with(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
        $app->expects($this->never())->method('render');

        $session = $this->createSessionMock(null, 'token-test');
        $controller = new LoginController($app, new LoginService($db), $session);
        $controller->store();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createAppMock(): object
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['render', 'request', 'redirect', 'halt'])
            ->getMock();
    }

    private function createSessionMock(?string $userId, string $csrfToken): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'regenerate'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) use ($userId, $csrfToken) {
            if ($key === 'user_id') {
                return $userId;
            }
            if ($key === 'login_csrf_token') {
                return $csrfToken;
            }
            return null;
        });
        return $session;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createRequest(array $data): Request
    {
        $request = $this->getMockBuilder(Request::class)
            ->disableOriginalConstructor()
            ->getMock();
        $request->query = new Collection([]);
        $request->data = new Collection($data);
        return $request;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE ROLE (id_role INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, description TEXT)');
        $db->runQuery('CREATE TABLE USERS (id_user INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, id_role INTEGER NOT NULL, FOREIGN KEY (id_role) REFERENCES ROLE(id_role))');
        $db->runQuery("INSERT INTO ROLE (id_role, name, description) VALUES (1, 'utilisateur', 'Employé'), (2, 'gestionnaire', 'Gestionnaire'), (3, 'administrateur', 'Administrateur')");
        return $db;
    }
}
