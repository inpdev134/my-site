<?php declare(strict_types=1);
/**
 * inpdev — точка входа приёмщика заявок (размещается в web-root, например
 * /var/www/u3746102/data/www/inpdev.ru/lead.php).
 * Bootstrap, конфиг и данные живут в $HOME/inpdev-lead/ (вне web-root).
 */

$docRoot = $_SERVER['DOCUMENT_ROOT'] ?? __DIR__;
$home = dirname(dirname($docRoot));
require $home . '/inpdev-lead/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    http_response_code(303);
    header('Location: /');
    exit;
}
if ($method !== 'POST') {
    http_response_code(405);
    exit;
}

// Honeypot: скрытое поле заполняют только боты — молча принимаем, не сохраняем.
if (!empty($_POST['website'] ?? '')) {
    inpdev_response(200, inpdev_render($home . '/inpdev-lead/thanks.php', ['contactType' => 'unknown']));
}

// Проверка источника (Origin/Referer).
$origin = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($origin === '' || !inpdev_origin_allowed($origin)) {
    inpdev_response(403, 'Forbidden');
}

// Лимит: 3 заявки за 10 минут по HMAC-хэшу IP.
$ip = inpdev_client_ip();
$ipHash = inpdev_ip_hash($ip);
if (inpdev_rate_limit_exceeded(INPDEV_PDO, $ipHash)) {
    inpdev_response(429, inpdev_render(
        $home . '/inpdev-lead/error.php',
        ['errors' => ['Слишком много попыток. Попробуйте позже.']]
    ));
}

// Повторная серверная валидация полей.
$errors = inpdev_validate($_POST);
if ($errors) {
    inpdev_response(422, inpdev_render($home . '/inpdev-lead/error.php', ['errors' => $errors]));
}

$validated = [
    'lead_type' => $_POST['lead_type'] ?? '',
    'name' => trim($_POST['name'] ?? ''),
    'contact' => trim($_POST['contact'] ?? ''),
    'service' => $_POST['service'] ?? null,
    'audience' => $_POST['audience'] ?? null,
    'format' => $_POST['format'] ?? null,
    'message' => trim($_POST['message'] ?? ''),
];

$recall = in_array($_POST['recall'] ?? null, ['1', 'on', 'yes', 'true', 'y'], true);

inpdev_store($validated, $ipHash, $_SERVER['HTTP_REFERER'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', $recall);

$notifyLead = $validated;
$notifyLead['recall'] = $recall;
inpdev_notify($notifyLead);

$contactType = inpdev_contact_type($validated['contact']);
inpdev_response(200, inpdev_render(
    $home . '/inpdev-lead/thanks.php',
    ['contactType' => $contactType, 'recall' => $recall]
));
