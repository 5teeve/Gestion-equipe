<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/auth.css">
</head>
<body>
<main class="auth-card">
    <h1>Connexion</h1>
    <p class="auth-intro">Connectez-vous à votre compte.</p>

    <?php if (!empty($error)): ?>
        <p class="form-error" role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>

    <?php if (!empty($flash['message'])): ?>
        <p class="form-success" role="status"><?= $escape($flash['message']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= $escape($base_url) ?>login">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">

        <div class="form-field">
            <label for="email">Adresse e-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                value="<?= $escape($old['email'] ?? '') ?>"
                autocomplete="email"
                required
            >
        </div>

        <div class="form-field">
            <label for="password">Mot de passe</label>
            <div class="password-input">
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                >
                <button
                    class="password-toggle"
                    type="button"
                    data-password-toggle="password"
                    aria-label="Afficher le mot de passe"
                    aria-pressed="false"
                >
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                        <path class="eye-slash" d="M3 3l18 18"></path>
                    </svg>
                </button>
            </div>
        </div>

        <button type="submit">Se connecter</button>
    </form>

    <p class="auth-footer">
        Pas encore de compte ?
        <a href="<?= $escape($base_url) ?>register">Créer un compte</a>
    </p>
</main>
<script src="<?= $escape($base_url) ?>js/password-toggle.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
