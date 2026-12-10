<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\CustomerService;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class CustomerServiceTest extends TestCase
{
    public function testItCreatesListsAndFindsCustomersAndTheirOrders(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('PRAGMA foreign_keys = ON');
        $db->runQuery('CREATE TABLE CUSTOMER (id_customer INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, phone TEXT, address TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
        $db->runQuery('CREATE TABLE ORDERS (id_order INTEGER PRIMARY KEY AUTOINCREMENT, ordered_at TEXT NOT NULL, delivery_address TEXT, phone TEXT, total_amount REAL NOT NULL, payment_status TEXT NOT NULL, id_customer INTEGER REFERENCES CUSTOMER(id_customer) ON DELETE SET NULL, id_status INTEGER NOT NULL)');
        $db->runQuery('CREATE TABLE ORDER_STATUS (id_status INTEGER PRIMARY KEY, label TEXT NOT NULL, sort_order INTEGER NOT NULL)');
        $db->runQuery("INSERT INTO ORDER_STATUS (id_status, label, sort_order) VALUES (1, 'Livrée', 1)");
        $service = new CustomerService($db);

        $customer = $service->create('Aina R.', '0340000000', 'Antananarivo');
        self::assertTrue($service->identityExists('aina r.', '034 000 0000'));
        self::assertFalse($service->identityExists('Une autre personne', '034 000 0000'));
        self::assertFalse($service->identityExists('Aina R.', '0340000001'));
        self::assertFalse($service->identityExists('AINA R.', '0340000000', (int) $customer->id_customer));
        $db->runQuery('INSERT INTO ORDERS (ordered_at, total_amount, payment_status, id_customer, id_status) VALUES (?, ?, ?, ?, ?)', [date('Y-m-d'), 18000, 'paid', (int) $customer->id_customer, 1]);

        $foundCustomer = $service->find((int) $customer->id_customer);
        self::assertNotNull($foundCustomer);
        self::assertSame('Aina R.', $foundCustomer->full_name);
        self::assertCount(1, $service->all());
        self::assertCount(1, $service->ordersFor((int) $customer->id_customer));
        self::assertSame([1 => 'Livrée'], $service->orderStatusLabels());

        $updated = $service->update((int) $customer->id_customer, 'Aina Ravao', '0340000001', 'Antananarivo');
        self::assertNotNull($updated);
        $renamed = $service->find((int) $customer->id_customer);
        self::assertNotNull($renamed);
        self::assertSame('Aina Ravao', $renamed->full_name);
        self::assertTrue($service->delete((int) $customer->id_customer));
        self::assertNull($service->find(999));
        self::assertSame(1, (int) $db->runQuery('SELECT COUNT(*) FROM ORDERS')->fetchColumn());
        self::assertNull($db->runQuery('SELECT id_customer FROM ORDERS')->fetchColumn());

        $service->create('Élodie R.', '0340000002', 'Antananarivo');
        self::assertTrue($service->identityExists("E\u{0301} LODIE R.", '034 000 0002'));
    }
}
