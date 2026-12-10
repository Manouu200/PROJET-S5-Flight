<?php
/** @var bool $connected */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$phone = '034 00 000 00';
$tel = 'tel:' . preg_replace('/\s+/', '', $phone);
$pizzas = [
    ['Margherita', 'Classiques', 18000, 'Tomate San Marzano, mozzarella fior di latte, basilic frais.', '1574071318508-1cdbab80d002'],
    ['Regina', 'Classiques', 22000, 'Jambon blanc, champignons, mozzarella, origan.', '1513104890138-7c749659a591'],
    ['Diavola', 'Gourmandes', 26000, 'Salami piquant, piment, mozzarella, huile pimentée.', '1565299624946-b28f40a0ae38'],
    ['Quattro Formaggi', 'Gourmandes', 28000, 'Mozzarella, gorgonzola, parmesan, chèvre.', '1604382354936-07c5d9983bd3'],
    ['Ortolana', 'Végétariennes', 24000, 'Courgette, poivron, aubergine grillés, tomate.', '1593560708920-61dd98c46a4e'],
    ['Funghi', 'Végétariennes', 23000, 'Champignons sautés, ail, persil, mozzarella.', '1594007654729-407eedc4be65'],
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Pizzas napolitaines faites à la main et cuites au feu de bois à Antananarivo.">
    <title>Pizzeta — pizzas faites main</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;700&family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/home.css">
</head>
<body>
<header class="awning">
    <nav class="sign" aria-label="Navigation principale">
        <a class="logo" href="#accueil">Pizzeta</a><a href="#menu">Le menu</a>
        <a href="#commander">Commander</a><a class="tel" href="<?= $escape($tel) ?>"><?= $escape($phone) ?></a>
    </nav>
</header>
<main>
    <section class="hero" id="accueil">
        <div>
            <h1>Pétrie à la main,<em>cuite au feu de bois.</em></h1>
            <p>Des pizzas napolitaines préparées chaque jour dans notre cuisine d'Antananarivo. Choisissez au menu, appelez-nous, et on s'occupe du reste.</p>
            <div class="cta"><a class="btn" href="<?= $escape($tel) ?>">Appeler pour commander</a><a class="btn ghost" href="#menu">Voir le menu</a></div>
        </div>
        <div class="plate" aria-label="Pizza Margherita">
            <img class="pz" src="https://images.unsplash.com/photo-1574071318508-1cdbab80d002?auto=format&amp;fit=crop&amp;w=700&amp;q=70" alt="Pizza Margherita">
            <svg class="ring" viewBox="0 0 200 200" aria-hidden="true"><defs><path id="circle-text" d="M100,100 m-88,0 a88,88 0 1,1 176,0 a88,88 0 1,1 -176,0"></path></defs><text><textPath href="#circle-text">PIZZETA · VERA PIZZA · FATTA A MANO · PIZZETA · VERA PIZZA · FATTA A MANO ·</textPath></text></svg>
            <div class="sticker">Livré<br>en 45 min</div>
        </div>
    </section>
    <section class="menu" id="menu"><div class="wrap">
        <h2>Le menu du jour</h2>
        <div class="chips" role="group" aria-label="Filtrer les pizzas">
            <button class="chip on" type="button" data-category="Toutes">Toutes</button>
            <button class="chip" type="button" data-category="Classiques">Classiques</button>
            <button class="chip" type="button" data-category="Gourmandes">Gourmandes</button>
            <button class="chip" type="button" data-category="Végétariennes">Végétariennes</button>
        </div>
        <div class="grid">
            <?php foreach ($pizzas as $pizza): ?>
                <article class="card" data-pizza-category="<?= $escape($pizza[1]) ?>">
                    <img src="https://images.unsplash.com/photo-<?= $escape($pizza[4]) ?>?auto=format&amp;fit=crop&amp;w=700&amp;q=70" alt="Pizza <?= $escape($pizza[0]) ?>" loading="lazy">
                    <span class="price"><?= number_format($pizza[2], 0, ',', ' ') ?> Ar</span>
                    <span class="cat"><?= $escape($pizza[1]) ?></span><h3><?= $escape($pizza[0]) ?></h3><p><?= $escape($pizza[3]) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div></section>
    <section class="how" id="commander"><div class="wrap">
        <h2>Commander, c'est simple</h2>
        <div class="steps">
            <div><h3>Vous appelez</h3><p>Dites-nous vos pizzas et votre adresse. Pas de compte à créer.</p></div>
            <div><h3>Nous préparons</h3><p>Pâte du jour, garnitures fraîches, cuisson minute.</p></div>
            <div><h3>On vous livre</h3><p>Votre commande arrive chaude. Vous payez à la livraison.</p></div>
        </div>
    </div></section>
    <section class="visit"><div class="wrap"><div><h2>Une envie de pizza ?</h2><p>Ouvert 11h – 22h, 7j/7</p><p>Lot 00 Analakely, Antananarivo</p></div><a class="big" href="<?= $escape($tel) ?>"><?= $escape($phone) ?></a></div></section>
</main>
<footer>© Pizzeta · <a href="/login">Espace équipe</a></footer>
<script src="/js/home.js" defer></script>
</body>
</html>
