<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\Engine;
use PHPUnit\Framework\TestCase;

class NativeViewTest extends TestCase
{
    public function testEngineRendersPizzetaHomePage(): void
    {
        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');
        ob_start();
        $app->render('status', ['connected' => true]);
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('<title>Pizzeta — pizzas faites main</title>', $html);
        $this->assertStringContainsString('<h1>Pétrie à la main,<em>cuite au feu de bois.</em></h1>', $html);
        $this->assertStringContainsString('Le menu du jour', $html);
        $this->assertStringContainsString('Margherita', $html);
    }

    public function testEmployeeNewOrderFormShowsMultipleProductQuantitiesAndTotal(): void
    {
        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');

        ob_start();
        $app->render('employe/page/order-form', [
            'base_url' => '/',
            'products' => [
                ['id_product' => 1, 'name' => 'Margherita', 'price' => 18000],
                ['id_product' => 2, 'name' => 'Regina', 'price' => 22000],
            ],
            'errors' => [],
            'values' => ['full_name' => '', 'phone' => '', 'address' => ''],
            'quantities' => [],
            'csrf_token' => 'csrf-token',
        ]);
        $html = (string) ob_get_clean();

        self::assertStringContainsString('Nouvelle commande', $html);
        self::assertStringContainsString('name="quantities[1]"', $html);
        self::assertStringContainsString('name="quantities[2]"', $html);
        self::assertStringContainsString('data-order-total', $html);
        self::assertStringContainsString('Enregistrer la commande', $html);
    }
}
