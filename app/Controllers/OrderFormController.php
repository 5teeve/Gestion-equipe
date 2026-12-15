<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Order;
use DateTimeImmutable;
use flight\Engine;
use flight\Session;

class OrderFormController
{
    private Engine $app;
    private Order $order;
    private Session $session;

    public function __construct(Engine $app, Order $order, Session $session)
    {
        $this->app = $app;
        $this->order = $order;
        $this->session = $session;
    }

    public function create(): void
    {
        $this->renderForm([], $this->order->customers(), [
            'customer_id' => '',
            'date_commande' => date('Y-m-d'),
            'lines' => [['product_id' => '', 'quantity' => '1']],
        ], $this->safeReturnTo($this->scalarString($this->app->request()->query->return ?? '/orders')));
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $returnTo = $this->safeReturnTo($this->scalarString($data->return_to ?? '/orders'));
        $rawCustomerId = $this->scalarString($data->customer_id ?? '');
        $rawDate = trim($this->scalarString($data->date_commande ?? ''));
        $submissionKey = $this->scalarString($data->submission_key ?? '');
        $customerId = filter_var($rawCustomerId, FILTER_VALIDATE_INT);
        $errors = [];
        if (preg_match('/^[a-f0-9]{64}$/', $submissionKey) !== 1) {
            $errors['form'] = 'Le formulaire a expiré. Rechargez la page avant de réessayer.';
            $submissionKey = null;
        }
        $customers = $this->order->customers();
        $customerIds = array_map(static function (array $customer): int {
            return (int) $customer['id'];
        }, $customers);
        if (!is_int($customerId) || !in_array($customerId, $customerIds, true)) {
            $errors['customer_id'] = 'Choisissez un client actif.';
        }

        if (!$this->validDate($rawDate)) {
            $errors['date_commande'] = 'Saisissez une date valide au format jour/mois/année.';
        }

        $rawLines = $data->lines ?? [];
        $oldLines = [];
        $validLines = [];
        if (!is_array($rawLines)) {
            $rawLines = [];
            $errors['form'] = 'Les lignes de commande sont invalides.';
        }
        if (count($rawLines) > 30) {
            $errors['form'] = 'Une commande ne peut pas dépasser 30 lignes.';
        }
        foreach (array_slice($rawLines, 0, 30, true) as $index => $rawLine) {
            $line = is_array($rawLine) ? $rawLine : [];
            $productIdValue = $this->scalarString($line['product_id'] ?? '');
            $quantityValue = trim($this->scalarString($line['quantity'] ?? ''));
            $oldLines[] = ['product_id' => $productIdValue, 'quantity' => $quantityValue];
            $lineIndex = count($oldLines) - 1;
            $productId = filter_var($productIdValue, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantityValue, FILTER_VALIDATE_INT);
            if (!is_int($productId) || $productId < 1) {
                $errors['lines.' . $lineIndex . '.product_id'] = 'Choisissez un produit.';
            }
            if ($quantityValue === '' || !is_int($quantity)) {
                $errors['lines.' . $lineIndex . '.quantity'] = 'Saisissez une quantité entière.';
            } elseif ($quantity < 1) {
                $errors['lines.' . $lineIndex . '.quantity'] = 'La quantité doit être au moins égale à 1.';
            }
            if (is_int($productId) && $productId > 0 && is_int($quantity) && $quantity > 0) {
                $validLines[] = ['product_id' => $productId, 'quantity' => $quantity];
            }
        }
        if ($oldLines === []) {
            $errors['lines'] = 'Ajoutez au moins une ligne à la commande.';
            $oldLines = [['product_id' => '', 'quantity' => '1']];
        }
        if (count($validLines) !== count($oldLines) && !isset($errors['lines'])) {
            $errors['form'] = 'Corrigez les lignes signalées avant d’enregistrer.';
        }

        $csrfToken = $this->session->get('csrf_token');
        $submittedToken = $data->csrf_token ?? null;
        $csrfValid = is_string($csrfToken) && is_string($submittedToken)
            && hash_equals($csrfToken, $submittedToken);
        if (!$csrfValid) {
            $errors['form'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->response()->status(403);
        }

        $old = [
            'customer_id' => $rawCustomerId,
            'date_commande' => $rawDate,
            'lines' => $oldLines,
        ];
        if ($errors) {
            if ($csrfValid) {
                $this->app->response()->status(422);
            }
            $this->renderForm($errors, $customers, $old, $returnTo, $submissionKey);
            return;
        }

        $result = $this->order->createOrder(
            (int) $customerId,
            (int) $this->session->get('user_id'),
            $rawDate . ' 00:00:00',
            $validLines,
            $submissionKey
        );
        if (isset($result['errors'])) {
            $this->app->response()->status(422);
            $this->renderForm($result['errors'], $customers, $old, $returnTo, $submissionKey);
            return;
        }

        $orderId = (int) ($result['order_id'] ?? 0);
        $this->session->set('order_flash', 'Commande enregistrée. Total calculé côté serveur.');
        $this->app->redirect('/orders/' . $orderId . '?return=' . rawurlencode($returnTo));
    }

    /**
     * @param array<string, string> $errors
     * @param array<int, array{id: int, nom: string}> $customers
     * @param array{customer_id: string, date_commande: string, lines: array<int, array{product_id: string, quantity: string}>} $old
     */
    private function renderForm(
        array $errors,
        array $customers,
        array $old,
        string $returnTo,
        ?string $submissionKey = null
    ): void
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        $this->app->render('orders/form.php', [
            'customers' => $customers,
            'products' => $this->order->availableProducts(),
            'errors' => $errors,
            'old' => $old,
            'csrf_token' => $token,
            'return_to' => $returnTo,
            'submission_key' => $submissionKey ?? bin2hex(random_bytes(32)),
        ]);
    }

    private function validDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $dateErrors = DateTimeImmutable::getLastErrors();
        return $date !== false
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    /** @param mixed $value */
    private function scalarString($value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function safeReturnTo(string $url): string
    {
        if (strpos($url, '/orders') === 0 && strpos($url, '//') !== 0
            && strpos($url, "\r") === false && strpos($url, "\n") === false) {
            return $url;
        }
        return '/orders';
    }
}
