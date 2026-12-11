<?php

declare(strict_types=1);

namespace App\Service;

use flight\database\SimplePdo;
use flight\util\Collection;

class OrderService
{
    /** @var SimplePdo */
    private $db;

    /** @var CustomerService */
    private $customers;

    public function __construct(SimplePdo $db, CustomerService $customers)
    {
        $this->db = $db;
        $this->customers = $customers;
    }

    /** @return list<array<string, mixed>> */
    public function availableProducts(): array
    {
        return $this->normalizeRows($this->db->fetchAll(
            'SELECT id_product, name, price FROM PRODUCT WHERE is_available = 1 ORDER BY id_product ASC'
        ));
    }

    /**
     * @param array<int|string, mixed> $submittedQuantities
     * @return array{errors: list<string>, order_id: int|null, total: float}
     */
    public function create(string $fullName, string $phone, string $address, array $submittedQuantities, int $userId): array
    {
        $fullName = trim($fullName);
        $phone = trim($phone);
        $address = trim($address);
        $errors = $this->validateCustomer($fullName, $phone, $userId);
        $lines = $this->validateLines($submittedQuantities);
        $errors = array_merge($errors, $lines['errors']);
        if ($errors !== []) {
            return ['errors' => $errors, 'order_id' => null, 'total' => 0.0];
        }

        $statusId = $this->statusId('draft');
        if ($statusId === null) {
            return ['errors' => ['Le statut de brouillon n’est pas configuré.'], 'order_id' => null, 'total' => 0.0];
        }

        $total = $lines['total'];
        $quantities = $lines['quantities'];
        $productsById = $lines['products'];

        $orderId = $this->db->transaction(function () use (
            $fullName,
            $phone,
            $address,
            $quantities,
            $productsById,
            $statusId,
            $total,
            $userId
        ): int {
            $customer = $this->customers->findByIdentity($fullName, $phone);
            if ($customer === null) {
                $customer = $this->customers->create($fullName, $phone, $address);
            } elseif ($address !== '' && trim((string) ($customer->address ?? '')) === '') {
                $this->customers->update((int) $customer->id_customer, (string) $customer->full_name, (string) ($customer->phone ?? ''), $address);
            }

            $this->db->runQuery(
                'INSERT INTO ORDERS (delivery_address, phone, total_amount, payment_status, id_customer, id_user, id_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$address, $phone, $total, 'pending', (int) $customer->id_customer, $userId, (int) $statusId]
            );
            $createdOrderId = (int) $this->db->lastInsertId();

            foreach ($quantities as $productId => $quantity) {
                $product = $productsById[$productId];
                $this->db->runQuery(
                    'INSERT INTO ORDER_LINE (id_order, id_product, quantity, unit_price) VALUES (?, ?, ?, ?)',
                    [$createdOrderId, $productId, $quantity, (float) $product['price']]
                );
            }

            $this->db->runQuery(
                'INSERT INTO ORDER_STATUS_HISTORY (comment, id_order, id_status, id_user) VALUES (?, ?, ?, ?)',
                ['Commande créée en brouillon', $createdOrderId, $statusId, $userId]
            );
            $this->db->runQuery(
                'INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user) VALUES (?, ?, ?, ?, ?)',
                ['create', 'ORDERS', (string) $createdOrderId, 'Commande téléphonique créée', $userId]
            );

            return $createdOrderId;
        });

        return ['errors' => [], 'order_id' => $orderId, 'total' => $total];
    }

    /**
     * @param string|null $statusFilter
     * @return list<array<string, mixed>>
     */
    public function ownOrders(int $userId, ?string $statusFilter = null): array
    {
        return $this->ordersForUser($userId, $statusFilter);
    }

    /**
     * @param string|null $statusFilter
     * @return list<array<string, mixed>>
     */
    public function allOrders(?string $statusFilter = null): array
    {
        return $this->ordersForUser(null, $statusFilter);
    }

    /** @return list<array<string, mixed>> */
    public function statuses(): array
    {
        return $this->normalizeRows($this->db->fetchAll(
            'SELECT id_status, label, sort_order FROM ORDER_STATUS ORDER BY sort_order ASC, id_status ASC'
        ));
    }

