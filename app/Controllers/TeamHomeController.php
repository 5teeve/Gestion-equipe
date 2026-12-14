<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Models\Order;
use App\Models\Product;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class TeamHomeController
{
    private Engine $app;
    private Session $session;
    private User $user;
    private SimplePdo $db;
    private Product $product;
    private Order $order;

    public function __construct(Engine $app, Session $session, User $user, SimplePdo $db, Product $product, Order $order)
    {
        $this->app = $app;
        $this->session = $session;
        $this->user = $user;
        $this->db = $db;
        $this->product = $product;
        $this->order = $order;
    }

    public function index(): void
    {
        $user = $this->user->findById((int) $this->session->get('user_id'));
        if ($user === null) {
            $this->session->clear()->regenerate(true);
            $this->app->redirect('/login');
            return;
        }

        $query = $this->app->request()->query;
        $explicitPeriod = isset($query->period) && (string) $query->period !== '';
        $period = $explicitPeriod ? (string) $query->period : 'month';
        if (!in_array($period, ['month', '3months', '6months', 'year', 'custom'], true)) {
            $period = 'month';
        }
        $today = new DateTimeImmutable('today');
        $to = $today->format('Y-m-d');
        $from = $today->modify('first day of this month')->format('Y-m-d');
        if ($period === '3months') {
            $from = $today->modify('first day of -2 months')->format('Y-m-d');
        } elseif ($period === '6months') {
            $from = $today->modify('first day of -5 months')->format('Y-m-d');
        } elseif ($period === 'year') {
            $from = $today->modify('first day of january')->format('Y-m-d');
        } elseif ($period === 'custom') {
            $rawFrom = (string) ($query->from ?? '');
            $rawTo = (string) ($query->to ?? '');
            $parsedFrom = DateTimeImmutable::createFromFormat('!Y-m-d', $rawFrom);
            $parsedTo = DateTimeImmutable::createFromFormat('!Y-m-d', $rawTo);
            if ($parsedFrom !== false && $parsedFrom->format('Y-m-d') === $rawFrom) {
                $from = $rawFrom;
            }
            if ($parsedTo !== false && $parsedTo->format('Y-m-d') === $rawTo) {
                $to = $rawTo;
            }
            if ($from > $to) {
                $from = $to;
            }
        }

        $toExclusive = (new DateTimeImmutable($to))->modify('+1 day');
        $orderTotals = $this->orderStats($from, $toExclusive);
        if (!$explicitPeriod && $orderTotals['total'] === 0) {
            $yearFrom = $today->modify('first day of january')->format('Y-m-d');
            $yearTotals = $this->orderStats($yearFrom, $toExclusive);
            if ($yearTotals['total'] > 0) {
                $period = 'year';
                $from = $yearFrom;
                $orderTotals = $yearTotals;
            }
        }

        $fromDate = new DateTimeImmutable($from);

        $customers = $this->db->prepare(
            'SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND created_at >= :from AND created_at < :to'
        );
        $customers->execute([':from' => $from . ' 00:00:00', ':to' => $toExclusive->format('Y-m-d') . ' 00:00:00']);
        $newCustomers = (int) $customers->fetchColumn();

        $stockProducts = $this->product->lowStockProducts(Product::LOW_STOCK_THRESHOLD);
        $overdueCutoff = (new DateTimeImmutable('now'))->modify('-7 days')->format('Y-m-d H:i:s');
        $overdueOrderCount = $this->order->overdueCount($overdueCutoff);

        $chartStart = $fromDate->modify('first day of this month');
        $chartEnd = (new DateTimeImmutable($to))->modify('first day of next month');
        $revenueByMonth = [];
        while ($chartStart < $chartEnd) {
            $key = $chartStart->format('Y-m');
            $revenueByMonth[$key] = ['label' => $chartStart->format('M y'), 'value' => 0.0];
            $chartStart = $chartStart->modify('+1 month');
        }
        $monthly = $this->db->prepare(
            'SELECT date_commande, total FROM orders
             WHERE deleted_at IS NULL AND date_commande >= :from AND date_commande < :to'
        );
        $monthly->execute([':from' => $from . ' 00:00:00', ':to' => $toExclusive->format('Y-m-d') . ' 00:00:00']);
        foreach ($monthly->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $key = (new DateTimeImmutable((string) $row['date_commande']))->format('Y-m');
            if (isset($revenueByMonth[$key])) {
                $revenueByMonth[$key]['value'] += (float) $row['total'];
            }
        }
        $maxRevenue = max(array_merge([1.0], array_column($revenueByMonth, 'value')));
        foreach ($revenueByMonth as &$month) {
            $month['height'] = (int) round($month['value'] / $maxRevenue * 100);
        }
        unset($month);

        $statusQuery = $this->db->prepare(
            'SELECT s.val AS label, COUNT(*) AS total FROM orders o
             INNER JOIN statut s ON s.id = o.id_statut
             WHERE o.deleted_at IS NULL AND o.date_commande >= :from AND o.date_commande < :to
             GROUP BY s.id, s.val ORDER BY s.id'
        );
        $statusQuery->execute([':from' => $from . ' 00:00:00', ':to' => $toExclusive->format('Y-m-d') . ' 00:00:00']);
        $statusTotals = $statusQuery->fetchAll(\PDO::FETCH_ASSOC);

        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        $this->app->render('home.php', [
            'user' => $user,
            'csrf_token' => $token,
            'period' => $period,
            'date_from' => $from,
            'date_to' => $to,
            'updated_at' => (new DateTimeImmutable())->format('d/m/Y H:i'),
            'revenue' => (float) $orderTotals['revenue'],
            'order_count' => (int) $orderTotals['total'],
            'new_customers' => $newCustomers,
            'stock_products' => $stockProducts,
            'stock_threshold' => Product::LOW_STOCK_THRESHOLD,
            'overdue_order_count' => $overdueOrderCount,
            'overdue_cutoff' => $overdueCutoff,
            'revenue_months' => array_values($revenueByMonth),
            'status_totals' => $statusTotals,
        ]);
    }

    /**
     * @return array{total: int, revenue: float}
     */
    private function orderStats(string $from, DateTimeImmutable $toExclusive): array
    {
        $orders = $this->db->prepare(
            'SELECT COUNT(*) AS total, COALESCE(SUM(o.total), 0) AS revenue
             FROM orders o WHERE o.deleted_at IS NULL AND o.date_commande >= :from AND o.date_commande < :to'
        );
        $orders->execute([':from' => $from . ' 00:00:00', ':to' => $toExclusive->format('Y-m-d') . ' 00:00:00']);
        $row = $orders->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return ['total' => 0, 'revenue' => 0.0];
        }

        return [
            'total' => (int) ($row['total'] ?? 0),
            'revenue' => (float) ($row['revenue'] ?? 0.0),
        ];
    }
}
