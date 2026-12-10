<?php
declare(strict_types=1);
/** @var string $base_url */
/** @var string $content */
/** @var string $title */
/** @var string $role_label */
/** @var string $user_name */
/** @var string $csp_nonce */
/** @var string $active_page */
$role_label = $role_label ?? 'Administrateur';
$user_name = $user_name ?? $role_label;
$csp_nonce = $csp_nonce ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — Pizzeta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Fraunces:opsz,wght@9..144,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>css/style.css">
</head>
<body>
    <aside class="sidebar">
        <div class="brand">Pizzeta</div>
        <nav>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>administrateur" data-nav="dashboard" class="<?= ($active_page ?? 'dashboard') === 'dashboard' ? 'active' : '' ?>">Tableau de bord</a>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>administrateur/comptes" data-nav="accounts" class="<?= ($active_page ?? '') === 'accounts' ? 'active' : '' ?>">Comptes et rôles</a>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>administrateur/journal" data-nav="audit" class="<?= ($active_page ?? '') === 'audit' ? 'active' : '' ?>">Journal des activités</a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-name"><?= htmlspecialchars((string) $user_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
            <div class="user-role"><?= htmlspecialchars((string) $role_label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
            <div class="user-links">
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>logout" class="logout">Déconnexion</a> · <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Site public</a>
            </div>
        </div>
    </aside>
    <main class="main" id="main">
        <?= $content ?>
    </main>
    <script<?php if ($csp_nonce !== ''): ?> nonce="<?= htmlspecialchars((string) $csp_nonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?php endif; ?> src="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>js/app.js"></script>
</body>
</html>
