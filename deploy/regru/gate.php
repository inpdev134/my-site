<?php
/**
 * Секретный гейт для бесплатного хостинга reg.ru (PHP).
 *
 * Размещается в public_html как gate.php. В .htaccess зоны /inpdev/
 * подключается через AuthType/AuthBasicProvider "external" +
 * AuthExternal gate (mod_authz_external) — если на тарифе это недоступно,
 * используется вариант «все страницы сайта лежат внутри /inpdev/» и этот
 * скрипт просто отдаёт 403 без верного ?k= (см. DEPLOY-REGRU.md).
 *
 * Ключ хранится вне web-root или в защищённом файле ниже.
 */

declare(strict_types=1);

// Положите рядом с gate.php файл gate.key (chmod 600) со случйным ключом:
//   php -r 'echo bin2hex(random_bytes(24));' > gate.key
$keyFile = __DIR__ . '/gate.key';
$expected = is_readable($keyFile) ? trim((string) file_get_contents($keyFile)) : '';

$given = isset($_GET['k']) ? (string) $_GET['k'] : '';

if ($expected !== '' && hash_equals($expected, $given)) {
    http_response_code(204);
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    exit;
}

// Наружу — только 404, чтобы URL не отличался от несуществующей страницы.
http_response_code(404);
header('Cache-Control: no-store');
exit;
