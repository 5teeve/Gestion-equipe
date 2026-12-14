<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var array<string, mixed> $order */
/** @var array<int, array<string, mixed>> $lines */
/** @var array<int, array<string, mixed>> $history */
/** @var array<int, array{id: int, val: string}> $statuses */
/** @var bool $can_update */
/** @var bool $can_delete */
/** @var bool $can_restore */
/** @var bool $can_force_delete */
/** @var string $csrf_token */
/** @var string $flash */
/** @var string $return_to */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$orderId = (int) $order['id'];
$currentUrl = '/orders/' . $orderId . '?return=' . rawurlencode($return_to);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Commande #<?= $orderId ?> · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-shell">
<?php
$nav_current = 'orders';
require __DIR__ . '/../partials/sidebar.php';
?>
<main class="app-page detail-page">
    <header class="detail-header">
        <div>
            <a class="back-link" href="<?= $escape($base_url . ltrim($return_to, '/')) ?>">← Retour à la liste</a>
            <p class="eyebrow">Détail de commande</p>
            <h1>Commande #<?= $orderId ?></h1>
            <span class="badge"><?= $escape($order['statut']) ?></span>
        </div>
    </header>

    <?php if ($flash !== ''): ?><p class="notice" role="status" aria-live="polite"><?= $escape($flash) ?></p><?php endif; ?>

    <?php if ($order['deleted_at'] !== null): ?><p class="notice" role="status">Cette commande se trouve dans la corbeille.</p><?php endif; ?>
    <?php if ($can_update || $can_delete || $can_restore || $can_force_delete): ?>
        <section class="detail-card order-actions" aria-labelledby="actions-title">
            <div class="section-heading"><div><p class="eyebrow">Actions</p><h2 id="actions-title">Gérer cette commande</h2></div></div>
            <div class="action-content">
                <?php if ($can_update): ?>
                    <form method="post" action="<?= $escape($base_url) ?>orders/<?= $orderId ?>/update" class="action-form">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                        <input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">
                        <label for="order-status">Statut</label>
                        <select id="order-status" name="id_statut" required>
                            <?php foreach ($statuses as $status): ?>
                                <option value="<?= (int) $status['id'] ?>" <?= (int) $status['id'] === (int) $order['id_statut'] ? 'selected' : '' ?>><?= $escape($status['val']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="action-button">Mettre à jour le statut</button>
                    </form>
                <?php endif; ?>
                <?php if ($can_delete): ?>
                    <form method="post" action="<?= $escape($base_url) ?>orders/<?= $orderId ?>/delete"
                          data-confirm="Déplacer cette commande dans la corbeille ?">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                        <input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">
                        <button type="submit" class="action-button danger">Supprimer la commande</button>
                    </form>
                <?php endif; ?>
                <?php if ($can_restore): ?>
                    <form method="post" action="<?= $escape($base_url) ?>orders/<?= $orderId ?>/restore">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">
                        <button type="submit" class="action-button">Restaurer la commande</button>
                    </form>
                <?php endif; ?>
                <?php if ($can_force_delete): ?>
                    <form method="post" action="<?= $escape($base_url) ?>orders/<?= $orderId ?>/force-delete" data-confirm="Supprimer définitivement cette commande et ses lignes ? Cette action est irréversible.">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">
                        <button type="submit" class="action-button danger">Supprimer définitivement</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="detail-card" aria-labelledby="summary-title">
        <div class="section-heading"><div><p class="eyebrow">Résumé</p><h2 id="summary-title">Informations de commande</h2></div></div>
        <dl class="facts-grid">
            <div><dt>Client</dt><dd><a href="<?= $escape($base_url) ?>customers/<?= (int) $order['customer_id'] ?>?return=<?= rawurlencode($currentUrl) ?>"><?= $escape($order['client']) ?></a></dd></div>
            <div><dt>Date</dt><dd><?= $escape(date('d/m/Y à H:i', strtotime((string) $order['date_commande']) ?: 0)) ?></dd></div>
            <div><dt>Employé</dt><dd><?= $escape($order['employe']) ?></dd></div>
            <div><dt>Nombre de lignes</dt><dd><?= count($lines) ?></dd></div>
        </dl>
    </section>

    <section class="detail-card" aria-labelledby="lines-title">
        <div class="section-heading"><div><p class="eyebrow">Articles</p><h2 id="lines-title">Lignes de commande</h2></div></div>
        <?php if (!$lines): ?>
            <p class="empty-state">Cette commande ne contient aucune ligne.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Produit</th><th>Catégorie</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
                <tbody>
                <?php foreach ($lines as $line): $subtotal = (float) $line['quantite'] * (float) $line['prix_unitaire']; ?>
                    <tr>
                        <td class="primary-cell"><?= $escape($line['produit']) ?></td>
                        <td><?= $escape($line['categorie']) ?></td>
                        <td><?= (int) $line['quantite'] ?></td>
                        <td><?= number_format((float) $line['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                        <td><?= number_format($subtotal, 0, ',', ' ') ?> Ar</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th colspan="4">Total commande</th><th><?= number_format((float) $order['total'], 0, ',', ' ') ?> Ar</th></tr></tfoot>
            </table></div>
        <?php endif; ?>
    </section>

    <section class="detail-card" aria-labelledby="history-title">
        <div class="section-heading"><div><p class="eyebrow">Suivi</p><h2 id="history-title">Historique des statuts</h2></div></div>
        <?php if (!$history): ?>
            <p class="empty-state">Aucun changement de statut enregistré.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Modifié par</th></tr></thead>
                <tbody>
                <?php foreach ($history as $event): $timestamp = strtotime((string) $event['created_at']); ?>
                    <tr>
                        <td><?= $timestamp === false ? '—' : $escape(date('d/m/Y H:i', $timestamp)) ?></td>
                        <td><?= $event['ancien_statut'] === null ? '—' : $escape($event['ancien_statut']) ?></td>
                        <td><span class="badge"><?= $escape($event['nouveau_statut']) ?></span></td>
                        <td><?= $escape($event['utilisateur']) ?></td>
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
