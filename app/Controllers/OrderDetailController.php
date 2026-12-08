<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Order;
use flight\Engine;

class OrderDetailController
{
    private Engine $app;
    private Order $order;

    public function __construct(Engine $app, Order $order)
    {
        $this->app = $app;
        $this->order = $order;
    }

    public function show(int $id): void
    {
        $order = $this->order->findDetail($id);
        if ($order === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        // One joined query loads all lines and product/category information.
        $lines = $this->order->linesWithProducts($id);
        $history = $this->order->statusHistory($id);
        $returnTo = (string) ($this->app->request()->query->return ?? '/orders');
        if (!$this->isLocalListUrl($returnTo)) {
            $returnTo = '/orders';
        }

        $this->app->render('orders/show.php', [
            'order' => $order,
            'lines' => $lines,
            'history' => $history,
            'return_to' => $returnTo,
        ]);
    }

    private function isLocalListUrl(string $url): bool
    {
        return (strpos($url, '/orders') === 0 || strpos($url, '/customers') === 0)
            && strpos($url, '//') !== 0 && strpos($url, "\r") === false && strpos($url, "\n") === false;
    }
}
