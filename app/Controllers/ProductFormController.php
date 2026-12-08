<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Product;
use flight\Engine;
use flight\Session;

class ProductFormController
{
    private Engine $app;
    private Product $product;
    private Session $session;

    public function __construct(Engine $app, Product $product, Session $session)
    {
        $this->app = $app;
        $this->product = $product;
        $this->session = $session;
    }

    public function create(): void
    {
        $this->renderForm('create', null, [], [], $this->safeReturnTo($this->scalarString($this->app->request()->query->return ?? '/products')));
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function edit(int $id): void
    {
        $product = $this->product->findDetail($id);
        if ($product === null || $product['deleted_at'] !== null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }
        $this->renderForm('edit', $product, [], [], $this->safeReturnTo($this->scalarString($this->app->request()->query->return ?? '/products')));
    }

    public function update(int $id): void
    {
        $this->save($id);
    }

    /** @param int|null $id */
    private function save($id): void
    {
        $data = $this->app->request()->data;
        $returnTo = $this->safeReturnTo($this->scalarString($data->return_to ?? '/products'));
        $product = $id === null ? null : $this->product->findDetail((int) $id);
        if ($id !== null && ($product === null || $product['deleted_at'] !== null)) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $name = trim($this->scalarString($data->nom ?? ''));
        $categoryValue = $this->scalarString($data->category_id ?? '');
        $priceValue = trim($this->scalarString($data->prix ?? ''));
        $stockValue = trim($this->scalarString($data->stock ?? ''));
        $categoryId = filter_var($categoryValue, FILTER_VALIDATE_INT);
        $price = filter_var($priceValue, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($stockValue, FILTER_VALIDATE_INT);
        $errors = [];

        if ($name === '' || mb_strlen($name) > 255) {
            $errors['nom'] = 'Le nom est obligatoire (255 caractères maximum).';
        }
        $categoryIds = array_map(static function (array $category): int {
            return (int) $category['id'];
        }, $this->product->categories());
        if (!is_int($categoryId) || !in_array($categoryId, $categoryIds, true)) {
            $errors['category_id'] = 'Choisissez une catégorie valide.';
        }
        if ($priceValue === '' || (!is_float($price) && !is_int($price))) {
            $errors['prix'] = 'Saisissez un prix valide.';
        } elseif ($price < 0) {
            $errors['prix'] = 'Le prix doit être supérieur ou égal à zéro.';
        }
        if ($stockValue === '' || !is_int($stock)) {
            $errors['stock'] = 'Saisissez un stock entier.';
        } elseif ($stock < 0) {
            $errors['stock'] = 'Le stock doit être un entier positif ou nul.';
        }

        $csrfToken = $this->session->get('csrf_token');
        $submittedToken = $data->csrf_token ?? null;
        if (!is_string($csrfToken) || !is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
            $errors['form'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->response()->status(403);
        }

        $old = [
            'nom' => $name,
            'category_id' => (string) $categoryValue,
            'prix' => $priceValue,
            'stock' => $stockValue,
        ];
        if ($errors) {
            if (!isset($errors['form'])) {
                $this->app->response()->status(422);
            }
            $this->renderForm($id === null ? 'create' : 'edit', $product, $errors, $old, $returnTo);
            return;
        }

        if ($id === null) {
            $productId = $this->product->createProduct($name, (int) $categoryId, (float) $price, (int) $stock);
        } else {
            $this->product->updateDetails((int) $id, $name, (int) $categoryId, (float) $price, (int) $stock);
            $productId = (int) $id;
        }
        $this->session->set('product_flash', $id === null ? 'Produit créé.' : 'Produit mis à jour.');
        $this->app->redirect('/products/' . $productId . '?return=' . rawurlencode($returnTo));
    }

    /**
     * @param array<string, mixed>|null $product
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderForm(string $mode, ?array $product, array $errors, array $old, string $returnTo): void
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        $this->app->render('products/form.php', [
            'mode' => $mode,
            'product' => $product,
            'categories' => $this->product->categories(),
            'errors' => $errors,
            'old' => $old,
            'csrf_token' => $token,
            'return_to' => $returnTo,
        ]);
    }

    private function safeReturnTo(string $url): string
    {
        if (strpos($url, '/products') === 0 && strpos($url, '//') !== 0
            && strpos($url, "\r") === false && strpos($url, "\n") === false) {
            return $url;
        }
        return '/products';
    }

    /** @param mixed $value */
    private function scalarString($value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
