<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var array<string, mixed> $product */
/** @var array<int, array{id: int, nom: string}> $categories */
/** @var bool $can_manage */
/** @var bool $can_restore */
/** @var bool $can_force_delete */
/** @var string $csrf_token */
/** @var string $flash */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
/** @var string $return_to */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$productId = (int) $product['id'];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($product['nom']) ?> · Produit</title>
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
            <a class="back-link" href="<?= $escape($base_url . ltrim($return_to, '/')) ?>">← Retour à la liste des produits</a>
            <p class="eyebrow">Fiche produit · #<?= $productId ?></p>
            <h1><?= $escape($product['nom']) ?></h1>
            <?php if ($product['deleted_at'] !== null): ?><span class="badge deleted">Produit supprimé</span><?php endif; ?>
        </div>
        <?php if ($can_manage && $product['deleted_at'] === null): ?>
            <div class="header-actions">
                <a class="profile-link" href="<?= $escape($base_url) ?>products/<?= $productId ?>/edit?return=<?= rawurlencode($return_to) ?>">Modifier le produit</a>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($flash !== ''): ?><p class="notice" role="status" aria-live="polite"><?= $escape($flash) ?></p><?php endif; ?>

    <section class="detail-card" aria-labelledby="product-title">
        <div class="section-heading"><div><p class="eyebrow">Catalogue</p><h2 id="product-title">Informations du produit</h2></div></div>
        <dl class="facts-grid">
            <div><dt>Catégorie</dt><dd><?= $escape($product['categorie']) ?></dd></div>
            <div><dt>Prix</dt><dd><?= number_format((float) $product['prix'], 0, ',', ' ') ?> Ar</dd></div>
            <div><dt>Stock disponible</dt><dd><?= (int) $product['stock'] ?> unité<?= (int) $product['stock'] === 1 ? '' : 's' ?></dd></div>
        </dl>
    </section>

    <?php if ($can_manage): ?>
        <section class="detail-card" aria-labelledby="edit-title">
            <div class="section-heading"><div><p class="eyebrow">Gestion du catalogue</p><h2 id="edit-title">Modifier le produit</h2></div></div>
            <form method="post" action="<?= $escape($base_url) ?>products/<?= $productId ?>/update" class="product-edit-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                <input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">
                <label for="product-name">Nom</label>
                <input id="product-name" name="nom" maxlength="255" required value="<?= $escape($old['nom'] ?? $product['nom']) ?>">
                <?php if (isset($errors['nom'])): ?><p class="field-error" role="alert"><?= $escape($errors['nom']) ?></p><?php endif; ?>

                <label for="product-category">Catégorie</label>
                <select id="product-category" name="category_id" required>
                    <?php foreach ($categories as $category): $selectedCategory = (int) ($old['category_id'] ?? $product['category_id']); ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $selectedCategory === (int) $category['id'] ? 'selected' : '' ?>><?= $escape($category['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><p class="field-error" role="alert"><?= $escape($errors['category_id']) ?></p><?php endif; ?>

                <label for="product-price">Prix (Ar)</label>
                <input id="product-price" name="prix" type="number" min="0" step="0.01" required value="<?= $escape($old['prix'] ?? $product['prix']) ?>">
                <?php if (isset($errors['prix'])): ?><p class="field-error" role="alert"><?= $escape($errors['prix']) ?></p><?php endif; ?>

                <label for="product-stock">Stock</label>
                <input id="product-stock" name="stock" type="number" min="0" step="1" required value="<?= $escape($old['stock'] ?? $product['stock']) ?>">
                <?php if (isset($errors['stock'])): ?><p class="field-error" role="alert"><?= $escape($errors['stock']) ?></p><?php endif; ?>

                <div class="form-actions">
                    <button type="submit" class="action-button">Enregistrer</button>
                    <a class="cancel-link" href="<?= $escape($base_url . ltrim($return_to, '/')) ?>">Annuler</a>
                </div>
            </form>
        </section>
        <section class="detail-card order-actions" aria-labelledby="product-actions-title">
            <div class="section-heading"><div><p class="eyebrow">Actions</p><h2 id="product-actions-title">Gérer ce produit</h2></div></div>
            <div class="action-content">
                <form method="post" action="<?= $escape($base_url) ?>products/<?= $productId ?>/delete"
                      data-confirm="Déplacer ce produit dans la corbeille ?">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                    <input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">
                    <button type="submit" class="action-button danger">Supprimer le produit</button>
                </form>
            </div>
        </section>
    <?php endif; ?>
    <?php if ($can_restore || $can_force_delete): ?>
        <section class="detail-card order-actions" aria-labelledby="product-trash-title">
            <div class="section-heading"><div><p class="eyebrow">Corbeille</p><h2 id="product-trash-title">Gérer ce produit supprimé</h2></div></div>
            <div class="action-content">
                <?php if ($can_restore): ?>
                    <form method="post" action="<?= $escape($base_url) ?>products/<?= $productId ?>/restore">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">
                        <button type="submit" class="action-button">Restaurer</button>
                    </form>
                <?php endif; ?>
                <?php if ($can_force_delete): ?>
                    <form method="post" action="<?= $escape($base_url) ?>products/<?= $productId ?>/force-delete" data-confirm="Supprimer définitivement ce produit ? Cette action est irréversible.">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>"><input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">
                        <button type="submit" class="action-button danger">Supprimer définitivement</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
<script src="<?= $escape($base_url) ?>js/sidebar.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
