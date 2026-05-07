<?php

namespace Models;

use Core\Database;
use PDO;
use PDOException;
use RuntimeException;

class Inventory
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get current inventory row for a product.
     * Returns ['product_id' => int, 'quantity' => int, 'updated_at' => string] or false.
     */
    public function findByProductId(int $productId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT product_id, quantity, updated_at FROM inventory WHERE product_id = :product_id'
        );
        $stmt->execute([':product_id' => $productId]);
        return $stmt->fetch();
    }

    /**
     * Adjust stock for a product by `change` units (positive = add, negative = remove).
     * Automatically logs the change in stock_logs.
     * Throws RuntimeException with "Insufficient stock" if quantity would go below 0.
     *
     * @throws RuntimeException
     */
    public function adjustStock(int $productId, int $change, string $reason = ''): array
    {
        $this->db->beginTransaction();

        try {
            // Lock the row to prevent race conditions
            $stmt = $this->db->prepare(
                'SELECT quantity FROM inventory WHERE product_id = :product_id FOR UPDATE'
            );
            $stmt->execute([':product_id' => $productId]);
            $row = $stmt->fetch();

            if ($row === false) {
                // First-time inventory record for this product
                if ($change < 0) {
                    $this->db->rollBack();
                    throw new RuntimeException('Insufficient stock');
                }
                $newQuantity = $change;
                $insertStmt  = $this->db->prepare(
                    'INSERT INTO inventory (product_id, quantity) VALUES (:product_id, :quantity)'
                );
                $insertStmt->execute([
                    ':product_id' => $productId,
                    ':quantity'   => $newQuantity,
                ]);
            } else {
                $newQuantity = (int) $row['quantity'] + $change;
                if ($newQuantity < 0) {
                    $this->db->rollBack();
                    throw new RuntimeException('Insufficient stock');
                }

                $updateStmt = $this->db->prepare(
                    'UPDATE inventory SET quantity = :quantity, updated_at = NOW() WHERE product_id = :product_id'
                );
                $updateStmt->execute([
                    ':quantity'   => $newQuantity,
                    ':product_id' => $productId,
                ]);
            }

            // Log the stock change
            $logStmt = $this->db->prepare(
                'INSERT INTO stock_logs (product_id, change, reason) VALUES (:product_id, :change, :reason)'
            );
            $logStmt->execute([
                ':product_id' => $productId,
                ':change'     => $change,
                ':reason'     => $reason,
            ]);

            $this->db->commit();

            return $this->findByProductId($productId);
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Retrieve the full stock movement history for a product.
     */
    public function getHistory(int $productId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, product_id, change, reason, created_at
               FROM stock_logs
              WHERE product_id = :product_id
              ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute([':product_id' => $productId]);
        return $stmt->fetchAll();
    }
}
