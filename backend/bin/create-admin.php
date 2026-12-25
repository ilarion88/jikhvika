<?php

declare(strict_types=1);

/*
 * Creates the admin user, or updates the password and phone of an existing one.
 * There is no sign-up in the API on purpose.
 *
 *   docker compose exec app php bin/create-admin.php --username=ilia --phone=+995599123456
 *
 * The password is asked for (not shown while typing). For scripts, pass it in ADMIN_PASSWORD instead.
 */

$container = require __DIR__ . '/../config/bootstrap.php';

function ask(string $question, bool $hidden = false): string
{
    echo $question;
    $silenced = $hidden && DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
    if ($silenced) {
        shell_exec('stty -echo');
    }
    $answer = trim((string)fgets(STDIN));
    if ($silenced) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }
    return $answer;
}

function fail(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

$options = getopt('', ['username:', 'phone:']);

$username = $options['username'] ?? ask('Username: ');
$phone = $options['phone'] ?? ask('Phone for login codes (international, e.g. +995599123456): ');
$password = getenv('ADMIN_PASSWORD') ?: ask('Password (at least 12 characters): ', true);

if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
    fail('Username: 3-50 letters, digits, dots, dashes or underscores.');
}
if (!preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
    fail('Phone: international format with +, e.g. +995599123456.');
}
if (strlen($password) < 12) {
    fail('Password: at least 12 characters.');
}
if (!getenv('ADMIN_PASSWORD') && ask('Repeat the password: ', true) !== $password) {
    fail('The passwords do not match.');
}

$pdo = $container->get(PDO::class);

$stmt = $pdo->prepare(
    "INSERT INTO users (username, password, phone, role) VALUES (:username, :password, :phone, 'admin') AS new
     ON DUPLICATE KEY UPDATE password = new.password, phone = new.phone, is_deleted = 0"
);
$stmt->execute([
    'username' => $username,
    'password' => password_hash($password, PASSWORD_DEFAULT),
    'phone'    => $phone,
]);

echo ($stmt->rowCount() === 1 ? "Created admin '{$username}'." : "Updated admin '{$username}'.") . PHP_EOL;
