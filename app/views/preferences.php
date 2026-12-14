<?php
/** @var array<string, mixed> $old */
/** @var array<string, string> $errors */
/** @var string $flash */
/** @var string $language */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$language = (string) ($old['language'] ?? $language);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Préférences utilisateur</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/auth.css">
</head>
<body>
<?php
$nav_current = 'preferences';
require __DIR__ . '/partials/navbar.php';
?>
<main class="auth-card">
    <h1>Préférences utilisateur</h1>
    <?php if ($flash !== ''): ?>
        <div class="toast form-success" role="status" aria-live="polite" data-toast>
            <span aria-hidden="true">✓</span><span><?= $escape($flash) ?></span>
            <button type="button" data-toast-dismiss aria-label="Fermer le message">×</button>
        </div>
    <?php endif; ?>
    <?php if (isset($errors['form'])): ?><p class="form-error" role="alert">⚠ <?= $escape($errors['form']) ?></p><?php endif; ?>
    <form method="post" action="<?= $escape($base_url) ?>preferences" data-loading-form>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <div class="form-field">
            <label for="language">Langue souhaitée</label>
            <select id="language" name="language" required>
                <option value="fr" <?= $language === 'fr' ? 'selected' : '' ?>>Français</option>
                <option value="en" <?= $language === 'en' ? 'selected' : '' ?>>English</option>
            </select>
            <p>Votre choix est enregistré sur votre compte. Les libellés de l’application restent en français.</p>
            <?php if (isset($errors['language'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['language']) ?></p><?php endif; ?>
        </div>
        <button type="submit" data-loading-label="Enregistrement…">Enregistrer le choix</button>
    </form>
</main>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
