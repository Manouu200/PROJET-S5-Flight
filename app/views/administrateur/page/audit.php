<?php
/** @var array<int, array<string, mixed>> $activities */
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<h1>Journal des activités</h1>
<section class="card">
    <h2>Journal</h2>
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
