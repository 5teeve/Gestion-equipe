<?php
$escape = $escape ?? static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$navRole = (string) ($nav_role ?? '');
$navUserId = (int) ($nav_user_id ?? 0);
$navLoggedIn = $navUserId > 0;
$navCsrf = (string) ($csrf_token ?? '');
$navCurrent = (string) ($nav_current ?? '');

if ($navCurrent === '') {
    $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $requestPath = is_string($requestPath) && $requestPath !== '' ? $requestPath : '/';
    $basePath = rtrim((string) ($base_url ?? '/'), '/');
    if ($basePath !== '' && $basePath !== '/' && strpos($requestPath, $basePath) === 0) {
        $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
    }
    $requestPath = '/' . ltrim($requestPath, '/');

    if ($requestPath === '/') {
        $navCurrent = 'home';
    } elseif (strpos($requestPath, '/admin') === 0) {
        $navCurrent = 'accounts';
    } elseif (strpos($requestPath, '/orders') === 0) {
        $navCurrent = 'orders';
    } elseif (strpos($requestPath, '/customers') === 0) {
        $navCurrent = 'customers';
    } elseif (strpos($requestPath, '/products') === 0) {
        $navCurrent = 'products';
    } elseif (strpos($requestPath, '/profile') === 0) {
        $navCurrent = 'profile';
    } elseif (strpos($requestPath, '/preferences') === 0) {
        $navCurrent = 'preferences';
    } elseif (strpos($requestPath, '/register') === 0) {
        $navCurrent = 'register';
    } elseif (strpos($requestPath, '/forgot-password') === 0) {
        $navCurrent = 'forgot';
    } elseif (strpos($requestPath, '/login') === 0) {
        $navCurrent = 'login';
    }
}

$navLink = static function (string $key) use ($navCurrent): string {
    return $navCurrent === $key ? ' aria-current="page"' : '';
};
?>
<nav class="app-navbar" aria-label="Navigation principale">
    <div class="app-navbar-inner">
        <a class="app-brand" href="<?= $escape($base_url . ($navLoggedIn ? '' : 'login')) ?>">Papeterie</a>
        <div class="app-nav-links">
            <?php if ($navLoggedIn): ?>
                <a href="<?= $escape($base_url) ?>"<?= $navLink('home') ?>>Tableau de bord</a>
                <a href="<?= $escape($base_url) ?>orders"<?= $navLink('orders') ?>>Commandes</a>
                <a href="<?= $escape($base_url) ?>customers"<?= $navLink('customers') ?>>Clients</a>
                <a href="<?= $escape($base_url) ?>products"<?= $navLink('products') ?>>Produits</a>
                <?php if ($navRole === 'administrateur'): ?>
                    <a href="<?= $escape($base_url) ?>admin/users"<?= $navLink('accounts') ?>>Comptes</a>
                <?php endif; ?>
                <a href="<?= $escape($base_url) ?>profile"<?= $navLink('profile') ?>>Mon profil</a>
                <a href="<?= $escape($base_url) ?>preferences"<?= $navLink('preferences') ?>>Préférences</a>
                <form class="app-logout" method="post" action="<?= $escape($base_url) ?>logout" data-loading-form>
                    <input type="hidden" name="csrf_token" value="<?= $escape($navCsrf) ?>">
                    <button type="submit" data-loading-label="Déconnexion…">Se déconnecter</button>
                </form>
            <?php else: ?>
                <a href="<?= $escape($base_url) ?>login"<?= $navLink('login') ?>>Connexion</a>
                <a href="<?= $escape($base_url) ?>register"<?= $navLink('register') ?>>Inscription</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
