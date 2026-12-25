<?php

declare(strict_types=1);

use App\Handlers\ApiErrorHandler;
use App\Helpers\LanguageContext;
use App\Helpers\Translator;
use App\Helpers\View;
use App\Infrastructure\Database\UnitOfWork;
use App\Infrastructure\Database\UnitOfWorkInterface;
use App\Infrastructure\Sms\LogSmsSender;
use App\Infrastructure\Sms\SmsSenderInterface;
use App\Infrastructure\Sms\UbillSmsSender;
use App\Infrastructure\Storage\FileStorageInterface;
use App\Infrastructure\Storage\LocalFileStorage;
use App\Infrastructure\Storage\PathResolver;
use App\Repositories\AlbumRepository;
use App\Repositories\AlbumRepositoryInterface;
use App\Repositories\DashboardRepository;
use App\Repositories\DashboardRepositoryInterface;
use App\Repositories\LoginCodeRepository;
use App\Repositories\LoginCodeRepositoryInterface;
use App\Repositories\PostRepository;
use App\Repositories\PostRepositoryInterface;
use App\Repositories\TokenRepository;
use App\Repositories\TokenRepositoryInterface;
use App\Repositories\UserRepository;
use App\Repositories\UserRepositoryInterface;
use DI\ContainerBuilder;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\IntrospectionProcessor;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

$containerBuilder = new ContainerBuilder();

$containerBuilder->useAutowiring(true);

$containerBuilder->addDefinitions([

    PDO::class => function () {
        $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
        $port = $_ENV['DB_PORT'] ?? '3306';
        $db   = $_ENV['DB_NAME'];
        $user = $_ENV['DB_USER'];
        $pass = $_ENV['DB_PASS'];

        $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // MySQL uses the same timezone as PHP (APP_TIMEZONE, Asia/Tbilisi), so NOW(), stored dates
        // and the dates Ilia types in the admin all mean the same local time
        $pdo->exec("SET time_zone = '" . (new DateTime())->format('P') . "'");

        return $pdo;
    },

    LoggerInterface::class => function () {
        $logger = new Logger($_ENV['APP_NAME'] ?? 'app');

        // Keeps 7 days of logs
        $logPath = ($_ENV['LOG_PATH'] ?? '') ?: APP_ROOT . '/storage/logs/app.log';
        $logger->pushHandler(new RotatingFileHandler($logPath, 7, Level::Debug));

        // Adds the PHP file, line, class and method to every entry
        $logger->pushProcessor(new IntrospectionProcessor());

        return $logger;
    },

    ApiErrorHandler::class => function (ContainerInterface $c) {
        return new ApiErrorHandler(
            $c->get(LoggerInterface::class),
            $c->get(View::class),
            $c->get(Translator::class),
            $c->get(LanguageContext::class),
        );
    },

    PathResolver::class => function () {
        $baseDir = ($_ENV['STORAGE_BASE_DIR'] ?? '') ?: APP_ROOT . '/storage/files';
        return new PathResolver($baseDir);
    },

    \RKA\Middleware\IpAddress::class => function () {
        $trustedProxies = explode(',', $_ENV['TRUSTED_PROXIES'] ?? '');
        return new \RKA\Middleware\IpAddress(true, array_filter($trustedProxies));
    },

    // SMS for login codes: "ubill" sends real SMS, "log" (development only) writes them to the log
    SmsSenderInterface::class => function (ContainerInterface $c) {
        $driver = $_ENV['SMS_DRIVER'] ?? 'log';

        if ($driver === 'log' && ($_ENV['APP_ENV'] ?? '') === 'production') {
            throw new RuntimeException('SMS_DRIVER=log only writes codes to the log; it is not allowed in production');
        }

        return match ($driver) {
            'log'   => $c->get(LogSmsSender::class),
            'ubill' => $c->get(UbillSmsSender::class),
            default => throw new RuntimeException("Unknown SMS_DRIVER '{$driver}'"),
        };
    },

    UbillSmsSender::class => function (ContainerInterface $c) {
        $key = trim($_ENV['UBILL_API_KEY'] ?? '');
        $brandId = trim($_ENV['UBILL_BRAND_ID'] ?? '');

        if ($key === '' || !ctype_digit($brandId)) {
            throw new RuntimeException('uBill needs UBILL_API_KEY and a numeric UBILL_BRAND_ID in .env (see env.sample)');
        }

        return new UbillSmsSender(
            $key,
            (int)$brandId,
            $c->get(LoggerInterface::class),
            ($_ENV['UBILL_BASE_URL'] ?? '') ?: 'https://api.ubill.dev',
        );
    },

    // Interfaces
    UnitOfWorkInterface::class          => DI\autowire(UnitOfWork::class),
    UserRepositoryInterface::class      => DI\autowire(UserRepository::class),
    TokenRepositoryInterface::class     => DI\autowire(TokenRepository::class),
    LoginCodeRepositoryInterface::class => DI\autowire(LoginCodeRepository::class),
    PostRepositoryInterface::class      => DI\autowire(PostRepository::class),
    AlbumRepositoryInterface::class     => DI\autowire(AlbumRepository::class),
    DashboardRepositoryInterface::class => DI\autowire(DashboardRepository::class),
    FileStorageInterface::class         => DI\autowire(LocalFileStorage::class),
]);

return $containerBuilder->build();
