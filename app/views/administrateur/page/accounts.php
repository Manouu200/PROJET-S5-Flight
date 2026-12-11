<?php
/**
 * @var list<array<string, mixed>> $users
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
<h1>Comptes et rôles</h1>
<p class="page-intro">Seuls les comptes issus d’une inscription acceptée apparaissent ici.</p>
<?php if ($message !== ''): ?>
    <p class="notice notice-<?= $esc($message_type) ?>" role="status"><?= $esc($message) ?></p>
<?php endif; ?>
<section class="card">
    <div class="table-scroll">
    <table class="table">
        <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Compte</th><th>Action</th></tr></thead>
        <tbody>
        <?php if ($users === []): ?>
            <tr><td colspan="5" class="empty">Aucun compte accepté à afficher.</td></tr>
        <?php else: ?>
            <?php foreach ($users as $user): ?>
                <?php $id = (int) ($user['id_user'] ?? 0); ?>
                <tr>
                    <td><?= $esc($user['full_name'] ?? '') ?></td>
                    <td><?= $esc($user['email'] ?? '') ?></td>
                    <td>
                        <form id="account-<?= $id ?>" method="post" action="<?= $esc($base_url . 'administrateur/comptes/' . $id) ?>">
                            <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>">
                        </form>
                        <label class="visually-hidden" for="role-<?= $id ?>">Rôle de <?= $esc($user['full_name'] ?? '') ?></label>
                        <select class="input role-select" id="role-<?= $id ?>" name="id_role" form="account-<?= $id ?>">
                            <?php foreach ($roles as $role): ?>
                                <?php $roleName = (string) ($role['name'] ?? ''); ?>
                                <option value="<?= (int) ($role['id_role'] ?? 0) ?>"<?= (int) ($role['id_role'] ?? 0) === (int) ($user['id_role'] ?? 0) ? ' selected' : '' ?>><?= $esc($roleLabels[$roleName] ?? ucfirst($roleName)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><span class="badge<?= (int) ($user['is_active'] ?? 0) === 1 ? '' : ' red' ?>"><?= (int) ($user['is_active'] ?? 0) === 1 ? 'Actif' : 'Désactivé' ?></span></td>
                    <td><button class="btn btn-green" type="submit" form="account-<?= $id ?>">Enregistrer</button></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
