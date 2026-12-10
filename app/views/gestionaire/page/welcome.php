<?php
/**
 * @var float $revenue
 * @var float $paid
 * @var float $pending
 * @var array<int, array{day: string, amount: float}> $sales
 * @var array<int, array{name: string, quantity: int}> $top_products
 */
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$sales = $sales ?? [];
$top_products = $top_products ?? [];
$revenue = $revenue ?? 0.0;
$paid = $paid ?? 0.0;
$pending = $pending ?? 0.0;
$maxSales = 1.0;
foreach ($sales as $sale) {
    $maxSales = max($maxSales, (float) $sale['amount']);
}
?>
<h1>Tableau de bord</h1>
<section class="stats">
    <article class="stat"><div class="stat-value"><?= number_format($revenue, 0, ',', ' ') ?> Ar</div><div>Chiffre d'affaires</div></article>
    <article class="stat orange"><div class="stat-value"><?= number_format($paid, 0, ',', ' ') ?> Ar</div><div>Encaissé</div></article>
    <article class="stat red"><div class="stat-value"><?= number_format($pending, 0, ',', ' ') ?> Ar</div><div>En attente</div></article>
</section>
<section class="card dashboard-card">
    <h2>Ventes des 7 derniers jours</h2>
    <?php if (array_sum(array_column($sales, 'amount')) <= 0): ?>
        <p class="empty">Aucune vente sur les 7 derniers jours.</p>
    <?php else: ?>
        <div class="sales-chart" role="img" aria-label="Ventes quotidiennes des sept derniers jours">
            <?php foreach ($sales as $sale): ?>
                <?php $height = max(5, (int) round(((float) $sale['amount'] / $maxSales) * 150)); ?>
                <div class="sales-day"><span class="sales-amount"><?= number_format((float) $sale['amount'] / 1000, 0, ',', ' ') ?>k</span><div class="sales-bar" style="height: <?= $height ?>px"></div><span><?= $esc($sale['day']) ?></span></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<section class="card dashboard-card">
    <h2>Pizzas les plus vendues</h2>
    <?php if ($top_products === []): ?>
        <p class="empty">Aucune vente de pizza sur la période.</p>
    <?php else: ?>
        <ol class="top-products">
            <?php foreach ($top_products as $product): ?>
                <li><?= $esc($product['name']) ?> : <strong><?= (int) $product['quantity'] ?></strong></li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
