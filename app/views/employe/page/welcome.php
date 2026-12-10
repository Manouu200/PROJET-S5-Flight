<?php
/** @var string $user_name */
/** @var string $base_url */
/** @var array<string, int> $summary */
/** @var array<string, mixed>|null $next_order */
$summary = $summary ?? [];
$next_order = $next_order ?? null;
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<h1>Tableau de bord</h1>
<section class="stats employee-stats">
    <article class="stat teal"><div class="stat-value"><?= (int) ($summary['received'] ?? 0) ?></div><div>Reçues aujourd'hui</div></article>
    <article class="stat orange"><div class="stat-value"><?= (int) ($summary['preparing'] ?? 0) ?></div><div>En préparation</div></article>
    <article class="stat salmon"><div class="stat-value"><?= (int) ($summary['delivering'] ?? 0) ?></div><div>En livraison</div></article>
    <article class="stat"><div class="stat-value"><?= (int) ($summary['delivered'] ?? 0) ?></div><div>Livrées</div></article>
    <article class="stat red"><div class="stat-value"><?= (int) ($summary['unpaid'] ?? 0) ?></div><div>Paiements en attente</div></article>
</section>
<section class="card next-action">
    <h2>Prochaine action</h2>
    <?php if ($next_order !== null): ?>
        <p>Commande #<?= (int) ($next_order['id_order'] ?? 0) ?> de <?= $esc($next_order['customer_name'] ?? $next_order['phone'] ?? 'Client') ?> — <?= $esc($next_order['status_label'] ?? '') ?>.</p>
        <a class="btn btn-green" href="<?= $esc($base_url) ?>employe/commandes" data-nav="orders">Voir mes commandes</a>
    <?php else: ?>
        <p>Aucune commande en cours.</p>
        <a class="btn btn-red" href="<?= $esc($base_url) ?>employe/commandes/nouvelle" data-nav="new-order">Nouvelle commande</a>
    <?php endif; ?>
</section>
