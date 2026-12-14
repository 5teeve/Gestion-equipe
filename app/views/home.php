<?php
/** @var int $stock_threshold */
/** @var int $overdue_order_count */
/** @var string $overdue_cutoff */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$money = static function ($value): string {
    return number_format((float) $value, 0, ',', ' ') . ' Ar';
};
$maxStatus = max(array_merge([1], array_map(static function ($item): int { return (int) $item['total']; }, $status_totals)));
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/customers.css">
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/home.css">
</head>
<body>
<nav class="dashboard-navbar" aria-label="Navigation principale">
    <div class="dashboard-navbar-inner">
        <a class="dashboard-brand" href="<?= $escape($base_url) ?>">Papeterie</a>
        <div class="dashboard-nav-links">
            <a href="<?= $escape($base_url) ?>" aria-current="page">Tableau de bord</a>
            <a href="<?= $escape($base_url) ?>orders">Commandes</a>
            <a href="<?= $escape($base_url) ?>customers">Clients</a>
            <a href="<?= $escape($base_url) ?>products">Produits</a>
            <?php if (($user['role'] ?? '') === 'administrateur'): ?>
                <a href="<?= $escape($base_url) ?>admin/users">Comptes</a>
            <?php endif; ?>
            <a href="<?= $escape($base_url) ?>profile">Mon profil</a>
            <a href="<?= $escape($base_url) ?>preferences">Préférences</a>
            <form class="dashboard-logout" method="post" action="<?= $escape($base_url) ?>logout" data-loading-form>
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                <button type="submit" data-loading-label="Déconnexion…">Se déconnecter</button>
            </form>
        </div>
    </div>
</nav>
<main class="customers-page dashboard-page">
    <header class="page-header">
        <div>
            <p class="eyebrow">Gestion commerciale</p>
            <h1>Tableau de bord</h1>
            <p class="subtitle">Bienvenue, <?= $escape($user['nom']) ?>. Voici l’activité de votre équipe.</p>
        </div>
    </header>

    <section class="dashboard-toolbar list-card" aria-label="Période et raccourcis">
        <form class="period-form" method="get">
            <label><span>Période</span>
                <select name="period" id="period-select">
                    <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Ce mois</option>
                    <option value="3months" <?= $period === '3months' ? 'selected' : '' ?>>3 derniers mois</option>
                    <option value="6months" <?= $period === '6months' ? 'selected' : '' ?>>6 derniers mois</option>
                    <option value="year" <?= $period === 'year' ? 'selected' : '' ?>>Cette année</option>
                    <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Personnalisée</option>
                </select>
            </label>
            <label><span>Du</span><input type="date" name="from" value="<?= $escape($date_from) ?>"></label>
            <label><span>Au</span><input type="date" name="to" value="<?= $escape($date_to) ?>"></label>
            <button type="submit">Afficher</button>
        </form>
        <nav class="dashboard-shortcuts" aria-label="Raccourcis">
            <a class="button-link" href="<?= $escape($base_url) ?>orders">Nouvelle commande</a>
            <a class="button-link button-secondary" href="<?= $escape($base_url) ?>customers">Nouveau client</a>
        </nav>
    </section>

    <section class="dashboard-stats" aria-label="Indicateurs">
        <article class="dashboard-stat"><span>Chiffre d’affaires</span><strong><?= $money($revenue) ?></strong><small>Sur la période choisie</small></article>
        <article class="dashboard-stat"><span>Commandes</span><strong><?= (int) $order_count ?></strong><small>Commandes actives</small></article>
        <article class="dashboard-stat"><span>Nouveaux clients</span><strong><?= (int) $new_customers ?></strong><small>Clients créés sur la période</small></article>
        <article class="dashboard-stat <?= count($stock_products) > 0 ? 'stat-warning' : '' ?>"><span>Stock bas</span><strong><?= count($stock_products) ?></strong><small>Produits avec <?= (int) $stock_threshold ?> unités ou moins</small></article>
    </section>

    <section class="dashboard-charts">
        <article class="list-card chart-card">
            <div class="list-heading"><div><h2>Chiffre d’affaires par mois</h2><p>Les barres facilitent la comparaison des montants d’un mois à l’autre.</p></div></div>
            <div class="bar-chart" role="img" aria-label="Chiffre d’affaires mensuel">
                <?php foreach ($revenue_months as $month): ?>
                    <div class="bar-item">
                        <span class="bar-value"><?= $money($month['value']) ?></span>
                        <div class="bar-track"><div class="bar-fill" style="height: <?= max(2, (int) $month['height']) ?>%"></div></div>
                        <span class="bar-label"><?= $escape($month['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>
        <article class="list-card chart-card">
            <div class="list-heading"><div><h2>Commandes par statut</h2><p>Répartition des commandes actives sur la période.</p></div></div>
            <div class="status-chart">
                <?php foreach ($status_totals as $item): ?>
                    <div class="status-item"><div class="status-item-heading"><span><?= $escape($item['label']) ?></span><strong><?= (int) $item['total'] ?></strong></div><div class="status-track"><span style="width: <?= (int) round((int) $item['total'] / $maxStatus * 100) ?>%"></span></div></div>
                <?php endforeach; ?>
                <?php if (!$status_totals): ?><p>Aucune commande sur cette période.</p><?php endif; ?>
            </div>
        </article>
    </section>

    <section class="dashboard-alerts" aria-labelledby="alerts-title">
        <h2 id="alerts-title">Alertes</h2>
        <article class="list-card stock-alert" aria-labelledby="stock-title">
        <div class="list-heading"><div><h3 id="stock-title"><span class="alert-icon" aria-hidden="true">⚠</span> Alerte de stock</h3><p>Seuil d’alerte : <?= (int) $stock_threshold ?> unités ou moins.</p></div><a href="<?= $escape($base_url) ?>products?stock=low">Voir les produits sous le seuil</a></div>
        <?php if ($stock_products): ?>
            <ul><?php foreach ($stock_products as $product): ?><li><a href="<?= $escape($base_url) ?>products/<?= (int) $product['id'] ?>"><?= $escape($product['nom']) ?></a><strong><?= (int) $product['stock'] ?> en stock</strong></li><?php endforeach; ?></ul>
        <?php else: ?><p>Aucun produit sous le seuil.</p><?php endif; ?>
        </article>
        <article class="list-card stock-alert" aria-labelledby="overdue-title">
            <div class="list-heading"><div><h3 id="overdue-title"><span class="alert-icon" aria-hidden="true">⚠</span> Commandes en retard</h3><p>En cours depuis plus de 7 jours (avant le <?= $escape((new DateTimeImmutable($overdue_cutoff))->format('d/m/Y')) ?>).</p></div><a href="<?= $escape($base_url) ?>orders?overdue=1">Voir les commandes concernées</a></div>
            <p><strong><?= (int) $overdue_order_count ?></strong> commande<?= $overdue_order_count === 1 ? '' : 's' ?> en attente depuis plus de 7 jours.</p>
        </article>
    </section>

    <footer class="dashboard-footer"><span>Connecté en tant que <?= $escape($user['role']) ?></span><span>Mis à jour le <?= $escape($updated_at) ?></span></footer>
</main>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
