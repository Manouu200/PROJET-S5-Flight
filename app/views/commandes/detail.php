<?php
/** @var array{order: array<string, mixed>, lines: list<array<string, mixed>>, history: list<array<string, mixed>>} $detail */
/** @var string $base_url */
/** @var string $section */
/** @var string $csrf_token */
/** @var bool $can_edit */
/** @var bool $can_advance */
/** @var bool $can_cancel */
$esc = static function ($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$order = $detail['order']; $manager = $section === 'gestionaire';
$root = $base_url . ($manager ? 'gestionaire' : 'employe');
$id = (int) ($order['id_order'] ?? 0); $status = (string) ($order['status'] ?? '');
$statusNames = ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'];
?>
<header class="page-header"><h1>Commande n°<?= $id ?></h1><a class="btn alt" href="<?= $esc($root . '/commandes') ?>">Retour à la liste</a></header>
<section class="card"><div class="form-row"><div><h2>Client</h2><p><strong><?= $esc($order['customer_name'] ?? '') ?></strong><br><?= $esc($order['phone'] ?? '') ?><br><?= $esc($order['delivery_address'] ?? '') ?></p></div><div><h2>Suivi</h2><p>Statut : <strong><?= $esc($statusNames[$status] ?? $status) ?></strong><br>Créée le : <?= $esc($order['ordered_at'] ?? '') ?><?php if ($manager): ?><br>Employé : <?= $esc($order['created_by'] ?? '') ?><?php endif; ?></p></div></div>
<div class="table-scroll"><table class="table"><thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Total ligne</th></tr></thead><tbody>
<?php foreach ($detail['lines'] as $line): ?><tr><td><?= $esc($line['product_name'] ?? '') ?></td><td><?= number_format((float) ($line['unit_price'] ?? 0), 0, ',', ' ') ?> Ar</td><td><?= (int) ($line['quantity'] ?? 0) ?></td><td><?= number_format((float) ($line['line_total'] ?? 0), 0, ',', ' ') ?> Ar</td></tr><?php endforeach; ?>
</tbody><tfoot><tr><th colspan="3">Total de la commande</th><th><?= number_format((float) ($order['total_amount'] ?? 0), 0, ',', ' ') ?> Ar</th></tr></tfoot></table></div>
<div class="form-actions">
<?php if ($can_edit): ?><a class="btn" href="<?= $esc($root . '/commandes/' . $id . '/modifier') ?>">Modifier</a><?php endif; ?>
<?php if ($can_advance): ?><form method="post" action="<?= $esc($root . '/commandes/' . $id . '/statut') ?>"><input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>"><button class="btn btn-red" type="submit"><?= $status === 'draft' ? 'Valider la commande' : 'Marquer comme livrée' ?></button></form><?php endif; ?>
<?php if ($can_cancel): ?><form method="post" action="<?= $esc($root . '/commandes/' . $id . '/annuler') ?>" onsubmit="return confirm('Annuler cette commande ?')"><input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>"><button class="btn alt" type="submit">Annuler la commande</button></form><?php endif; ?>
</div></section>
<section class="card"><h2>Historique des statuts</h2><?php if ($detail['history'] === []): ?><p>Aucun changement de statut.</p><?php else: ?><ul class="timeline"><?php foreach ($detail['history'] as $entry): $code = (string) ($entry['status'] ?? ''); ?><li><strong><?= $esc($statusNames[$code] ?? $code) ?></strong> — <?= $esc($entry['changed_at'] ?? '') ?><?php if (!empty($entry['author'])): ?> · <?= $esc($entry['author']) ?><?php endif; ?><?php if (!empty($entry['comment'])): ?><br><?= $esc($entry['comment']) ?><?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?></section>
