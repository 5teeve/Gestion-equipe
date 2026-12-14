<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $mode */
/** @var array<string, mixed>|null $product */
/** @var array<int, array{id: int, nom: string}> $categories */
/** @var array<string, string> $errors */
/** @var array<string, string> $old */
/** @var string $csrf_token */
/** @var string $return_to */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$editing = $mode === 'edit';
$productId = $editing && $product !== null ? (int) $product['id'] : 0;
$values = [
    'nom' => $old['nom'] ?? ($product['nom'] ?? ''),
    'category_id' => $old['category_id'] ?? ($product['category_id'] ?? ''),
    'prix' => $old['prix'] ?? ($product['prix'] ?? ''),
    'stock' => $old['stock'] ?? ($product['stock'] ?? ''),
];
$action = $editing ? 'products/' . $productId . '/save' : 'products';
$cancel = $editing
    ? 'products/' . $productId . '?return=' . rawurlencode($return_to)
    : ltrim($return_to, '/');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $editing ? 'Modifier le produit' : 'Nouveau produit' ?> · Papeterie</title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/layout.css">
</head>
<body class="app-shell">
<?php
$nav_current = 'products';
require __DIR__ . '/../partials/sidebar.php';
?>
<main class="app-page detail-page">
    <header class="detail-header">
        <div>
            <a class="back-link" href="<?= $escape($base_url . $cancel) ?>">← Annuler et revenir</a>
            <p class="eyebrow">Gestion commerciale</p>
            <h1><?= $editing ? 'Modifier le produit' : 'Nouveau produit' ?></h1>
        </div>
    </header>

    <section class="detail-card" aria-labelledby="form-title">
        <div class="section-heading"><div><p class="eyebrow">Catalogue</p><h2 id="form-title">Informations du produit</h2></div></div>
        <?php if (isset($errors['form'])): ?><p class="form-alert" role="alert"><?= $escape($errors['form']) ?></p><?php endif; ?>
        <?php if (!$categories): ?><p class="form-alert" role="alert">Créez une catégorie avant d’enregistrer un produit.</p><?php endif; ?>
        <form class="customer-form" method="post" action="<?= $escape($base_url . $action) ?>" data-loading-form>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">

            <div class="customer-field customer-field-wide">
                <label for="product-category">Catégorie <span aria-hidden="true">*</span></label>
                <select id="product-category" name="category_id" required
                        aria-invalid="<?= isset($errors['category_id']) ? 'true' : 'false' ?>"
                        <?= isset($errors['category_id']) ? 'aria-describedby="error-category"' : '' ?>>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (string) $values['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= $escape($category['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><p class="field-error" id="error-category"><?= $escape($errors['category_id']) ?></p><?php endif; ?>
            </div>
            <div class="customer-field customer-field-wide">
                <label for="product-name">Nom <span aria-hidden="true">*</span></label>
                <input id="product-name" name="nom" type="text" required maxlength="255" autocomplete="off"
                       value="<?= $escape($values['nom']) ?>" aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"
                       <?= isset($errors['nom']) ? 'aria-describedby="error-nom"' : '' ?>>
                <?php if (isset($errors['nom'])): ?><p class="field-error" id="error-nom"><?= $escape($errors['nom']) ?></p><?php endif; ?>
            </div>
            <div class="customer-field">
                <label for="product-price">Prix (Ar) <span aria-hidden="true">*</span></label>
                <input id="product-price" name="prix" type="number" min="0" step="0.01" required
                       value="<?= $escape($values['prix']) ?>" aria-invalid="<?= isset($errors['prix']) ? 'true' : 'false' ?>"
                       <?= isset($errors['prix']) ? 'aria-describedby="error-prix"' : '' ?>>
                <?php if (isset($errors['prix'])): ?><p class="field-error" id="error-prix"><?= $escape($errors['prix']) ?></p><?php endif; ?>
            </div>
            <div class="customer-field">
                <label for="product-stock">Stock <span aria-hidden="true">*</span></label>
                <input id="product-stock" name="stock" type="number" min="0" step="1" required
                       value="<?= $escape($values['stock']) ?>" aria-invalid="<?= isset($errors['stock']) ? 'true' : 'false' ?>"
                       <?= isset($errors['stock']) ? 'aria-describedby="error-stock"' : '' ?>>
                <?php if (isset($errors['stock'])): ?><p class="field-error" id="error-stock"><?= $escape($errors['stock']) ?></p><?php endif; ?>
            </div>
            <div class="customer-form-actions">
                <button class="action-button" type="submit" data-loading-label="Enregistrement…" <?= !$categories ? 'disabled' : '' ?>>Enregistrer</button>
                <a class="cancel-link" href="<?= $escape($base_url . $cancel) ?>">Annuler</a>
            </div>
        </form>
    </section>
</main>
<script src="<?= $escape($base_url) ?>js/sidebar.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
