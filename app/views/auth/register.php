<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var array<string, string> $errors */
/** @var array<string, string> $old */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-auth">
<div class="auth-shell">
    <a class="auth-brand" href="<?= $escape($base_url) ?>login">
        <span class="sidebar-brand-mark" aria-hidden="true">P</span>
        <span>Papeterie</span>
    </a>
    <main class="auth-card">
        <h1>Créer un compte</h1>
        <p class="auth-intro">Remplissez les champs pour vous inscrire.</p>

        <?php if (isset($errors['form'])): ?>
            <p class="form-error" role="alert">⚠ <?= $escape($errors['form']) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= $escape($base_url) ?>register" data-loading-form>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">

            <div class="form-field">
                <label for="nom">Nom</label>
                <input
                    id="nom"
                    name="nom"
                    type="text"
                    value="<?= $escape($old['nom'] ?? '') ?>"
                    maxlength="255"
                    autocomplete="name"
                    required
                >
                <?php if (isset($errors['nom'])): ?>
                    <p class="field-error" role="alert">⚠ <?= $escape($errors['nom']) ?></p>
                <?php endif; ?>
            </div>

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
                <?php if (isset($errors['email'])): ?>
                    <p class="field-error" role="alert">⚠ <?= $escape($errors['email']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label for="password">Mot de passe</label>
                <div class="password-input">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        minlength="8"
                        autocomplete="new-password"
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
                <?php if (isset($errors['password'])): ?>
                    <p class="field-error" role="alert">⚠ <?= $escape($errors['password']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label for="password_confirm">Confirmer le mot de passe</label>
                <div class="password-input">
                    <input
                        id="password_confirm"
                        name="password_confirm"
                        type="password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                    <button
                        class="password-toggle"
                        type="button"
                        data-password-toggle="password_confirm"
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
                <?php if (isset($errors['password_confirm'])): ?>
                    <p class="field-error" role="alert">⚠ <?= $escape($errors['password_confirm']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" data-loading-label="Inscription…">S’inscrire</button>
        </form>

        <p class="auth-footer">
            Déjà inscrit ?
            <a href="<?= $escape($base_url) ?>login">Se connecter</a>
        </p>
    </main>
</div>
<script src="<?= $escape($base_url) ?>js/password-toggle.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
