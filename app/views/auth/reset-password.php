<?php
/** @var string $base_url */
/** @var string $token */
/** @var bool $valid */
/** @var string|null $error */
/** @var string $csrf_token */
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
    <h1>Choisir un nouveau mot de passe</h1>
    <?php if (!empty($error)): ?><p class="form-error" role="alert">⚠ <?= $escape($error) ?></p><?php endif; ?>
    <?php if ($valid): ?>
        <form method="post" action="<?= $escape($base_url) ?>reset-password" data-loading-form>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <input type="hidden" name="token" value="<?= $escape($token) ?>">
            <div class="form-field">
                <label for="password">Nouveau mot de passe</label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="form-field">
                <label for="password_confirm">Confirmer le nouveau mot de passe</label>
                <input id="password_confirm" name="password_confirm" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit">Réinitialiser le mot de passe</button>
        </form>
    <?php else: ?>
        <p>Ce lien est invalide ou expiré. Demandez une nouvelle réinitialisation.</p>
        <p><a href="<?= $escape($base_url) ?>forgot-password">Demander un nouveau lien</a></p>
    <?php endif; ?>
    <p class="auth-footer"><a href="<?= $escape($base_url) ?>login">Retour à la connexion</a></p>
</main>
</body>
</html>
