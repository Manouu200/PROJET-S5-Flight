<?php
/** @var string $base_url */
/** @var string $section */
/** @var \App\Model\Customer $customer */
/** @var array<int, \App\Model\CustomerOrder> $orders */
/** @var array<int, string> $status_labels */
$totalAmount = 0.0;
$year = date('Y');
$yearOrders = [];
foreach ($orders as $order) {
    $totalAmount += (float) $order->total_amount;
    if (substr((string) $order->ordered_at, 0, 4) === $year) {
        $yearOrders[] = $order;
    }
}
$yearAmount = array_reduce($yearOrders, static function (float $total, \App\Model\CustomerOrder $order): float {
    return $total + (float) $order->total_amount;
}, 0.0);
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<h1>Clients</h1>
<div class="toolbar"><div class="toolbar-left"><a class="btn btn-outline" href="<?= $esc($base_url . $section) ?>/clients" data-nav="clients">← Retour à la liste</a></div></div>
<section class="card client-head">
    <h2><?= $esc($customer->full_name) ?></h2>
    <p><?= $esc($customer->phone ?: 'Téléphone non renseigné') ?> · <?= $esc($customer->address ?: 'Adresse non renseignée') ?></p>
</section>
<section class="stats">
    <div class="stat"><div class="stat-value"><?= count($orders) ?></div><div>Achats (total)</div></div>
    <div class="stat orange"><div class="stat-value"><?= count($yearOrders) ?></div><div>Achats en <?= $esc($year) ?></div></div>
    <div class="stat salmon"><div class="stat-value"><?= number_format($yearAmount, 0, ',', ' ') ?> Ar</div><div>Montant en <?= $esc($year) ?></div></div>
</section>
<section class="card">
    <p class="field-label">Historique des commandes</p>
    <table class="table">
        <thead><tr><th>N°</th><th>Date</th><th>Total</th><th>Statut</th><th>Paiement</th></tr></thead>
        <tbody>
        <?php if ($orders === []): ?>
            <tr><td colspan="5" class="empty">Aucune commande pour ce client.</td></tr>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= (int) $order->id_order ?></td>
                    <td><?= $esc($order->ordered_at) ?></td>
                    <td><?= number_format((float) $order->total_amount, 0, ',', ' ') ?> Ar</td>
                    <td><span class="badge"><?= $esc($status_labels[(int) $order->id_status] ?? 'Inconnu') ?></span></td>
                    <td><?= $esc($order->payment_status) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</section>
