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
        <span> · <?= $user['role'] === 'admin' ? 'Administrateur' : 'Membre' ?></span>
    </nav>
    <h1>Mon profil</h1>
    <?php if (!empty($flash['message'])): ?>
        <div class="toast form-success" role="status" aria-live="polite" data-toast>
            <span aria-hidden="true">✓</span>
            <span><?= $escape($flash['message']) ?></span>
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
            <input id="email" value="<?= $escape($user['email']) ?>" readonly>
        </div>
        <p>Rôle : <?= $escape($user['role']) ?> (non modifiable)</p>
        <h2>Changer le mot de passe</h2>
        <div class="form-field">
            <label for="ancien_mot_de_passe">Mot de passe actuel</label>
            <div class="password-input">
                <input id="ancien_mot_de_passe" name="ancien_mot_de_passe" type="password" autocomplete="current-password">
                <button class="password-toggle" type="button" data-password-toggle="ancien_mot_de_passe" aria-label="Afficher le mot de passe" aria-pressed="false">
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                        <path class="eye-slash" d="M3 3l18 18"></path>
                    </svg>
                </button>
            </div>
            <?php if (isset($errors['ancien_mot_de_passe'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['ancien_mot_de_passe']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
            <label for="nouveau_mot_de_passe">Nouveau mot de passe</label>
            <div class="password-input">
                <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" minlength="8" autocomplete="new-password">
                <button class="password-toggle" type="button" data-password-toggle="nouveau_mot_de_passe" aria-label="Afficher le mot de passe" aria-pressed="false">
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                        <path class="eye-slash" d="M3 3l18 18"></path>
                    </svg>
                </button>
            </div>
            <?php if (isset($errors['nouveau_mot_de_passe'])): ?><p class="field-error" role="alert">⚠ <?= $escape($errors['nouveau_mot_de_passe']) ?></p><?php endif; ?>
        </div>
        <button type="submit">Enregistrer</button>
    </form>
    <form method="post" action="<?= $escape($base_url) ?>logout" data-loading-form>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <button type="submit">Se déconnecter</button>
    </form>
</main>
<script src="<?= $escape($base_url) ?>js/password-toggle.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" defer></script>
</body>
</html>
