<?php
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $mode */
/** @var array<string, mixed>|null $customer */
/** @var array<string, string> $errors */
/** @var array<string, string> $old */
/** @var string $csrf_token */
/** @var string $return_to */
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$editing = $mode === 'edit';
$customerId = $editing && $customer !== null ? (int) $customer['id'] : 0;
$formValues = [
    'nom' => $old['nom'] ?? ($customer['nom'] ?? ''),
    'telephone' => $old['telephone'] ?? ($customer['telephone'] ?? ''),
    'email' => $old['email'] ?? ($customer['email'] ?? ''),
    'adresse' => $old['adresse'] ?? ($customer['adresse'] ?? ''),
];
$action = $editing ? 'customers/' . $customerId . '/update' : 'customers';
$cancel = $editing
    ? 'customers/' . $customerId . '?return=' . rawurlencode($return_to)
    : ltrim($return_to, '/');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $editing ? 'Modifier le client' : 'Nouveau client' ?> · Papeterie</title>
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
            <a class="back-link" href="<?= $escape($base_url . $cancel) ?>">← Annuler et revenir</a>
            <p class="eyebrow">Gestion commerciale</p>
            <h1><?= $editing ? 'Modifier le client' : 'Nouveau client' ?></h1>
        </div>
    </header>

    <section class="detail-card" aria-labelledby="form-title">
        <div class="section-heading"><div><p class="eyebrow">Coordonnées</p><h2 id="form-title">Informations du client</h2></div></div>
        <?php if (isset($errors['form'])): ?><p class="form-alert" role="alert"><?= $escape($errors['form']) ?></p><?php endif; ?>
        <form class="customer-form" method="post" action="<?= $escape($base_url . $action) ?>" data-loading-form>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <input type="hidden" name="return_to" value="<?= $escape($return_to) ?>">

            <div class="customer-field">
                <label for="customer-name">Nom <span aria-hidden="true">*</span></label>
                <input id="customer-name" name="nom" type="text" required maxlength="255" autocomplete="name"
                       value="<?= $escape($formValues['nom']) ?>" aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"
                       <?= isset($errors['nom']) ? 'aria-describedby="error-nom"' : '' ?>>
                <?php if (isset($errors['nom'])): ?><p class="field-error" id="error-nom"><?= $escape($errors['nom']) ?></p><?php endif; ?>
            </div>
            <div class="customer-field">
                <label for="customer-phone">Téléphone</label>
                <input id="customer-phone" name="telephone" type="tel" maxlength="50" autocomplete="tel"
                       value="<?= $escape($formValues['telephone']) ?>" aria-invalid="<?= isset($errors['telephone']) ? 'true' : 'false' ?>"
                       <?= isset($errors['telephone']) ? 'aria-describedby="error-telephone"' : '' ?>>
                <?php if (isset($errors['telephone'])): ?><p class="field-error" id="error-telephone"><?= $escape($errors['telephone']) ?></p><?php endif; ?>
            </div>
            <div class="customer-field">
                <label for="customer-email">E-mail</label>
                <input id="customer-email" name="email" type="email" maxlength="255" autocomplete="email"
                       value="<?= $escape($formValues['email']) ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>"
                       <?= isset($errors['email']) ? 'aria-describedby="error-email"' : '' ?>>
                <?php if (isset($errors['email'])): ?><p class="field-error" id="error-email"><?= $escape($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="customer-field customer-field-wide">
                <label for="customer-address">Adresse</label>
                <textarea id="customer-address" name="adresse" rows="4" maxlength="5000" autocomplete="street-address"
                          aria-invalid="<?= isset($errors['adresse']) ? 'true' : 'false' ?>"
                          <?= isset($errors['adresse']) ? 'aria-describedby="error-adresse"' : '' ?>><?= $escape($formValues['adresse']) ?></textarea>
                <?php if (isset($errors['adresse'])): ?><p class="field-error" id="error-adresse"><?= $escape($errors['adresse']) ?></p><?php endif; ?>
            </div>
            <div class="customer-form-actions">
                <button class="action-button" type="submit" data-loading-label="Enregistrement…">Enregistrer</button>
                <a class="cancel-link" href="<?= $escape($base_url . $cancel) ?>">Annuler</a>
            </div>
        </form>
    </section>
</main>
<script src="<?= $escape($base_url) ?>js/sidebar.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
<script src="<?= $escape($base_url) ?>js/form-feedback.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
</body>
</html>
