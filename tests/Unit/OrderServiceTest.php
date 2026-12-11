<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\CustomerService;
use App\Service\OrderService;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class OrderServiceTest extends TestCase
{
    public function testItCreatesAnOrderWithMultiplePricedLinesAndHistory(): void
    {
        $db = $this->createDatabase();
        $service = new OrderService($db, new CustomerService($db));

        $result = $service->create(
            'Aina R.',
            '034 00 000 01',
            'Analamahitsy',
            [1 => '2', 2 => '0', 3 => '1'],
            7
        );

        self::assertSame([], $result['errors']);
        self::assertSame(62000.0, $result['total']);
        self::assertNotNull($result['order_id']);
        self::assertSame(1, (int) $db->runQuery('SELECT COUNT(*) FROM ORDERS')->fetchColumn());
        self::assertSame(2, (int) $db->runQuery('SELECT COUNT(*) FROM ORDER_LINE')->fetchColumn());
        self::assertSame(62000.0, (float) $db->runQuery('SELECT total_amount FROM ORDERS')->fetchColumn());
        self::assertSame(18000.0, (float) $db->runQuery('SELECT unit_price FROM ORDER_LINE WHERE id_product = 1')->fetchColumn());
        self::assertSame(2, (int) $db->runQuery('SELECT quantity FROM ORDER_LINE WHERE id_product = 1')->fetchColumn());
        self::assertSame(1, (int) $db->runQuery('SELECT id_status FROM ORDERS')->fetchColumn());
        self::assertSame('Commande créée en brouillon', $db->runQuery('SELECT comment FROM ORDER_STATUS_HISTORY')->fetchColumn());
        self::assertSame('create', $db->runQuery('SELECT action FROM AUDIT_LOG')->fetchColumn());
    }

    public function testItReusesMatchingCustomerInsteadOfCreatingADuplicate(): void
    {
        $db = $this->createDatabase();
        $db->runQuery("INSERT INTO CUSTOMER (id_customer, full_name, phone, address) VALUES (4, 'Aina R.', '0340000001', '')");
        $service = new OrderService($db, new CustomerService($db));

        $result = $service->create('Aina R.', '034 000 0001', 'Analamahitsy', [1 => '1'], 7);

        self::assertSame([], $result['errors']);
        self::assertSame(1, (int) $db->runQuery('SELECT COUNT(*) FROM CUSTOMER')->fetchColumn());
        self::assertSame(4, (int) $db->runQuery('SELECT id_customer FROM ORDERS')->fetchColumn());
        self::assertSame('Analamahitsy', $db->runQuery('SELECT address FROM CUSTOMER WHERE id_customer = 4')->fetchColumn());
    }

    public function testItRejectsAnEmptyOrderWithoutWritingAnyRows(): void
    {
        $db = $this->createDatabase();
        $service = new OrderService($db, new CustomerService($db));

        $result = $service->create('Aina R.', '0340000001', '', [1 => '0', 2 => '0'], 7);

        self::assertSame(['Choisissez au moins une pizza.'], $result['errors']);
        self::assertSame(0, (int) $db->runQuery('SELECT COUNT(*) FROM ORDERS')->fetchColumn());
        self::assertSame(0, (int) $db->runQuery('SELECT COUNT(*) FROM CUSTOMER')->fetchColumn());
    }

    public function testItRejectsUnavailableProductAndInvalidQuantity(): void
    {
        $db = $this->createDatabase();
        $service = new OrderService($db, new CustomerService($db));

        $unavailable = $service->create('Aina R.', '0340000001', '', [4 => '1'], 7);
        $invalidQuantity = $service->create('Aina R.', '0340000001', '', [1 => '100'], 7);

        self::assertSame(['Une pizza choisie est indisponible. Rechargez la page et réessayez.'], $unavailable['errors']);
        self::assertContains('Chaque quantité doit être un nombre entier entre 1 et 99.', $invalidQuantity['errors']);
        self::assertSame(0, (int) $db->runQuery('SELECT COUNT(*) FROM ORDERS')->fetchColumn());
    }

    public function testItUpdatesOwnDraftLinesAndRecalculatesTotalUsingPriceSnapshots(): void
    {
        $db = $this->createDatabase();
        $service = new OrderService($db, new CustomerService($db));
        $created = $service->create('Aina R.', '0340000001', 'Analamahitsy', [1 => '1'], 7);
        $id = (int) $created['order_id'];

        $updated = $service->updateOwnOrder($id, 7, 'Aina R.', '0340000001', 'Analamahitsy', [1 => '2', 3 => '1']);

        self::assertSame([], $updated['errors']);
        self::assertSame(62000.0, $updated['total']);
        self::assertSame(62000.0, (float) $db->runQuery('SELECT total_amount FROM ORDERS WHERE id_order = ?', [$id])->fetchColumn());
        self::assertSame(18000.0, (float) $db->runQuery('SELECT unit_price FROM ORDER_LINE WHERE id_order = ? AND id_product = 1', [$id])->fetchColumn());
        self::assertSame(2, (int) $db->runQuery('SELECT quantity FROM ORDER_LINE WHERE id_order = ? AND id_product = 1', [$id])->fetchColumn());
    }

    public function testItDoesNotAllowUpdatingAnotherUsersOrderOrAdvancingTerminalOrders(): void
    {
        $db = $this->createDatabase();
        $service = new OrderService($db, new CustomerService($db));
        $id = (int) $service->create('Aina R.', '0340000001', '', [1 => '1'], 7)['order_id'];

        self::assertSame(['Commande introuvable.'], $service->updateOwnOrder($id, 8, 'Aina R.', '0340000001', '', [1 => '2'])['errors']);
        self::assertFalse($service->advanceOwnOrder($id, 8));
        self::assertTrue($service->advanceOwnOrder($id, 7));
        self::assertTrue($service->advanceOwnOrder($id, 7));
        self::assertFalse($service->advanceOwnOrder($id, 7));
        self::assertSame('delivered', $db->runQuery('SELECT s.label FROM ORDERS o JOIN ORDER_STATUS s ON s.id_status = o.id_status WHERE o.id_order = ?', [$id])->fetchColumn());
    }

    public function testManagerCanCancelDraftAndValidatedOrdersOnly(): void
    {
        $db = $this->createDatabase();
        $service = new OrderService($db, new CustomerService($db));
        $id = (int) $service->create('Aina R.', '0340000001', '', [1 => '1'], 7)['order_id'];

        self::assertTrue($service->cancelByManager($id, 9));
        self::assertFalse($service->cancelByManager($id, 9));
        self::assertSame('cancelled', $db->runQuery('SELECT s.label FROM ORDERS o JOIN ORDER_STATUS s ON s.id_status = o.id_status WHERE o.id_order = ?', [$id])->fetchColumn());
        self::assertSame(2, (int) $db->runQuery('SELECT COUNT(*) FROM ORDER_STATUS_HISTORY WHERE id_order = ?', [$id])->fetchColumn());
    }

    /** @return SimplePdo */
    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE CUSTOMER (id_customer INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, phone TEXT, address TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
        $db->runQuery('CREATE TABLE PRODUCT (id_product INTEGER PRIMARY KEY, name TEXT NOT NULL, price REAL NOT NULL, is_available INTEGER NOT NULL)');
        $db->runQuery('CREATE TABLE USERS (id_user INTEGER PRIMARY KEY, full_name TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE ORDER_STATUS (id_status INTEGER PRIMARY KEY, label TEXT NOT NULL, sort_order INTEGER NOT NULL)');
        $db->runQuery('CREATE TABLE ORDERS (id_order INTEGER PRIMARY KEY AUTOINCREMENT, ordered_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, delivery_address TEXT, phone TEXT, total_amount REAL NOT NULL, payment_status TEXT NOT NULL, id_customer INTEGER, id_user INTEGER, id_status INTEGER NOT NULL)');
        $db->runQuery('CREATE TABLE ORDER_LINE (id_order INTEGER NOT NULL, id_product INTEGER NOT NULL, quantity INTEGER NOT NULL, unit_price REAL NOT NULL, PRIMARY KEY (id_order, id_product))');
        $db->runQuery('CREATE TABLE ORDER_STATUS_HISTORY (id_history INTEGER PRIMARY KEY AUTOINCREMENT, changed_at TEXT DEFAULT CURRENT_TIMESTAMP, comment TEXT, id_order INTEGER NOT NULL, id_status INTEGER NOT NULL, id_user INTEGER)');
        $db->runQuery('CREATE TABLE AUDIT_LOG (id_log INTEGER PRIMARY KEY AUTOINCREMENT, action TEXT NOT NULL, entity_name TEXT NOT NULL, entity_id TEXT, details TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP, id_user INTEGER)');
        $db->runQuery("INSERT INTO PRODUCT (id_product, name, price, is_available) VALUES (1, 'Margherita', 18000, 1), (2, 'Pizza indisponible', 19000, 0), (3, 'Regina', 26000, 1)");
        $db->runQuery("INSERT INTO ORDER_STATUS (id_status, label, sort_order) VALUES (1, 'draft', 0), (2, 'validated', 1), (3, 'delivered', 2), (4, 'cancelled', 3)");
        $db->runQuery("INSERT INTO USERS (id_user, full_name) VALUES (7, 'Aina'), (9, 'Gestionnaire')");
        return $db;
    }
}
