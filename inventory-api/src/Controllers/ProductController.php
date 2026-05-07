<?php

namespace Controllers;

use Core\Response;
use Models\Product;

class ProductController
{
    private Product $product;

    public function __construct()
    {
        $this->product = new Product();
    }

    /**
     * GET /products
     */
    public function index(): void
    {
        $products = $this->product->findAll();
        Response::success($products);
    }

    /**
     * GET /products/{id}
     */
    public function show(array $params): void
    {
        $id      = $this->resolveId($params['id'] ?? null);
        $product = $this->product->findById($id);

        if (!$product) {
            Response::notFound("Product with id $id not found");
        }

        Response::success($product);
    }

    /**
     * POST /products
     */
    public function store(): void
    {
        $body   = $this->parseJsonBody();
        $errors = $this->validateProductFields($body, true);

        if (!empty($errors)) {
            Response::unprocessable('Validation failed', $errors);
        }

        // Duplicate SKU check
        if ($this->product->findBySku($body['sku'])) {
            Response::unprocessable('Validation failed', ['sku' => 'SKU already exists']);
        }

        $created = $this->product->create(
            trim($body['name']),
            trim($body['sku']),
            (float) $body['price']
        );

        Response::created($created);
    }

    /**
     * PUT /products/{id}
     */
    public function update(array $params): void
    {
        $id = $this->resolveId($params['id'] ?? null);

        if (!$this->product->findById($id)) {
            Response::notFound("Product with id $id not found");
        }

        $body   = $this->parseJsonBody();
        $errors = $this->validateProductFields($body, false);

        if (!empty($errors)) {
            Response::unprocessable('Validation failed', $errors);
        }

        // If SKU is being changed, check for duplicates
        if (isset($body['sku'])) {
            $existing = $this->product->findBySku($body['sku']);
            if ($existing && (int) $existing['id'] !== $id) {
                Response::unprocessable('Validation failed', ['sku' => 'SKU already exists']);
            }
        }

        $normalised = [];
        if (isset($body['name']))  $normalised['name']  = trim($body['name']);
        if (isset($body['sku']))   $normalised['sku']   = trim($body['sku']);
        if (isset($body['price'])) $normalised['price'] = (float) $body['price'];

        $updated = $this->product->update($id, $normalised);
        Response::success($updated);
    }

    /**
     * DELETE /products/{id}
     */
    public function destroy(array $params): void
    {
        $id = $this->resolveId($params['id'] ?? null);

        if (!$this->product->findById($id)) {
            Response::notFound("Product with id $id not found");
        }

        $this->product->delete($id);
        Response::noContent();
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function resolveId(mixed $raw): int
    {
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            Response::error('Invalid product id', 400);
        }
        return (int) $id;
    }

    private function parseJsonBody(): array
    {
        $raw  = file_get_contents('php://input');
        $data = json_decode($raw, true);

        if (!is_array($data)) {
            Response::error('Request body must be valid JSON', 400);
        }

        return $data;
    }

    /**
     * Validate product fields.
     *
     * @param bool $requireAll  When true (POST), all fields are required.
     *                          When false (PUT), only provided fields are validated.
     */
    private function validateProductFields(array $body, bool $requireAll): array
    {
        $errors = [];

        if ($requireAll || array_key_exists('name', $body)) {
            if (empty($body['name']) || !is_string($body['name'])) {
                $errors['name'] = 'Name is required and must be a non-empty string';
            } elseif (strlen(trim($body['name'])) > 255) {
                $errors['name'] = 'Name must not exceed 255 characters';
            }
        }

        if ($requireAll || array_key_exists('sku', $body)) {
            if (empty($body['sku']) || !is_string($body['sku'])) {
                $errors['sku'] = 'SKU is required and must be a non-empty string';
            } elseif (!preg_match('/^[A-Za-z0-9\-_]+$/', $body['sku'])) {
                $errors['sku'] = 'SKU may only contain letters, numbers, hyphens, and underscores';
            } elseif (strlen($body['sku']) > 100) {
                $errors['sku'] = 'SKU must not exceed 100 characters';
            }
        }

        if ($requireAll || array_key_exists('price', $body)) {
            if (!isset($body['price']) || !is_numeric($body['price'])) {
                $errors['price'] = 'Price is required and must be a number';
            } elseif ((float) $body['price'] < 0) {
                $errors['price'] = 'Price must be zero or greater';
            }
        }

        return $errors;
    }
}
