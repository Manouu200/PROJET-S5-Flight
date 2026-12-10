<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\LoginService;
use flight\Engine;
use flight\Session;

class LoginController
{
    /** @var Engine */
    private $app;

    /** @var LoginService */
    private $login;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, LoginService $login, Session $session)
    {
        $this->app = $app;
        $this->login = $login;
        $this->session = $session;
    }

    public function show(): void
    {
        $this->renderForm([], '');
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $email = trim((string) ($data->email ?? ''));
        $mdp = (string) ($data->mdp ?? '');

        $result = $this->login->connecter($email, $mdp);
        $utilisateur = $result['utilisateur'];
        if ($result['errors'] !== [] || $utilisateur === null) {
            $errors = $result['errors'] !== [] ? $result['errors'] : ['Email ou mot de passe incorrect.'];
            $this->renderForm($errors, $email);
            return;
        }

        $role = $this->login->roleName($utilisateur);
        $this->session->regenerate(true);
        $this->session->set('user_id', (int) $utilisateur->id_user);
        $this->session->set('user_email', (string) $utilisateur->email);
        $this->session->set('user_name', (string) $utilisateur->full_name);
        $this->session->set('user_role', $role);
        $this->app->redirect($this->dashboardUrl($role));
    }

    public function logout(): void
    {
        $this->session->clear();
        $this->session->regenerate(true);
        $this->app->redirect('/login');
    }

    /** @param list<string> $errors */
    private function renderForm(array $errors, string $email): void
    {
        $this->app->render('login/login', [
            'errors' => $errors,
            'values' => ['email' => $email],
            'csrf_token' => $this->csrfToken(),
            'base_url' => (string) ($this->app->get('flight.base_url') ?? '/'),
            'csp_nonce' => (string) ($this->app->get('csp_nonce') ?? ''),
        ]);
    }

    private function dashboardUrl(?string $role): string
    {
        if ($role === 'administrateur') {
            return '/administrateur';
        }
        if ($role === 'gestionnaire' || $role === 'gestionaire') {
            return '/gestionaire';
        }
        return '/employe';
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('login_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('login_csrf_token', $token);
        }
        return $token;
    }

    private function isValidCsrfToken(string $submittedToken): bool
    {
        $expectedToken = $this->session->get('login_csrf_token');
        return is_string($expectedToken)
            && $expectedToken !== ''
            && hash_equals($expectedToken, $submittedToken);
    }
}
