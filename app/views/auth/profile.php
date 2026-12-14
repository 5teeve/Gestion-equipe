<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var array<string, mixed> $user */
/** @var array<string, string> $errors */
/** @var array<string, string> $old */
/** @var string $flash */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon profil · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-shell">
<?php
$nav_current = 'account';
require __DIR__ . '/../partials/sidebar.php';
?>
<main class="app-page detail-page">
    <header class="page-header">
        <div>
            <p class="eyebrow">Mon compte</p>
            <h1>Mon profil</h1>
            <p class="subtitle">Consultez et mettez à jour vos informations personnelles et votre mot de passe.</p>
        </div>
        <div class="header-actions">
            <span class="badge"><?= $escape($user['role']) ?></span>
        </div>
    </header>

    <?php if ($flash !== ''): ?>
        <div class="toast form-success" role="status" aria-live="polite" data-toast>
            <span aria-hidden="true">✓</span>
            <span><?= $escape($flash) ?></span>
            <button type="button" data-toast-dismiss aria-label="Fermer le message">×</button>
        </div>
    <?php endif; ?>

    <section class="detail-card profile-card" aria-labelledby="profile-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Identité &amp; sécurité</p>
                <h2 id="profile-title">Informations du compte</h2>
            </div>
        </div>
        <?php if (isset($errors['form'])): ?><p class="form-alert" role="alert">⚠ <?= $escape($errors['form']) ?></p><?php endif; ?>
        <form class="customer-form" method="post" action="<?= $escape($base_url) ?>profile" data-loading-form>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">

            <div class="customer-field">
                <label for="nom">Nom <span aria-hidden="true">*</span></label>
                <input id="nom" name="nom" value="<?= $escape($old['nom'] ?? $user['nom']) ?>" maxlength="255" required>
                <?php if (isset($errors['nom'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['nom']) ?></p><?php endif; ?>
            </div>

            <div class="customer-field">
                <label for="email">Adresse e-mail <span aria-hidden="true">*</span></label>
                <input id="email" name="email" type="email" value="<?= $escape($old['email'] ?? $user['email']) ?>" autocomplete="email" required>
                <?php if (empty($user['email_verified_at'])): ?>
                    <p class="field-hint">Adresse non vérifiée. Consultez votre boîte e-mail pour confirmer l’adresse.</p>
                <?php endif; ?>
                <?php if (!empty($user['pending_email'])): ?>
                    <p class="field-hint">Adresse en attente de confirmation : <?= $escape($user['pending_email']) ?>. L’adresse actuelle reste active jusqu’à sa validation.</p>
                <?php endif; ?>
                <?php if (isset($errors['email'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['email']) ?></p><?php endif; ?>
            </div>

            <div class="customer-field">
                <label for="profile-role">Rôle</label>
                <input id="profile-role" type="text" value="<?= $escape($user['role']) ?> (non modifiable)" readonly>
            </div>

            <h3 class="form-section-title">Changer le mot de passe</h3>

            <div class="customer-field">
                <label for="ancien_mot_de_passe">Mot de passe actuel</label>
                <input id="ancien_mot_de_passe" name="ancien_mot_de_passe" type="password" autocomplete="current-password">
                <?php if (isset($errors['ancien_mot_de_passe'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['ancien_mot_de_passe']) ?></p><?php endif; ?>
            </div>

            <div class="customer-field">
                <label for="nouveau_mot_de_passe">Nouveau mot de passe</label>
                <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" minlength="8" autocomplete="new-password">
                <?php if (isset($errors['nouveau_mot_de_passe'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['nouveau_mot_de_passe']) ?></p><?php endif; ?>
            </div>

            <div class="customer-form-actions">
                <button class="action-button" type="submit" data-loading-label="Enregistrement…">Enregistrer</button>
            </div>
        </form>
    </section>
</main>
<script src="<?= $escape($base_url) ?>js/sidebar.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
