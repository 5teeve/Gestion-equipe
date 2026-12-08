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
    <p>Connecté en tant que <?= $user['role'] === 'admin' ? 'administrateur' : 'membre' ?>.</p>
    <p>Accédez à la liste des clients pour consulter et rechercher les clients de la papeterie.</p>
    <form method="post" action="<?= $escape($base_url) ?>logout">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <button type="submit">Se déconnecter</button>
    </form>
</main>
</body>
</html>
