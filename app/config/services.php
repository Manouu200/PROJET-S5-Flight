<?php

/**
 * Register the SQLite connection and the container used to build route classes.
 * Runway loads this file without a web Engine, so skip its web-only wiring there.
 *
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\Engine;

if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

$db = DatabaseFactory::create($config);

$container = new Dice();
$container = $container->addRule('*', [
    'substitutions' => [
        Engine::class => $app,
        SimplePdo::class => $db,
    ],
]);
$container = $container->addRule(SimplePdo::class, ['shared' => true]);

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});
