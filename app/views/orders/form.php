<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var array<int, array{id: int, nom: string}> $customers */
/** @var array<int, array{id: int, nom: string, prix: float, stock: int}> $products */
/** @var array<string, string> $errors */
/** @var array{customer_id: string, date_commande: string, lines: array<int, array{product_id: string, quantity: string}>} $old */
/** @var string $csrf_token */
/** @var string $return_to */
/** @var string $submission_key */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$lines = $old['lines'] ?: [['product_id' => '', 'quantity' => '1']];
$canSubmit = count($customers) > 0 && count($products) > 0;
$cancel = ltrim($return_to, '/');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nouvelle commande · Papeterie</title>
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
            <a class="back-link" href="<?= $escape($base_url . $cancel) ?>">← Annuler et revenir</a>
            <p class="eyebrow">Gestion commerciale</p>
            <h1>Nouvelle commande</h1>
        </div>
    </header>

    <section class="detail-card" aria-labelledby="form-title">
        <div class="section-heading"><div><p class="eyebrow">Saisie de commande</p><h2 id="form-title">Client et articles</h2></div></div>
        <?php if (isset($errors['form'])): ?><p class="form-alert" role="alert"><?= $escape($errors['form']) ?></p><?php endif; ?>
        <?php if (!$customers): ?><p class="form-alert" role="alert">Aucun client actif n’est disponible.</p><?php endif; ?>
        <?php if (!$products): ?><p class="form-alert" role="alert">Aucun produit actif n’est disponible.</p><?php endif; ?>

        <form class="customer-form order-form" method="post" action="<?= $escape($base_url) ?>orders" data-loading-form data-network-safe>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">
            <input type="hidden" name="submission_key" value="<?= $escape($submission_key) ?>">

            <div class="customer-field">
                <label for="order-customer">Client <span aria-hidden="true">*</span></label>
                <select id="order-customer" name="customer_id" required aria-invalid="<?= isset($errors['customer_id']) ? 'true' : 'false' ?>"
                        <?= isset($errors['customer_id']) ? 'aria-describedby="error-customer"' : '' ?>>
                    <option value="">Choisir un client</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>" <?= (string) $old['customer_id'] === (string) $customer['id'] ? 'selected' : '' ?>><?= $escape($customer['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['customer_id'])): ?><p class="field-error" id="error-customer"><?= $escape($errors['customer_id']) ?></p><?php endif; ?>
            </div>
            <div class="customer-field">
                <label for="order-date">Date de commande <span aria-hidden="true">*</span></label>
                <input id="order-date" name="date_commande" type="date" required value="<?= $escape($old['date_commande']) ?>"
                       aria-invalid="<?= isset($errors['date_commande']) ? 'true' : 'false' ?>"
                       <?= isset($errors['date_commande']) ? 'aria-describedby="error-date"' : '' ?>>
                <?php if (isset($errors['date_commande'])): ?><p class="field-error" id="error-date"><?= $escape($errors['date_commande']) ?></p><?php endif; ?>
            </div>
            <div class="customer-field">
                <label for="order-status">Statut initial</label>
                <input id="order-status" type="text" value="en cours" readonly>
            </div>

            <section class="order-lines-field customer-field-wide" aria-labelledby="lines-title">
                <div class="order-lines-heading">
                    <div><h3 id="lines-title">Lignes de commande</h3><p>Le total définitif est calculé côté serveur avec les prix actuels.</p></div>
                    <button class="add-line-button" type="button" data-add-line <?= !$products ? 'disabled' : '' ?>>+ Ajouter une ligne</button>
                </div>
                <?php if (isset($errors['lines'])): ?><p class="field-error" role="alert"><?= $escape($errors['lines']) ?></p><?php endif; ?>
                <div class="order-lines" data-line-container>
                    <?php foreach ($lines as $index => $line): ?>
                        <div class="order-line-row" data-line-row>
                            <div class="customer-field">
                                <label for="line-product-<?= (int) $index ?>">Produit <span aria-hidden="true">*</span></label>
                                <select id="line-product-<?= (int) $index ?>" name="lines[<?= (int) $index ?>][product_id]" required
                                        aria-invalid="<?= isset($errors['lines.' . $index . '.product_id']) ? 'true' : 'false' ?>"
                                        <?= isset($errors['lines.' . $index . '.product_id']) ? 'aria-describedby="error-product-' . (int) $index . '"' : '' ?>>
                                    <option value="">Choisir un produit</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= (int) $product['id'] ?>" <?= (string) $line['product_id'] === (string) $product['id'] ? 'selected' : '' ?>><?= $escape($product['nom']) ?> · <?= number_format((float) $product['prix'], 0, ',', ' ') ?> Ar · stock <?= (int) $product['stock'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['lines.' . $index . '.product_id'])): ?><p class="field-error" id="error-product-<?= (int) $index ?>"><?= $escape($errors['lines.' . $index . '.product_id']) ?></p><?php endif; ?>
                            </div>
                            <div class="customer-field">
                                <label for="line-quantity-<?= (int) $index ?>">Quantité <span aria-hidden="true">*</span></label>
                                <input id="line-quantity-<?= (int) $index ?>" name="lines[<?= (int) $index ?>][quantity]" type="number" min="1" step="1" required
                                       value="<?= $escape($line['quantity']) ?>" aria-invalid="<?= isset($errors['lines.' . $index . '.quantity']) ? 'true' : 'false' ?>"
                                       <?= isset($errors['lines.' . $index . '.quantity']) ? 'aria-describedby="error-quantity-' . (int) $index . '"' : '' ?>>
                                <?php if (isset($errors['lines.' . $index . '.quantity'])): ?><p class="field-error" id="error-quantity-<?= (int) $index ?>"><?= $escape($errors['lines.' . $index . '.quantity']) ?></p><?php endif; ?>
                            </div>
                            <button class="remove-line-button" type="button" data-remove-line aria-label="Retirer cette ligne">Retirer</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="customer-form-actions">
                <button class="action-button" type="submit" data-loading-label="Enregistrement…" <?= !$canSubmit ? 'disabled' : '' ?>>Enregistrer la commande</button>
                <a class="cancel-link" href="<?= $escape($base_url . $cancel) ?>">Annuler</a>
            </div>
        </form>
    </section>
</main>

<template id="order-line-template">
    <div class="order-line-row" data-line-row>
        <div class="customer-field">
            <label data-product-label>Produit <span aria-hidden="true">*</span></label>
            <select data-product-select required>
                <option value="">Choisir un produit</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= (int) $product['id'] ?>"><?= $escape($product['nom']) ?> · <?= number_format((float) $product['prix'], 0, ',', ' ') ?> Ar · stock <?= (int) $product['stock'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="customer-field">
            <label data-quantity-label>Quantité <span aria-hidden="true">*</span></label>
            <input data-quantity-input type="number" min="1" step="1" value="1" required>
        </div>
        <button class="remove-line-button" type="button" data-remove-line aria-label="Retirer cette ligne">Retirer</button>
    </div>
</template>
<script src="<?= $escape($base_url) ?>js/sidebar.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/order-form.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
