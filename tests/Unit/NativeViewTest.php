<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\Engine;
use PHPUnit\Framework\TestCase;

class NativeViewTest extends TestCase
{
    public function testEngineRendersDatabaseStatusPage(): void
    {
        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');
        ob_start();
        $app->render('status', ['connected' => true]);
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('<title>État de la base de données</title>', $html);
        $this->assertStringContainsString('<h1>Connexion réussie</h1>', $html);
        $this->assertStringNotContainsString('Connexion échouée', $html);
    }
}
