<?php
/** @var list<string> $errors */
/** @var array{nom?: string, email?: string} $values */
/** @var string $csrf_token */
/** @var bool $succes */
$errors = $errors ?? [];
$values = $values ?? [];
$csrf_token = $csrf_token ?? '';
$succes = $succes ?? false;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
</head>
<body>
    <main>
        <h1>Inscription</h1>

        <?php if ($succes): ?>
            <p>Votre demande d'inscription a bien été envoyée.</p>
        <?php endif; ?>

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
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" required value="<?= htmlspecialchars((string) ($values['nom'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            </div>

            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars((string) ($values['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            </div>

            <div>
                <label for="mdp">Mot de passe</label>
                <input type="password" id="mdp" name="mdp" required>
                <small>8 caractères minimum</small>
            </div>

            <button type="submit">Envoyer ma demande</button>
        </form>
    </main>
</body>
</html>
