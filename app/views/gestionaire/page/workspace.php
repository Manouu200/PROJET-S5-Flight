<?php
/**
 * @var string $screen_title
 * @var string $screen_key
 * @var string $base_url
 * @var array<int, array<string, mixed>> $orders
 * @var array<int, array<string, mixed>> $products
 * @var array<int, array<string, mixed>> $history
 * @var array<int, string> $status_labels
 * @var string $selected_status
 * @var float $paid
 * @var float $expenses_total
 * @var float $profit
 * @var array<int, array<string, mixed>> $expenses
 * @var array<int, array<string, mixed>> $categories
 * @var string $csrf_token
 */
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<h1><?= $esc($screen_title) ?></h1>
<?php if ($screen_key === 'commandes'): ?>
    <section class="card">
        <form method="get" class="filter-form"><label for="order-status">Filtrer par statut</label><select class="select" id="order-status" name="statut"><option value="">Tous</option><?php foreach ($status_labels as $label): ?><option value="<?= $esc($label) ?>"<?= $selected_status === $label ? ' selected' : '' ?>><?= $esc($label) ?></option><?php endforeach; ?></select><button class="btn btn-green" type="submit">Filtrer</button></form>
        <div class="table-scroll"><table class="table"><thead><tr><th>N°</th><th>Client</th><th>Pizzas</th><th>Total</th><th>Livraison</th><th>Paiement</th><th>Par</th></tr></thead><tbody>
        <?php if ($orders === []): ?><tr><td colspan="7" class="empty">Aucune commande enregistrée.</td></tr><?php else: foreach ($orders as $order): ?>
            <tr><td><?= (int) ($order['id_order'] ?? 0) ?></td><td><?= $esc($order['customer_name'] ?? $order['phone'] ?? 'Client') ?></td><td><?= $esc(implode(', ', $order['products'] ?? [])) ?></td><td><?= number_format((float) ($order['total_amount'] ?? 0), 0, ',', ' ') ?> Ar</td><td><span class="badge"><?= $esc($order['status_label'] ?? '—') ?></span></td><td><span class="badge<?= ($order['payment_status'] ?? '') === 'paid' ? '' : ' red' ?>"><?= ($order['payment_status'] ?? '') === 'paid' ? 'Payé' : 'En attente' ?></span></td><td><?= $esc($order['author'] ?? '') ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
<?php elseif ($screen_key === 'menu'): ?>
    <section class="card"><h2>Catalogue</h2><div class="table-scroll"><table class="table"><thead><tr><th>Pizza</th><th>Catégorie</th><th>Prix (Ar)</th><th>Disponible</th><th>Action</th></tr></thead><tbody>
    <?php if ($products === []): ?><tr><td colspan="5" class="empty">Aucun produit dans le catalogue.</td></tr><?php else: foreach ($products as $product): ?>
        <?php $productId = (int) ($product['id_product'] ?? 0); ?>
        <tr>
            <td><?= $esc($product['name'] ?? '') ?><form id="product-<?= $productId ?>" method="post" action="<?= $esc($base_url) ?>gestionaire/menu/produit/<?= $productId ?>"><input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>"><input type="hidden" name="name" value="<?= $esc($product['name'] ?? '') ?>"><input type="hidden" name="id_category" value="<?= (int) ($product['id_category'] ?? 0) ?>"><input type="hidden" name="is_available" value="<?= (int) ($product['is_available'] ?? 0) ?>"></form></td>
            <td><?= $esc($product['category_name'] ?? 'Sans catégorie') ?></td>
            <td><label class="visually-hidden" for="price-<?= $productId ?>">Prix de <?= $esc($product['name'] ?? '') ?></label><input class="input price-input" id="price-<?= $productId ?>" type="number" min="0" step="500" name="price" value="<?= (float) ($product['price'] ?? 0) ?>" form="product-<?= $productId ?>"></td>
            <td><span class="badge<?= (int) ($product['is_available'] ?? 0) === 1 ? '' : ' red' ?>"><?= (int) ($product['is_available'] ?? 0) === 1 ? 'Disponible' : 'Indisponible' ?></span></td>
            <td><button class="btn btn-green" type="submit" form="product-<?= $productId ?>">Enregistrer</button></td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
    <form class="form-row add-product" method="post" action="<?= $esc($base_url) ?>gestionaire/menu/produit">
        <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>"><input type="hidden" name="is_available" value="1">
        <div class="form-group"><label for="new-product-name">Nom</label><input class="input" id="new-product-name" name="name" required></div>
        <div class="form-group"><label for="new-product-category">Catégorie</label><select class="input" id="new-product-category" name="id_category" required><?php foreach ($categories as $category): ?><option value="<?= (int) ($category['id_category'] ?? 0) ?>"><?= $esc($category['name'] ?? '') ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label for="new-product-price">Prix</label><input class="input" id="new-product-price" name="price" type="number" min="0" step="500" required></div>
        <button class="btn btn-red" type="submit">Ajouter</button>
    </form></section>
<?php elseif ($screen_key === 'finances'): ?>
    <section class="stats"><article class="stat"><div class="stat-value"><?= number_format($paid, 0, ',', ' ') ?> Ar</div><div>Encaissé</div></article><article class="stat salmon"><div class="stat-value"><?= number_format($expenses_total, 0, ',', ' ') ?> Ar</div><div>Dépenses</div></article><article class="stat orange"><div class="stat-value"><?= number_format($profit, 0, ',', ' ') ?> Ar</div><div>Bénéfice</div></article></section>
    <section class="card"><h2>Dépenses</h2><div class="table-scroll"><table class="table"><thead><tr><th>Date</th><th>Libellé</th><th>Montant</th></tr></thead><tbody>
    <?php if ($expenses === []): ?><tr><td colspan="3" class="empty">Aucune dépense enregistrée.</td></tr><?php else: foreach ($expenses as $expense): ?><tr><td><?= $esc($expense['expense_date'] ?? '') ?></td><td><?= $esc($expense['label'] ?? '') ?></td><td><?= number_format((float) ($expense['amount'] ?? 0), 0, ',', ' ') ?> Ar</td></tr><?php endforeach; endif; ?>
    </tbody></table></div>
    <form class="form-row add-expense" method="post" action="<?= $esc($base_url) ?>gestionaire/finances/depenses"><input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>"><div class="form-group"><label for="expense-label">Libellé</label><input class="input" id="expense-label" name="label" required></div><div class="form-group"><label for="expense-amount">Montant</label><input class="input" id="expense-amount" name="amount" type="number" min="1" step="500" required></div><button class="btn btn-red" type="submit">Ajouter</button></form>
    </section>
<?php else: ?>
    <section class="card"><h2>Journal</h2><div class="table-scroll"><table class="table"><thead><tr><th>Date</th><th>Auteur</th><th>Action</th></tr></thead><tbody>
    <?php if ($history === []): ?><tr><td colspan="3" class="empty">Aucune activité enregistrée.</td></tr><?php else: foreach ($history as $entry): ?><tr><td><?= $esc($entry['created_at'] ?? '') ?></td><td><?= $esc($entry['author'] ?? '') ?></td><td><?= $esc(($entry['details'] ?? '') ?: ('Commande #' . (int) ($entry['id_order'] ?? 0) . ' : ' . ($entry['status_label'] ?? ''))) ?></td></tr><?php endforeach; endif; ?>
    </tbody></table></div></section>
<?php endif; ?>