    /**
     * @return array{order: array<string, mixed>, lines: list<array<string, mixed>>, history: list<array<string, mixed>>}|null
     */
    public function detail(int $orderId, ?int $ownerId = null): ?array
    {
        $order = $this->findOrder($orderId, $ownerId);
        if ($order === null) {
            return null;
        }
        $lines = $this->normalizeRows($this->db->fetchAll(
            'SELECT l.id_product, p.name AS product_name, l.quantity, l.unit_price,
                    (l.quantity * l.unit_price) AS line_total
             FROM ORDER_LINE l INNER JOIN PRODUCT p ON p.id_product = l.id_product
             WHERE l.id_order = ? ORDER BY p.name ASC',
            [$orderId]
        ));
        $history = $this->normalizeRows($this->db->fetchAll(
            'SELECT h.changed_at, h.comment, s.label AS status, u.full_name AS author
             FROM ORDER_STATUS_HISTORY h
             INNER JOIN ORDER_STATUS s ON s.id_status = h.id_status
             LEFT JOIN USERS u ON u.id_user = h.id_user
             WHERE h.id_order = ? ORDER BY h.changed_at ASC, h.id_history ASC',
            [$orderId]
        ));
        return ['order' => $order, 'lines' => $lines, 'history' => $history];
    }

    /**
     * @param array<int|string, mixed> $submittedQuantities
     * @return array{errors: list<string>, total: float}
     */
    public function updateOwnOrder(
        int $orderId,
        int $userId,
        string $fullName,
        string $phone,
        string $address,
        array $submittedQuantities
    ): array {
        $fullName = trim($fullName);
        $phone = trim($phone);
        $address = trim($address);
        $errors = $this->validateCustomer($fullName, $phone, $userId);
        $lines = $this->validateLines($submittedQuantities);
        $errors = array_merge($errors, $lines['errors']);
        if ($errors !== []) {
            return ['errors' => $errors, 'total' => 0.0];
        }

        $order = $this->findOrder($orderId, $userId);
        if ($order === null) {
            return ['errors' => ['Commande introuvable.'], 'total' => 0.0];
        }
        if (($order['status'] ?? '') !== 'draft') {
            return ['errors' => ['Seule une commande en brouillon peut être modifiée.'], 'total' => 0.0];
        }

        $updated = $this->db->transaction(function () use ($orderId, $userId, $fullName, $phone, $address, $lines): bool {
            $customer = $this->customers->findByIdentity($fullName, $phone);
            if ($customer === null) {
                $customer = $this->customers->create($fullName, $phone, $address);
            } elseif ($address !== '' && trim((string) ($customer->address ?? '')) === '') {
                $this->customers->update((int) $customer->id_customer, (string) $customer->full_name, (string) ($customer->phone ?? ''), $address);
            }

            $result = $this->db->runQuery(
                'UPDATE ORDERS SET delivery_address = ?, phone = ?, total_amount = ?, id_customer = ?
                 WHERE id_order = ? AND id_user = ? AND id_status = ?',
                [$address, $phone, $lines['total'], (int) $customer->id_customer, $orderId, $userId, $this->statusId('draft')]
            );
            if ($result->rowCount() !== 1) {
                return false;
            }
            $this->db->runQuery('DELETE FROM ORDER_LINE WHERE id_order = ?', [$orderId]);
            $this->insertLines($orderId, $lines['quantities'], $lines['products']);
            $this->auditOrder('Commande brouillon modifiée', $orderId, $userId);
            return true;
        });

        if (!$updated) {
            return ['errors' => ['La commande a changé et ne peut plus être modifiée. Rechargez la page.'], 'total' => 0.0];
        }

        return ['errors' => [], 'total' => $lines['total']];
    }

    public function advanceOwnOrder(int $orderId, int $userId): bool
    {
        $order = $this->findOrder($orderId, $userId);
        if ($order === null) {
            return false;
        }
        $current = (string) ($order['status'] ?? '');
        $next = $current === 'draft'
            ? 'validated'
            : ($current === 'validated' ? 'delivered' : null);
        if ($next === null) {
            return false;
        }
        return $this->changeStatus($orderId, $next, $userId, 'Statut mis à jour par l’employé', $userId);
    }

    public function cancelByManager(int $orderId, int $managerId): bool
    {
        if ($managerId < 1) {
            return false;
        }
        $order = $this->findOrder($orderId);
        if ($order === null || !in_array($order['status'] ?? '', ['draft', 'validated'], true)) {
            return false;
        }
        return $this->changeStatus($orderId, 'cancelled', $managerId, 'Commande annulée par le gestionnaire', null);
    }

