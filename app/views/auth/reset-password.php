<?php
/** @var string $base_url */
/** @var string $csp_nonce */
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
    <title>Réinitialiser le mot de passe · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-auth">
<div class="auth-shell">
    <a class="auth-brand" href="<?= $escape($base_url) ?>login">
        <span class="sidebar-brand-mark" aria-hidden="true">P</span>
        <span>Papeterie</span>
    </a>
    <main class="auth-card">
        <h1>Choisir un nouveau mot de passe</h1>
        <p class="auth-intro">Définissez un nouveau mot de passe d’au moins 8 caractères.</p>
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
                <button type="submit" data-loading-label="Enregistrement…">Réinitialiser le mot de passe</button>
            </form>
        <?php else: ?>
            <p class="form-error" role="alert">Ce lien est invalide ou expiré. Demandez une nouvelle réinitialisation.</p>
            <p class="auth-footer"><a href="<?= $escape($base_url) ?>forgot-password">Demander un nouveau lien</a></p>
        <?php endif; ?>
        <p class="auth-footer"><a href="<?= $escape($base_url) ?>login">Retour à la connexion</a></p>
    </main>
</div>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
