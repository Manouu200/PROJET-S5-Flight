<?php
/**
 * @var array<int, array<string, mixed>> $categories
 * @var array<int, array<string, mixed>> $products
 * @var string $csrf_token
 * @var list<string> $errors
 * @var array<string, string> $values
 * @var string $message
 * @var string $message_type
 * @var string $base_url
 */
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$values = $values ?? [];
?>
<h1>Gestion du menu</h1>

<?php if ($message !== ''): ?>
    <p class="notice notice-<?= $esc($message_type) ?>" role="status"><?= $esc($message) ?></p>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="notice notice-error" role="alert">
        <?php foreach ($errors as $error): ?><p><?= $esc($error) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="card menu-catalogue">
    <h2>Catalogue</h2>
    <div class="table-scroll">
        <table class="table menu-table">
            <thead><tr><th>Pizza</th><th>Catégorie</th><th>Prix (Ar)</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($products === []): ?>
                <tr><td colspan="4" class="empty">Aucune pizza dans le catalogue.</td></tr>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <?php $id = (int) ($product['id_product'] ?? 0); ?>
                    <tr>
                        <td><strong><?= $esc($product['name'] ?? '') ?></strong></td>
                        <td>
                            <form id="product-<?= $id ?>" method="post" action="<?= $esc($base_url) ?>gestionaire/menu/produit/<?= $id ?>">
                                <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>">
                            </form>
                            <label class="visually-hidden" for="category-<?= $id ?>">Catégorie de <?= $esc($product['name'] ?? '') ?></label>
                            <select class="input menu-category" id="category-<?= $id ?>" name="id_category" form="product-<?= $id ?>" required>
                                <?php foreach ($categories as $category): ?>
                                    <?php $categoryId = (int) ($category['id_category'] ?? 0); ?>
                                    <option value="<?= $categoryId ?>"<?= $categoryId === (int) ($product['id_category'] ?? 0) ? ' selected' : '' ?>><?= $esc($category['name'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <label class="visually-hidden" for="price-<?= $id ?>">Prix de <?= $esc($product['name'] ?? '') ?></label>
                            <input class="input menu-price-input" id="price-<?= $id ?>" type="number" name="price" min="0" step="100" value="<?= $esc($product['price'] ?? 0) ?>" form="product-<?= $id ?>" required>
                        </td>
                        <td class="menu-actions">
                            <button class="btn btn-green" type="submit" form="product-<?= $id ?>">Enregistrer</button>
                            <a class="btn btn-outline" data-nav="menu-detail" href="<?= $esc($base_url) ?>gestionaire/menu/produit/<?= $id ?>">Détail</a>
                            <details class="delete-confirm menu-delete-confirm">
                                <summary class="btn btn-red">Supprimer</summary>
                                <div class="delete-confirm-overlay">
                                    <section class="modal" role="alertdialog" aria-modal="true" aria-labelledby="delete-product-title-<?= $id ?>">
                                        <h3 id="delete-product-title-<?= $id ?>">Supprimer cette pizza ?</h3>
                                        <p class="who"><?= $esc($product['name'] ?? '') ?></p>
                                        <p class="note">La suppression est définitive. Une pizza déjà présente dans une commande ne peut pas être supprimée.</p>
                                        <form class="modal-actions" method="post" action="<?= $esc($base_url) ?>gestionaire/menu/produit/<?= $id ?>/supprimer">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>">
                                            <button class="btn btn-red" type="submit">Oui, supprimer</button>
                                            <a class="btn btn-outline" href="<?= $esc($base_url) ?>gestionaire/menu" data-nav="menu">Annuler</a>
                                        </form>
                                    </section>
                                </div>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card menu-add-card">
    <h2>Ajouter une pizza</h2>
    <?php if ($categories === []): ?>
        <p class="empty">Ajoutez d’abord une catégorie au catalogue.</p>
    <?php else: ?>
        <form class="menu-add-form" method="post" enctype="multipart/form-data" action="<?= $esc($base_url) ?>gestionaire/menu/produit">
            <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>">
            <div class="menu-add-fields">
                <div class="form-group">
                    <label for="pizza-name">Nom</label>
                    <input class="input" id="pizza-name" name="name" value="<?= $esc($values['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="pizza-category">Catégorie</label>
                    <select class="input" id="pizza-category" name="id_category" required>
                        <?php foreach ($categories as $category): ?>
                            <?php $categoryId = (int) ($category['id_category'] ?? 0); ?>
                            <option value="<?= $categoryId ?>"<?= (string) $categoryId === (string) ($values['id_category'] ?? '') ? ' selected' : '' ?>><?= $esc($category['name'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="pizza-price">Prix (Ar)</label>
                    <input class="input" id="pizza-price" name="price" type="number" min="0" step="100" value="<?= $esc($values['price'] ?? '') ?>" required>
                </div>
                <div class="form-group menu-description-field">
                    <label for="pizza-description">Description</label>
                    <input class="input" id="pizza-description" name="description" value="<?= $esc($values['description'] ?? '') ?>">
                </div>
                <div class="form-group menu-image-field">
                    <label for="pizza-image">Image (JPEG, PNG ou WebP, 5 Mo max.)</label>
                    <input class="input" id="pizza-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required>
                </div>
            </div>
            <button class="btn btn-red" type="submit">Ajouter la pizza</button>
        </form>
    <?php endif; ?>
</section>