    /**
     * @param string|null $statusFilter
     * @return list<array<string, mixed>>
     */
    private function ordersForUser(?int $userId, ?string $statusFilter): array
    {
        $sql = 'SELECT o.id_order, o.ordered_at, o.total_amount, o.payment_status,
                       o.delivery_address, o.phone, o.id_user, c.full_name AS customer_name,
                       c.phone AS customer_phone, s.label AS status, u.full_name AS created_by
                FROM ORDERS o
                LEFT JOIN CUSTOMER c ON c.id_customer = o.id_customer
                INNER JOIN ORDER_STATUS s ON s.id_status = o.id_status
                LEFT JOIN USERS u ON u.id_user = o.id_user';
        $conditions = [];
        $params = [];
        if ($userId !== null) {
            $conditions[] = 'o.id_user = ?';
            $params[] = $userId;
        }
        if ($statusFilter !== null && $statusFilter !== '') {
            $conditions[] = 's.label = ?';
            $params[] = $statusFilter;
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY o.ordered_at DESC, o.id_order DESC';
        $orders = $this->normalizeRows($this->db->fetchAll($sql, $params));
        foreach ($orders as &$order) {
            $lines = $this->normalizeRows($this->db->fetchAll(
                'SELECT p.name AS product_name, l.quantity
                 FROM ORDER_LINE l INNER JOIN PRODUCT p ON p.id_product = l.id_product
                 WHERE l.id_order = ? ORDER BY p.name ASC',
                [(int) ($order['id_order'] ?? 0)]
            ));
            $summary = [];
            foreach ($lines as $line) {
                $summary[] = (string) ($line['product_name'] ?? '') . ' × ' . (int) ($line['quantity'] ?? 0);
            }
            $order['lines_summary'] = implode(', ', $summary);
        }
        unset($order);
        return $orders;
    }

    /** @return array<string, mixed>|null */
    private function findOrder(int $orderId, ?int $ownerId = null): ?array
    {
        if ($orderId < 1) {
            return null;
        }
        $sql = 'SELECT o.id_order, o.ordered_at, o.delivery_address, o.phone,
                       o.total_amount, o.payment_status, o.id_customer, o.id_user,
                       c.full_name AS customer_name, c.phone AS customer_phone,
                       c.address AS customer_address, s.label AS status, s.id_status,
                       u.full_name AS created_by
                FROM ORDERS o
                LEFT JOIN CUSTOMER c ON c.id_customer = o.id_customer
                INNER JOIN ORDER_STATUS s ON s.id_status = o.id_status
                LEFT JOIN USERS u ON u.id_user = o.id_user
                WHERE o.id_order = ?';
        $params = [$orderId];
        if ($ownerId !== null) {
            $sql .= ' AND o.id_user = ?';
            $params[] = $ownerId;
        }
        $row = $this->db->runQuery($sql, $params)->fetch();
        return is_array($row) ? $row : null;
    }

    /** @param array<int|string, mixed> $submittedQuantities
     *  @return array{errors: list<string>, quantities: array<int, int>, products: array<int, array<string, mixed>>, total: float}
     */
    private function validateLines(array $submittedQuantities): array
    {
        $errors = [];
        $quantities = [];
        foreach ($submittedQuantities as $rawProductId => $rawQuantity) {
            $productId = filter_var((string) $rawProductId, FILTER_VALIDATE_INT);
            if (!is_int($productId) || $productId < 1) {
                $errors[] = 'Une pizza sélectionnée est invalide.';
                continue;
            }
            if (!is_string($rawQuantity) && !is_int($rawQuantity)) {
                $errors[] = 'Chaque quantité doit être un nombre entier entre 1 et 99.';
                continue;
            }
            $quantityText = trim((string) $rawQuantity);
            if ($quantityText === '') {
                continue;
            }
            if (preg_match('/^\d+$/', $quantityText) !== 1) {
                $errors[] = 'Chaque quantité doit être un nombre entier entre 1 et 99.';
                continue;
            }
            $quantity = (int) $quantityText;
            if ($quantity === 0) {
                continue;
            }
            if ($quantity > 99) {
                $errors[] = 'Chaque quantité doit être un nombre entier entre 1 et 99.';
                continue;
            }
            $quantities[$productId] = $quantity;
        }
        if ($quantities === []) {
            $errors[] = 'Choisissez au moins une pizza.';
        }
        if ($errors !== []) {
            return ['errors' => $errors, 'quantities' => [], 'products' => [], 'total' => 0.0];
        }

        $placeholders = implode(', ', array_fill(0, count($quantities), '?'));
        $products = $this->normalizeRows($this->db->fetchAll(
            'SELECT id_product, name, price FROM PRODUCT WHERE is_available = 1 AND id_product IN (' . $placeholders . ')',
            array_keys($quantities)
        ));
        $productsById = [];
        foreach ($products as $product) {
            $productsById[(int) ($product['id_product'] ?? 0)] = $product;
        }
        if (count($productsById) !== count($quantities)) {
            return ['errors' => ['Une pizza choisie est indisponible. Rechargez la page et réessayez.'], 'quantities' => [], 'products' => [], 'total' => 0.0];
        }
        $total = 0.0;
        foreach ($quantities as $productId => $quantity) {
            $total += (float) ($productsById[$productId]['price'] ?? 0) * $quantity;
        }
        return ['errors' => [], 'quantities' => $quantities, 'products' => $productsById, 'total' => round($total, 2)];
    }

    /** @return list<string> */
    private function validateCustomer(string $fullName, string $phone, int $userId): array
    {
        $errors = [];
        if ($this->length(trim($fullName)) < 2) {
            $errors[] = 'Le nom du client doit contenir au moins 2 caractères.';
        }
        if (strlen((string) preg_replace('/\D+/', '', $phone)) < 9) {
            $errors[] = 'Le téléphone doit contenir au moins 9 chiffres.';
        }
        if ($userId < 1) {
            $errors[] = 'Votre session a expiré. Reconnectez-vous.';
        }
        return $errors;
    }

    /**
     * @param array<int, int> $quantities
     * @param array<int, array<string, mixed>> $products
     */
    private function insertLines(int $orderId, array $quantities, array $products): void
    {
        foreach ($quantities as $productId => $quantity) {
            $this->db->runQuery(
                'INSERT INTO ORDER_LINE (id_order, id_product, quantity, unit_price) VALUES (?, ?, ?, ?)',
                [$orderId, $productId, $quantity, (float) $products[$productId]['price']]
            );
        }
    }

    private function changeStatus(int $orderId, string $newStatus, int $actorId, string $comment, ?int $ownerId): bool
    {
        $statusId = $this->statusId($newStatus);
        if ($statusId === null) {
            return false;
        }
        $current = $this->findOrder($orderId, $ownerId);
        if ($current === null) {
            return false;
        }
        $allowedCurrent = ['draft', 'validated'];
        if (!in_array((string) ($current['status'] ?? ''), $allowedCurrent, true)) {
            return false;
        }
        $currentStatusId = (int) ($current['id_status'] ?? 0);
        $updated = $this->db->transaction(function () use ($orderId, $newStatus, $statusId, $actorId, $comment, $ownerId, $currentStatusId): bool {
            $sql = 'UPDATE ORDERS SET id_status = ? WHERE id_order = ? AND id_status = ?';
            $params = [$statusId, $orderId, $currentStatusId];
            if ($ownerId !== null) {
                $sql .= ' AND id_user = ?';
                $params[] = $ownerId;
            }
            $result = $this->db->runQuery($sql, $params);
            if ($result->rowCount() !== 1) {
                return false;
            }
            $this->db->runQuery(
                'INSERT INTO ORDER_STATUS_HISTORY (comment, id_order, id_status, id_user) VALUES (?, ?, ?, ?)',
                [$comment . ' (' . $newStatus . ')', $orderId, $statusId, $actorId]
            );
            $this->auditOrder($comment, $orderId, $actorId);
            return true;
        });
        return $updated;
    }

    private function statusId(string $status): ?int
    {
        $id = $this->db->runQuery('SELECT id_status FROM ORDER_STATUS WHERE label = ?', [$status])->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function auditOrder(string $details, int $orderId, int $actorId): void
    {
        $this->db->runQuery(
            'INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user) VALUES (?, ?, ?, ?, ?)',
            ['update', 'ORDERS', (string) $orderId, $details, $actorId]
        );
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

    private function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }
}
