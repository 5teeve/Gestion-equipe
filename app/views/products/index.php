<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var bool $can_manage */
/** @var array<int, array<string, mixed>> $products */
/** @var array<int, array{id: int, nom: string}> $categories */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $pages */
/** @var string $search */
/** @var int $category_id */
/** @var string $status */
/** @var string $stock */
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
$query = ['q' => $search, 'category' => $category_id, 'status' => $status, 'stock' => $stock, 'per_page' => $per_page];
$url = static function (array $changes = []) use ($query): string {
    return '?' . http_build_query(array_merge($query, $changes));
};
$first = $total === 0 ? 0 : (($page - 1) * $per_page + 1);
$last = min($page * $per_page, $total);
$hasCriteria = $search !== '' || $category_id > 0 || $status !== 'active' || $stock === 'low';
$returnToList = '/products?' . http_build_query([
    'q' => $search,
    'category' => $category_id,
    'status' => $status,
    'stock' => $stock,
    'sort' => $sort,
    'dir' => $direction,
    'page' => $page,
    'per_page' => $per_page,
]);
$createUrl = $base_url . 'products/create?return=' . rawurlencode($returnToList);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Produits · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-shell">
<?php
$nav_current = 'products';
require __DIR__ . '/../partials/sidebar.php';
?>
<main class="app-page">
    <header class="page-header">
        <div>
            <p class="eyebrow">Gestion commerciale</p>
            <h1>Produits</h1>
            <p class="subtitle">Parcourez le catalogue, les catégories et les niveaux de stock.</p>
        </div>
    </header>

    <?php if ($flash !== ''): ?><p class="notice" role="status" aria-live="polite"><?= $escape($flash) ?></p><?php endif; ?>
    <section class="list-card" aria-labelledby="list-title">
        <div class="list-heading">
            <div>
                <h2 id="list-title">Liste des produits</h2>
                <p role="status" aria-live="polite"><?= $total ?> résultat<?= $total === 1 ? '' : 's' ?></p>
            </div>
            <?php if ($can_manage): ?><a class="create-link" href="<?= $escape($createUrl) ?>">+ Nouveau produit</a><?php endif; ?>
        </div>
        <p class="list-loading" role="status" aria-live="polite" data-list-loading hidden>Chargement des produits…</p>
        <form class="filters" method="get" action="<?= $escape($base_url) ?>products" role="search">
            <label class="search-field">
                <span>Rechercher</span>
                <input id="list-search" type="search" name="q" value="<?= $escape($search) ?>"
                       placeholder="Nom du produit ou catégorie…" autocomplete="off">
            </label>
            <label>
                <span>Catégorie</span>
                <select name="category">
                    <option value="0">Toutes les catégories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $category_id === (int) $category['id'] ? 'selected' : '' ?>><?= $escape($category['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>État</span>
                <select name="status">
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Produits actifs</option>
                    <option value="deleted" <?= $status === 'deleted' ? 'selected' : '' ?>>Corbeille</option>
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Actifs et corbeille</option>
                </select>
            </label>
            <label>
                <span>Niveau de stock</span>
                <select name="stock">
                    <option value="all" <?= $stock === 'all' ? 'selected' : '' ?>>Tous les niveaux</option>
                    <option value="low" <?= $stock === 'low' ? 'selected' : '' ?>>Stock bas</option>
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
                    <?php foreach (['nom' => 'Produit', 'categorie' => 'Catégorie', 'prix' => 'Prix', 'stock' => 'Stock'] as $key => $label):
                        $next = $sort === $key && $direction === 'asc' ? 'desc' : 'asc';
                        $mark = $sort === $key ? ($direction === 'asc' ? ' ↑' : ' ↓') : '';
                    ?>
                        <th scope="col"><a href="<?= $escape($url(['sort' => $key, 'dir' => $next, 'page' => 1])) ?>" aria-label="Trier par <?= $escape($label) ?>"><?= $escape($label . $mark) ?></a></th>
                    <?php endforeach; ?>
                    <th scope="col">État</th><th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                <?php if (!$products): ?>
                    <tr><td class="empty-state" colspan="6" role="status" aria-live="polite">
                        <span class="empty-icon" aria-hidden="true">⌕</span>
                        <strong><?= $hasCriteria ? 'Aucun produit trouvé' : 'Aucun produit enregistré' ?></strong>
                        <span><?= $hasCriteria ? 'Modifiez la recherche ou les filtres pour afficher des produits.' : 'Les produits apparaîtront ici après leur enregistrement.' ?></span>
                    </td></tr>
                <?php else: foreach ($products as $product): ?>
                    <tr>
                        <td class="customer-name"><a href="<?= $escape($base_url) ?>products/<?= (int) $product['id'] ?>?return=<?= rawurlencode($returnToList) ?>"><?= $escape($product['nom']) ?></a></td>
                        <td><?= $escape($product['categorie']) ?></td>
                        <td><?= number_format((float) $product['prix'], 0, ',', ' ') ?> Ar</td>
                        <td><?= (int) $product['stock'] ?></td>
                        <td><span class="status <?= $product['deleted_at'] === null ? 'active' : 'deleted' ?>"><?= $product['deleted_at'] === null ? 'Actif' : 'Supprimé' ?></span></td>
                        <td class="row-actions">
                            <?php if ($product['deleted_at'] === null && $can_delete): ?>
                                <form method="post" action="<?= $escape($base_url) ?>products/<?= (int) $product['id'] ?>/delete" data-confirm="Mettre ce produit dans la corbeille ? Son historique de commandes sera conservé.">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($returnToList) ?>">
                                    <button type="submit" class="table-action danger">Supprimer</button>
                                </form>
                            <?php elseif ($product['deleted_at'] !== null && $can_restore): ?>
                                <form method="post" action="<?= $escape($base_url) ?>products/<?= (int) $product['id'] ?>/restore">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($returnToList) ?>">
                                    <button type="submit" class="table-action">Restaurer</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($product['deleted_at'] !== null && $can_force_delete): ?>
                                <form method="post" action="<?= $escape($base_url) ?>products/<?= (int) $product['id'] ?>/force-delete" data-confirm="Supprimer définitivement ce produit ? Cette action est irréversible.">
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
