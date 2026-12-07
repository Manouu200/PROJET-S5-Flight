<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\HomeController;
use flight\database\SimplePdo;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexVerifiesDatabaseAndRendersStatusViaEngine(): void
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'status',
                $this->callback(static function (array $data): bool {
                    return isset($data['connected']) && $data['connected'] === true;
                })
            );

        $controller = new HomeController($app, new SimplePdo('sqlite::memory:'));
        $controller->index();
    }
}
