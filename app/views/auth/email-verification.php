<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $message */
/** @var bool $verified */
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
    <title>Vérification de l’adresse e-mail · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-auth">
<div class="auth-shell">
    <a class="auth-brand" href="<?= $escape($base_url) ?>login">
        <span class="sidebar-brand-mark" aria-hidden="true">P</span>
        <span>Papeterie</span>
    </a>
    <main class="auth-card">
        <h1>Vérification de l’adresse e-mail</h1>
        <p class="<?= $verified ? 'form-success' : 'auth-intro' ?>" role="status"><?= $escape($message) ?></p>
        <?php if (!$verified): ?>
            <form method="post" action="<?= $escape($base_url) ?>verify-email/resend" data-loading-form>
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                <div class="form-field">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" name="email" type="email" autocomplete="email" required>
                </div>
                <button type="submit" data-loading-label="Envoi…">Renvoyer le lien</button>
            </form>
        <?php endif; ?>
        <p class="auth-footer"><a href="<?= $escape($base_url) ?>login">Retour à la connexion</a></p>
    </main>
</div>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
