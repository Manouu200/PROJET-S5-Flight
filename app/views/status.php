<?php /** @var bool $connected */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>État de la base de données</title>
</head>
<body>
    <main>
        <?php if ($connected): ?>
            <h1>Connexion réussie</h1>
            <p>La base de données SQLite est bien connectée.</p>
        <?php else: ?>
            <h1>Connexion échouée</h1>
            <p>La base de données SQLite n'est pas accessible.</p>
        <?php endif; ?>
    </main>
</body>
</html>
