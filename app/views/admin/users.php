<?php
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
    <title>Gestion des comptes</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/auth.css">
</head>
<body>
<main class="auth-card">
    <nav aria-label="Navigation principale">
        <a href="<?= $escape($base_url) ?>">Accueil</a>
        <span aria-current="page">Comptes</span>
        <a class="admin-nav-button" href="<?= $escape($base_url) ?>admin/journal">Journal des actions</a>
    </nav>
    <h1>Gestion des comptes</h1>
    <?php if (!empty($flash['message'])): ?>
        <?php if ($flash['type'] === 'success'): ?>
            <div class="toast form-success" role="status" aria-live="polite" data-toast>
                <span aria-hidden="true">✓</span>
                <span><?= $escape($flash['message']) ?></span>
                <button type="button" data-toast-dismiss aria-label="Fermer le message">×</button>
            </div>
        <?php else: ?>
            <p class="form-error" role="alert"><span aria-hidden="true">⚠</span> <?= $escape($flash['message']) ?></p>
        <?php endif; ?>
    <?php endif; ?>
    <form method="get" action="<?= $escape($base_url) ?>admin/users" data-loading-form>
        <label for="search">Rechercher un compte</label>
        <input id="search" name="search" value="<?= $escape($search) ?>">
        <input type="hidden" name="sort" value="<?= $escape($sort) ?>">
        <input type="hidden" name="dir" value="<?= $escape($direction) ?>">
        <button type="submit" data-loading-label="Recherche…">Rechercher</button>
    </form>
    <?php if (!$items): ?>
        <p class="empty-state" role="status">
            <?= $search !== '' ? 'Aucun compte ne correspond à cette recherche.' : 'Aucun compte à afficher.' ?>
        </p>
    <?php else: ?>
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
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= $escape($item['nom'] ?? '') ?></td>
                <td><?= $escape($item['email'] ?? '') ?></td>
                <td><?= $escape($item['role'] ?? '') ?></td>
                <td><?= !empty($item['disabled_at']) ? 'Désactivé' : 'Actif' ?></td>
                <td>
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
                        <form method="post" action="<?= $escape($base_url) ?>admin/users/deactivate" data-loading-form>
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                            <input type="hidden" name="user_id" value="<?= $escape($item['id'] ?? '') ?>">
                            <button type="submit" data-loading-label="Désactivation…"<?= (int) ($item['id'] ?? 0) === $current_user_id ? ' disabled' : '' ?>>Désactiver</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <p>Page <?= $page ?> sur <?= $pages ?> · <?= $total ?> compte(s)</p>
    <a href="<?= $escape($url(['page' => max(1, $page - 1)])) ?>">Précédent</a>
    <a href="<?= $escape($url(['page' => min($pages, $page + 1)])) ?>">Suivant</a>
</main>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
