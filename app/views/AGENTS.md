# AGENTS — PHP views

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

PHP templates under `app/views/`, rendered by Flight's built-in `flight\\template\\View`.

## Nuances (easy to get wrong)

1. **Engine:** Flight's native View is configured in bootstrap with `.php` as the extension. Controllers call `$app->render('name', $data)` (`.php` optional).
2. **Page:** keep the single connection status page in `status.php`.

   ```php
   <?php if ($connected): ?>
       <h1>Connexion réussie</h1>
   <?php endif; ?>
   ```

3. **Data:** controllers pass values to the view with `$app->render('status', $data)`.
4. **Escaping:** use `htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` for every dynamic HTML value.
5. **No business logic:** no DB calls, no `$_ENV`, no Flight facades in templates. Pass data from the controller.
6. **CSP:** keep inline scripts and styles out of this status page unless needed.

## Do not

- Output dynamic values without escaping.
- Put secrets or env dumps in templates for “debugging” on shared environments.
