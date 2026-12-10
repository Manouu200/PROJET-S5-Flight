<?php
/** @var list<string> $errors */
/** @var array{email?: string} $values */
/** @var string $csrf_token */
/** @var string $base_url */
/** @var string $csp_nonce */
$errors = $errors ?? [];
$values = $values ?? [];
$csrf_token = $csrf_token ?? '';
$base_url = $base_url ?? '/';
$csp_nonce = $csp_nonce ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
</head>
<body>
    <main>
        <h1>Connexion</h1>

        <?php if ($errors !== []): ?>
            <div role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars((string) $error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars((string) ($values['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            </div>

            <div>
                <label for="mdp">Mot de passe</label>
                <input type="password" id="mdp" name="mdp" required>
                <button type="button" id="toggle-mdp" aria-pressed="false" aria-label="Afficher le mot de passe" title="Afficher le mot de passe">Afficher</button>
            </div>

            <button type="submit">Se connecter</button>
        </form>

        <p>Pas encore de compte ? <a href="<?= htmlspecialchars((string) $base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>inscription">Inscription</a></p>
    </main>
    <script<?php if ($csp_nonce !== ''): ?> nonce="<?= htmlspecialchars((string) $csp_nonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?php endif; ?> src="<?= htmlspecialchars((string) $base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>js/login.js"></script>
</body>
</html>
