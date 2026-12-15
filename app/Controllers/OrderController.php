<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Order;
use App\Utils\RoleAuthorization;
use DateTimeImmutable;
use flight\Engine;
use flight\Session;

class OrderController
{
    private Engine $app;
    private Order $order;
    private Session $session;
    private RoleAuthorization $authorization;

    public function __construct(Engine $app, Order $order, Session $session, RoleAuthorization $authorization)
    {
        $this->app = $app;
        $this->order = $order;
        $this->session = $session;
        $this->authorization = $authorization;
    }

    public function index(): void
    {
        $role = (string) $this->session->get('role');
        $query = $this->app->request()->query;
        $search = trim((string) ($query->q ?? ''));
        $statusId = max(0, (int) ($query->status ?? 0));
        $customerId = max(0, (int) ($query->customer ?? 0));
        $overdue = (string) ($query->overdue ?? '') === '1';
        $overdueCutoff = $overdue
            ? (new DateTimeImmutable('now'))->modify('-7 days')->format('Y-m-d H:i:s')
            : null;
        if ($overdue) {
            $statusId = 0;
        }
        $rawFrom = (string) ($query->from ?? '');
        $rawTo = (string) ($query->to ?? '');
        $from = $this->dateValue($rawFrom);
        $to = $this->dateValue($rawTo);
        $filterNotice = '';
        if (($rawFrom !== '' && $from === '') || ($rawTo !== '' && $to === '')) {
            $filterNotice = 'Une date saisie est invalide; elle a été ignorée.';
        }
        if ($from !== '' && $to !== '' && $from > $to) {
            $from = '';
            $to = '';
            $filterNotice = 'La date de début doit précéder la date de fin. Les dates ont été ignorées.';
        }
        $deleted = (string) ($query->deleted ?? 'active');
        if ($overdue) {
            $deleted = 'active';
        }
        if (!in_array($deleted, ['active', 'deleted', 'all'], true)
            || !$this->authorization->allows('order.restore', $role)) {
            $deleted = 'active';
        }
        $sort = (string) ($query->sort ?? 'date');
        $direction = strtolower((string) ($query->dir ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $page = max(1, (int) ($query->page ?? 1));
        $perPage = (int) ($query->per_page ?? 10);
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $result = $this->order->paginate([
            'page' => $page,
            'per_page' => $perPage,
            'search' => $search,
            'status_id' => $statusId,
            'customer_id' => $customerId,
            'from' => $from,
            'to' => $to,
            'deleted' => $deleted,
            'sort' => $sort,
            'direction' => $direction,
            'overdue_cutoff' => $overdueCutoff,
        ]);
        $page = $result['page'];
        $pages = max(1, (int) ceil($result['total'] / $perPage));

        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        $flash = (string) ($this->session->get('order_flash') ?? '');
        $this->session->delete('order_flash');
        $this->app->render('orders/index.php', [
            'orders' => $result['items'],
            'statuses' => $this->order->statuses(),
            'customers' => $this->order->customers(),
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
            'search' => $search,
            'status_id' => $statusId,
            'customer_id' => $customerId,
            'date_from' => $from,
            'date_to' => $to,
            'filter_notice' => $filterNotice,
            'deleted' => $deleted,
            'overdue' => $overdue,
            'sort' => $sort,
            'direction' => $direction,
            'csrf_token' => $token,
            'flash' => $flash,
            'can_delete' => $this->authorization->allows('order.delete', $role),
            'can_restore' => $this->authorization->allows('order.restore', $role),
            'can_force_delete' => $this->authorization->allows('order.force_delete', $role),
        ]);
    }

    private function dateValue(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return '';
        }
        return $date->format('Y-m-d') === $value ? $value : '';
    }
}
