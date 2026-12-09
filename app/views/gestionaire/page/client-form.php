<?php
/** @var string $base_url */
/** @var string $section */
/** @var list<string> $errors */
/** @var array<string, string> $values */
/** @var string $csrf_token */
/** @var bool $is_edit */
/** @var int|null $client_id */
$values = $values ?? [];
$formAction = $is_edit
    ? $base_url . $section . '/clients/' . (int) $client_id
    : $base_url . $section . '/clients';
$cancelUrl = $is_edit
    ? $base_url . $section . '/clients/' . (int) $client_id
    : $base_url . $section . '/clients';
?>
<h1>Clients</h1>
<section class="card form-card">
    <h2><?= $is_edit ? 'Modifier le client' : 'Nouveau client' ?></h2>
    <?php if ($errors !== []): ?>
        <div class="error" role="alert">
            <?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form id="client-form" method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <div class="form-row">
            <div class="form-group"><label for="full_name">Nom*</label><input class="input" id="full_name" name="full_name" type="text" required value="<?= htmlspecialchars($values['full_name'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></div>
            <div class="form-group"><label for="phone">Téléphone*</label><input class="input" id="phone" name="phone" type="tel" required value="<?= htmlspecialchars($values['phone'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></div>
            <div class="form-group"><label for="address">Adresse</label><input class="input" id="address" name="address" type="text" value="<?= htmlspecialchars($values['address'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></div>
        </div>
        <div class="form-actions">
            <button class="btn btn-red btn-lg" type="submit">Enregistrer</button>
            <a class="btn btn-outline btn-lg" href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-nav="page">Annuler</a>
        </div>
    </form>
</section>
