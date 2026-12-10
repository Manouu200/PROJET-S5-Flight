<?php
/**
 * @var int $user_count
 * @var int $active_count
 * @var array<string, int> $role_counts
 * @var array<int, array<string, mixed>> $activities
 * @var string $base_url
 */
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$roleLabels = ['utilisateur' => 'Employés', 'gestionnaire' => 'Gestionnaires', 'administrateur' => 'Administrateurs'];
$user_count = $user_count ?? 0;
$active_count = $active_count ?? 0;
$role_counts = $role_counts ?? [];
$activities = $activities ?? [];
$base_url = $base_url ?? '/';
?>
<h1>Tableau de bord</h1>
<section class="stats admin-stats">
    <article class="stat"><div class="stat-value"><?= $user_count ?></div><div>Comptes</div></article>
    <article class="stat orange"><div class="stat-value"><?= $active_count ?></div><div>Comptes actifs</div></article>
    <?php foreach ($roleLabels as $role => $label): ?>
        <article class="stat <?= $role === 'utilisateur' ? 'teal' : ($role === 'gestionnaire' ? 'salmon' : 'red') ?>">
            <div class="stat-value"><?= (int) ($role_counts[$role] ?? 0) ?></div><div><?= $esc($label) ?></div>
        </article>
    <?php endforeach; ?>
</section>
<section class="card">
    <div class="section-heading"><h2>Dernières activités</h2><a href="<?= $esc($base_url) ?>administrateur/journal" data-nav="audit">Tout voir</a></div>
    <table class="table">
        <thead><tr><th>Date</th><th>Auteur</th><th>Action</th></tr></thead>
        <tbody>
        <?php if ($activities === []): ?>
            <tr><td colspan="3" class="empty">Aucune activité enregistrée.</td></tr>
        <?php else: ?>
            <?php foreach ($activities as $activity): ?>
                <tr>
                    <td><?= $esc($activity['created_at'] ?? '') ?></td>
                    <td><?= $esc($activity['author'] ?? '') ?></td>
                    <td><?= $esc($activity['details'] ?? $activity['action'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</section>
