<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var array<int, array<string, mixed>> $customers */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $pages */
/** @var string $search */
/** @var string $status */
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
$query = ['q' => $search, 'status' => $status, 'per_page' => $per_page];
$url = static function (array $changes = []) use ($query): string {
    return '?' . http_build_query(array_merge($query, $changes));
};
$first = $total === 0 ? 0 : (($page - 1) * $per_page + 1);
$last = min($page * $per_page, $total);
$hasCriteria = $search !== '' || $status !== 'active';
$returnToList = '/customers?' . http_build_query([
    'q' => $search,
    'status' => $status,
    'sort' => $sort,
    'dir' => $direction,
    'page' => $page,
    'per_page' => $per_page,
]);
$createUrl = $base_url . 'customers/create?return=' . rawurlencode($returnToList);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clients · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-shell">
<?php
$nav_current = 'customers';
require __DIR__ . '/../partials/sidebar.php';
?>
<main class="app-page">
    <header class="page-header">
        <div>
            <p class="eyebrow">Gestion commerciale</p>
            <h1>Clients</h1>
            <p class="subtitle">Retrouvez et parcourez les clients de la papeterie.</p>
        </div>
    </header>

    <?php if ($flash !== ''): ?><p class="notice" role="status" aria-live="polite"><?= $escape($flash) ?></p><?php endif; ?>
    <section class="list-card" aria-labelledby="list-title">
        <div class="list-heading">
            <div>
                <h2 id="list-title">Liste des clients</h2>
                <p role="status" aria-live="polite"><?= $total ?> résultat<?= $total === 1 ? '' : 's' ?></p>
            </div>
            <a class="create-link" href="<?= $escape($createUrl) ?>">+ Nouveau client</a>
        </div>

        <p class="list-loading" role="status" aria-live="polite" data-list-loading hidden>Chargement des clients…</p>
        <form class="filters" method="get" action="<?= $escape($base_url) ?>customers" role="search">
            <label class="search-field">
                <span>Rechercher</span>
                <input id="customer-search" type="search" name="q" value="<?= $escape($search) ?>"
                       placeholder="Nom, e-mail, téléphone, adresse…" autocomplete="off">
            </label>
            <label>
                <span>État</span>
                <select name="status">
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Clients actifs</option>
                    <option value="deleted" <?= $status === 'deleted' ? 'selected' : '' ?>>Corbeille</option>
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Actifs et corbeille</option>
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

        <div class="table-wrap">
            <table>
                <thead><tr>
                    <?php foreach (['nom' => 'Nom', 'telephone' => 'Téléphone', 'email' => 'E-mail', 'adresse' => 'Adresse'] as $key => $label):
                        $next = $sort === $key && $direction === 'asc' ? 'desc' : 'asc';
                        $mark = $sort === $key ? ($direction === 'asc' ? ' ↑' : ' ↓') : '';
                    ?>
                        <th scope="col"><a href="<?= $escape($url(['sort' => $key, 'dir' => $next, 'page' => 1])) ?>" aria-label="Trier par <?= $escape($label) ?>"><?= $escape($label . $mark) ?></a></th>
                    <?php endforeach; ?>
                    <th scope="col">État</th><th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                <?php if (!$customers): ?>
                    <tr><td class="empty-state" colspan="6" role="status" aria-live="polite">
                        <span class="empty-icon" aria-hidden="true">⌕</span>
                        <strong><?= $hasCriteria ? 'Aucun client trouvé' : 'Aucun client enregistré' ?></strong>
                        <span><?= $hasCriteria ? 'Modifiez la recherche ou les filtres pour afficher des clients.' : 'Les clients apparaîtront ici après leur enregistrement.' ?></span>
                    </td></tr>
                <?php else: foreach ($customers as $customer): ?>
                    <tr>
                        <td class="customer-name"><a href="<?= $escape($base_url) ?>customers/<?= (int) $customer['id'] ?>?return=<?= rawurlencode($returnToList) ?>"><?= $escape($customer['nom']) ?></a></td>
                        <td><?= $escape($customer['telephone'] ?: '—') ?></td>
                        <td><?= $escape($customer['email'] ?: '—') ?></td>
                        <td><?= $escape($customer['adresse'] ?: '—') ?></td>
                        <td><span class="status <?= $customer['deleted_at'] === null ? 'active' : 'deleted' ?>"><?= $customer['deleted_at'] === null ? 'Actif' : 'Supprimé' ?></span></td>
                        <td class="row-actions">
                            <?php if ($customer['deleted_at'] === null && $can_delete): ?>
                                <form method="post" action="<?= $escape($base_url) ?>customers/<?= (int) $customer['id'] ?>/delete" data-confirm="Mettre ce client dans la corbeille ? Ses commandes resteront conservées.">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($returnToList) ?>">
                                    <button type="submit" class="table-action danger">Supprimer</button>
                                </form>
                            <?php elseif ($customer['deleted_at'] !== null && $can_restore): ?>
                                <form method="post" action="<?= $escape($base_url) ?>customers/<?= (int) $customer['id'] ?>/restore">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($returnToList) ?>">
                                    <button type="submit" class="table-action">Restaurer</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($customer['deleted_at'] !== null && $can_force_delete): ?>
                                <form method="post" action="<?= $escape($base_url) ?>customers/<?= (int) $customer['id'] ?>/force-delete" data-confirm="Supprimer définitivement ce client ? Cette action est irréversible.">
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
