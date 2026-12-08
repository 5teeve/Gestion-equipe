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
    <title>Accueil · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/customers.css">
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/home.css">
</head>
<body>
<main class="customers-page">
    <header class="page-header">
        <div>
            <p class="eyebrow">Gestion commerciale</p>
            <h1>Accueil</h1>
            <p class="subtitle">Bienvenue, <?= $escape($user['nom']) ?>. Retrouvez votre espace de gestion.</p>
        </div>
        <a class="profile-link" href="<?= $escape($base_url) ?>profile">Mon profil</a>
    </header>

    <section class="list-card home-card" aria-labelledby="home-title">
        <div class="list-heading">
            <div>
                <h2 id="home-title">Votre espace de gestion</h2>
                <p>Connecté en tant que <?= $escape($user['role']) ?></p>
            </div>
        </div>

        <nav class="home-links" aria-label="Navigation principale">
            <a class="home-link" href="<?= $escape($base_url) ?>customers">
                <span class="home-link-label">Répertoire</span>
                <strong>Clients</strong>
                <span>Consultez et recherchez vos clients.</span>
                <span class="home-link-arrow" aria-hidden="true">→</span>
            </a>
            <a class="home-link" href="<?= $escape($base_url) ?>products">
                <span class="home-link-label">Catalogue</span>
                <strong>Produits</strong>
                <span>Parcourez les articles et les stocks.</span>
                <span class="home-link-arrow" aria-hidden="true">→</span>
            </a>
            <a class="home-link" href="<?= $escape($base_url) ?>orders">
                <span class="home-link-label">Suivi commercial</span>
                <strong>Commandes</strong>
                <span>Suivez les commandes et leur statut.</span>
                <span class="home-link-arrow" aria-hidden="true">→</span>
            </a>
        </nav>

        <footer class="home-footer">
            <p>Les accès disponibles dépendent de votre rôle dans l’équipe.</p>
            <form method="post" action="<?= $escape($base_url) ?>logout" data-loading-form>
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                <button type="submit" data-loading-label="Déconnexion…">Se déconnecter</button>
            </form>
        </footer>
    </section>
</main>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" defer></script>
</body>
</html>
