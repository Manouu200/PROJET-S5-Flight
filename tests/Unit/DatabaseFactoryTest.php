<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use PHPUnit\Framework\TestCase;

class DatabaseFactoryTest extends TestCase
{
    public function testRelativeSqlitePathIsResolvedFromProjectRoot(): void
    {
        $filename = 'database-factory-' . uniqid('', true) . '.sqlite';
        $projectRoot = dirname(__DIR__, 2);
        $databasePath = $projectRoot . DIRECTORY_SEPARATOR . $filename;

        try {
            $database = DatabaseFactory::create(new Config([
                'database' => [
                    'driver' => 'sqlite',
                    'file_path' => $filename,
                ],
            ]));

            $this->assertFileExists($databasePath);
            $this->assertSame(1, (int) $database->runQuery('SELECT 1')->fetchColumn());
            $this->assertSame(
                0,
                (int) $database->runQuery(
                    'SELECT COUNT(*) FROM sqlite_master WHERE type = "table" AND name NOT LIKE "sqlite_%"'
                )->fetchColumn()
            );
            unset($database);
        } finally {
            if (file_exists($databasePath)) {
                unlink($databasePath);
            }
        }
    }
}
