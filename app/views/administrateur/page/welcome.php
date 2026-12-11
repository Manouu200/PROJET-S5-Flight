<?php
declare(strict_types=1);
/** @var string $role_label */
/** @var string $base_url */
/** @var string $user_name */
/** @var list<string> $permissions */
/** @var int $total_users */
/** @var int $accepted_users */
/** @var int $pending_users */
$role_label = $role_label ?? 'Administrateur';
$user_name = $user_name ?? $role_label;
$permissions = $permissions ?? [];
$base_url = $base_url ?? '/';
$total_users = $total_users ?? 0;
$accepted_users = $accepted_users ?? 0;
$pending_users = $pending_users ?? 0;
?>
<h1>Espace Administrateur</h1>
<div class="stats">
    <div class="stat"><span class="stat-value"><?= (int) $total_users ?></span><span class="stat-label">Comptes enregistrés</span></div>
    <div class="stat"><span class="stat-value"><?= (int) $accepted_users ?></span><span class="stat-label">Comptes acceptés</span></div>
    <div class="stat"><span class="stat-value"><?= (int) $pending_users ?></span><span class="stat-label">Inscriptions en attente</span></div>
</div>
<div class="card admin-shortcuts">
    <p><span class="badge red"><?= htmlspecialchars($role_label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></p>
    <p>Bienvenue, <strong><?= htmlspecialchars($user_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>, dans votre espace d’administration.</p>
    <p>Consultez les demandes d’inscription, acceptez ou refusez-les, puis gérez les rôles des comptes acceptés.</p>
    <p><a class="btn btn-red" href="<?= htmlspecialchars($base_url . 'administrateur/inscriptions', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Voir les inscriptions</a>
       <a class="btn btn-outline" href="<?= htmlspecialchars($base_url . 'administrateur/comptes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Comptes et rôles</a></p>
    <?php if ($permissions !== []): ?>
        <p class="field-label">Droits actifs</p>
        <p>
            <?php foreach ($permissions as $permission): ?>
                <span class="badge red"><?= htmlspecialchars($permission, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>
</div>
