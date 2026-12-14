<?php
declare(strict_types=1);

namespace Tests\Unit;

use flight\template\View;
use PHPUnit\Framework\TestCase;

class SidebarViewTest extends TestCase
{
    private View $view;

    protected function setUp(): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/app/views';
        $this->view = new View($viewsPath);
        $this->view->extension = '.php';
        $this->view->restrictToPath = true;
    }

    public function testAdminSeesAllSubmenusIncludingAdministrationAndTrash(): void
    {
        $html = $this->view->fetch('partials/sidebar.php', [
            'base_url' => '/',
            'csp_nonce' => 'nonce-123',
            'nav_user_id' => 1,
            'nav_role' => 'administrateur',
            'nav_path' => '/admin/journal',
            'nav_query' => [],
            'csrf_token' => 'csrf-abc',
        ]);

        self::assertStringContainsString('id="app-sidebar"', $html);
        self::assertStringContainsString('data-sidebar-toggle', $html);
        self::assertStringContainsString('id="submenu-orders"', $html);
        self::assertStringContainsString('id="submenu-customers"', $html);
        self::assertStringContainsString('id="submenu-products"', $html);
        self::assertStringContainsString('id="submenu-admin"', $html);
        self::assertStringContainsString('id="submenu-account"', $html);
        self::assertStringContainsString('/products/create', $html);
        self::assertStringContainsString('/orders?deleted=deleted', $html);
        self::assertStringContainsString('/admin/users', $html);
        self::assertStringContainsString('<a href="/admin/journal" aria-current="page">Journal des actions</a>', $html);
        self::assertStringContainsString('value="csrf-abc"', $html);
        self::assertStringContainsString('nonce="nonce-123"', $html);
    }

    public function testManagerSeesCatalogCreateAndTrashButNotAdministration(): void
    {
        $html = $this->view->fetch('partials/sidebar.php', [
            'base_url' => '/',
            'csp_nonce' => 'nonce-123',
            'nav_user_id' => 2,
            'nav_role' => 'gestionnaire',
            'nav_path' => '/products',
            'nav_query' => ['stock' => 'low'],
            'csrf_token' => 'csrf-def',
        ]);

        self::assertStringNotContainsString('id="submenu-admin"', $html);
        self::assertStringContainsString('/products/create', $html);
        self::assertStringContainsString('/orders?deleted=deleted', $html);
        self::assertStringContainsString('<a href="/products?stock=low" aria-current="page">Stock bas</a>', $html);
    }

    public function testStandardUserDoesNotSeeAdminTrashOrCatalogCreate(): void
    {
        $html = $this->view->fetch('partials/sidebar.php', [
            'base_url' => '/',
            'csp_nonce' => 'nonce-123',
            'nav_user_id' => 3,
            'nav_role' => 'utilisateur',
            'nav_path' => '/orders',
            'nav_query' => ['overdue' => '1'],
            'csrf_token' => 'csrf-ghi',
        ]);

        self::assertStringNotContainsString('id="submenu-admin"', $html);
        self::assertStringNotContainsString('/products/create', $html);
        self::assertStringNotContainsString('deleted=deleted', $html);
        self::assertStringNotContainsString('status=deleted', $html);
        self::assertStringContainsString('<a href="/orders?overdue=1" aria-current="page">En retard</a>', $html);
    }

    public function testAllViewsUseUnifiedLayoutStylesheet(): void
    {
        $viewsRoot = dirname(__DIR__, 2) . '/app/views';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewsRoot));
        $checked = 0;

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            if (strpos($file->getPathname(), '/partials/') !== false) {
                continue;
            }
            $contents = (string) file_get_contents($file->getPathname());
            self::assertStringContainsString('css/layout.css', $contents, $file->getPathname() . ' must load css/layout.css');
            $checked++;
        }

        self::assertGreaterThanOrEqual(19, $checked);
    }

    public function testAllSidebarRequiresResolveToExistingPartial(): void
    {
        $viewsRoot = dirname(__DIR__, 2) . '/app/views';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewsRoot));
        $checked = 0;

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $contents = (string) file_get_contents($file->getPathname());
            if (preg_match("/require\\s+__DIR__\\s*\\.\\s*'([^']+sidebar\\.php)'/", $contents, $matches) === 1) {
                $target = realpath($file->getPath() . $matches[1]);
                self::assertNotFalse($target, $file->getPathname() . ' references missing partial ' . $matches[1]);
                self::assertFileExists($target);
                $checked++;
            }
        }

        self::assertSame(14, $checked);
    }
}
