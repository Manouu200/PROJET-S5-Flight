<?php
/**
 * @var array<string, mixed> $product
 * @var string $base_url
 */
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$image = (string) ($product['image'] ?? '');
?>
<h1>Détail du produit</h1>
<p class="menu-detail-back"><a class="btn btn-outline" data-nav="menu" href="<?= $esc($base_url) ?>gestionaire/menu">Retour au menu</a></p>

<section class="card menu-detail-card">
    <?php if ($image !== ''): ?>
        <img class="menu-detail-image" src="<?= $esc($base_url . ltrim($image, '/')) ?>" alt="Pizza <?= $esc($product['name'] ?? '') ?>" referrerpolicy="no-referrer">
    <?php endif; ?>
    <div class="menu-detail-content">
        <p class="menu-detail-category"><?= $esc($product['category_name'] ?? 'Sans catégorie') ?></p>
        <h2><?= $esc($product['name'] ?? '') ?></h2>
        <p><?= $esc($product['description'] ?? '') !== '' ? $esc($product['description']) : 'Aucune description renseignée.' ?></p>
        <dl class="menu-detail-facts">
            <div><dt>Prix</dt><dd><?= number_format((float) ($product['price'] ?? 0), 0, ',', ' ') ?> Ar</dd></div>
            <div><dt>Disponibilité</dt><dd><?= (int) ($product['is_available'] ?? 0) === 1 ? 'Disponible' : 'Indisponible' ?></dd></div>
        </dl>
    </div>
</section>
