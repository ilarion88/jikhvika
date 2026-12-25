<?php

declare(strict_types=1);

$container = require __DIR__ . '/../config/bootstrap.php';

$app = (require APP_ROOT . '/config/app.php')($container);

$app->run();
