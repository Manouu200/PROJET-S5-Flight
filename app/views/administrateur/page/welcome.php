<?php
declare(strict_types=1);
/** @var string $role_label */
/** @var string $user_name */
/** @var list<string> $permissions */
$role_label = $role_label ?? 'Administrateur';
$user_name = $user_name ?? $role_label;
$permissions = $permissions ?? [];
?>
<h1>Espace Administrateur</h1>
<div class="card">
    <p><span class="badge red"><?= htmlspecialchars($role_label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></p>
    <p>Bienvenue, <strong><?= htmlspecialchars($user_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>, dans votre espace d’administration.</p>
    <p>Supervisez les comptes utilisateurs, l’attribution des rôles, les permissions et le journal global d’activité.</p>
    <?php if ($permissions !== []): ?>
        <p class="field-label">Droits actifs</p>
        <p>
            <?php foreach ($permissions as $permission): ?>
                <span class="badge red"><?= htmlspecialchars($permission, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>
</div>
