<?php
/** @var list<array<string, mixed>> $orders */
/** @var list<array<string, mixed>> $statuses */
/** @var string $base_url */
/** @var string $section */
/** @var string $selected_status */
/** @var string $list_title */
$esc = static function ($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$manager = $section === 'gestionaire';
$root = $base_url . ($manager ? 'gestionaire' : 'employe');
$statusNames = ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'];
?>
<header class="page-header"><h1><?= $esc($list_title) ?></h1></header>
<section class="card">
    <form method="get" class="form-row" action="<?= $esc($root . ($manager ? '/commandes' : (($active_page ?? '') === 'history' ? '/historique' : '/commandes'))) ?>">
        <div class="form-group"><label for="order-status-filter">Statut</label><select class="input" id="order-status-filter" name="status"><option value="">Tous les statuts</option><?php foreach ($statuses as $status): $code = (string) ($status['label'] ?? ''); ?><option value="<?= $esc($code) ?>"<?= $selected_status === $code ? ' selected' : '' ?>><?= $esc($statusNames[$code] ?? $code) ?></option><?php endforeach; ?></select></div>
        <button class="btn" type="submit">Filtrer</button>
    </form>
    <div class="table-scroll"><table class="table"><thead><tr><th>N°</th><th>Client</th><?php if ($manager): ?><th>Créée par</th><?php endif; ?><th>Commande</th><th>Total</th><th>Statut</th><th></th></tr></thead><tbody>
    <?php if ($orders === []): ?><tr><td colspan="<?= $manager ? '7' : '6' ?>" class="empty">Aucune commande trouvée.</td></tr><?php endif; ?>
    <?php foreach ($orders as $order): $id = (int) ($order['id_order'] ?? 0); $status = (string) ($order['status'] ?? ''); ?>
        <tr><td>#<?= $id ?></td><td><?= $esc($order['customer_name'] ?? '') ?><br><small><?= $esc($order['customer_phone'] ?? '') ?></small></td><?php if ($manager): ?><td><?= $esc($order['created_by'] ?? '') ?></td><?php endif; ?><td><?= $esc($order['lines_summary'] ?? '') ?><br><small><?= $esc($order['ordered_at'] ?? '') ?></small></td><td><?= number_format((float) ($order['total_amount'] ?? 0), 0, ',', ' ') ?> Ar</td><td><span class="status-badge"><?= $esc($statusNames[$status] ?? $status) ?></span></td><td><a class="btn sm" href="<?= $esc($root . '/commandes/' . $id) ?>">Détail</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
