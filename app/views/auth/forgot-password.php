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
    <title>Mot de passe oublié</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/auth.css">
</head>

<body>
    <main class="auth-card">
        <nav aria-label="Navigation visiteur">
            <a href="<?= $escape($base_url) ?>login">Connexion</a>
            <a href="<?= $escape($base_url) ?>register">Créer un compte</a>
            <span aria-current="page">Mot de passe oublié</span>
        </nav>
        <h1>Mot de passe oublié ?</h1>

        <?php if (!empty($error)): ?>
            <p class="form-error" role="alert">⚠ <?= $escape($error) ?></p>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="toast form-success" role="status" aria-live="polite" data-toast>
                <span aria-hidden="true">✓</span>
                <span><?= $escape($success) ?></span>
                <button type="button" data-toast-dismiss aria-label="Fermer le message">×</button>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $escape($base_url) ?>forgot-password" data-loading-form>
            <?php if (isset($csrf_token)): ?>
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <?php endif; ?>

            <div class="form-field">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="<?= $escape($old['email'] ?? '') ?>"
                    autocomplete="email" required>
                <label for="ancien">Ancienne mot de passe</label>
                <div class="password-input">
                    <input id="ancien" name="ancienne" type="password" required>
                    <button class="password-toggle" type="button" data-password-toggle="ancien"
                        aria-label="Afficher le mot de passe" aria-pressed="false">
                        <svg aria-hidden="true" viewBox="0 0 24 24">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                            <path class="eye-slash" d="M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
                <label for="nouvelle">Nouvelle mot de passe</label>
                <div class="password-input">
                    <input id="nouvelle" name="nouvelle" type="password" required>
                    <button class="password-toggle" type="button" data-password-toggle="nouvelle"
                        aria-label="Afficher le mot de passe" aria-pressed="false">
                        <svg aria-hidden="true" viewBox="0 0 24 24">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                            <path class="eye-slash" d="M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit">Envoyer le lien</button>
        </form>

        <p class="auth-footer">
            <a href="<?= $escape($base_url) ?>login">Retour à la connexion</a>
        </p>
    </main>
    <script src="<?= $escape($base_url) ?>js/password-toggle.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
    <script src="<?= $escape($base_url) ?>js/form-feedback.js" defer></script>
</body>

</html>
