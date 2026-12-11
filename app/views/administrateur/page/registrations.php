<?php
/**
 * @var list<array<string, mixed>> $requests
 * @var list<array<string, mixed>> $roles
 * @var string $csrf_token
 * @var string $message
 * @var string $message_type
 * @var string $base_url
 */
$base_url = $base_url ?? '/';
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$roleLabels = [
    'utilisateur' => 'Employé',
    'gestionnaire' => 'Gestionnaire',
    'gestionaire' => 'Gestionnaire',
    'administrateur' => 'Administrateur',
];
?>
<h1>Inscriptions</h1>
<p class="page-intro">Attribuez un rôle en acceptant une demande. Les comptes acceptés apparaîtront ensuite dans « Comptes et rôles ».</p>
<?php if ($message !== ''): ?>
    <p class="notice notice-<?= $esc($message_type) ?>" role="status"><?= $esc($message) ?></p>
<?php endif; ?>
<section class="card">
    <h2 class="section-title">Demandes en attente (<?= count($requests) ?>)</h2>
    <div class="table-scroll">
    <table class="table">
        <thead><tr><th>Nom</th><th>Email</th><th>Reçue le</th><th>Rôle à attribuer</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if ($requests === []): ?>
            <tr><td colspan="5" class="empty">Aucune inscription en attente.</td></tr>
        <?php else: ?>
            <?php foreach ($requests as $request): ?>
                <?php $id = (int) ($request['id_user'] ?? 0); ?>
                <tr>
                    <td><?= $esc($request['full_name'] ?? '') ?></td>
                    <td><?= $esc($request['email'] ?? '') ?></td>
                    <td><?= $esc($request['created_at'] ?? '') ?></td>
                    <td>
                        <form id="approve-<?= $id ?>" method="post" action="<?= $esc($base_url . 'administrateur/inscriptions/' . $id . '/accepter') ?>">
                            <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>">
                            <label class="visually-hidden" for="role-<?= $id ?>">Rôle de <?= $esc($request['full_name'] ?? '') ?></label>
                            <select class="input role-select" id="role-<?= $id ?>" name="id_role" required>
                                <option value="" selected disabled>Choisir un rôle</option>
                                <?php foreach ($roles as $role): ?>
                                    <?php $roleName = (string) ($role['name'] ?? ''); ?>
                                    <option value="<?= (int) ($role['id_role'] ?? 0) ?>"><?= $esc($roleLabels[$roleName] ?? ucfirst($roleName)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td>
                        <div class="actions">
                            <button class="btn btn-green" type="submit" form="approve-<?= $id ?>">Accepter</button>
                            <form method="post" action="<?= $esc($base_url . 'administrateur/inscriptions/' . $id . '/refuser') ?>">
                                <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>">
                                <button class="btn btn-outline" type="submit">Refuser</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
