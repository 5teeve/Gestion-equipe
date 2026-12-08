<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Customer;
use flight\Engine;

class CustomerController
{
    private Engine $app;
    private Customer $customer;

    public function __construct(Engine $app, Customer $customer)
    {
        $this->app = $app;
        $this->customer = $customer;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $search = trim((string) ($query->q ?? ''));
        $status = (string) ($query->status ?? 'active');
        if (!in_array($status, ['active', 'deleted', 'all'], true)) {
            $status = 'active';
        }
        $sort = (string) ($query->sort ?? 'nom');
        $direction = strtolower((string) ($query->dir ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $page = max(1, (int) ($query->page ?? 1));
        $perPage = (int) ($query->per_page ?? 10);
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $result = $this->customer->paginate($page, $perPage, $search, $status, $sort, $direction);
        $pages = max(1, (int) ceil($result['total'] / $perPage));
        if ($page > $pages) {
            $page = $pages;
            $result = $this->customer->paginate($page, $perPage, $search, $status, $sort, $direction);
        }

        $this->app->render('customers/index.php', [
            'customers' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }
}
