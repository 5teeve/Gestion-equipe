<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;
use PDO;

class ResourceAuthorizationMiddleware
{
    /** @var Engine */
    private $app;
    /** @var Session */
    private $session;
    /** @var RoleAuthorization */
    private $authorization;
    /** @var PDO */
    private $db;

    public function __construct(Engine $app, Session $session, RoleAuthorization $authorization, PDO $db)
    {
        $this->app = $app;
        $this->session = $session;
        $this->authorization = $authorization;
        $this->db = $db;
    }

    /** @param array<string, mixed> $params */
    public function before(array $params): bool
    {
        $request = $this->app->request();
        $path = (string) (parse_url((string) $request->url, PHP_URL_PATH) ?? '/');
        $resourcePath = strpos($path, '/api/') === 0 ? substr($path, 4) : $path;
        $method = strtoupper((string) $request->method);
        $role = (string) $this->session->get('role');
        $userId = (int) $this->session->get('user_id');

        if ($method === 'GET' && preg_match('#^/customers/(\d+)$#', $resourcePath, $customerMatch) === 1
            && (!$this->customerExists((int) $customerMatch[1])
                || (!$this->authorization->allows('customer.restore', $role)
                    && $this->customerIsDeleted((int) $customerMatch[1])))) {
            $this->app->response()->status(404);
            $this->app->response()->write('Client introuvable.');
            return false;
        }

        if ($method === 'GET' && preg_match('#^/orders/(\d+)$#', $resourcePath, $orderMatch) === 1
            && !$this->orderExists((int) $orderMatch[1])) {
            $this->app->response()->status(404);
            $this->app->response()->write('Commande introuvable.');
            return false;
        }

        if ($method === 'GET' && preg_match('#^/products/(\d+)$#', $resourcePath, $productMatch) === 1
            && (!$this->productExists((int) $productMatch[1])
                || (!$this->authorization->allows('catalog.manage', $role)
                    && $this->productIsDeleted((int) $productMatch[1])))) {
            $this->app->response()->status(404);
            $this->app->response()->write('Produit introuvable.');
            return false;
        }

        $allowed = $this->permissionFor($method, rtrim($resourcePath, '/') ?: '/', $role, $userId);

        if ($allowed !== false) {
            return true;
        }

        $this->app->response()->status(403);
        if (strpos($path, '/api/') === 0 || $path === '/api') {
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->response()->write('{"error":"forbidden"}');
        } else {
            $this->app->response()->write('Accès interdit.');
        }
        return false;
    }

    private function orderExists(int $orderId): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM orders WHERE id = :id');
        $statement->execute([':id' => $orderId]);
        return $statement->fetchColumn() !== false;
    }

    private function customerExists(int $customerId): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM customers WHERE id = :id');
        $statement->execute([':id' => $customerId]);
        return $statement->fetchColumn() !== false;
    }

    private function productExists(int $productId): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM products WHERE id = :id');
        $statement->execute([':id' => $productId]);
        return $statement->fetchColumn() !== false;
    }

    private function customerIsDeleted(int $customerId): bool
    {
        $statement = $this->db->prepare('SELECT deleted_at IS NOT NULL FROM customers WHERE id = :id');
        $statement->execute([':id' => $customerId]);
        return (bool) $statement->fetchColumn();
    }

    private function productIsDeleted(int $productId): bool
    {
        $statement = $this->db->prepare('SELECT deleted_at IS NOT NULL FROM products WHERE id = :id');
        $statement->execute([':id' => $productId]);
        return (bool) $statement->fetchColumn();
    }

    private function permissionFor(string $method, string $path, string $role, int $userId): ?bool
    {
        if (strpos($path, '/customers') === 0) {
            if ($method === 'GET' && $path === '/customers/create') {
                return $this->authorization->allows('customer.create', $role);
            }
            if ($method === 'GET' && preg_match('#^/customers/\d+/edit$#', $path) === 1) {
                return $this->authorization->allows('customer.update', $role);
            }
            $action = $this->resourceAction($method, $path);
            return preg_match('#^/customers(?:/(\d+))?(?:/(update|delete|restore|force-delete))?$#', $path) === 1
                && $action !== null
                && $this->authorization->allows('customer.' . ($action === 'force-delete' ? 'force_delete' : $action), $role);
        }

        if (strpos($path, '/products') === 0 || strpos($path, '/categories') === 0) {
            if ($method === 'GET' && $path === '/products/create') {
                return $this->authorization->allows('catalog.manage', $role);
            }
            if ($method === 'GET' && preg_match('#^/products/\d+/edit$#', $path) === 1) {
                return $this->authorization->allows('catalog.manage', $role);
            }
            if ($method === 'POST' && preg_match('#^/products/\d+/save$#', $path) === 1) {
                return $this->authorization->allows('catalog.manage', $role);
            }
            $action = $this->resourceAction($method, $path);
            return preg_match('#^/(?:products|categories)(?:/(\d+))?(?:/(update|delete|restore|force-delete))?$#', $path) === 1
                && $action !== null
                && $this->authorization->allows('catalog.' . ($action === 'view' ? 'view' : ($action === 'force-delete' ? 'force_delete' : 'manage')), $role);
        }

        if ($method === 'GET' && $path === '/orders/create') {
            return $this->authorization->allows('order.create', $role);
        }

        if ($path === '/orders') {
            if ($method === 'GET') {
                return $this->authorization->allows('order.view_all', $role)
                    || $this->authorization->allows('order.view_own', $role);
            }
            return $method === 'POST' ? $this->authorization->allows('order.create', $role) : null;
        }

        if (preg_match('#^/orders/(\d+)(?:/(update|delete|restore|force-delete))?$#', $path, $matches) === 1) {
            $orderId = (int) $matches[1];
            $routeAction = $matches[2] ?? '';
            if (($method === 'GET' && $routeAction === '') || ($method === 'POST' && $routeAction === 'update')) {
                return $this->authorization->canAccessOrder(
                    $this->db,
                    $orderId,
                    $userId,
                    $role,
                    $method === 'GET' ? 'view' : 'update'
                );
            }
            $permission = [
                'delete' => 'order.delete',
                'restore' => 'order.restore',
                'force-delete' => 'order.force_delete',
            ][$routeAction] ?? null;
            return $method === 'POST' && $permission !== null
                && $this->authorization->allows($permission, $role);
        }
        if (strpos($path, '/orders') === 0) {
            return false;
        }

        if ($path === '/dashboard') {
            return $method === 'GET' && $this->authorization->allows('dashboard.view', $role);
        }

        if ($path === '/audit') {
            return $method === 'GET' && $this->authorization->allows('audit.view', $role);
        }

        return null;
    }

    private function resourceAction(string $method, string $path): ?string
    {
        if ($method === 'GET') {
            return preg_match('#/\d+/(?:update|delete|restore|force-delete)$#', $path) === 1 ? null : 'view';
        }
        if ($method !== 'POST') {
            return null;
        }
        if (preg_match('#/\d+/(update|delete|restore|force-delete)$#', $path, $matches) === 1) {
            return $matches[1];
        }
        return preg_match('#^/(?:customers|products|categories)$#', $path) === 1 ? 'create' : null;
    }
}
