<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class TeamHomeController
{
    private $app;
    private $session;
    private $user;
    private $db;

    public function __construct(Engine $app, Session $session, User $user, SimplePdo $db)
    {
        $this->app = $app;
        $this->session = $session;
        $this->user = $user;
        $this->db = $db;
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
        $period = (string) ($query->period ?? 'month');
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

        $fromDate = new DateTimeImmutable($from);
        $toExclusive = (new DateTimeImmutable($to))->modify('+1 day');
        $orders = $this->db->prepare(
            'SELECT COUNT(*) AS total, COALESCE(SUM(o.total), 0) AS revenue
             FROM orders o WHERE o.deleted_at IS NULL AND o.date_commande >= :from AND o.date_commande < :to'
        );
        $orders->execute([':from' => $from . ' 00:00:00', ':to' => $toExclusive->format('Y-m-d') . ' 00:00:00']);
        $orderTotals = $orders->fetch(\PDO::FETCH_ASSOC) ?: ['total' => 0, 'revenue' => 0];

        $customers = $this->db->prepare(
            'SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND created_at >= :from AND created_at < :to'
        );
        $customers->execute([':from' => $from . ' 00:00:00', ':to' => $toExclusive->format('Y-m-d') . ' 00:00:00']);
        $newCustomers = (int) $customers->fetchColumn();

        $lowStock = $this->db->query('SELECT id, nom, stock FROM products WHERE deleted_at IS NULL AND stock <= 5 ORDER BY stock, nom');
        $stockProducts = $lowStock === false ? [] : $lowStock->fetchAll(\PDO::FETCH_ASSOC);

        $chartStart = $fromDate->modify('first day of this month');
        $chartEnd = $toExclusive->modify('first day of this month');
        $revenueByMonth = [];
        while ($chartStart < $chartEnd) {
            $key = $chartStart->format('Y-m');
            $revenueByMonth[$key] = ['label' => $chartStart->format('M y'), 'value' => 0.0];
            $chartStart = $chartStart->modify('+1 month');
        }
        $monthly = $this->db->prepare(
            "SELECT strftime('%Y-%m', date_commande) AS month, COALESCE(SUM(total), 0) AS revenue
             FROM orders WHERE deleted_at IS NULL AND date_commande >= :from AND date_commande < :to
             GROUP BY strftime('%Y-%m', date_commande) ORDER BY month"
        );
        $monthly->execute([':from' => $from . ' 00:00:00', ':to' => $toExclusive->format('Y-m-d') . ' 00:00:00']);
        foreach ($monthly->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if (isset($revenueByMonth[$row['month']])) {
                $revenueByMonth[$row['month']]['value'] = (float) $row['revenue'];
            }
        }
        $maxRevenue = max(1, ...array_column($revenueByMonth, 'value'));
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
            'revenue_months' => array_values($revenueByMonth),
            'status_totals' => $statusTotals,
        ]);
    }
}
