<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Utilisateur;
use flight\database\SimplePdo;

class InscriptionService
{
    private const MIN_PASSWORD_LENGTH = 8;
    private const DEFAULT_ROLE = 'utilisateur';

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @return array{errors: list<string>, utilisateur: Utilisateur|null}
     */
    public function inscrire(string $nom, string $email, string $mdp): array
    {
        $nom = trim($nom);
        $email = $this->normalizeEmail($email);

        $errors = [];
        if ($nom === '') {
            $errors[] = 'Le nom est obligatoire.';
        }
        if ($email === '') {
            $errors[] = "L'email est obligatoire.";
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = "L'email est invalide.";
        }
        if ($mdp === '') {
            $errors[] = 'Le mot de passe est obligatoire.';
        } elseif ($this->passwordLength($mdp) < self::MIN_PASSWORD_LENGTH) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($errors === [] && $this->emailExists($email)) {
            $errors[] = 'Un compte existe déjà avec cet email.';
        }
        if ($errors !== []) {
            return ['errors' => $errors, 'utilisateur' => null];
        }

        $roleId = $this->defaultRoleId();
        if ($roleId === null) {
            return ['errors' => ['Aucun rôle utilisateur disponible.'], 'utilisateur' => null];
        }

        $passwordHash = password_hash($mdp, PASSWORD_DEFAULT);

        $existing = $this->db->runQuery(
            'SELECT id_user FROM USERS WHERE email = ? AND registration_status = ?',
            [$email, 'rejected']
        )->fetchColumn();
        if ($existing !== false) {
            $this->db->runQuery(
                'UPDATE USERS SET full_name = ?, password_hash = ?, id_role = ?, is_active = 0, registration_status = ? WHERE id_user = ?',
                [$nom, $passwordHash, $roleId, 'pending', (int) $existing]
            );
            return ['errors' => [], 'utilisateur' => $this->find((int) $existing)];
        }

        $utilisateur = new Utilisateur($this->db);
        $utilisateur->copyFrom([
            'full_name' => $nom,
            'email' => $email,
            'password_hash' => $passwordHash,
            'id_role' => $roleId,
            'is_active' => 0,
            'registration_status' => 'pending',
        ]);
        $utilisateur->insert();

        return ['errors' => [], 'utilisateur' => $utilisateur];
    }

    public function emailExists(string $email): bool
    {
        return $this->db->runQuery(
            'SELECT 1 FROM USERS WHERE email = ? AND registration_status <> ?',
            [$this->normalizeEmail($email), 'rejected']
        )->fetchColumn() !== false;
    }

    public function findByEmail(string $email): ?Utilisateur
    {
        $records = (new Utilisateur($this->db))->eq('email', $this->normalizeEmail($email))->findAll();
        foreach ($records as $record) {
            if ($record instanceof Utilisateur && $record->isHydrated()) {
                return $record;
            }
        }
        return null;
    }

    public function find(int $id): ?Utilisateur
    {
        $utilisateur = (new Utilisateur($this->db))->find($id);
        return $utilisateur instanceof Utilisateur && $utilisateur->isHydrated() ? $utilisateur : null;
    }

    private function defaultRoleId(): ?int
    {
        $row = $this->db->runQuery('SELECT id_role FROM ROLE WHERE name = ?', [self::DEFAULT_ROLE])->fetch();
        if (!is_array($row) || !isset($row['id_role'])) {
            return null;
        }
        return (int) $row['id_role'];
    }

    private function normalizeEmail(string $email): string
    {
        $email = trim($email);
        return function_exists('mb_strtolower') ? mb_strtolower($email, 'UTF-8') : strtolower($email);
    }

    private function passwordLength(string $mdp): int
    {
        return function_exists('mb_strlen') ? mb_strlen($mdp, 'UTF-8') : strlen($mdp);
    }
}
