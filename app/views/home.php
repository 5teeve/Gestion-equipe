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
    <title>Accueil</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/auth.css">
</head>
<body>
<main class="auth-card">
    <nav aria-label="Navigation principale">
        <span aria-current="page">Accueil</span>
        <a href="<?= $escape($base_url) ?>profile">Mon profil</a>
    </nav>
    <h1>Bonjour, <?= $escape($user['nom']) ?></h1>
    <?php if (!empty($flash['message'])): ?>
        <div class="toast form-success" role="status" aria-live="polite" data-toast>
            <span aria-hidden="true">✓</span>
            <span><?= $escape($flash['message']) ?></span>
            <button type="button" data-toast-dismiss aria-label="Fermer le message">×</button>
        </div>
    <?php endif; ?>
    <p>Connecté en tant que <?= $user['role'] === 'admin' ? 'administrateur' : 'membre' ?>.</p>
    <p>La gestion des tâches sera disponible ici.</p>
    <form method="post" action="<?= $escape($base_url) ?>logout" data-loading-form>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <button type="submit">Se déconnecter</button>
    </form>
</main>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" defer></script>
</body>
</html>
