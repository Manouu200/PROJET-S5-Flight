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
 * @var string $csrf_token
 */
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<h1><?= $esc($screen_title) ?></h1>
<?php if ($screen_key === 'commandes'): ?>
    <section class="card">
        <form method="get" class="filter-form">
            <label for="order-status">Filtrer par statut</label>
            <select class="select" id="order-status" name="statut">
                <option value="">Tous</option>
                <?php foreach ($status_labels as $label): ?><option value="<?= $esc($label) ?>"<?= $selected_status === $label ? ' selected' : '' ?>><?= $esc($label) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-green" type="submit">Filtrer</button>
        </form>
        <div class="table-scroll"><table class="table">
            <thead><tr><th>N°</th><th>Client</th><th>Pizzas</th><th>Total</th><th>Livraison</th><th>Paiement</th><th>Par</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($orders === []): ?><tr><td colspan="8" class="empty">Aucune commande trouvée.</td></tr>
            <?php else: foreach ($orders as $order): ?>
                <tr>
                    <td><?= (int) ($order['id_order'] ?? 0) ?></td><td><?= $esc($order['customer_name'] ?? $order['phone'] ?? 'Client') ?></td>
                    <td><?= $esc(implode(', ', $order['products'] ?? [])) ?></td><td><?= number_format((float) ($order['total_amount'] ?? 0), 0, ',', ' ') ?> Ar</td>
                    <td><span class="badge"><?= $esc($order['status_label'] ?? '—') ?></span></td>
                    <td><span class="badge<?= ($order['payment_status'] ?? '') === 'paid' ? '' : ' red' ?>"><?= ($order['payment_status'] ?? '') === 'paid' ? 'Payé' : 'En attente' ?></span></td>
                    <td><?= $esc($order['author'] ?? '') ?></td>
                    <td class="actions">
                        <?php if (($order['status_label'] ?? '') !== 'Livrée'): ?>
                            <form method="post" action="<?= $esc($base_url) ?>employe/commandes/<?= (int) ($order['id_order'] ?? 0) ?>/avancer"><input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>"><button class="btn btn-red" type="submit">Avancer</button></form>
                        <?php endif; ?>
                        <?php if (($order['payment_status'] ?? '') !== 'paid'): ?>
                            <form method="post" action="<?= $esc($base_url) ?>employe/commandes/<?= (int) ($order['id_order'] ?? 0) ?>/encaisser"><input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>"><button class="btn btn-green" type="submit">Encaisser</button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </section>
<?php elseif ($screen_key === 'historique'): ?>
    <section class="card"><form method="get" class="filter-form"><label for="history-status">Filtrer par statut</label><select class="select" id="history-status" name="statut"><option value="">Tous</option><?php foreach ($status_labels as $label): ?><option value="<?= $esc($label) ?>"<?= $selected_status === $label ? ' selected' : '' ?>><?= $esc($label) ?></option><?php endforeach; ?></select><button class="btn btn-green" type="submit">Filtrer</button></form>
        <div class="table-scroll"><table class="table"><thead><tr><th>Date</th><th>Commande</th><th>Activité</th></tr></thead><tbody>
        <?php if ($history === []): ?><tr><td colspan="3" class="empty">Aucun historique pour le moment.</td></tr><?php else: foreach ($history as $entry): ?>
            <tr><td><?= $esc($entry['created_at'] ?? '') ?></td><td>#<?= (int) ($entry['id_order'] ?? 0) ?></td><td><?= $esc($entry['details'] ?: ('Statut : ' . ($entry['status_label'] ?? ''))) ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
<?php else: ?>
    <section class="card form-card">
        <h2>Nouvelle commande téléphonique</h2>
        <?php if ($products === []): ?>
            <p class="empty">Le catalogue est vide. Ajoutez des produits depuis le compte gestionnaire.</p>
        <?php else: ?>
            <form method="post" action="<?= $esc($base_url) ?>employe/commandes">
                <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token ?? '') ?>">
                <div class="form-row">
                    <div class="form-group"><label for="customer-name">Client</label><input class="input" id="customer-name" name="customer_name" required></div>
                    <div class="form-group"><label for="customer-phone">Téléphone</label><input class="input" id="customer-phone" name="phone" required></div>
                    <div class="form-group"><label for="delivery-address">Adresse de livraison</label><input class="input" id="delivery-address" name="address" required></div>
                </div>
                <div class="table-scroll"><table class="table"><thead><tr><th>Pizza</th><th>Prix</th><th>Qté</th></tr></thead><tbody>
                    <?php foreach ($products as $product): if ((int) ($product['is_available'] ?? 0) !== 1) { continue; } ?>
                        <tr><td><?= $esc($product['name'] ?? '') ?></td><td><?= number_format((float) ($product['price'] ?? 0), 0, ',', ' ') ?> Ar</td><td><input class="quantity-input" type="number" min="0" max="30" value="0" name="quantities[<?= (int) ($product['id_product'] ?? 0) ?>]" aria-label="Quantité de <?= $esc($product['name'] ?? '') ?>"></td></tr>
                    <?php endforeach; ?>
                </tbody></table></div>
                <button class="btn btn-red" type="submit">Enregistrer la commande</button>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>
