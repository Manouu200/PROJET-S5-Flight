<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AdminController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function dashboard(): void
    {
        $counts = $this->db->runQuery(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN registration_status = 'accepted' THEN 1 ELSE 0 END) AS accepted,
                    SUM(CASE WHEN registration_status = 'pending' THEN 1 ELSE 0 END) AS pending
             FROM USERS"
        )->fetch();
        $this->renderPage('administrateur/page/welcome', [
            'title' => 'Tableau de bord',
            'active_page' => 'dashboard',
            'total_users' => (int) (is_array($counts) ? ($counts['total'] ?? 0) : 0),
            'accepted_users' => (int) (is_array($counts) ? ($counts['accepted'] ?? 0) : 0),
            'pending_users' => (int) (is_array($counts) ? ($counts['pending'] ?? 0) : 0),
        ]);
    }

    public function accounts(): void
    {
        $userId = $this->session->get('user_id');
        $where = is_numeric($userId) ? ' AND u.id_user <> ?' : '';
        $params = is_numeric($userId) ? [(int) $userId] : [];
        $users = $this->rows(
            "SELECT u.id_user, u.full_name, u.email, u.is_active, u.created_at, u.id_role, r.name AS role_name
             FROM USERS u INNER JOIN ROLE r ON r.id_role = u.id_role
             WHERE u.registration_status = 'accepted'" . $where . '
             ORDER BY u.created_at DESC, u.id_user DESC',
            $params
        );
        $this->renderPage('administrateur/page/accounts', [
            'title' => 'Comptes et rôles',
            'active_page' => 'accounts',
            'users' => $users,
            'roles' => $this->rows('SELECT id_role, name FROM ROLE ORDER BY name'),
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function registrations(): void
    {
        $this->renderPage('administrateur/page/registrations', [
            'title' => 'Inscriptions',
            'active_page' => 'registrations',
            'requests' => $this->rows(
                "SELECT id_user, full_name, email, created_at
                 FROM USERS WHERE registration_status = 'pending'
                 ORDER BY created_at ASC, id_user ASC"
            ),
            'roles' => $this->rows('SELECT id_role, name FROM ROLE ORDER BY name'),
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function approveRegistration(string $id): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }
        $roleId = filter_var($data->id_role ?? null, FILTER_VALIDATE_INT);
        if (!is_int($roleId) || $roleId < 1) {
            $this->flash('Choisissez un rôle valide.', 'error');
            $this->app->redirect('/administrateur/inscriptions');
            return;
        }
        $role = $this->db->runQuery('SELECT name FROM ROLE WHERE id_role = ?', [$roleId])->fetchColumn();
        if (!is_string($role)) {
            $this->app->halt(404, 'Rôle introuvable.');
            return;
        }
        $user = $this->db->runQuery(
            "SELECT full_name, email FROM USERS WHERE id_user = ? AND registration_status = 'pending'",
            [(int) $id]
        )->fetch();
        if (!is_array($user)) {
            $this->app->halt(404, 'Inscription en attente introuvable.');
            return;
        }
        $this->db->runQuery(
            "UPDATE USERS SET id_role = ?, is_active = 1, registration_status = 'accepted'
             WHERE id_user = ? AND registration_status = 'pending'",
            [$roleId, (int) $id]
        );
        $this->audit('Inscription validée avec le rôle ' . $role, $id);
        $this->flash('Inscription de « ' . (string) $user['full_name'] . ' » acceptée. Le compte est disponible dans Comptes et rôles.');
        $this->app->redirect('/administrateur/inscriptions');
    }

    public function rejectRegistration(string $id): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Inscription introuvable.');
            return;
        }
        $user = $this->db->runQuery(
            "SELECT full_name FROM USERS WHERE id_user = ? AND registration_status = 'pending'",
            [(int) $id]
        )->fetch();
        if (!is_array($user)) {
            $this->app->halt(404, 'Inscription en attente introuvable.');
            return;
        }
        $this->db->runQuery(
            "UPDATE USERS SET is_active = 0, registration_status = 'rejected'
             WHERE id_user = ? AND registration_status = 'pending'",
            [(int) $id]
        );
        $this->audit('Inscription refusée', $id);
        $this->flash('Inscription de « ' . (string) $user['full_name'] . ' » refusée.');
        $this->app->redirect('/administrateur/inscriptions');
    }

    public function updateRole(string $id): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }
        $currentUserId = $this->session->get('user_id');
        if (is_numeric($currentUserId) && (int) $currentUserId === (int) $id) {
            $this->app->halt(403, 'Vous ne pouvez pas modifier votre propre rôle.');
            return;
        }
        $roleId = filter_var($data->id_role ?? null, FILTER_VALIDATE_INT);
        if (!is_int($roleId) || $roleId < 1) {
            $this->flash('Choisissez un rôle valide.', 'error');
            $this->app->redirect('/administrateur/comptes');
            return;
        }
        $exists = $this->db->runQuery('SELECT 1 FROM ROLE WHERE id_role = ?', [$roleId])->fetchColumn();
        $user = $this->db->runQuery(
            "SELECT full_name FROM USERS WHERE id_user = ? AND registration_status = 'accepted'",
            [(int) $id]
        )->fetch();
        if ($exists === false || !is_array($user)) {
            $this->app->halt(404, 'Compte ou rôle introuvable.');
            return;
        }
        $this->db->runQuery('UPDATE USERS SET id_role = ? WHERE id_user = ?', [$roleId, (int) $id]);
        $this->audit('Rôle du compte mis à jour', $id);
        $this->flash('Rôle de « ' . (string) $user['full_name'] . ' » mis à jour.');
        $this->app->redirect('/administrateur/comptes');
    }

    /** @param array<string, mixed> $data */
    private function renderPage(string $view, array $data): void
    {
        $data['base_url'] = (string) ($this->app->get('flight.base_url') ?? '/');
        $data['pending_count'] = (int) $this->db->runQuery(
            "SELECT COUNT(*) FROM USERS WHERE registration_status = 'pending'"
        )->fetchColumn();
        $data['user_name'] = (string) ($this->session->get('user_name') ?? 'Administrateur');
        $flash = $this->session->get('admin_flash');
        $data['message'] = is_array($flash) ? (string) ($flash['message'] ?? '') : '';
        $data['message_type'] = is_array($flash) && ($flash['type'] ?? '') === 'error' ? 'error' : 'success';
        $this->session->set('admin_flash', null);

        ob_start();
        $this->app->render($view, $data);
        $content = (string) ob_get_clean();
        $this->app->render('administrateur/layout', [
            'base_url' => $data['base_url'],
            'content' => $content,
            'title' => $data['title'],
            'active_page' => $data['active_page'],
            'pending_count' => $data['pending_count'],
            'user_name' => $data['user_name'],
            'role_label' => 'Administrateur',
            'csrf_nonce' => (string) ($this->app->get('csp_nonce') ?? ''),
        ]);
    }

    /**
     * @param list<mixed> $params
     * @return list<array<string, mixed>>
     */
    private function rows(string $sql, array $params = []): array
    {
        $rows = [];
        foreach ($this->db->fetchAll($sql, $params) as $row) {
            if (is_array($row)) {
                $rows[] = $row;
            } elseif (is_object($row) && method_exists($row, 'jsonSerialize')) {
                $values = $row->jsonSerialize();
                if (is_array($values)) {
                    $rows[] = $values;
                }
            }
        }
        return $rows;
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('admin_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('admin_csrf_token', $token);
        }
        return $token;
    }

    private function validCsrf(string $token): bool
    {
        $expected = $this->session->get('admin_csrf_token');
        return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }

    private function flash(string $message, string $type = 'success'): void
    {
        $this->session->set('admin_flash', ['message' => $message, 'type' => $type]);
    }

    private function audit(string $details, string $userId): void
    {
        $actorId = $this->session->get('user_id');
        $this->db->runQuery(
            'INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user) VALUES (?, ?, ?, ?, ?)',
            ['update', 'USERS', $userId, $details, is_numeric($actorId) ? (int) $actorId : null]
        );
    }
}
