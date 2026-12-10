<?php
/** @var list<string> $errors */
/** @var array{nom?: string, email?: string} $values */
/** @var string $csrf_token */
/** @var bool $succes */
/** @var string $base_url */
/** @var string $csp_nonce */
$errors = $errors ?? [];
$values = $values ?? [];
$csrf_token = $csrf_token ?? '';
$succes = $succes ?? false;
$base_url = $base_url ?? '/';
$csp_nonce = $csp_nonce ?? '';
$esc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Inscription — Pizzeta</title>
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;700&family=Fraunces:ital,opsz,wght@0,9..144,800;1,9..144,600&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="<?= $esc($base_url) ?>css/inscription.css" />
  </head>
  <body>
    <div class="login">
      <aside>
        <div class="tent" aria-hidden="true"></div>
        <svg class="art" viewBox="0 0 440 440" aria-hidden="true">
          <defs>
            <g id="pz">
              <circle cx="200" cy="200" r="190" fill="#C98320" />
              <circle cx="200" cy="200" r="180" fill="#F1A941" />
              <circle cx="200" cy="200" r="150" fill="#F97C61" />
              <path
                d="M90 150c30-40 90-30 110-10s70-30 100 10 10 80-20 100-60 40-110 30-110-40-80-130z"
                fill="#FDF7F1"
                opacity=".92"
              />
              <path
                d="M120 270c40 30 120 50 160 10"
                fill="none"
                stroke="#F1A941"
                stroke-width="10"
                stroke-linecap="round"
                opacity=".55"
              />
              <g fill="#B11125">
                <circle cx="150" cy="140" r="24" />
                <circle cx="262" cy="128" r="24" />
                <circle cx="246" cy="244" r="24" />
                <circle cx="142" cy="246" r="24" />
                <circle cx="204" cy="186" r="20" />
              </g>
              <g fill="#7d0b1a" opacity=".55">
                <circle cx="150" cy="140" r="14" />
                <circle cx="262" cy="128" r="14" />
                <circle cx="246" cy="244" r="14" />
                <circle cx="142" cy="246" r="14" />
                <circle cx="204" cy="186" r="11" />
              </g>
              <g fill="#2D7369">
                <path
                  id="lf"
                  d="M0 0C10-16 32-16 44 0 32 16 10 16 0 0z"
                  transform="translate(190 100) rotate(-40)"
                />
                <use href="#lf" transform="translate(88 142) rotate(70)" />
                <use href="#lf" transform="translate(-10 160) rotate(-120)" />
                <use href="#lf" transform="translate(62 230) rotate(150)" />
              </g>
              <g fill="#1F2E2B">
                <circle cx="300" cy="190" r="9" />
                <circle cx="108" cy="196" r="9" />
                <circle cx="196" cy="296" r="9" />
                <circle cx="214" cy="90" r="9" />
              </g>
              <g fill="#F97C61">
                <circle cx="300" cy="190" r="3.5" />
                <circle cx="108" cy="196" r="3.5" />
                <circle cx="196" cy="296" r="3.5" />
                <circle cx="214" cy="90" r="3.5" />
              </g>
            </g>
            <clipPath id="rest">
              <path
                clip-rule="evenodd"
                d="M0 0H440V440H0Z M200 200L200 0L341 59Z"
              />
            </clipPath>
            <clipPath id="cut"><path d="M200 200L200 0L341 59Z" /></clipPath>
          </defs>
          <circle
            cx="205"
            cy="205"
            r="214"
            fill="none"
            stroke="#7BBFC1"
            stroke-width="2"
            stroke-dasharray="3 12"
            stroke-linecap="round"
            opacity=".8"
          />
          <ellipse
            cx="212"
            cy="232"
            rx="196"
            ry="190"
            fill="#1F2E2B"
            opacity=".22"
          />
          <use href="#pz" clip-path="url(#rest)" />
          <g transform="translate(20 -38) rotate(9 200 200)">
            <use href="#pz" clip-path="url(#cut)" />
          </g>
          <path
            d="M206 192C212 168 214 150 208 128M196 192C190 172 186 156 190 136"
            fill="none"
            stroke="#FDF7F1"
            stroke-width="5"
            stroke-linecap="round"
            opacity=".9"
          />
          <path class="steam" d="M250 0c-14 16 14 30 0 48" />
          <path class="steam" d="M290 -6c-14 16 14 30 0 48" />
          <path class="steam" d="M330 6c-14 16 14 30 0 48" />
        </svg>
        <h1>Bon retour<br />en cuisine.</h1>
        <p class="tag">Il y a des pizzas qui n'attendent pas.</p>
        <p>Espace réservé à l'équipe Pizzeta.</p>
        <p><a href="<?= $esc($base_url) ?>">← Retour au site</a></p>
      </aside>
      <main>
        <?php if ($succes): ?>
          <div class="f">
            <h2 class="logo form-title">Demande envoyée</h2>
            <p>Votre demande d'inscription a bien été envoyée. Un administrateur doit la valider et vous attribuer un rôle. Vous pourrez ensuite vous connecter.</p>
            <a class="btn" href="<?= $esc($base_url) ?>login">Retour à la connexion</a>
          </div>
        <?php else: ?>
          <form class="f" id="f" method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrf_token) ?>" />
            <h2 class="logo form-title">Inscription</h2>
            <p class="form-note">
              Votre compte sera activé après validation par un administrateur, qui
              vous attribuera un rôle.
            </p>
            <label>
              Nom complet
              <input id="nom" name="nom" autocomplete="name" required value="<?= $esc($values['nom'] ?? '') ?>" />
            </label>
            <label>
              Email
              <input id="email" type="email" name="email" autocomplete="email" required value="<?= $esc($values['email'] ?? '') ?>" />
            </label>
            <label>
              Mot de passe
              <span class="password-field">
                <input
                  id="mdp"
                  name="mdp"
                  type="password"
                  autocomplete="new-password"
                  required
                />
                <button
                  class="password-toggle"
                  id="toggle-password"
                  type="button"
                  aria-label="Afficher le mot de passe"
                  aria-pressed="false"
                >
                  <svg
                    class="eye-open"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                  >
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z" />
                    <circle cx="12" cy="12" r="3" />
                  </svg>
                  <svg
                    class="eye-closed"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                    hidden
                  >
                    <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8" />
                    <path
                      d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a14 14 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 4.1-.8"
                    />
                  </svg>
                </button>
              </span>
            </label>
            <?php if ($errors !== []): ?>
              <div class="err" id="e" role="alert">
                <?php foreach ($errors as $error): ?>
                  <p><?= $esc($error) ?></p>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <button class="btn" type="submit">Envoyer ma demande</button>
            <p class="form-login-link">
              Déjà un compte ?
              <a href="<?= $esc($base_url) ?>login">Se connecter</a>
            </p>
          </form>
        <?php endif; ?>
      </main>
    </div>
    <script<?php if ($csp_nonce !== ''): ?> nonce="<?= $esc($csp_nonce) ?>"<?php endif; ?> src="<?= $esc($base_url) ?>js/inscription.js"></script>
  </body>
</html>
