<?php
declare(strict_types=1);
/** @var string $base_url */
/** @var string $role_label */
/** @var string $user_name */
/** @var list<string> $permissions */
$base_url = $base_url ?? '/';
$role_label = $role_label ?? 'Employé';
$user_name = $user_name ?? $role_label;
$permissions = $permissions ?? [];
$canReadCustomers = $permissions === [] || in_array('customer.read', $permissions, true);
?>
<h1>Espace Employé</h1>
<div class="card">
    <p><span class="badge"><?= htmlspecialchars($role_label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></p>
    <p>Bienvenue, <strong><?= htmlspecialchars($user_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>, dans votre espace utilisateur.</p>
    <p>Vous pouvez consulter et enregistrer les clients ainsi que suivre les commandes de la pizzeria.</p>
    <?php if ($permissions !== []): ?>
        <p class="field-label">Droits actifs</p>
        <p>
            <?php foreach ($permissions as $permission): ?>
                <span class="badge"><?= htmlspecialchars($permission, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>
    <?php if ($canReadCustomers): ?>
        <p><a class="btn btn-green" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>employe/clients" data-nav="clients">Gérer les clients</a></p>
    <?php endif; ?>
</div>
