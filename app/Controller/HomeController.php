<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\MenuService;
use flight\Engine;

/**
 * Public home page controller and database-backed menu.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class HomeController
{
    /** @var Engine */
    private $app;

    /** @var MenuService */
    private $menu;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, MenuService $menu)
    {
        $this->app = $app;
        $this->menu = $menu;
    }

    public function index(): void
    {
        $products = [];
        foreach ($this->menu->products() as $product) {
            if ((int) ($product['is_available'] ?? 0) !== 1) {
                continue;
            }

            $imageName = basename((string) ($product['image'] ?? ''));
            $products[] = [
                'name' => (string) ($product['name'] ?? ''),
                'category' => (string) ($product['category_name'] ?? ''),
                'price' => (float) ($product['price'] ?? 0),
                'description' => (string) ($product['description'] ?? ''),
                'image_url' => (string) ($this->app->get('flight.base_url') ?? '/')
                    . 'img/' . ($imageName !== '' ? $imageName : 'Margherita.jpeg'),
            ];
        }

        $this->app->render('index', [
            'base_url' => (string) ($this->app->get('flight.base_url') ?? '/'),
            'csp_nonce' => (string) ($this->app->get('csp_nonce') ?? ''),
            'categories' => $this->menu->categories(),
            'pizzas' => $products,
        ]);
    }
}
