<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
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
    <title>Préférences utilisateur · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-shell">
<?php
$nav_current = 'account';
require __DIR__ . '/partials/sidebar.php';
?>
<main class="app-page detail-page">
    <header class="page-header">
        <div>
            <p class="eyebrow">Mon compte</p>
            <h1>Préférences utilisateur</h1>
            <p class="subtitle">Personnalisez vos réglages d’affichage et de langue.</p>
        </div>
    </header>

    <?php if ($flash !== ''): ?>
        <div class="toast form-success" role="status" aria-live="polite" data-toast>
            <span aria-hidden="true">✓</span><span><?= $escape($flash) ?></span>
            <button type="button" data-toast-dismiss aria-label="Fermer le message">×</button>
        </div>
    <?php endif; ?>

    <section class="detail-card" aria-labelledby="preferences-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Paramètres</p>
                <h2 id="preferences-title">Langue de l’application</h2>
            </div>
        </div>
        <?php if (isset($errors['form'])): ?><p class="form-alert" role="alert">⚠ <?= $escape($errors['form']) ?></p><?php endif; ?>
        <form class="customer-form" method="post" action="<?= $escape($base_url) ?>preferences" data-loading-form>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <div class="customer-field customer-field-wide">
                <label for="language">Langue souhaitée</label>
                <select id="language" name="language" required>
                    <option value="fr" <?= $language === 'fr' ? 'selected' : '' ?>>Français</option>
                    <option value="en" <?= $language === 'en' ? 'selected' : '' ?>>English</option>
                </select>
                <p class="field-hint">Votre choix est enregistré sur votre compte. Les libellés de l’application restent en français.</p>
                <?php if (isset($errors['language'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['language']) ?></p><?php endif; ?>
            </div>
            <div class="customer-form-actions">
                <button class="action-button" type="submit" data-loading-label="Enregistrement…">Enregistrer le choix</button>
            </div>
        </form>
    </section>
</main>
<script src="<?= $escape($base_url) ?>js/sidebar.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
