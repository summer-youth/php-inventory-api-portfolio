<?php

namespace Controllers;

use Core\Response;
use Models\Inventory;
use Models\Product;
use RuntimeException;

class InventoryController
{
    private Inventory $inventory;
    private Product   $product;

    public function __construct()
    {
        $this->inventory = new Inventory();
        $this->product   = new Product();
    }

    /**
     * GET /products/{id}/inventory
     */
    public function show(array $params): void
    {
        $productId = $this->resolveProductId($params['id'] ?? null);
        $this->requireProduct($productId);

        $inventory = $this->inventory->findByProductId($productId);

        if (!$inventory) {
            // Product exists but no inventory record yet — treat as zero stock
            $inventory = [
                'product_id' => $productId,
                'quantity'   => 0,
                'updated_at' => null,
            ];
        }

        Response::success($inventory);
    }

    /**
     * PUT /products/{id}/inventory
     *
     * Body: { "change": <int>, "reason": <string (optional)> }
     */
    public function update(array $params): void
    {
        $productId = $this->resolveProductId($params['id'] ?? null);
        $this->requireProduct($productId);

        $body   = $this->parseJsonBody();
        $errors = $this->validateAdjustmentBody($body);

        if (!empty($errors)) {
            Response::unprocessable('Validation failed', $errors);
        }

        $change = (int) $body['change'];
        $reason = isset($body['reason']) ? trim((string) $body['reason']) : '';

        try {
            $updated = $this->inventory->adjustStock($productId, $change, $reason);
            Response::success($updated);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'Insufficient stock') {
                Response::unprocessable('Insufficient stock');
            }
            // Re-throw unexpected errors
            throw $e;
        }
    }

    /**
     * GET /products/{id}/inventory/history
     */
    public function history(array $params): void
    {
        $productId = $this->resolveProductId($params['id'] ?? null);
        $this->requireProduct($productId);

        $logs = $this->inventory->getHistory($productId);
        Response::success($logs);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function resolveProductId(mixed $raw): int
    {
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            Response::error('Invalid product id', 400);
        }
        return (int) $id;
    }

    private function requireProduct(int $productId): void
    {
        if (!$this->product->findById($productId)) {
            Response::notFound("Product with id $productId not found");
        }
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

    private function validateAdjustmentBody(array $body): array
    {
        $errors = [];

        if (!array_key_exists('change', $body)) {
            $errors['change'] = 'The change field is required';
        } elseif (!is_int($body['change']) && !(is_numeric($body['change']) && floor($body['change']) == $body['change'])) {
            $errors['change'] = 'The change field must be a whole number (positive to add stock, negative to remove)';
        } elseif ((int) $body['change'] === 0) {
            $errors['change'] = 'The change field must not be zero';
        }

        if (isset($body['reason']) && !is_string($body['reason'])) {
            $errors['reason'] = 'Reason must be a string';
        }

        if (isset($body['reason']) && strlen($body['reason']) > 500) {
            $errors['reason'] = 'Reason must not exceed 500 characters';
        }

        return $errors;
    }
}
