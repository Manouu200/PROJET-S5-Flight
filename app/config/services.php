<?php

/**
 * Register the SQLite connection and the container used to build route classes.
 * Runway loads this file without a web Engine, so skip its web-only wiring there.
 *
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Service\AuthorizationService;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

$db = DatabaseFactory::create($config);
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'flight_sess_'),
];
$sessionPath = $config->get('session.save_path');
if (is_string($sessionPath) && $sessionPath !== '') {
    $sessionOptions['save_path'] = $sessionPath;
}
$session = new Session($sessionOptions);

$container = new Dice();
$container = $container->addRule('*', [
    'substitutions' => [
        Engine::class => $app,
        SimplePdo::class => $db,
        Session::class => $session,
    ],
]);
$container = $container->addRule(SimplePdo::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
$container = $container->addRule(AuthorizationService::class, ['shared' => true]);

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});
