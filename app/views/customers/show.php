<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var array<string, mixed> $customer */
/** @var array<int, array<string, mixed>> $orders */
/** @var bool $can_view_orders */
/** @var bool $can_update */
/** @var string|null $flash */
/** @var string $return_to */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$customerId = (int) $customer['id'];
$customerUrl = '/customers/' . $customerId . '?return=' . rawurlencode($return_to);
$backLabel = strpos($return_to, '/orders/') === 0 ? 'Retour à la commande' : 'Retour à la liste des clients';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($customer['nom']) ?> · Client</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-shell">
<?php
$nav_current = 'customers';
require __DIR__ . '/../partials/sidebar.php';
?>
<main class="app-page detail-page">
    <header class="detail-header">
        <div>
            <a class="back-link" href="<?= $escape($base_url . ltrim($return_to, '/')) ?>">← <?= $escape($backLabel) ?></a>
            <p class="eyebrow">Fiche client · #<?= $customerId ?></p>
            <h1><?= $escape($customer['nom']) ?></h1>
            <?php if ($customer['deleted_at'] !== null): ?><span class="badge deleted">Client supprimé</span><?php endif; ?>
        </div>
        <?php if ($can_update): ?>
            <div class="header-actions">
                <a class="profile-link" href="<?= $escape($base_url) ?>customers/<?= $customerId ?>/edit?return=<?= rawurlencode($return_to) ?>">Modifier le client</a>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($flash !== null): ?><p class="notice" role="status"><?= $escape($flash) ?></p><?php endif; ?>

    <section class="detail-card" aria-labelledby="contact-title">
        <div class="section-heading"><div><p class="eyebrow">Coordonnées</p><h2 id="contact-title">Informations du client</h2></div></div>
        <dl class="facts-grid">
            <div><dt>Téléphone</dt><dd><?= $customer['telephone'] !== null && $customer['telephone'] !== '' ? $escape($customer['telephone']) : '—' ?></dd></div>
            <div><dt>E-mail</dt><dd><?php if (!empty($customer['email'])): ?><a href="mailto:<?= $escape($customer['email']) ?>"><?= $escape($customer['email']) ?></a><?php else: ?>—<?php endif; ?></dd></div>
            <div class="wide"><dt>Adresse</dt><dd><?= $customer['adresse'] !== null && $customer['adresse'] !== '' ? nl2br($escape($customer['adresse'])) : '—' ?></dd></div>
        </dl>
    </section>

    <section class="detail-card" aria-labelledby="orders-title">
        <div class="section-heading">
            <div><p class="eyebrow">Historique</p><h2 id="orders-title">Commandes</h2></div>
            <span class="count-badge"><?= count($orders) ?></span>
        </div>
        <?php if (!$can_view_orders): ?>
            <p class="notice">Vous n’avez pas accès à l’historique des commandes de ce client.</p>
        <?php elseif (!$orders): ?>
            <p class="empty-state">Aucune commande à afficher pour ce client.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Commande</th><th>Date</th><th>Statut</th><th>Lignes</th><th>Total</th><th><span class="sr-only">Action</span></th></tr></thead>
                <tbody>
                <?php foreach ($orders as $order):
                    $orderReturn = rawurlencode($customerUrl);
                ?>
                    <tr>
                        <td class="primary-cell">#<?= (int) $order['id'] ?></td>
                        <td><?= $escape(date('d/m/Y H:i', strtotime((string) $order['date_commande']) ?: 0)) ?></td>
                        <td><span class="badge"><?= $escape($order['statut']) ?></span></td>
                        <td><?= (int) $order['lignes'] ?></td>
                        <td><?= number_format((float) $order['total'], 0, ',', ' ') ?> Ar</td>
                        <td><a class="table-link" href="<?= $escape($base_url) ?>orders/<?= (int) $order['id'] ?>?return=<?= $orderReturn ?>">Voir la commande →</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
</main>
<script src="<?= $escape($base_url) ?>js/sidebar.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
