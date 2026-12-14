<?php
/** @var string|null $base_url */
/** @var string|null $csp_nonce */
/** @var string|null $nav_role */
/** @var int|null $nav_user_id */
/** @var string|null $nav_current */
/** @var string|null $nav_path */
/** @var array<string, mixed>|null $nav_query */
/** @var string|null $csrf_token */

$escape = $escape ?? static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$baseUrl = (string) ($base_url ?? '/');
$cspNonce = (string) ($csp_nonce ?? '');
$navRole = (string) ($nav_role ?? '');
$navUserId = (int) ($nav_user_id ?? 0);
$navCsrf = (string) ($csrf_token ?? '');
$canManageCatalog = in_array($navRole, ['gestionnaire', 'administrateur'], true);
$canRestoreTrash = in_array($navRole, ['gestionnaire', 'administrateur'], true);
$isAdmin = $navRole === 'administrateur';

$requestPath = isset($nav_path) ? (string) $nav_path : '';
if ($requestPath === '') {
    $rawPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $requestPath = is_string($rawPath) && $rawPath !== '' ? $rawPath : '/';
    $basePath = rtrim($baseUrl, '/');
    if ($basePath !== '' && $basePath !== '/' && strpos($requestPath, $basePath) === 0) {
        $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
    }
}
$requestPath = '/' . ltrim($requestPath, '/');
$requestPath = $requestPath !== '/' ? rtrim($requestPath, '/') : '/';

$queryParams = is_array($nav_query ?? null) ? $nav_query : [];
if ($queryParams === [] && isset($_SERVER['REQUEST_URI'])) {
    $rawQuery = parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    if (is_string($rawQuery) && $rawQuery !== '') {
        parse_str($rawQuery, $queryParams);
    }
}

$activeSection = (string) ($nav_current ?? '');
$activeSubItem = '';

if ($requestPath === '/') {
    $activeSection = 'home';
} elseif (strpos($requestPath, '/orders') === 0) {
    $activeSection = 'orders';
    if ($requestPath === '/orders/create') {
        $activeSubItem = 'orders.create';
    } elseif (($queryParams['overdue'] ?? '') === '1') {
        $activeSubItem = 'orders.overdue';
    } elseif (($queryParams['deleted'] ?? '') === 'deleted') {
        $activeSubItem = 'orders.trash';
    } else {
        $activeSubItem = 'orders.list';
    }
} elseif (strpos($requestPath, '/customers') === 0) {
    $activeSection = 'customers';
    if ($requestPath === '/customers/create') {
        $activeSubItem = 'customers.create';
    } elseif (($queryParams['status'] ?? '') === 'deleted') {
        $activeSubItem = 'customers.trash';
    } else {
        $activeSubItem = 'customers.list';
    }
} elseif (strpos($requestPath, '/products') === 0) {
    $activeSection = 'products';
    if ($requestPath === '/products/create') {
        $activeSubItem = 'products.create';
    } elseif (($queryParams['stock'] ?? '') === 'low') {
        $activeSubItem = 'products.low';
    } elseif (($queryParams['status'] ?? '') === 'deleted') {
        $activeSubItem = 'products.trash';
    } else {
        $activeSubItem = 'products.list';
    }
} elseif (strpos($requestPath, '/admin') === 0) {
    $activeSection = 'admin';
    $activeSubItem = strpos($requestPath, '/admin/journal') === 0 ? 'admin.journal' : 'admin.users';
} elseif (strpos($requestPath, '/profile') === 0) {
    $activeSection = 'account';
    $activeSubItem = 'account.profile';
} elseif (strpos($requestPath, '/preferences') === 0) {
    $activeSection = 'account';
    $activeSubItem = 'account.preferences';
}

$subLinkAttr = static function (string $key) use ($activeSubItem): string {
    return $activeSubItem === $key ? ' aria-current="page"' : '';
};

$submenuClass = static function (string $section) use ($activeSection): string {
    if ($activeSection === $section) {
        return 'sidebar-item has-submenu is-active is-open';
    }
    return 'sidebar-item has-submenu';
};

