<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Product;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\Session;

class ProductDetailController
{
    private Engine $app;
    private Product $product;
    private RoleAuthorization $authorization;
    private Session $session;

    public function __construct(Engine $app, Product $product, RoleAuthorization $authorization, Session $session)
    {
        $this->app = $app;
        $this->product = $product;
        $this->authorization = $authorization;
        $this->session = $session;
    }

    public function show($id): void
    {
        $id = (int) $id;
        $product = $this->product->findDetail($id);
        if ($product === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }
        $this->render($product, [], [], $this->safeReturnTo((string) ($this->app->request()->query->return ?? '/products')));
    }

    /** @param mixed $id */
    public function update($id): void
    {
        $id = (int) $id;
        if (!$this->validCsrf($this->app->request()->data->csrf_token ?? null)) {
            $this->app->response()->status(403);
            $this->app->response()->write('Votre session a expiré.');
            return;
        }
        $product = $this->product->findDetail($id);
        if ($product === null || $product['deleted_at'] !== null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $name = trim((string) ($data->nom ?? ''));
        $categoryId = filter_var($data->category_id ?? null, FILTER_VALIDATE_INT);
        $priceValue = filter_var($data->prix ?? null, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($data->stock ?? null, FILTER_VALIDATE_INT);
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
        if (!is_float($priceValue) && !is_int($priceValue)) {
            $errors['prix'] = 'Saisissez un prix valide.';
        } elseif ($priceValue < 0) {
            $errors['prix'] = 'Le prix doit être supérieur ou égal à zéro.';
        }
        if (!is_int($stock) || $stock < 0) {
            $errors['stock'] = 'Le stock doit être un entier positif ou nul.';
        }

        $returnTo = $this->safeReturnTo((string) ($data->return_to ?? '/products'));
        if ($errors) {
            $this->app->response()->status(422);
            $this->render($product, $errors, [
                'nom' => $name,
                'category_id' => $categoryId,
                'prix' => $data->prix ?? '',
                'stock' => $data->stock ?? '',
            ], $returnTo);
            return;
        }

        $this->product->updateDetails($id, $name, (int) $categoryId, (float) $priceValue, (int) $stock);
        $this->session->set('product_flash', 'Produit mis à jour.');
        $this->app->redirect('/products/' . $id . '?return=' . rawurlencode($returnTo));
    }

    /** @param mixed $id */
    public function delete($id): void
    {
        $id = (int) $id;
        if (!$this->validCsrf($this->app->request()->data->csrf_token ?? null)) {
            $this->app->response()->status(403);
            $this->app->response()->write('Votre session a expiré.');
            return;
        }
        $product = $this->product->findDetail($id);
        if ($product === null || $product['deleted_at'] !== null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }
        $this->product->softDelete($id, (int) $this->session->get('user_id'));
        $this->session->set('product_flash', 'Produit déplacé dans la corbeille.');
        $this->app->redirect($this->safeReturnTo((string) ($this->app->request()->data->return_to ?? '/products')));
    }

    /** @param array<string, string> $errors
     *  @param array<string, mixed> $old
     *  @param array<string, mixed> $product
     */
    private function render(array $product, array $errors, array $old, string $returnTo): void
    {
        $role = (string) $this->session->get('role');
        $flash = (string) ($this->session->get('product_flash') ?? '');
        $this->session->delete('product_flash');
        $this->app->render('products/show.php', [
            'product' => $product,
            'categories' => $this->product->categories(),
            'can_manage' => $this->authorization->allows('catalog.manage', $role)
                && $product['deleted_at'] === null,
            'csrf_token' => $this->csrfToken(),
            'flash' => $flash,
            'errors' => $errors,
            'old' => $old,
            'return_to' => $returnTo,
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        return $token;
    }

    /** @param mixed $submitted */
    private function validCsrf($submitted): bool
    {
        $stored = $this->session->get('csrf_token');
        return is_string($submitted) && is_string($stored) && hash_equals($stored, $submitted);
    }

    private function safeReturnTo(string $url): string
    {
        if (strpos($url, '/products') === 0 && strpos($url, '//') !== 0
            && strpos($url, "\r") === false && strpos($url, "\n") === false) {
            return $url;
        }
        return '/products';
    }
}
