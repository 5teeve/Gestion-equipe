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
            <a href="<?= $escape($base_url) ?>customers">Clients</a>
            <a href="<?= $escape($base_url) ?>products">Produits</a>
            <a href="<?= $escape($base_url) ?>orders">Commandes</a>
    </nav>
    <h1>Bonjour, <?= $escape($user['nom']) ?></h1>
    <p>Connecté en tant que <?= $escape($user['role']) ?>.</p>
    <p>La gestion des tâches sera disponible ici.</p>
    <form method="post" action="<?= $escape($base_url) ?>logout" data-loading-form>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <button type="submit" data-loading-label="Déconnexion…">Se déconnecter</button>
    </form>
</main>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" defer></script>
</body>
</html>
