<?php
/** @var string $error */
/** @var string $token */
/** @var string $csrf_token */
/** @var bool $can_reset */
/** @var string $base_url */
/** @var string $csp_nonce */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réinitialiser le mot de passe</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/auth.css">
</head>
<body>
<main class="auth-card">
    <h1>Réinitialiser le mot de passe</h1>

    <?php if ($error !== ''): ?>
        <p class="form-error" role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>

    <?php if ($can_reset): ?>
        <form method="post" action="<?= $escape($base_url) ?>reset-password" data-loading-form>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <input type="hidden" name="token" value="<?= $escape($token) ?>">

            <div class="form-field">
                <label for="password">Nouveau mot de passe</label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="form-field">
                <label for="password_confirm">Confirmer le mot de passe</label>
                <input id="password_confirm" name="password_confirm" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit" data-loading-label="Réinitialisation…">Enregistrer le nouveau mot de passe</button>
        </form>
    <?php endif; ?>

    <p class="auth-footer"><a href="<?= $escape($base_url) ?>login">Retour à la connexion</a></p>
</main>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
