<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\InscriptionService;
use flight\Engine;
use flight\Session;

class InscriptionController
{
    /** @var Engine */
    private $app;

    /** @var InscriptionService */
    private $inscription;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, InscriptionService $inscription, Session $session)
    {
        $this->app = $app;
        $this->inscription = $inscription;
        $this->session = $session;
    }

    public function show(): void
    {
        $envoye = $this->app->request()->query->envoye ?? null;
        $this->renderForm([], ['nom' => '', 'email' => ''], $envoye === '1');
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $nom = trim((string) ($data->nom ?? ''));
        $email = trim((string) ($data->email ?? ''));
        $mdp = (string) ($data->mdp ?? '');

        $result = $this->inscription->inscrire($nom, $email, $mdp);
        if ($result['errors'] !== []) {
            $this->renderForm($result['errors'], ['nom' => $nom, 'email' => $email], false);
            return;
        }

        $this->app->redirect('/inscription?envoye=1');
    }

    /**
     * @param list<string> $errors
     * @param array{nom: string, email: string} $values
     */
    private function renderForm(array $errors, array $values, bool $succes): void
    {
        $this->app->render('inscription/inscription', [
            'errors' => $errors,
            'values' => $values,
            'csrf_token' => $this->csrfToken(),
            'succes' => $succes,
            'base_url' => (string) ($this->app->get('flight.base_url') ?? '/'),
            'csp_nonce' => (string) ($this->app->get('csp_nonce') ?? ''),
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('inscription_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('inscription_csrf_token', $token);
        }
        return $token;
    }

    private function isValidCsrfToken(string $submittedToken): bool
    {
        $expectedToken = $this->session->get('inscription_csrf_token');
        return is_string($expectedToken)
            && $expectedToken !== ''
            && hash_equals($expectedToken, $submittedToken);
    }
}
