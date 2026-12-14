<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var array<int, array<string, mixed>> $items */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var string $sort */
/** @var string $direction */
/** @var string $csrf_token */
/** @var array<string, string> $flash */
/** @var int $current_user_id */
/** @var array<int, string> $roles */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$query = ['search' => $search, 'sort' => $sort, 'dir' => $direction];
$url = static function (array $changes = []) use ($base_url, $query): string {
    return $base_url . 'admin/users?' . http_build_query(array_merge($query, $changes));
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des comptes · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-shell">
<?php
$nav_current = 'admin';
require __DIR__ . '/../partials/sidebar.php';
?>
<main class="app-page">
    <header class="page-header">
        <div>
            <p class="eyebrow">Administration</p>
            <h1>Gestion des comptes</h1>
            <p class="subtitle">Gérez les rôles et l’activation des comptes de l’équipe.</p>
        </div>
        <div class="header-actions">
            <a class="profile-link" href="<?= $escape($base_url) ?>admin/journal">Journal des actions</a>
        </div>
    </header>

    <?php if (!empty($flash['message'])): ?>
        <?php if (($flash['type'] ?? '') === 'success'): ?>
            <div class="toast form-success" role="status" aria-live="polite" data-toast>
                <span aria-hidden="true">✓</span>
                <span><?= $escape($flash['message']) ?></span>
                <button type="button" data-toast-dismiss aria-label="Fermer le message">×</button>
            </div>
        <?php else: ?>
            <p class="form-error" role="alert"><span aria-hidden="true">⚠</span> <?= $escape($flash['message']) ?></p>
        <?php endif; ?>
    <?php endif; ?>

    <section class="list-card" aria-labelledby="users-list-title">
        <div class="list-heading">
            <div>
                <h2 id="users-list-title">Comptes utilisateurs</h2>
                <p role="status" aria-live="polite"><?= (int) $total ?> compte<?= (int) $total === 1 ? '' : 's' ?></p>
            </div>
        </div>

        <form class="filters" method="get" action="<?= $escape($base_url) ?>admin/users" data-loading-form>
            <label class="search-field" for="search">
                <span>Rechercher un compte</span>
                <input id="search" type="search" name="search" value="<?= $escape($search) ?>" placeholder="Nom ou adresse e-mail…" autocomplete="off">
            </label>
            <input type="hidden" name="sort" value="<?= $escape($sort) ?>">
            <input type="hidden" name="dir" value="<?= $escape($direction) ?>">
            <div class="filter-actions">
                <button class="action-button" type="submit" data-loading-label="Recherche…">Rechercher</button>
                <?php if ($search !== ''): ?>
                    <a href="<?= $escape($base_url) ?>admin/users">Effacer</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr>
                    <?php foreach (['nom' => 'Nom', 'email' => 'E-mail', 'role' => 'Rôle', 'etat' => 'État'] as $key => $label):
                        $next = $sort === $key && $direction === 'asc' ? 'desc' : 'asc';
                        $mark = $sort === $key ? ($direction === 'asc' ? ' ↑' : ' ↓') : '';
                    ?>
                        <th scope="col"><a href="<?= $escape($url(['sort' => $key, 'dir' => $next, 'page' => 1])) ?>" aria-label="Trier par <?= $escape($label) ?>"><?= $escape($label . $mark) ?></a></th>
                    <?php endforeach; ?>
                    <th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                <?php if (!$items): ?>
                    <tr><td class="empty-state" colspan="5" role="status" aria-live="polite">
                        <span class="empty-icon" aria-hidden="true">⌕</span>
                        <strong><?= $search !== '' ? 'Aucun compte ne correspond à cette recherche.' : 'Aucun compte à afficher.' ?></strong>
                        <span><?= $search !== '' ? 'Essayez un autre nom ou une autre adresse e-mail.' : 'Les comptes enregistrés apparaîtront ici.' ?></span>
                    </td></tr>
                <?php else: foreach ($items as $item): ?>
                    <tr>
                        <td class="primary-cell"><?= $escape($item['nom'] ?? '') ?></td>
                        <td><?= $escape($item['email'] ?? '') ?></td>
                        <td><span class="badge"><?= $escape($item['role'] ?? '') ?></span></td>
                        <td>
                            <span class="status <?= empty($item['disabled_at']) ? 'active' : 'deleted' ?>">
                                <?= !empty($item['disabled_at']) ? 'Désactivé' : 'Actif' ?>
                            </span>
                        </td>
                        <td class="account-actions">
                            <form method="post" action="<?= $escape($base_url) ?>admin/users/role" data-loading-form>
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                                <input type="hidden" name="user_id" value="<?= $escape($item['id'] ?? '') ?>">
                                <label class="visually-hidden" for="role-<?= $escape($item['id'] ?? '') ?>">Nouveau rôle</label>
                                <select id="role-<?= $escape($item['id'] ?? '') ?>" name="role">
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= $escape($role) ?>"<?= ($item['role'] ?? '') === $role ? ' selected' : '' ?>>
                                            <?= $escape($role) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" data-loading-label="Enregistrement…"<?= (int) ($item['id'] ?? 0) === $current_user_id ? ' disabled' : '' ?>>Enregistrer</button>
                            </form>
                            <?php if (empty($item['disabled_at'])): ?>
                                <form method="post" action="<?= $escape($base_url) ?>admin/users/deactivate" data-loading-form data-confirm="Désactiver ce compte utilisateur ?">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                                    <input type="hidden" name="user_id" value="<?= $escape($item['id'] ?? '') ?>">
                                    <button type="submit" class="danger" data-loading-label="Désactivation…"<?= (int) ($item['id'] ?? 0) === $current_user_id ? ' disabled' : '' ?>>Désactiver</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <footer class="pagination-bar">
            <p>Page <?= (int) $page ?> sur <?= (int) $pages ?> · <?= (int) $total ?> compte(s)</p>
            <nav aria-label="Pagination">
                <a class="page-button<?= $page <= 1 ? ' disabled' : '' ?>" href="<?= $escape($url(['page' => max(1, $page - 1)])) ?>"<?= $page <= 1 ? ' aria-disabled="true" tabindex="-1"' : '' ?>>← Précédent</a>
                <span>Page <?= (int) $page ?> / <?= (int) $pages ?></span>
                <a class="page-button<?= $page >= $pages ? ' disabled' : '' ?>" href="<?= $escape($url(['page' => min($pages, $page + 1)])) ?>"<?= $page >= $pages ? ' aria-disabled="true" tabindex="-1"' : '' ?>>Suivant →</a>
            </nav>
        </footer>
    </section>
</main>
<script src="<?= $escape($base_url) ?>js/sidebar.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
