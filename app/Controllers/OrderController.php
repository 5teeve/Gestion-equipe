<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Order;
use DateTimeImmutable;
use flight\Engine;

class OrderController
{
    private Engine $app;
    private Order $order;

    public function __construct(Engine $app, Order $order)
    {
        $this->app = $app;
        $this->order = $order;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $search = trim((string) ($query->q ?? ''));
        $statusId = max(0, (int) ($query->status ?? 0));
        $customerId = max(0, (int) ($query->customer ?? 0));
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
        if (!in_array($deleted, ['active', 'deleted', 'all'], true)) {
            $deleted = 'active';
        }
        $sort = (string) ($query->sort ?? 'date');
        $direction = strtolower((string) ($query->dir ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $page = max(1, (int) ($query->page ?? 1));
        $perPage = (int) ($query->per_page ?? 10);
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $result = $this->order->paginate($page, $perPage, $search, $statusId, $customerId, $from, $to, $sort, $direction, $deleted);
        $pages = max(1, (int) ceil($result['total'] / $perPage));
        if ($page > $pages) {
            $page = $pages;
            $result = $this->order->paginate($page, $perPage, $search, $statusId, $customerId, $from, $to, $sort, $direction, $deleted);
        }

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
            'sort' => $sort,
            'direction' => $direction,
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
