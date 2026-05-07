<?php

namespace Models;

use Core\Database;
use PDO;

class Product
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, name, sku, price, created_at FROM products ORDER BY id ASC'
        );
        return $stmt->fetchAll();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, sku, price, created_at FROM products WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function findBySku(string $sku): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, sku, price, created_at FROM products WHERE sku = :sku'
        );
        $stmt->execute([':sku' => $sku]);
        return $stmt->fetch();
    }

    public function create(string $name, string $sku, float $price): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (name, sku, price) VALUES (:name, :sku, :price)'
        );
        $stmt->execute([
            ':name'  => $name,
            ':sku'   => $sku,
            ':price' => $price,
        ]);

        $id = (int) $this->db->lastInsertId();
        return $this->findById($id);
    }

    public function update(int $id, array $fields): array|false
    {
        $allowed = ['name', 'sku', 'price'];
        $setClauses = [];
        $params = [':id' => $id];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $fields)) {
                $setClauses[] = "$field = :$field";
                $params[":$field"] = $fields[$field];
            }
        }

        if (empty($setClauses)) {
            return $this->findById($id);
        }

        $sql  = 'UPDATE products SET ' . implode(', ', $setClauses) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
