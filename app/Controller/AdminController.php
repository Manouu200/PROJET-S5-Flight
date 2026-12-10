<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;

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

    public function accounts(): void
    {
        $currentUserId = $this->session->get('user_id');
        $whereCurrentUser = is_numeric($currentUserId) ? ' WHERE u.id_user <> ?' : '';
        $parameters = is_numeric($currentUserId) ? [(int) $currentUserId] : [];
        $users = $this->db->fetchAll(
            'SELECT u.id_user, u.full_name, u.email, u.is_active, u.created_at, u.id_role, r.name AS role_name
             FROM USERS u
             INNER JOIN ROLE r ON r.id_role = u.id_role
             ' . $whereCurrentUser . '
             ORDER BY u.created_at DESC, u.id_user DESC',
            $parameters
        );
        $roles = $this->db->fetchAll('SELECT id_role, name FROM ROLE ORDER BY name');
        $message = $this->session->get('admin_accounts_message');
        $messageType = $this->session->get('admin_accounts_message_type');
        $this->session->set('admin_accounts_message', null);
        $this->session->set('admin_accounts_message_type', null);

        $this->renderPage('administrateur/page/accounts', [
            'base_url' => (string) ($this->app->get('flight.base_url') ?? '/'),
            'title' => 'Comptes et rôles',
            'active_page' => 'accounts',
            'users' => $users,
            'roles' => $roles,
            'csrf_token' => $this->csrfToken(),
            'message' => is_string($message) ? $message : '',
            'message_type' => $messageType === 'error' ? 'error' : 'success',
        ]);
    }

    public function dashboard(): void
    {
        $summary = $this->rows(
            'SELECT r.name AS role_name, COUNT(u.id_user) AS total,
                    SUM(CASE WHEN u.is_active = 1 THEN 1 ELSE 0 END) AS active
             FROM ROLE r LEFT JOIN USERS u ON u.id_role = r.id_role
             GROUP BY r.id_role, r.name ORDER BY r.name'
        );
        $totals = $this->db->runQuery(
            'SELECT COUNT(*) AS total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active FROM USERS'
        )->fetch();
        $recent = $this->recentActivities(5);

        $this->renderPage('administrateur/page/welcome', [
            'base_url' => (string) ($this->app->get('flight.base_url') ?? '/'),
            'title' => 'Tableau de bord',
            'active_page' => 'dashboard',
            'role_label' => 'Administrateur',
            'user_name' => (string) ($this->session->get('user_name') ?? 'Administrateur'),
            'user_count' => (int) (is_array($totals) ? ($totals['total'] ?? 0) : 0),
            'active_count' => (int) (is_array($totals) ? ($totals['active'] ?? 0) : 0),
            'role_counts' => $this->roleCountMap($summary),
            'activities' => $recent,
        ]);
    }

    public function audit(): void
    {
        $this->renderPage('administrateur/page/audit', [
            'base_url' => (string) ($this->app->get('flight.base_url') ?? '/'),
            'title' => 'Journal des activités',
            'active_page' => 'audit',
            'activities' => $this->recentActivities(100),
        ]);
    }

    public function updateAccount(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }

        $roleId = filter_var($data->id_role ?? null, FILTER_VALIDATE_INT);
        if (!is_int($roleId) || $roleId < 1) {
            $this->session->set('admin_accounts_message', 'Les informations du compte sont invalides.');
            $this->session->set('admin_accounts_message_type', 'error');
            $this->app->redirect('/administrateur/comptes');
            return;
        }

        $roleExists = $this->db->runQuery('SELECT 1 FROM ROLE WHERE id_role = ?', [$roleId])->fetchColumn();
        $userExists = $this->db->runQuery('SELECT 1 FROM USERS WHERE id_user = ?', [(int) $id])->fetchColumn();
        if ($roleExists === false || $userExists === false) {
            $this->app->halt(404, 'Compte ou rôle introuvable.');
            return;
        }

        $currentUserId = $this->session->get('user_id');
        $currentRoleId = $this->db->runQuery('SELECT id_role FROM USERS WHERE id_user = ?', [(int) $id])->fetchColumn();
        if ((string) $currentUserId === $id && (int) $currentRoleId !== $roleId) {
            $this->session->set('admin_accounts_message', 'Vous ne pouvez pas modifier votre propre rôle.');
            $this->session->set('admin_accounts_message_type', 'error');
            $this->app->redirect('/administrateur/comptes');
            return;
        }

        $this->db->runQuery(
            'UPDATE USERS SET id_role = ? WHERE id_user = ?',
            [$roleId, (int) $id]
        );
        $this->db->runQuery(
            'INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user) VALUES (?, ?, ?, ?, ?)',
            ['update', 'USERS', $id, 'Rôle mis à jour', is_numeric($currentUserId) ? (int) $currentUserId : null]
        );
        $this->session->set('admin_accounts_message', 'Le compte a été mis à jour.');
        $this->session->set('admin_accounts_message_type', 'success');
        $this->app->redirect('/administrateur/comptes');
    }

    /** @return list<array<string, mixed>> */
    private function recentActivities(int $limit): array
    {
        return $this->rows(
            'SELECT a.created_at, a.action, a.entity_name, a.entity_id, a.details,
                    COALESCE(u.full_name, \'Utilisateur supprimé\') AS author
             FROM AUDIT_LOG a LEFT JOIN USERS u ON u.id_user = a.id_user
             ORDER BY a.created_at DESC, a.id_log DESC LIMIT ' . $limit
        );
    }

    /** @param list<array<string, mixed>> $rows
     *  @return array<string, int>
     */
    private function roleCountMap(array $rows): array
    {
        $counts = ['utilisateur' => 0, 'gestionnaire' => 0, 'administrateur' => 0];
        foreach ($rows as $row) {
            $name = $row['role_name'] ?? '';
            if (is_string($name) && array_key_exists($name, $counts)) {
                $counts[$name] = (int) ($row['total'] ?? 0);
            }
        }
        return $counts;
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $sql): array
    {
        $normalized = [];
        foreach ($this->db->fetchAll($sql) as $row) {
            if ($row instanceof Collection) {
                $values = $row->jsonSerialize();
                if (is_array($values)) {
                    $normalized[] = $values;
                }
            } elseif (is_array($row)) {
                $normalized[] = $row;
            }
        }
        return $normalized;
    }

    /** @param array<string, mixed> $data */
    private function renderPage(string $view, array $data): void
    {
        $userName = $this->session->get('user_name');
        $nonce = (string) ($this->app->get('csp_nonce') ?? '');
        ob_start();
        $this->app->render($view, $data);
        $content = (string) ob_get_clean();
        if (Request::getHeader('X-Requested-With') === 'XMLHttpRequest') {
            $this->app->halt(200, $content);
            return;
        }
        $this->app->render('administrateur/layout', [
            'base_url' => $data['base_url'],
            'content' => $content,
            'title' => $data['title'],
            'role_label' => 'Administrateur',
            'user_name' => is_string($userName) && $userName !== '' ? $userName : 'Administrateur',
            'csp_nonce' => $nonce,
            'active_page' => $data['active_page'],
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('admin_accounts_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('admin_accounts_csrf_token', $token);
        }
        return $token;
    }

    private function isValidCsrfToken(string $submittedToken): bool
    {
        $expectedToken = $this->session->get('admin_accounts_csrf_token');
        return is_string($expectedToken)
            && $expectedToken !== ''
            && hash_equals($expectedToken, $submittedToken);
    }
}
