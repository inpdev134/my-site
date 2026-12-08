<?php declare(strict_types=1);
/**
 * inpdev standalone lead receiver — bootstrap.
 * Размещается в $HOME/inpdev-lead/ (вне web-root).
 * lead.php из web-root подключает этот файл.
 */

if (PHP_SAPI === 'cli') {
    define('INPDEV_CLI', true);
} else {
    define('INPDEV_CLI', false);
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
}

$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    if (INPDEV_CLI) {
        fwrite(STDERR, "config.php not found: $configFile\n");
        exit(2);
    }
    http_response_code(500);
    echo 'Lead receiver is not configured.';
    exit(1);
}

$cfg = (require $configFile) ?: [];

$dsn = $cfg['db']['dsn'] ?? 'mysql:host=localhost;dbname=inpdev;charset=utf8mb4';
$user = $cfg['db']['user'] ?? '';
$pass = $cfg['db']['pass'] ?? '';

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
    ]);
} catch (Throwable $e) {
    if (INPDEV_CLI) {
        fwrite(STDERR, 'DB connect failed: '.$e->getMessage()."\n");
        exit(2);
    }
    http_response_code(500);
    echo 'Database unavailable.';
    exit(1);
}

define('INPDEV_PDO', $pdo);
define('INPDEV_SECRET', $cfg['secret'] ?? '');
define('INPDEV_ALLOWED_ORIGINS', $cfg['allowed_origins'] ?? []);
define('INPDEV_TELEGRAM_TOKEN', $cfg['telegram_bot_token'] ?? '');
define('INPDEV_TELEGRAM_CHAT_ID', $cfg['telegram_chat_id'] ?? '');
define('INPDEV_TELEGRAM_IT_CHAT_ID', $cfg['telegram_it_chat_id'] ?? '');
define('INPDEV_TELEGRAM_TUTORING_CHAT_ID', $cfg['telegram_tutoring_chat_id'] ?? '');
define('INPDEV_EMAIL_TO', $cfg['email_to'] ?? '');
define('INPDEV_EMAIL_IT_TO', $cfg['email_it_to'] ?? '');
define('INPDEV_EMAIL_TUTORING_TO', $cfg['email_tutoring_to'] ?? '');
define('INPDEV_SITE_NAME', $cfg['site_name'] ?? 'inpdev');

require __DIR__ . '/functions.php';
