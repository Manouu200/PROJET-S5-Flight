<?php
/** @var string $base_url */
/** @var string $section */
/** @var array<int, \App\Model\Customer> $clients */
/** @var array<int, int> $purchase_counts */
/** @var int $total_clients */
/** @var int $page */
/** @var int $page_count */
/** @var string $csrf_token */
/** @var list<string>|null $permissions */
$canCreate = !isset($permissions) || in_array('customer.create', $permissions, true);
$canUpdate = !isset($permissions) || in_array('customer.update', $permissions, true);
$canDelete = !isset($permissions) || in_array('customer.delete', $permissions, true);
?>
<h1>Clients</h1>
<div class="toolbar">
    <span class="count"><?= $total_clients ?> client(s)</span>
    <?php if ($canCreate): ?>
        <a class="btn btn-red" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/clients/nouveau" data-nav="page">Nouveau client</a>
    <?php endif; ?>
</div>
<section class="card">
    <table class="table">
        <thead><tr><th>Nom</th><th>Téléphone</th><th>Adresse</th><th>Achats</th><th>Actions</th></tr></thead>
        <tbody id="clients-body">
        <?php if ($clients === []): ?>
            <tr><td colspan="5" class="empty">Aucun client enregistré.</td></tr>
        <?php else: ?>
            <?php foreach ($clients as $customer): ?>
                <?php $id = (int) $customer->id_customer; ?>
                <tr>
                    <td><?= htmlspecialchars((string) $customer->full_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($customer->phone ?: '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($customer->address ?: '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= (int) ($purchase_counts[$id] ?? 0) ?></td>
                    <td class="actions">
                        <a class="btn btn-red" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/clients/<?= $id ?>" data-nav="page">Détail</a>
                        <?php if ($canUpdate): ?>
                            <a class="btn btn-green" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/clients/<?= $id ?>/modifier" data-nav="page">Modifier</a>
                        <?php endif; ?>
                        <?php if ($canDelete): ?>
                        <details class="delete-confirm">
                            <summary class="btn btn-outline">Supprimer</summary>
                            <div class="delete-confirm-overlay">
                                <section class="modal" role="alertdialog" aria-modal="true" aria-labelledby="delete-client-title-<?= $id ?>">
                                    <h3 id="delete-client-title-<?= $id ?>">Supprimer ce client ?</h3>
                                    <p class="who"><?= htmlspecialchars((string) $customer->full_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (<?= htmlspecialchars((string) ($customer->phone ?: '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>) — <?= (int) ($purchase_counts[$id] ?? 0) ?> achat(s).</p>
                                    <p class="note">Ses commandes restent dans l'historique mais ne seront plus rattachées à une fiche client. Cette action est définitive.</p>
                                    <form class="modal-actions" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/clients/<?= $id ?>/supprimer">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <button class="btn btn-red" type="submit">Oui, supprimer</button>
                                        <a class="btn btn-outline" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/clients?page=<?= $page ?>" data-nav="page">Annuler</a>
                                    </form>
                                </section>
                            </div>
                        </details>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    <nav class="pagination" aria-label="Pagination des clients">
        <?php if ($page > 1): ?>
            <a class="page-btn" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/clients?page=<?= $page - 1 ?>" data-nav="page">Précédent</a>
        <?php else: ?>
            <button class="page-btn" type="button" disabled>Précédent</button>
        <?php endif; ?>
        <?php for ($pageNumber = 1; $pageNumber <= $page_count; $pageNumber++): ?>
            <a class="page-btn<?= $pageNumber === $page ? ' active' : '' ?>" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/clients?page=<?= $pageNumber ?>"<?= $pageNumber === $page ? ' aria-current="page"' : '' ?> data-nav="page"><?= $pageNumber ?></a>
        <?php endfor; ?>
        <?php if ($page < $page_count): ?>
            <a class="page-btn" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/clients?page=<?= $page + 1 ?>" data-nav="page">Suivant</a>
        <?php else: ?>
            <button class="page-btn" type="button" disabled>Suivant</button>
        <?php endif; ?>
    </nav>
</section>
