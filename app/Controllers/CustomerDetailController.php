<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Customer;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;

class CustomerDetailController
{
    private Engine $app;
    private Customer $customer;
    private Session $session;
    private RoleAuthorization $authorization;

    public function __construct(Engine $app, Customer $customer, Session $session, RoleAuthorization $authorization)
    {
        $this->app = $app;
        $this->customer = $customer;
        $this->session = $session;
        $this->authorization = $authorization;
    }

    public function show($id): void
    {
        $id = (int) $id;
        $customer = $this->customer->findDetail($id);
        if ($customer === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $role = (string) $this->session->get('role');
        $canViewAllOrders = $this->authorization->allows('order.view_all', $role);
        $orders = $this->customer->ordersForCustomer(
            $id,
            $canViewAllOrders ? null : (int) $this->session->get('user_id')
        );
        $returnTo = (string) ($this->app->request()->query->return ?? '/customers');
        $returnTo = $this->safeReturnTo($returnTo);
        $flash = $this->session->get('customer_flash');
        if ($flash !== null) {
            $this->session->delete('customer_flash');
        }

        $this->app->render('customers/show.php', [
            'customer' => $customer,
            'orders' => $orders,
            'can_view_orders' => $this->authorization->allows('order.view_all', $role)
                || $this->authorization->allows('order.view_own', $role),
            'can_update' => $customer['deleted_at'] === null
                && $this->authorization->allows('customer.update', $role),
            'flash' => is_string($flash) ? $flash : null,
            'return_to' => $returnTo,
        ]);
    }

    private function safeReturnTo(string $url): string
    {
        if ((strpos($url, '/customers') === 0 || strpos($url, '/orders') === 0)
            && strpos($url, '//') !== 0 && strpos($url, "\r") === false && strpos($url, "\n") === false) {
            return $url;
        }
        return '/customers';
    }
}
