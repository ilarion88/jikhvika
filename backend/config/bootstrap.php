<?php

declare(strict_types=1);

// Shared start-up for the web app (public/index.php) and CLI scripts (bin/):
// autoloading, environment and timezone. Returns the DI container.

use Dotenv\Dotenv;

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once APP_ROOT . '/vendor/autoload.php';

// Load environment variables (values already set, e.g. by Docker, win).
// In Docker, env_file already provides every .env variable, so reading the file again is skipped.
if (getenv('APP_ENV') === false) {
    Dotenv::createImmutable(APP_ROOT)->safeLoad();
}

// Docker's env_file fills getenv() but not always $_ENV; copy what's missing
foreach (getenv() as $key => $value) {
    $_ENV[$key] ??= $value;
}

if (strlen($_ENV['JWT_SECRET'] ?? '') < 32) {
    throw new RuntimeException('JWT_SECRET must be at least 32 characters (see env.sample)');
}

date_default_timezone_set(($_ENV['APP_TIMEZONE'] ?? '') ?: 'UTC');

// Set up dependency injection container
return require APP_ROOT . '/config/container.php';
