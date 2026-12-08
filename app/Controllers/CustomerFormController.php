<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Customer;
use flight\Engine;
use flight\Session;

class CustomerFormController
{
    private Engine $app;
    private Customer $customer;
    private Session $session;

    public function __construct(Engine $app, Customer $customer, Session $session)
    {
        $this->app = $app;
        $this->customer = $customer;
        $this->session = $session;
    }

    public function create(): void
    {
        $returnTo = $this->safeReturnTo((string) ($this->app->request()->query->return ?? '/customers'));
        $this->renderForm('create', null, [], [], $returnTo);
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function edit(int $id): void
    {
        $customer = $this->customer->findDetail($id);
        if ($customer === null || $customer['deleted_at'] !== null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $returnTo = $this->safeReturnTo((string) ($this->app->request()->query->return ?? '/customers'));
        $this->renderForm('edit', $customer, [], [], $returnTo);
    }

    public function update(int $id): void
    {
        $this->save($id);
    }

    /** @param int|null $id */
    private function save($id): void
    {
        $data = $this->app->request()->data;
        $returnTo = $this->safeReturnTo((string) ($data->return_to ?? '/customers'));
        $customer = $id === null ? null : $this->customer->findDetail((int) $id);
        if ($id !== null && ($customer === null || $customer['deleted_at'] !== null)) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $old = [
            'nom' => trim((string) ($data->nom ?? '')),
            'telephone' => trim((string) ($data->telephone ?? '')),
            'email' => mb_strtolower(trim((string) ($data->email ?? ''))),
            'adresse' => trim((string) ($data->adresse ?? '')),
        ];
        $errors = [];
        $csrfToken = $this->session->get('csrf_token');
        $submittedToken = $data->csrf_token ?? null;
        if (!is_string($csrfToken) || !is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
            $errors['form'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->response()->status(403);
        } else {
            if ($old['nom'] === '' || mb_strlen($old['nom']) > 255) {
                $errors['nom'] = 'Le nom est obligatoire (255 caractères maximum).';
            }
            if (mb_strlen($old['telephone']) > 50) {
                $errors['telephone'] = 'Le téléphone ne peut pas dépasser 50 caractères.';
            }
            if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Saisissez une adresse e-mail valide.';
            } elseif (mb_strlen($old['email']) > 255) {
                $errors['email'] = 'L’adresse e-mail ne peut pas dépasser 255 caractères.';
            }
            if (mb_strlen($old['adresse']) > 5000) {
                $errors['adresse'] = 'L’adresse ne peut pas dépasser 5 000 caractères.';
            }
        }

        if ($errors) {
            if (!isset($errors['form'])) {
                $this->app->response()->status(422);
            }
            $this->renderForm($id === null ? 'create' : 'edit', $customer, $errors, $old, $returnTo);
            return;
        }

        $values = [
            'nom' => $old['nom'],
            'telephone' => $old['telephone'] === '' ? null : $old['telephone'],
            'email' => $old['email'] === '' ? null : $old['email'],
            'adresse' => $old['adresse'] === '' ? null : $old['adresse'],
        ];
        $customerId = $id === null
            ? $this->customer->createCustomer($values)
            : (int) $id;
        if ($id !== null && !$this->customer->updateCustomer((int) $id, $values)) {
            $this->app->response()->status(422);
            $errors['form'] = 'Les modifications n’ont pas pu être enregistrées.';
            $this->renderForm('edit', $customer, $errors, $old, $returnTo);
            return;
        }

        $this->session->set('customer_flash', $id === null ? 'Client créé.' : 'Client mis à jour.');
        $this->app->redirect('/customers/' . $customerId . '?return=' . rawurlencode($returnTo));
    }

    /**
     * @param array<string, mixed>|null $customer
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderForm(string $mode, ?array $customer, array $errors, array $old, string $returnTo): void
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        $this->app->render('customers/form.php', [
            'mode' => $mode,
            'customer' => $customer,
            'errors' => $errors,
            'old' => $old,
            'csrf_token' => $token,
            'return_to' => $returnTo,
        ]);
    }

    private function safeReturnTo(string $url): string
    {
        if (strpos($url, '/customers') === 0 && strpos($url, '//') !== 0
            && strpos($url, "\r") === false && strpos($url, "\n") === false) {
            return $url;
        }
        return '/customers';
    }
}
