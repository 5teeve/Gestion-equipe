<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $filter_notice */
/** @var array<int, array<string, mixed>> $orders */
/** @var array<int, array{id: int, val: string}> $statuses */
/** @var array<int, array{id: int, nom: string}> $customers */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $pages */
/** @var string $search */
/** @var int $status_id */
/** @var int $customer_id */
/** @var string $date_from */
/** @var string $date_to */
/** @var string $deleted */
/** @var bool $overdue */
/** @var string $sort */
/** @var string $direction */
/** @var string $csrf_token */
/** @var string $flash */
/** @var bool $can_delete */
/** @var bool $can_restore */
/** @var bool $can_force_delete */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$query = [
    'q' => $search,
    'status' => $status_id,
    'customer' => $customer_id,
    'from' => $date_from,
    'to' => $date_to,
    'deleted' => $deleted,
    'overdue' => $overdue ? '1' : '0',
    'per_page' => $per_page,
];
$url = static function (array $changes = []) use ($query): string {
    return '?' . http_build_query(array_merge($query, $changes));
};
$first = $total === 0 ? 0 : (($page - 1) * $per_page + 1);
$last = min($page * $per_page, $total);
$hasCriteria = $search !== '' || $status_id > 0 || $customer_id > 0 || $date_from !== '' || $date_to !== '' || $deleted !== 'active' || $overdue;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Commandes · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-shell">
<?php
$nav_current = 'orders';
require __DIR__ . '/../partials/sidebar.php';
?>
<main class="app-page">
    <header class="page-header">
        <div>
            <p class="eyebrow">Gestion commerciale</p>
            <h1>Commandes</h1>
            <p class="subtitle">Suivez les commandes par statut, client et période.</p>
        </div>
    </header>

    <?php if ($flash !== ''): ?><p class="notice" role="status" aria-live="polite"><?= $escape($flash) ?></p><?php endif; ?>
    <section class="list-card" aria-labelledby="list-title">
        <div class="list-heading">
            <div>
                <h2 id="list-title"><?= $overdue ? 'Commandes en retard' : 'Liste des commandes' ?></h2>
                <p role="status" aria-live="polite"><?= $total ?> résultat<?= $total === 1 ? '' : 's' ?></p>
            </div>
            <a class="create-link" href="<?= $escape($base_url) ?>orders/create?return=<?= rawurlencode('/orders?' . http_build_query($query + ['sort' => $sort, 'dir' => $direction, 'page' => $page])) ?>">+ Nouvelle commande</a>
        </div>
        <p class="list-loading" role="status" aria-live="polite" data-list-loading hidden>Chargement des commandes…</p>
        <form class="filters" method="get" action="<?= $escape($base_url) ?>orders" role="search">
            <label class="search-field">
                <span>Rechercher</span>
                <input id="list-search" type="search" name="q" value="<?= $escape($search) ?>"
                       placeholder="N° de commande ou nom du client…" autocomplete="off">
            </label>
            <label>
                <span>Statut</span>
                <select name="status">
                    <option value="0">Tous les statuts</option>
                    <?php foreach ($statuses as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= $status_id === (int) $item['id'] ? 'selected' : '' ?>><?= $escape($item['val']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Client</span>
                <select name="customer">
                    <option value="0">Tous les clients</option>
                    <?php foreach ($customers as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= $customer_id === (int) $item['id'] ? 'selected' : '' ?>><?= $escape($item['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Du</span>
                <input type="date" name="from" value="<?= $escape($date_from) ?>">
            </label>
            <label>
                <span>Au</span>
                <input type="date" name="to" value="<?= $escape($date_to) ?>">
            </label>
            <label>
                <span>État</span>
                <select name="deleted">
                    <option value="active" <?= $deleted === 'active' ? 'selected' : '' ?>>Commandes actives</option>
                    <option value="deleted" <?= $deleted === 'deleted' ? 'selected' : '' ?>>Corbeille</option>
                    <option value="all" <?= $deleted === 'all' ? 'selected' : '' ?>>Actives et corbeille</option>
                </select>
            </label>
            <label>
                <span>Échéance</span>
                <select name="overdue">
                    <option value="0" <?= !$overdue ? 'selected' : '' ?>>Toutes les commandes</option>
                    <option value="1" <?= $overdue ? 'selected' : '' ?>>En retard (en cours depuis plus de 7 jours)</option>
                </select>
            </label>
            <label>
                <span>Par page</span>
                <select name="per_page">
                    <?php foreach ([10, 25, 50] as $size): ?>
                        <option value="<?= $size ?>" <?= $per_page === $size ? 'selected' : '' ?>><?= $size ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <input type="hidden" name="sort" value="<?= $escape($sort) ?>">
            <input type="hidden" name="dir" value="<?= $escape($direction) ?>">
        </form>
        <?php if ($filter_notice !== ''): ?>
            <p class="filter-notice" role="alert"><span aria-hidden="true">⚠</span> <?= $escape($filter_notice) ?></p>
        <?php endif; ?>

        <div class="table-wrap">
            <?php $returnToList = '/orders?' . http_build_query($query + ['sort' => $sort, 'dir' => $direction, 'page' => $page]); ?>
            <table>
                <thead><tr>
                    <?php foreach (['id' => 'N°', 'client' => 'Client', 'date' => 'Date', 'total' => 'Total', 'statut' => 'Statut'] as $key => $label):
                        $next = $sort === $key && $direction === 'asc' ? 'desc' : 'asc';
                        $mark = $sort === $key ? ($direction === 'asc' ? ' ↑' : ' ↓') : '';
                    ?>
                        <th scope="col"><a href="<?= $escape($url(['sort' => $key, 'dir' => $next, 'page' => 1])) ?>" aria-label="Trier par <?= $escape($label) ?>"><?= $escape($label . $mark) ?></a></th>
                    <?php endforeach; ?>
                    <th scope="col">État</th><th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                <?php if (!$orders): ?>
                    <tr><td class="empty-state" colspan="7" role="status" aria-live="polite">
                        <span class="empty-icon" aria-hidden="true">⌕</span>
                        <strong><?= $hasCriteria ? 'Aucune commande trouvée' : 'Aucune commande enregistrée' ?></strong>
                        <span><?= $hasCriteria ? 'Modifiez la recherche ou les filtres pour afficher des commandes.' : 'Les commandes apparaîtront ici après leur enregistrement.' ?></span>
                    </td></tr>
                <?php else: foreach ($orders as $order): $timestamp = strtotime((string) $order['date_commande']); ?>
                    <tr>
                        <td class="customer-name"><a href="<?= $escape($base_url) ?>orders/<?= (int) $order['id'] ?>?return=<?= rawurlencode($returnToList) ?>">#<?= (int) $order['id'] ?></a></td>
                        <td><?= $escape($order['client']) ?></td>
                        <td><?= $timestamp === false ? '—' : $escape(date('d/m/Y H:i', $timestamp)) ?></td>
                        <td><?= number_format((float) $order['total'], 0, ',', ' ') ?> Ar</td>
                        <td><?= $escape($order['statut']) ?></td>
                        <td><span class="status <?= $order['deleted_at'] === null ? 'active' : 'deleted' ?>"><?= $order['deleted_at'] === null ? 'Active' : 'Supprimée' ?></span></td>
                        <td class="row-actions">
                            <?php if ($order['deleted_at'] === null && $can_delete): ?>
                                <form method="post" action="<?= $escape($base_url) ?>orders/<?= (int) $order['id'] ?>/delete" data-confirm="Mettre cette commande dans la corbeille ?">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($returnToList) ?>">
                                    <button type="submit" class="table-action danger">Supprimer</button>
                                </form>
                            <?php elseif ($order['deleted_at'] !== null && $can_restore): ?>
                                <form method="post" action="<?= $escape($base_url) ?>orders/<?= (int) $order['id'] ?>/restore">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($returnToList) ?>">
                                    <button type="submit" class="table-action">Restaurer</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($order['deleted_at'] !== null && $can_force_delete): ?>
                                <form method="post" action="<?= $escape($base_url) ?>orders/<?= (int) $order['id'] ?>/force-delete" data-confirm="Supprimer définitivement cette commande et ses lignes ? Cette action est irréversible.">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($returnToList) ?>">
                                    <button type="submit" class="table-action danger">Supprimer définitivement</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <footer class="pagination-bar">
            <p>Affichage de <?= $first ?> à <?= $last ?> sur <?= $total ?></p>
            <nav aria-label="Pagination">
                <a class="page-button <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= $escape($url(['page' => max(1, $page - 1)])) ?>" <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>← Précédent</a>
                <span>Page <?= $page ?> / <?= $pages ?></span>
                <a class="page-button <?= $page >= $pages ? 'disabled' : '' ?>" href="<?= $escape($url(['page' => min($pages, $page + 1)])) ?>" <?= $page >= $pages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Suivant →</a>
            </nav>
        </footer>
    </section>
</main>
<script src="<?= $escape($base_url) ?>js/sidebar.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/list-filters.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
