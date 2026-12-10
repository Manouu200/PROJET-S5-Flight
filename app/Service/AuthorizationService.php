<?php

declare(strict_types=1);

namespace App\Service;

use flight\database\SimplePdo;

/**
 * Loads active user roles and role permissions from the database.
 */
class AuthorizationService
{
    /** @var SimplePdo */
    private $db;

    /** @var array<string, list<string>> */
    private $permissionsByRole = [];

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function activeUserRole(int $userId): ?string
    {
        if ($userId < 1) {
            return null;
        }

        $row = $this->db->runQuery(
            'SELECT r.name AS role_name
             FROM USERS u
             INNER JOIN ROLE r ON r.id_role = u.id_role
             WHERE u.id_user = ? AND u.is_active = 1',
            [$userId]
        )->fetch();

        if (!is_array($row) || !isset($row['role_name']) || !is_string($row['role_name'])) {
            return null;
        }

        return $row['role_name'];
    }

    /**
     * @return list<string>
     */
    public function rolePermissions(string $roleName): array
    {
        $roleName = trim($roleName);
        if ($roleName === '') {
            return [];
        }

        if (isset($this->permissionsByRole[$roleName])) {
            return $this->permissionsByRole[$roleName];
        }

        $rows = $this->db->fetchAll(
            'SELECT p.code
             FROM ROLE_PERMISSION rp
             INNER JOIN ROLE r ON r.id_role = rp.id_role
             INNER JOIN PERMISSION p ON p.id_permission = rp.id_permission
             WHERE r.name = ?
             ORDER BY p.code ASC',
            [$roleName]
        );

        $permissions = [];
        foreach ($rows as $row) {
            $code = $row['code'] ?? null;
            if (is_string($code) && $code !== '') {
                $permissions[] = $code;
            }
        }

        $this->permissionsByRole[$roleName] = $permissions;

        return $permissions;
    }

    public function hasPermission(string $roleName, string $permissionCode): bool
    {
        if ($permissionCode === '') {
            return false;
        }

        return in_array($permissionCode, $this->rolePermissions($roleName), true);
    }
}
