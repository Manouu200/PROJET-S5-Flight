<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var list<array<string, mixed>> $categories */
/** @var list<array{name: string, category: string, price: float, description: string, image_url: string}> $pizzas */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base_url = $base_url ?? '/';
$csp_nonce = $csp_nonce ?? '';
$categories = $categories ?? [];
$pizzas = $pizzas ?? [];
$phone = '034 00 000 00';
$tel = 'tel:' . preg_replace('/\s+/', '', $phone);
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
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/home.css?v=2">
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
            <img class="pz" src="<?= $escape($base_url) ?>img/Margherita.jpeg" alt="Pizza Margherita">
            <svg class="ring" viewBox="0 0 200 200" aria-hidden="true"><defs><path id="circle-text" d="M100,100 m-88,0 a88,88 0 1,1 176,0 a88,88 0 1,1 -176,0"></path></defs><text><textPath href="#circle-text">PIZZETA · VERA PIZZA · FATTA A MANO · PIZZETA · VERA PIZZA · FATTA A MANO ·</textPath></text></svg>
            <div class="sticker">Livré<br>en 45 min</div>
        </div>
    </section>
    <section class="menu" id="menu"><div class="wrap">
        <h2>Le menu du jour</h2>
        <div class="chips" role="group" aria-label="Filtrer les pizzas">
            <button class="chip on" type="button" data-category="Toutes">Toutes</button>
            <?php foreach ($categories as $category): ?>
                <button class="chip" type="button" data-category="<?= $escape($category['name'] ?? '') ?>"><?= $escape($category['name'] ?? '') ?></button>
            <?php endforeach; ?>
        </div>
        <div class="grid">
            <?php foreach ($pizzas as $pizza): ?>
                <button class="card" type="button" data-product-detail
                        data-pizza-category="<?= $escape($pizza['category']) ?>"
                        data-name="<?= $escape($pizza['name']) ?>"
                        data-category-name="<?= $escape($pizza['category']) ?>"
                        data-price="<?= $escape($pizza['price']) ?>"
                        data-description="<?= $escape($pizza['description']) ?>"
                        data-image="<?= $escape($pizza['image_url']) ?>">
                    <img src="<?= $escape($pizza['image_url']) ?>" alt="Pizza <?= $escape($pizza['name']) ?>" loading="lazy">
                    <span class="price"><?= number_format($pizza['price'], 0, ',', ' ') ?> Ar</span>
                    <span class="cat"><?= $escape($pizza['category']) ?></span><h3><?= $escape($pizza['name']) ?></h3><p><?= $escape($pizza['description']) ?></p>
                </button>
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
<footer>© Pizzeta · <a href="<?= $escape($base_url) ?>login">Espace équipe</a></footer>
<dialog class="product-dialog" id="product-dialog" aria-labelledby="dialog-product-name">
    <img data-dialog-image src="" alt="">
    <div>
        <span class="cat" data-dialog-category></span>
        <h3 id="dialog-product-name"><span data-dialog-name></span> — <span data-dialog-price></span></h3>
        <p data-dialog-description></p>
        <a class="btn" href="<?= $escape($tel) ?>">Commander au <?= $escape($phone) ?></a>
        <button class="btn ghost" type="button" data-dialog-close>Fermer</button>
    </div>
</dialog>
<script<?php if ($csp_nonce !== ''): ?> nonce="<?= $escape($csp_nonce) ?>"<?php endif; ?> src="<?= $escape($base_url) ?>js/home.js?v=2" defer></script>
</body>
</html>
