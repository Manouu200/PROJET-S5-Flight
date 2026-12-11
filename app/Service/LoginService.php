<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Utilisateur;
use flight\database\SimplePdo;

class LoginService
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @return array{errors: list<string>, utilisateur: Utilisateur|null}
     */
    public function connecter(string $email, string $mdp): array
    {
        $email = $this->normalizeEmail($email);

        $errors = [];
        if ($email === '') {
            $errors[] = "L'email est obligatoire.";
        }
        if ($mdp === '') {
            $errors[] = 'Le mot de passe est obligatoire.';
        }
        if ($errors !== []) {
            return ['errors' => $errors, 'utilisateur' => null];
        }

        $utilisateur = $this->findByEmail($email);
        if (
            $utilisateur === null
            || !password_verify($mdp, (string) $utilisateur->password_hash)
        ) {
            return ['errors' => ['Email ou mot de passe incorrect.'], 'utilisateur' => null];
        }
        if ((string) $utilisateur->registration_status === 'pending') {
            return ['errors' => ['Votre demande est en attente de validation par un administrateur.'], 'utilisateur' => null];
        }
        if ((string) $utilisateur->registration_status === 'rejected') {
            return ['errors' => ["Votre demande d'inscription a été refusée."], 'utilisateur' => null];
        }
        if ((int) $utilisateur->is_active !== 1) {
            return ['errors' => ['Email ou mot de passe incorrect.'], 'utilisateur' => null];
        }

        return ['errors' => [], 'utilisateur' => $utilisateur];
    }

    public function roleName(Utilisateur $utilisateur): ?string
    {
        $row = $this->db->runQuery('SELECT name FROM ROLE WHERE id_role = ?', [(int) $utilisateur->id_role])->fetch();
        if (!is_array($row) || !isset($row['name']) || !is_string($row['name'])) {
            return null;
        }
        return $row['name'];
    }

    private function findByEmail(string $email): ?Utilisateur
    {
        $records = (new Utilisateur($this->db))->eq('email', $email)->findAll();
        foreach ($records as $record) {
            if ($record instanceof Utilisateur && $record->isHydrated()) {
                return $record;
            }
        }
        return null;
    }

    private function normalizeEmail(string $email): string
    {
        $email = trim($email);
        return function_exists('mb_strtolower') ? mb_strtolower($email, 'UTF-8') : strtolower($email);
    }
}
