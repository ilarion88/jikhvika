<?php

declare(strict_types=1);

// Builds the Slim app (middleware + routes). Used by public/index.php.

use App\Exceptions\ApiErrorHandler;
use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Factory\AppFactory;

return function (ContainerInterface $container): App {
    AppFactory::setContainer($container);
    $app = AppFactory::create();

    $basePath = $_ENV['APP_BASE_PATH'] ?? '';

    if (!empty($basePath)) {
        $app->setBasePath($basePath);
    }

    $app->addRoutingMiddleware();

    $app->addBodyParsingMiddleware();

    $errorMiddleware = $app->addErrorMiddleware(filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN), true, true);

    $errorMiddleware->setDefaultErrorHandler(ApiErrorHandler::class);

    // Trusted proxy handling for real IP detection (added last, so it runs first)
    $app->add(\RKA\Middleware\IpAddress::class);

    require APP_ROOT . '/config/routes.php';

    return $app;
};
