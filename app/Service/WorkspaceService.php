<?php

declare(strict_types=1);

namespace App\Service;

use flight\database\SimplePdo;
use flight\util\Collection;

class WorkspaceService
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** @return array<string, int> */
    public function employeeSummary(int $userId): array
    {
        $row = $this->db->runQuery(
            'SELECT COUNT(*) AS received,
                    SUM(CASE WHEN s.label = ? THEN 1 ELSE 0 END) AS preparing,
                    SUM(CASE WHEN s.label = ? THEN 1 ELSE 0 END) AS delivering,
                    SUM(CASE WHEN s.label = ? THEN 1 ELSE 0 END) AS delivered,
                    SUM(CASE WHEN o.payment_status <> ? THEN 1 ELSE 0 END) AS unpaid
             FROM ORDERS o INNER JOIN ORDER_STATUS s ON s.id_status = o.id_status
             WHERE o.id_user = ? AND date(o.ordered_at) = date(?)',
            ['En préparation', 'En livraison', 'Livrée', 'paid', $userId, date('Y-m-d')]
        )->fetch();

        return [
            'received' => (int) (is_array($row) ? ($row['received'] ?? 0) : 0),
            'preparing' => (int) (is_array($row) ? ($row['preparing'] ?? 0) : 0),
            'delivering' => (int) (is_array($row) ? ($row['delivering'] ?? 0) : 0),
            'delivered' => (int) (is_array($row) ? ($row['delivered'] ?? 0) : 0),
            'unpaid' => (int) (is_array($row) ? ($row['unpaid'] ?? 0) : 0),
        ];
    }

    /** @return array{revenue: float, paid: float, pending: float, sales: list<array{day: string, amount: float}>, top_products: list<array{name: string, quantity: int}>} */
    public function managerSummary(): array
    {
        $row = $this->db->runQuery(
            'SELECT COALESCE(SUM(total_amount), 0) AS revenue,
                    COALESCE(SUM(CASE WHEN payment_status = ? THEN total_amount ELSE 0 END), 0) AS paid,
                    COALESCE(SUM(CASE WHEN payment_status <> ? THEN total_amount ELSE 0 END), 0) AS pending
             FROM ORDERS',
            ['paid', 'paid']
        )->fetch();
        $fromDate = date('Y-m-d', strtotime('-6 days'));
        $salesRows = $this->rows(
            'SELECT DATE(ordered_at) AS day, SUM(total_amount) AS amount
             FROM ORDERS WHERE DATE(ordered_at) >= ? GROUP BY DATE(ordered_at) ORDER BY day ASC',
            [$fromDate]
        );
        $salesByDay = [];
        foreach ($salesRows as $sale) {
            $day = $sale['day'] ?? null;
            if (is_string($day)) {
                $salesByDay[$day] = (float) ($sale['amount'] ?? 0);
            }
        }
        $sales = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $timestamp = strtotime('-' . $offset . ' days');
            $date = date('Y-m-d', $timestamp);
            $sales[] = ['day' => date('d-m', $timestamp), 'amount' => $salesByDay[$date] ?? 0.0];
        }
        $topRows = $this->rows(
            'SELECT p.name, SUM(ol.quantity) AS quantity
             FROM ORDER_LINE ol INNER JOIN PRODUCT p ON p.id_product = ol.id_product
             INNER JOIN ORDERS o ON o.id_order = ol.id_order
             WHERE DATE(o.ordered_at) >= ?
             GROUP BY p.id_product, p.name ORDER BY quantity DESC LIMIT 5',
            [$fromDate]
        );
        $topProducts = [];
        foreach ($topRows as $product) {
            $topProducts[] = ['name' => (string) ($product['name'] ?? ''), 'quantity' => (int) ($product['quantity'] ?? 0)];
        }

        return [
            'revenue' => (float) (is_array($row) ? ($row['revenue'] ?? 0) : 0),
            'paid' => (float) (is_array($row) ? ($row['paid'] ?? 0) : 0),
            'pending' => (float) (is_array($row) ? ($row['pending'] ?? 0) : 0),
            'sales' => $sales,
            'top_products' => $topProducts,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function orders(?int $userId = null, ?string $status = null): array
    {
        $sql = 'SELECT o.id_order, o.ordered_at, o.total_amount, o.payment_status, o.phone,
                       o.id_user, c.full_name AS customer_name, s.label AS status_label, u.full_name AS author
                FROM ORDERS o LEFT JOIN CUSTOMER c ON c.id_customer = o.id_customer
                LEFT JOIN ORDER_STATUS s ON s.id_status = o.id_status
                LEFT JOIN USERS u ON u.id_user = o.id_user';
        $where = [];
        $params = [];
        if ($userId !== null) {
            $where[] = 'o.id_user = ?';
            $params[] = $userId;
        }
        if ($status !== null && $status !== '') {
            $where[] = 's.label = ?';
            $params[] = $status;
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY o.ordered_at DESC, o.id_order DESC';
        $rows = $this->rows($sql, $params);
        foreach ($rows as &$row) {
            $lines = $this->rows(
                'SELECT p.name, ol.quantity FROM ORDER_LINE ol INNER JOIN PRODUCT p ON p.id_product = ol.id_product WHERE ol.id_order = ?',
                [(int) ($row['id_order'] ?? 0)]
            );
            $row['products'] = array_map(static function (array $line): string {
                return (int) ($line['quantity'] ?? 0) . '× ' . (string) ($line['name'] ?? '');
            }, $lines);
        }
        unset($row);

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public function products(): array
    {
        return $this->rows(
            'SELECT p.id_product, p.name, p.description, p.price, p.is_available,
                    c.name AS category_name, p.id_category
             FROM PRODUCT p LEFT JOIN CATEGORY c ON c.id_category = p.id_category
             ORDER BY c.name, p.name'
        );
    }

    /** @return list<array<string, mixed>> */
    public function categories(): array
    {
        return $this->rows('SELECT id_category, name FROM CATEGORY ORDER BY name');
    }

    public function saveProduct(string $name, int $categoryId, float $price, int $available, int $actorId, ?int $productId = null): void
    {
        if ($productId === null) {
            $this->db->runQuery(
                'INSERT INTO PRODUCT (name, price, is_available, id_category) VALUES (?, ?, ?, ?)',
                [$name, $price, $available, $categoryId]
            );
            $entityId = (string) $this->db->lastInsertId();
            $details = 'Produit ajouté : ' . $name;
        } else {
            $this->db->runQuery(
                'UPDATE PRODUCT SET name = ?, price = ?, is_available = ?, id_category = ? WHERE id_product = ?',
                [$name, $price, $available, $categoryId, $productId]
            );
            $entityId = (string) $productId;
            $details = 'Produit modifié : ' . $name;
        }
        $this->db->runQuery(
            'INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user) VALUES (?, ?, ?, ?, ?)',
            [$productId === null ? 'create' : 'update', 'PRODUCT', $entityId, $details, $actorId]
        );
    }

    public function createExpense(string $label, float $amount, int $actorId): void
    {
        $this->db->runQuery('INSERT INTO EXPENSE (label, amount, expense_date) VALUES (?, ?, ?)', [$label, $amount, date('Y-m-d')]);
        $expenseId = (string) $this->db->lastInsertId();
        $this->db->runQuery(
            'INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user) VALUES (?, ?, ?, ?, ?)',
            ['create', 'EXPENSE', $expenseId, 'Dépense enregistrée : ' . $label, $actorId]
        );
    }

    /** @return array{paid: float, expenses_total: float, profit: float, expenses: list<array<string, mixed>>} */
    public function financeSummary(): array
    {
        $paid = $this->db->runQuery('SELECT COALESCE(SUM(amount), 0) FROM PAYMENT')->fetchColumn();
        $expenses = $this->rows('SELECT id_expense, label, amount, expense_date FROM EXPENSE ORDER BY expense_date DESC, id_expense DESC');
        $expenseTotal = 0.0;
        foreach ($expenses as $expense) {
            $expenseTotal += (float) ($expense['amount'] ?? 0);
        }

        return [
            'paid' => (float) $paid,
            'expenses_total' => $expenseTotal,
            'profit' => (float) $paid - $expenseTotal,
            'expenses' => $expenses,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function history(?int $userId = null, ?string $status = null): array
    {
        if ($userId === null) {
            $sql = 'SELECT a.created_at, a.details, a.entity_name, a.entity_id, u.full_name AS author
                    FROM AUDIT_LOG a LEFT JOIN USERS u ON u.id_user = a.id_user
                    ORDER BY a.created_at DESC, a.id_log DESC';
            return $this->rows($sql);
        }

        $sql = 'SELECT h.changed_at AS created_at, h.comment AS details, s.label AS status_label,
                       o.id_order, u.full_name AS author
                FROM ORDER_STATUS_HISTORY h
                INNER JOIN ORDERS o ON o.id_order = h.id_order
                INNER JOIN ORDER_STATUS s ON s.id_status = h.id_status
                LEFT JOIN USERS u ON u.id_user = h.id_user';
        $params = [];
        $where = ['h.id_user = ?'];
        $params[] = $userId;
        if ($status !== null && $status !== '') {
            $where[] = 's.label = ?';
            $params[] = $status;
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY h.changed_at DESC, h.id_history DESC';
        return $this->rows($sql, $params);
    }

    /** @param array<int|string, mixed> $quantities */
    public function createOrder(int $userId, int $customerId, array $quantities): int
    {
        $items = [];
        $total = 0.0;
        foreach ($quantities as $productId => $quantity) {
            $productId = filter_var($productId, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if (!is_int($productId) || $productId < 1 || !is_int($quantity) || $quantity < 0 || $quantity > 30) {
                throw new \InvalidArgumentException('Une quantité de produit est invalide.');
            }
            if ($quantity === 0) {
                continue;
            }
            $product = $this->db->runQuery(
                'SELECT price FROM PRODUCT WHERE id_product = ? AND is_available = 1',
                [$productId]
            )->fetch();
            if (!is_array($product)) {
                throw new \InvalidArgumentException('Un produit sélectionné n’est plus disponible.');
            }
            $price = (float) ($product['price'] ?? 0);
            $items[] = ['product_id' => $productId, 'quantity' => $quantity, 'price' => $price];
            $total += $price * $quantity;
        }
        if ($items === []) {
            throw new \InvalidArgumentException('Sélectionnez au moins une pizza.');
        }

        $statusId = $this->db->runQuery('SELECT id_status FROM ORDER_STATUS WHERE label = ?', ['Reçue'])->fetchColumn();
        if (!is_numeric($statusId)) {
            throw new \RuntimeException('Le statut initial des commandes est absent.');
        }

        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'INSERT INTO ORDERS (delivery_address, phone, total_amount, payment_status, id_customer, id_user, id_status)
                 SELECT address, phone, ?, ?, id_customer, ?, ? FROM CUSTOMER WHERE id_customer = ?',
                [$total, 'pending', $userId, (int) $statusId, $customerId]
            );
            $orderId = (int) $this->db->lastInsertId();
            foreach ($items as $item) {
                $this->db->runQuery(
                    'INSERT INTO ORDER_LINE (id_order, id_product, quantity, unit_price) VALUES (?, ?, ?, ?)',
                    [$orderId, $item['product_id'], $item['quantity'], $item['price']]
                );
            }
            $this->db->runQuery(
                'INSERT INTO ORDER_STATUS_HISTORY (comment, id_order, id_status, id_user) VALUES (?, ?, ?, ?)',
                ['Commande créée', $orderId, (int) $statusId, $userId]
            );
            $this->db->runQuery(
                'INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user) VALUES (?, ?, ?, ?, ?)',
                ['create', 'ORDERS', (string) $orderId, 'Commande #' . $orderId . ' créée', $userId]
            );
            $this->db->commit();
            return $orderId;
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function advanceOwnOrder(int $orderId, int $userId): bool
    {
        $order = $this->db->runQuery(
            'SELECT o.id_status, s.sort_order FROM ORDERS o INNER JOIN ORDER_STATUS s ON s.id_status = o.id_status
             WHERE o.id_order = ? AND o.id_user = ?',
            [$orderId, $userId]
        )->fetch();
        if (!is_array($order)) {
            return false;
        }
        $next = $this->db->runQuery(
            'SELECT id_status, label FROM ORDER_STATUS WHERE sort_order > ? ORDER BY sort_order LIMIT 1',
            [(int) ($order['sort_order'] ?? 0)]
        )->fetch();
        if (!is_array($next)) {
            return false;
        }
        $this->db->runQuery('UPDATE ORDERS SET id_status = ? WHERE id_order = ?', [(int) $next['id_status'], $orderId]);
        $this->db->runQuery(
            'INSERT INTO ORDER_STATUS_HISTORY (comment, id_order, id_status, id_user) VALUES (?, ?, ?, ?)',
            ['Statut passé à ' . (string) $next['label'], $orderId, (int) $next['id_status'], $userId]
        );
        $this->db->runQuery(
            'INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user) VALUES (?, ?, ?, ?, ?)',
            ['update', 'ORDERS', (string) $orderId, 'Commande #' . $orderId . ' : ' . (string) $next['label'], $userId]
        );
        return true;
    }

    public function markOwnOrderPaid(int $orderId, int $userId): bool
    {
        $order = $this->db->runQuery(
            'SELECT total_amount FROM ORDERS WHERE id_order = ? AND id_user = ? AND payment_status <> ?',
            [$orderId, $userId, 'paid']
        )->fetch();
        if (!is_array($order)) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $this->db->runQuery('UPDATE ORDERS SET payment_status = ? WHERE id_order = ?', ['paid', $orderId]);
            $this->db->runQuery(
                'INSERT INTO PAYMENT (amount, method, id_order) VALUES (?, ?, ?)',
                [(float) ($order['total_amount'] ?? 0), 'Espèces', $orderId]
            );
            $this->db->runQuery(
                'INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user) VALUES (?, ?, ?, ?, ?)',
                ['payment', 'ORDERS', (string) $orderId, 'Commande #' . $orderId . ' : paiement enregistré', $userId]
            );
            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /** @param array<int, mixed> $params
     *  @return list<array<string, mixed>>
     */
    private function rows(string $sql, array $params = []): array
    {
        $result = [];
        foreach ($this->db->fetchAll($sql, $params) as $row) {
            if ($row instanceof Collection) {
                $values = $row->jsonSerialize();
                if (is_array($values)) {
                    $result[] = $values;
                }
            } elseif (is_array($row)) {
                $result[] = $row;
            }
        }
        return $result;
    }
}