$submenuExpanded = static function (string $section) use ($activeSection): string {
    return $activeSection === $section ? 'true' : 'false';
};
?>
<script nonce="<?= $escape($cspNonce) ?>">try{if(window.localStorage.getItem('papeterie_sidebar_collapsed')==='1'){document.documentElement.classList.add('sidebar-collapsed');}}catch(e){}</script>
<div class="sidebar-backdrop" data-sidebar-backdrop hidden></div>
<aside class="app-sidebar" id="app-sidebar" aria-label="Navigation principale">
    <div class="sidebar-header">
        <a class="sidebar-brand" href="<?= $escape($baseUrl) ?>">
            <span class="sidebar-brand-mark" aria-hidden="true">P</span>
            <span class="sidebar-brand-text">Papeterie</span>
        </a>
        <button type="button" class="sidebar-toggle" data-sidebar-toggle
                aria-label="Réduire le menu" aria-expanded="true" title="Réduire le menu">
            <svg aria-hidden="true" viewBox="0 0 24 24">
                <path d="M15 18l-6-6 6-6"></path>
                <path d="M9 18l-6-6 6-6"></path>
            </svg>
        </button>
        <button type="button" class="sidebar-mobile-close" data-mobile-sidebar-close
                aria-label="Fermer le menu">
            <svg aria-hidden="true" viewBox="0 0 24 24">
                <path d="M18 6L6 18"></path>
                <path d="M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <nav class="sidebar-nav" aria-label="Menu latéral">
        <p class="sidebar-section-label">Principal</p>
        <div class="sidebar-item<?= $activeSection === 'home' ? ' is-active' : '' ?>">
            <a class="sidebar-link" href="<?= $escape($baseUrl) ?>" title="Tableau de bord"<?= $activeSection === 'home' ? ' aria-current="page"' : '' ?>>
                <svg class="sidebar-icon" aria-hidden="true" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                </svg>
                <span class="sidebar-label">Tableau de bord</span>
            </a>
        </div>

        <p class="sidebar-section-label">Gestion commerciale</p>
        <div class="<?= $submenuClass('orders') ?>" data-submenu>
            <button type="button" class="sidebar-link sidebar-submenu-toggle" data-submenu-toggle
                    aria-expanded="<?= $submenuExpanded('orders') ?>" aria-controls="submenu-orders" title="Commandes">
                <svg class="sidebar-icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                    <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                    <path d="M9 12h6"></path>
                    <path d="M9 16h4"></path>
                </svg>
                <span class="sidebar-label">Commandes</span>
                <svg class="sidebar-chevron" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M6 9l6 6 6-6"></path>
                </svg>
            </button>
            <div class="sidebar-submenu-wrap" id="submenu-orders">
                <ul class="sidebar-submenu">
                    <li class="sidebar-submenu-inner">
                        <span class="submenu-flyout-title">Commandes</span>
                        <a href="<?= $escape($baseUrl) ?>orders"<?= $subLinkAttr('orders.list') ?>>Toutes les commandes</a>
                        <a href="<?= $escape($baseUrl) ?>orders/create"<?= $subLinkAttr('orders.create') ?>>Nouvelle commande</a>
                        <a href="<?= $escape($baseUrl) ?>orders?overdue=1"<?= $subLinkAttr('orders.overdue') ?>>En retard</a>
                        <?php if ($canRestoreTrash): ?>
                            <a href="<?= $escape($baseUrl) ?>orders?deleted=deleted"<?= $subLinkAttr('orders.trash') ?>>Corbeille</a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </div>

        <div class="<?= $submenuClass('customers') ?>" data-submenu>
            <button type="button" class="sidebar-link sidebar-submenu-toggle" data-submenu-toggle
                    aria-expanded="<?= $submenuExpanded('customers') ?>" aria-controls="submenu-customers" title="Clients">
                <svg class="sidebar-icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span class="sidebar-label">Clients</span>
                <svg class="sidebar-chevron" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M6 9l6 6 6-6"></path>
                </svg>
            </button>
            <div class="sidebar-submenu-wrap" id="submenu-customers">
                <ul class="sidebar-submenu">
                    <li class="sidebar-submenu-inner">
                        <span class="submenu-flyout-title">Clients</span>
                        <a href="<?= $escape($baseUrl) ?>customers"<?= $subLinkAttr('customers.list') ?>>Liste des clients</a>
                        <a href="<?= $escape($baseUrl) ?>customers/create"<?= $subLinkAttr('customers.create') ?>>Nouveau client</a>
                        <?php if ($canRestoreTrash): ?>
                            <a href="<?= $escape($baseUrl) ?>customers?status=deleted"<?= $subLinkAttr('customers.trash') ?>>Corbeille</a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </div>

        <div class="<?= $submenuClass('products') ?>" data-submenu>
            <button type="button" class="sidebar-link sidebar-submenu-toggle" data-submenu-toggle
                    aria-expanded="<?= $submenuExpanded('products') ?>" aria-controls="submenu-products" title="Produits">
                <svg class="sidebar-icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    <path d="M3.27 6.96L12 12.01l8.73-5.05"></path>
                    <path d="M12 22.08V12"></path>
                </svg>
                <span class="sidebar-label">Produits</span>
                <svg class="sidebar-chevron" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M6 9l6 6 6-6"></path>
                </svg>
            </button>
            <div class="sidebar-submenu-wrap" id="submenu-products">
                <ul class="sidebar-submenu">
                    <li class="sidebar-submenu-inner">
                        <span class="submenu-flyout-title">Produits</span>
                        <a href="<?= $escape($baseUrl) ?>products"<?= $subLinkAttr('products.list') ?>>Catalogue</a>
                        <?php if ($canManageCatalog): ?>
                            <a href="<?= $escape($baseUrl) ?>products/create"<?= $subLinkAttr('products.create') ?>>Nouveau produit</a>
                        <?php endif; ?>
                        <a href="<?= $escape($baseUrl) ?>products?stock=low"<?= $subLinkAttr('products.low') ?>>Stock bas</a>
                        <?php if ($canRestoreTrash): ?>
                            <a href="<?= $escape($baseUrl) ?>products?status=deleted"<?= $subLinkAttr('products.trash') ?>>Corbeille</a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </div>

        <?php if ($isAdmin): ?>
            <p class="sidebar-section-label">Système</p>
            <div class="<?= $submenuClass('admin') ?>" data-submenu>
                <button type="button" class="sidebar-link sidebar-submenu-toggle" data-submenu-toggle
                        aria-expanded="<?= $submenuExpanded('admin') ?>" aria-controls="submenu-admin" title="Administration">
                    <svg class="sidebar-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span class="sidebar-label">Administration</span>
                    <svg class="sidebar-chevron" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M6 9l6 6 6-6"></path>
                    </svg>
                </button>
                <div class="sidebar-submenu-wrap" id="submenu-admin">
                    <ul class="sidebar-submenu">
                        <li class="sidebar-submenu-inner">
                            <span class="submenu-flyout-title">Administration</span>
                            <a href="<?= $escape($baseUrl) ?>admin/users"<?= $subLinkAttr('admin.users') ?>>Gestion des comptes</a>
                            <a href="<?= $escape($baseUrl) ?>admin/journal"<?= $subLinkAttr('admin.journal') ?>>Journal des actions</a>
                        </li>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <p class="sidebar-section-label">Paramètres</p>
        <div class="<?= $submenuClass('account') ?>" data-submenu>
            <button type="button" class="sidebar-link sidebar-submenu-toggle" data-submenu-toggle
                    aria-expanded="<?= $submenuExpanded('account') ?>" aria-controls="submenu-account" title="Mon compte">
                <svg class="sidebar-icon" aria-hidden="true" viewBox="0 0 24 24">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M20 21a8 8 0 1 0-16 0"></path>
                </svg>
                <span class="sidebar-label">Mon compte</span>
                <svg class="sidebar-chevron" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M6 9l6 6 6-6"></path>
                </svg>
            </button>
            <div class="sidebar-submenu-wrap" id="submenu-account">
                <ul class="sidebar-submenu">
                    <li class="sidebar-submenu-inner">
                        <span class="submenu-flyout-title">Mon compte</span>
                        <a href="<?= $escape($baseUrl) ?>profile"<?= $subLinkAttr('account.profile') ?>>Mon profil</a>
                        <a href="<?= $escape($baseUrl) ?>preferences"<?= $subLinkAttr('account.preferences') ?>>Préférences</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="sidebar-footer">
        <?php if ($navRole !== ''): ?>
            <div class="sidebar-user-meta">
                <span class="sidebar-user-badge"><?= $escape($navRole) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($navUserId > 0 || $navCsrf !== ''): ?>
            <form class="sidebar-logout" method="post" action="<?= $escape($baseUrl) ?>logout" data-loading-form>
                <input type="hidden" name="csrf_token" value="<?= $escape($navCsrf) ?>">
                <button type="submit" class="sidebar-logout-btn" data-loading-label="Déconnexion…" title="Se déconnecter">
                    <svg class="sidebar-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span class="sidebar-label">Se déconnecter</span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</aside>
<header class="app-mobile-bar">
    <button type="button" class="mobile-menu-btn" data-mobile-sidebar-open
            aria-label="Ouvrir le menu" aria-controls="app-sidebar" aria-expanded="false">
        <svg aria-hidden="true" viewBox="0 0 24 24">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
    </button>
    <a class="app-mobile-brand" href="<?= $escape($baseUrl) ?>">
        <span class="sidebar-brand-mark" aria-hidden="true">P</span>
        <span>Papeterie</span>
    </a>
</header>
