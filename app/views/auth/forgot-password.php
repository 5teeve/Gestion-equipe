<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string|null $error */
/** @var string|null $success */
/** @var array<string, string> $old */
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
    <title>Mot de passe oublié · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>

<body class="app-auth">
    <div class="auth-shell">
        <a class="auth-brand" href="<?= $escape($base_url) ?>login">
            <span class="sidebar-brand-mark" aria-hidden="true">P</span>
            <span>Papeterie</span>
        </a>
        <main class="auth-card">
            <h1>Mot de passe oublié ?</h1>
            <p class="auth-intro">Recevez un lien pour réinitialiser votre mot de passe.</p>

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
                    <p class="field-hint">Si un compte correspond à cette adresse, vous recevrez un lien de réinitialisation.</p>
                </div>

                <button type="submit" data-loading-label="Envoi…">Demander un lien</button>
            </form>

            <p class="auth-footer">
                <a href="<?= $escape($base_url) ?>login">Retour à la connexion</a>
            </p>
        </main>
    </div>
    <script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>

</html>
