<?php
/** @var array<int, array<string, mixed>> $items */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $action */
/** @var int|null $user_id */
/** @var string $date_from */
/** @var string $date_to */
/** @var string $date_error */
/** @var array<int, string> $actions */
/** @var array<int, array{id: int, nom: string, email: string}> $users */
/** @var string $base_url */
/** @var string $csp_nonce */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$query = [
    'action' => $action,
    'user_id' => $user_id,
    'date_from' => $date_from,
    'date_to' => $date_to,
];
$pageUrl = static function (int $targetPage) use ($base_url, $query): string {
    return $base_url . 'admin/journal?' . http_build_query(array_merge($query, ['page' => $targetPage]));
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Journal des actions</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/admin-journal.css">
</head>
<body>
<main class="admin-journal">
    <header class="journal-header">
        <div>
            <p class="eyebrow">Administration</p>
            <h1>Journal des actions</h1>
            <p>Consultez les actions sensibles enregistrées dans l’application.</p>
        </div>
        <nav aria-label="Navigation principale">
        <a href="<?= $escape($base_url) ?>">Accueil</a>
        <a href="<?= $escape($base_url) ?>admin/users">Comptes</a>
        <span aria-current="page">Journal</span>
        </nav>
    </header>

    <form class="journal-filters" method="get" action="<?= $escape($base_url) ?>admin/journal" data-loading-form>
        <label for="action">Action
        <select id="action" name="action">
            <option value="">Toutes les actions</option>
            <?php foreach ($actions as $availableAction): ?>
                <option value="<?= $escape($availableAction) ?>"<?= $action === $availableAction ? ' selected' : '' ?>>
                    <?= $escape($availableAction) ?>
                </option>
            <?php endforeach; ?>
        </select>
        </label>

        <label for="user_id">Utilisateur
        <select id="user_id" name="user_id">
            <option value="">Tous les utilisateurs</option>
            <?php foreach ($users as $user): ?>
                <option value="<?= (int) $user['id'] ?>"<?= $user_id === (int) $user['id'] ? ' selected' : '' ?>>
                    <?= $escape($user['nom']) ?> (<?= $escape($user['email']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        </label>

        <label for="date_from">Du
        <input id="date_from" name="date_from" type="date" value="<?= $escape($date_from) ?>">
        </label>
        <label for="date_to">Au
        <input id="date_to" name="date_to" type="date" value="<?= $escape($date_to) ?>">
        </label>
        <div class="filter-actions">
            <button type="submit" data-loading-label="Filtrage…">Filtrer</button>
        <a href="<?= $escape($base_url) ?>admin/journal">Effacer les filtres</a>
        </div>
    </form>

    <?php if ($date_error !== ''): ?>
        <p class="form-error" role="alert"><?= $escape($date_error) ?></p>
    <?php endif; ?>

    <?php if ($items === []): ?>
        <p class="empty-state" role="status">Aucune action ne correspond aux filtres sélectionnés.</p>
    <?php else: ?>
        <div class="journal-table-wrap">
            <table>
                <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Action</th>
                    <th scope="col">Utilisateur</th>
                    <th scope="col">Cible</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item):
                    $timestamp = strtotime((string) $item['created_at']);
                    $actor = $item['utilisateur'] ?? null;
                    if (is_string($actor) && isset($item['email_utilisateur'])) {
                        $actor .= ' (' . (string) $item['email_utilisateur'] . ')';
                    }
                ?>
                    <tr>
                        <td><?= $timestamp === false ? '—' : $escape(date('d/m/Y H:i:s', $timestamp)) ?></td>
                        <td><?= $escape($item['action']) ?></td>
                        <td><?= $actor === null ? 'Visiteur / non identifié' : $escape($actor) ?></td>
                        <td><?= $escape($item['cible']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <footer class="journal-pagination">
        <p>Page <?= (int) $page ?> sur <?= (int) $pages ?> · <?= (int) $total ?> entrée(s)</p>
        <nav aria-label="Pagination">
            <a class="page-link<?= $page <= 1 ? ' disabled' : '' ?>" href="<?= $escape($pageUrl(max(1, $page - 1))) ?>"<?= $page <= 1 ? ' aria-disabled="true"' : '' ?>>Précédent</a>
            <a class="page-link<?= $page >= $pages ? ' disabled' : '' ?>" href="<?= $escape($pageUrl(min($pages, $page + 1))) ?>"<?= $page >= $pages ? ' aria-disabled="true"' : '' ?>>Suivant</a>
        </nav>
    </footer>
</main>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
