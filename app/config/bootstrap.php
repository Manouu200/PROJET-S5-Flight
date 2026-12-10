<?php

/**
 * Application bootstrap — one robust layout only.
 *
 * Flow:
 *   public/index.php
 *     → vendor/autoload
 *     → load .env → $_ENV
 *     → Flight::app()
 *     → config.php if present else config_sample.php (literals) + Config::mergeEnv
 *     → apply flight.* / timezone / CSP nonce
 *     → services.php (SimplePdo, Dice)
 *     → routes.php
 *     → $app->start()
 */

$ds = DIRECTORY_SEPARATOR;
$projectRoot = dirname(__DIR__, 2);

require $projectRoot . $ds . 'vendor' . $ds . 'autoload.php';

use App\Utils\Config;
use App\Utils\Env;

// Layer 1: .env / real environment (secrets + deploy overrides)
Env::load($projectRoot . $ds . '.env');

$configPath = __DIR__ . $ds . 'config.php';
if (file_exists($configPath) === false) {
    // .env-only mode: fall back to the committed defaults; the env overlay
    // below wins for every mapped key (APP_*, FLIGHT_BASE_URL, DB_*).
    $configPath = __DIR__ . $ds . 'config_sample.php';
}

// Prefer instance over static facade for testability
$app = Flight::app();

// Layer 2: literal config defaults (config.php if present, else config_sample.php; Runway config:set / config:get safe)
$fileConfig = require $configPath;

// Layer 3: merge — env wins for mapped keys when set
$merged = Config::mergeEnv($fileConfig, $_ENV);
$config = new Config($merged);

// Side effects from config (not inside the return array)
$timezone = (string) $config->get('app.timezone', 'UTC');
if ($timezone !== '') {
    date_default_timezone_set($timezone);
}

if (function_exists('mb_internal_encoding') === true) {
    mb_internal_encoding('UTF-8');
}

error_reporting(E_ALL);

// Flight core settings from merged Config
$app->set('flight.base_url', $config->baseUrl());
$app->set('flight.case_sensitive', false);
$app->set('flight.log_errors', true);
$app->set('flight.handle_errors', true);
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'views');
$app->set('flight.views.extension', '.php');
$app->set('flight.content_length', false);
// Harden: do not allow X-HTTP-Method-Override / _method spoofing unless you need it
$app->set('flight.allow_method_override', false);
// Keep native View templates inside flight.views.path.
$app->set('flight.views.restrict_to_path', true);

// CSP nonce per request (used by SecurityHeadersMiddleware)
$nonce = bin2hex(random_bytes(16));
$app->set('csp_nonce', $nonce);

// Services: database connection and Dice route controller wiring
require __DIR__ . $ds . 'services.php';

$router = $app->router();
require __DIR__ . $ds . 'routes.php';

$app->start();
