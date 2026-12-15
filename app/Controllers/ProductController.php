<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Product;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;

class ProductController
{
    private Engine $app;
    private Product $product;
    private RoleAuthorization $authorization;
    private Session $session;

    public function __construct(Engine $app, Product $product, RoleAuthorization $authorization, Session $session)
    {
        $this->app = $app;
        $this->product = $product;
        $this->authorization = $authorization;
        $this->session = $session;
    }

    public function index(): void
    {
        $role = (string) $this->session->get('role');
        $query = $this->app->request()->query;
        $search = trim((string) ($query->q ?? ''));
        $categoryId = max(0, (int) ($query->category ?? 0));
        $status = (string) ($query->status ?? 'active');
        $stock = (string) ($query->stock ?? 'all');
        if (!in_array($stock, ['all', 'low'], true)) {
            $stock = 'all';
        }
        if (!in_array($status, ['active', 'deleted', 'all'], true)
            || !$this->authorization->allows('catalog.manage', $role)) {
            $status = 'active';
        }
        $sort = (string) ($query->sort ?? 'nom');
        $direction = strtolower((string) ($query->dir ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $page = max(1, (int) ($query->page ?? 1));
        $perPage = (int) ($query->per_page ?? 10);
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $result = $this->product->paginate([
            'page' => $page,
            'per_page' => $perPage,
            'search' => $search,
            'category_id' => $categoryId,
            'status' => $status,
            'sort' => $sort,
            'direction' => $direction,
            'low_stock' => $stock === 'low',
        ]);
        $page = $result['page'];
        $pages = max(1, (int) ceil($result['total'] / $perPage));

        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        $flash = (string) ($this->session->get('product_flash') ?? '');
        $this->session->delete('product_flash');
        $this->app->render('products/index.php', [
            'products' => $result['items'],
            'categories' => $this->product->categories(),
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
            'search' => $search,
            'category_id' => $categoryId,
            'status' => $status,
            'stock' => $stock,
            'sort' => $sort,
            'direction' => $direction,
            'csrf_token' => $token,
            'flash' => $flash,
            'can_delete' => $this->authorization->allows('catalog.manage', $role),
            'can_restore' => $this->authorization->allows('catalog.manage', $role),
            'can_force_delete' => $this->authorization->allows('catalog.force_delete', $role),
            'can_manage' => $this->authorization->allows('catalog.manage', (string) $this->session->get('role')),
        ]);
    }
}
