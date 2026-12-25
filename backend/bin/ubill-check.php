<?php

declare(strict_types=1);

/*
 * Checks the uBill SMS setup without sending anything:
 * the API key, the SMS balance, and your sender names (brand names) with their IDs.
 *
 *   docker compose exec app php bin/ubill-check.php
 *
 * Put the ID of an approved sender name into UBILL_BRAND_ID in .env.
 * To also send one test SMS (costs 1 SMS):  ... bin/ubill-check.php --send=+995599123456
 */

use App\Infrastructure\Sms\SmsNotSentException;
use App\Infrastructure\Sms\UbillSmsSender;
use Psr\Log\LoggerInterface;

$container = require __DIR__ . '/../config/bootstrap.php';

$key = trim($_ENV['UBILL_API_KEY'] ?? '');
if ($key === '') {
    fwrite(STDERR, "UBILL_API_KEY is empty in .env\n");
    exit(1);
}

$brandId = trim($_ENV['UBILL_BRAND_ID'] ?? '');
$sender = new UbillSmsSender(
    $key,
    ctype_digit($brandId) ? (int)$brandId : 0,
    $container->get(LoggerInterface::class),
    ($_ENV['UBILL_BASE_URL'] ?? '') ?: 'https://api.ubill.dev',
);

$balance = $sender->balance();
echo $balance === null
    ? "Balance:      could not be read (wrong API key, or this server's IP is not allowed?)\n"
    : "Balance:      {$balance} SMS\n";

$brands = $sender->brandNames();
if ($brands === null) {
    echo "Sender names: could not be read\n";
} elseif (!$brands) {
    echo "Sender names: none yet. Add one in your uBill account (it needs uBill's approval).\n";
} else {
    echo "Sender names:\n";
    foreach ($brands as $brand) {
        printf("  ID %-6s %-12s %s%s\n",
            $brand['id'] ?? '?',
            $brand['name'] ?? '?',
            !empty($brand['authorized']) ? 'approved' : 'waiting for approval',
            (string)($brand['id'] ?? '') === $brandId ? '   <- UBILL_BRAND_ID' : '');
    }
}

if (!ctype_digit($brandId)) {
    echo "\nUBILL_BRAND_ID is not set: put the ID of an approved sender name into .env\n";
}

$options = getopt('', ['send:']);
if (isset($options['send'])) {
    try {
        $sender->send($options['send'], "Test SMS from Ilia's Homepage.");
        echo "\nTest SMS sent to {$options['send']}.\n";
    } catch (SmsNotSentException $e) {
        echo "\nTest SMS not sent: {$e->getMessage()}\n";
        exit(1);
    }
}
