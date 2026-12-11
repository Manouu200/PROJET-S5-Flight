<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Category;
use App\Model\Product;
use flight\database\SimplePdo;
use flight\util\Collection;

class MenuService
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** @return list<array<string, mixed>> */
    public function categories(): array
    {
        return $this->normalizeRows($this->db->fetchAll(
            'SELECT id_category, name, description FROM CATEGORY ORDER BY name ASC'
        ));
    }

    /** @return list<array<string, mixed>> */
    public function products(): array
    {
        return $this->normalizeRows($this->db->fetchAll(
            'SELECT p.id_product, p.name, p.description, p.price, p.image,
                    p.is_available, p.id_category, c.name AS category_name
             FROM PRODUCT p
             LEFT JOIN CATEGORY c ON c.id_category = p.id_category
             ORDER BY c.name ASC, p.name ASC'
        ));
    }

    /** @return array<string, mixed>|null */
    public function product(int $productId): ?array
    {
        $products = $this->normalizeRows($this->db->fetchAll(
            'SELECT p.id_product, p.name, p.description, p.price, p.image,
                    p.is_available, p.id_category, c.name AS category_name
             FROM PRODUCT p
             LEFT JOIN CATEGORY c ON c.id_category = p.id_category
             WHERE p.id_product = ?',
            [$productId]
        ));

        return $products[0] ?? null;
    }

    public function categoryExists(int $categoryId): bool
    {
        $category = (new Category($this->db))->find($categoryId);
        return $category instanceof Category && $category->isHydrated();
    }

    public function createProduct(
        string $name,
        string $description,
        float $price,
        string $image,
        int $categoryId
    ): void {
        $product = new Product($this->db);
        $product->copyFrom([
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'image' => $image,
            'is_available' => 1,
            'id_category' => $categoryId,
        ]);
        $product->insert();
    }

    public function updateProduct(int $productId, float $price, int $categoryId): bool
    {
        $product = (new Product($this->db))->find($productId);
        if (!$product instanceof Product || !$product->isHydrated()) {
            return false;
        }

        $product->copyFrom([
            'price' => $price,
            'id_category' => $categoryId,
        ]);
        $product->update();
        return true;
    }

    public function deleteProduct(int $productId): ?bool
    {
        $product = (new Product($this->db))->find($productId);
        if (!$product instanceof Product || !$product->isHydrated()) {
            return null;
        }

        $lineCount = (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM ORDER_LINE WHERE id_product = ?',
            [$productId]
        )->fetchColumn();
        if ($lineCount > 0) {
            return false;
        }

        return $product->delete();
    }

    /**
     * @param array<int, Collection|array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function normalizeRows(array $rows): array
    {
        $normalized = [];
        foreach ($rows as $row) {
            if ($row instanceof Collection) {
                $values = $row->jsonSerialize();
                if (is_array($values)) {
                    $normalized[] = $values;
                }
            } elseif (is_array($row)) {
                $normalized[] = $row;
            }
        }

        return $normalized;
    }
}
