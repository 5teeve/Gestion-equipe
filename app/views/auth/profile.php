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
    <title>Mon profil</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/auth.css">
</head>
<body>
<main class="auth-card">
    <nav aria-label="Navigation principale">
        <a href="<?= $escape($base_url) ?>">Accueil</a>
        <span aria-current="page"> / Mon profil</span>
        <span> · <?= $escape($user['role']) ?></span>
    </nav>
    <h1>Mon profil</h1>
    <?php if ($flash !== ''): ?>
        <div class="toast form-success" role="status" aria-live="polite" data-toast>
            <span aria-hidden="true">✓</span>
            <span><?= $escape($flash) ?></span>
            <button type="button" data-toast-dismiss aria-label="Fermer le message">×</button>
        </div>
    <?php endif; ?>
    <?php if (isset($errors['form'])): ?><p class="form-error" role="alert">⚠ <?= $escape($errors['form']) ?></p><?php endif; ?>
    <form method="post" action="<?= $escape($base_url) ?>profile" data-loading-form>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <div class="form-field">
            <label for="nom">Nom</label>
            <input id="nom" name="nom" value="<?= $escape($old['nom'] ?? $user['nom']) ?>" maxlength="255" required>
            <?php if (isset($errors['nom'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['nom']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="<?= $escape($old['email'] ?? $user['email']) ?>" autocomplete="email" required>
            <?php if (empty($user['email_verified_at'])): ?><p>Adresse non vérifiée. Consultez votre boîte e-mail pour confirmer l’adresse.</p><?php endif; ?>
            <?php if (!empty($user['pending_email'])): ?><p>Adresse en attente de confirmation : <?= $escape($user['pending_email']) ?>. L’adresse actuelle reste active jusqu’à sa validation.</p><?php endif; ?>
            <?php if (isset($errors['email'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['email']) ?></p><?php endif; ?>
        </div>
        <p>Rôle : <?= $escape($user['role']) ?> (non modifiable)</p>
        <h2>Changer le mot de passe</h2>
        <div class="form-field">
            <label for="ancien_mot_de_passe">Mot de passe actuel</label>
            <input id="ancien_mot_de_passe" name="ancien_mot_de_passe" type="password" autocomplete="current-password">
            <?php if (isset($errors['ancien_mot_de_passe'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['ancien_mot_de_passe']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
            <label for="nouveau_mot_de_passe">Nouveau mot de passe</label>
            <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" minlength="8" autocomplete="new-password">
            <?php if (isset($errors['nouveau_mot_de_passe'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['nouveau_mot_de_passe']) ?></p><?php endif; ?>
        </div>
        <button type="submit" data-loading-label="Enregistrement…">Enregistrer</button>
    </form>
    <form method="post" action="<?= $escape($base_url) ?>logout" data-loading-form>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <button type="submit" data-loading-label="Déconnexion…">Se déconnecter</button>
    </form>
</main>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
