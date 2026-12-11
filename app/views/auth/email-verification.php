<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vérification de l’adresse e-mail</title><link rel="stylesheet" href="<?= $escape($base_url) ?>css/auth.css"></head>
<body><main class="auth-card">
    <h1>Vérification de l’adresse e-mail</h1>
    <p role="status"><?= $escape($message) ?></p>
    <?php if (!$verified): ?>
        <form method="post" action="<?= $escape($base_url) ?>verify-email/resend">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" required>
            <button type="submit">Renvoyer le lien</button>
        </form>
    <?php endif; ?>
    <p><a href="<?= $escape($base_url) ?>login">Retour à la connexion</a></p>
</main></body></html>
