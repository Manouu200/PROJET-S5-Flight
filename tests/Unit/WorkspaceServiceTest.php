<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\WorkspaceService;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class WorkspaceServiceTest extends TestCase
{
    public function testEmployeeOrderCreationAdvancesStatusAndRecordsPayment(): void
    {
        $db = $this->createDatabase();
        $workspace = new WorkspaceService($db);

        $orderId = $workspace->createOrder(5, 1, [1 => '2']);
        self::assertSame(1, $orderId);
        self::assertSame(50000.0, (float) $db->runQuery('SELECT total_amount FROM ORDERS WHERE id_order = 1')->fetchColumn());
        self::assertTrue($workspace->advanceOwnOrder($orderId, 5));
        self::assertSame(2, (int) $db->runQuery('SELECT id_status FROM ORDERS WHERE id_order = 1')->fetchColumn());
        self::assertTrue($workspace->markOwnOrderPaid($orderId, 5));
        self::assertSame('paid', $db->runQuery('SELECT payment_status FROM ORDERS WHERE id_order = 1')->fetchColumn());
        self::assertSame(50000.0, (float) $db->runQuery('SELECT amount FROM PAYMENT WHERE id_order = 1')->fetchColumn());
        self::assertFalse($workspace->markOwnOrderPaid($orderId, 5));
        self::assertFalse($workspace->advanceOwnOrder($orderId, 99));
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE CUSTOMER (id_customer INTEGER PRIMARY KEY, address TEXT, phone TEXT)');
        $db->runQuery('CREATE TABLE PRODUCT (id_product INTEGER PRIMARY KEY, price REAL NOT NULL, is_available INTEGER NOT NULL)');
        $db->runQuery('CREATE TABLE ORDER_STATUS (id_status INTEGER PRIMARY KEY, label TEXT, sort_order INTEGER)');
        $db->runQuery('CREATE TABLE ORDERS (id_order INTEGER PRIMARY KEY AUTOINCREMENT, delivery_address TEXT, phone TEXT, total_amount REAL, payment_status TEXT, id_customer INTEGER, id_user INTEGER, id_status INTEGER)');
        $db->runQuery('CREATE TABLE ORDER_LINE (id_order INTEGER, id_product INTEGER, quantity INTEGER, unit_price REAL)');
        $db->runQuery('CREATE TABLE ORDER_STATUS_HISTORY (comment TEXT, id_order INTEGER, id_status INTEGER, id_user INTEGER)');
        $db->runQuery('CREATE TABLE PAYMENT (amount REAL, method TEXT, id_order INTEGER)');
        $db->runQuery('CREATE TABLE AUDIT_LOG (action TEXT, entity_name TEXT, entity_id TEXT, details TEXT, id_user INTEGER)');
        $db->runQuery("INSERT INTO CUSTOMER VALUES (1, 'Analamahitsy', '0340000001')");
        $db->runQuery('INSERT INTO PRODUCT VALUES (1, 25000, 1)');
        $db->runQuery("INSERT INTO ORDER_STATUS VALUES (1, 'Reçue', 1), (2, 'En préparation', 2), (3, 'Livrée', 3)");

        return $db;
    }
}
