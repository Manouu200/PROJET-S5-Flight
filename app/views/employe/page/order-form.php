<?php
/**
 * @var string $base_url
 * @var list<array<string, mixed>> $products
 * @var list<string> $errors
 * @var array{full_name?: string, phone?: string, address?: string} $values
 * @var array<int|string, mixed> $quantities
 * @var string $csrf_token
 * @var string|null $form_action
 * @var string|null $submit_label
 * @var string|null $page_heading
 * @var string|null $cancel_url
 */
$values = $values ?? [];
$quantities = $quantities ?? [];
$form_action = $form_action ?? ($base_url . 'employe/commandes/nouvelle');
$submit_label = $submit_label ?? 'Enregistrer la commande';
$page_heading = $page_heading ?? 'Nouvelle commande';
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<h1><?= $esc($page_heading) ?></h1>
<section class="card form-card order-card">
    <h2><?= $esc($page_heading) ?></h2>
    <?php if ($errors !== []): ?>
        <div class="error" role="alert">
            <?php foreach ($errors as $error): ?><p><?= $esc($error) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form method="post" action="<?= $esc($form_action) ?>">
        <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>">
        <div class="form-row order-customer-fields">
            <div class="form-group"><label for="order-customer">Client*</label><input class="input" id="order-customer" name="full_name" type="text" autocomplete="name" required value="<?= $esc($values['full_name'] ?? '') ?>"></div>
            <div class="form-group"><label for="order-phone">Téléphone*</label><input class="input" id="order-phone" name="phone" type="tel" autocomplete="tel" required value="<?= $esc($values['phone'] ?? '') ?>"></div>
            <div class="form-group"><label for="order-address">Adresse de livraison</label><input class="input" id="order-address" name="address" type="text" autocomplete="street-address" value="<?= $esc($values['address'] ?? '') ?>"></div>
        </div>
        <div class="table-scroll">
            <table class="table order-products">
                <thead><tr><th>Pizza</th><th>Prix</th><th class="quantity-cell">Qté</th></tr></thead>
                <tbody>
                <?php if ($products === []): ?>
                    <tr><td colspan="3" class="empty">Aucune pizza disponible pour le moment.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php $productId = (int) ($product['id_product'] ?? 0); ?>
                        <tr>
                            <td><?= $esc($product['name'] ?? '') ?></td>
                            <td><?= number_format((float) ($product['price'] ?? 0), 0, ',', ' ') ?> Ar</td>
                            <td><label class="visually-hidden" for="quantity-<?= $productId ?>">Quantité de <?= $esc($product['name'] ?? '') ?></label><input class="input order-quantity" id="quantity-<?= $productId ?>" type="number" name="quantities[<?= $productId ?>]" min="0" max="99" step="1" value="<?= $esc($quantities[$productId] ?? 0) ?>" data-order-quantity data-price="<?= $esc($product['price'] ?? 0) ?>"></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="order-total"><strong>Total : <span id="order-total" data-order-total>0 Ar</span></strong></p>
        <div class="form-actions">
            <button class="btn btn-red btn-lg" type="submit"<?= $products === [] ? ' disabled' : '' ?>><?= $esc($submit_label) ?></button>
            <?php if (isset($cancel_url)): ?><a class="btn alt" href="<?= $esc($base_url . ltrim($cancel_url, '/')) ?>">Retour</a><?php endif; ?>
        </div>
    </form>
</section>
