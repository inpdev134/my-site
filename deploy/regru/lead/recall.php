<?php declare(strict_types=1);
/**
 * inpdev — AJAX-приём заявки + уточнение перезвона.
 * POST multipart/form-data или application/x-www-form-urlencoded.
 * Все поля формы присылаются в состоянии на момент нажатия «Отправить»;
 * для телефона второй запрос добавляет recall=1/0.
 */

$docRoot = $_SERVER['DOCUMENT_ROOT'] ?? __DIR__;
$home = dirname(dirname($docRoot));
require $home . '/inpdev-lead/bootstrap.php';

function inpdev_json_response(int $code, array $payload): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function inpdev_recall_bool($value): bool
{
    return in_array($value, ['1', 'on', 'yes', 'true', 'y'], true);
}

function inpdev_owner_contacts(): array
{
    return [
        'email' => 'nevermindwano@yandex.ru',
        'telegram_url' => 'https://t.me/NevermindWano',
        'telegram_label' => '@NevermindWano',
        'max' => 'https://max.ru/u/f9LHodD0cOJGY3jwvLaNsBL6Axo2sMWfCscUeelxH73saOS0RB1AmPgXtZ0',
        'max_label' => 'MAX: профиль',
    ];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    inpdev_json_response(405, ['ok' => false, 'message' => 'Method not allowed']);
}

// Honeypot: ботов молча игнорируем, заявку не сохраняем и не уведомляем.
if (!empty($_POST['website'] ?? '')) {
    inpdev_json_response(200, [
        'ok' => true,
        'contactType' => 'unknown',
        'recall' => false,
        'message' => 'Заявка принята.',
    ]);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($origin === '' || !inpdev_origin_allowed($origin)) {
    inpdev_json_response(403, ['ok' => false, 'message' => 'Forbidden']);
}

$errors = inpdev_validate($_POST);
if ($errors) {
    inpdev_json_response(422, ['ok' => false, 'errors' => $errors, 'message' => implode(' ', $errors)]);
}

$validated = [
    'lead_type' => $_POST['lead_type'] ?? '',
    'name' => trim((string) ($_POST['name'] ?? '')),
    'contact' => trim((string) ($_POST['contact'] ?? '')),
    'service' => $_POST['service'] ?? null,
    'audience' => $_POST['audience'] ?? null,
    'format' => $_POST['format'] ?? null,
    'message' => trim((string) ($_POST['message'] ?? '')),
];

$contactType = inpdev_contact_type($validated['contact']);
$recallProvided = array_key_exists('recall', $_POST);
$recall = inpdev_recall_bool($_POST['recall'] ?? '');

// Для телефона сначала показываем всплывашку; второй запрос приносит recall=1/0.
if ($contactType === 'phone' && !$recallProvided) {
    inpdev_json_response(200, [
        'ok' => true,
        'contactType' => 'phone',
        'recall' => false,
        'needsRecall' => true,
        'message' => 'Хотите, чтобы я перезвонил по этому номеру?',
    ]);
}

$ipHash = inpdev_ip_hash(inpdev_client_ip());
$source = $_SERVER['HTTP_REFERER'] ?? '';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Если такая заявка уже есть — не дублируем, только обновляем bool recall.
$leadId = inpdev_find_matching_lead($validated, $ipHash, $source, $userAgent);
if ($leadId !== null) {
    inpdev_set_recall($leadId, $recall);
    $matched = true;
} else {
    if (inpdev_rate_limit_exceeded(INPDEV_PDO, $ipHash)) {
        inpdev_json_response(429, ['ok' => false, 'message' => 'Слишком много попыток. Попробуйте позже.']);
    }

    inpdev_store($validated, $ipHash, $source, $userAgent, $recall);
    $notifyLead = $validated;
    $notifyLead['recall'] = $recall;
    inpdev_notify($notifyLead);
    $matched = false;
}

if ($contactType === 'phone') {
    if ($recall) {
        $message = 'Поступит звонок с номера +7 (915) ***-**-91';
    } else {
        $message = 'Заявка принята. Звонить не буду.';
    }
    $showContacts = false;
} else {
    $message = 'Заявка принята. Мои контакты:';
    $showContacts = true;
}

inpdev_json_response(200, [
    'ok' => true,
    'contactType' => $contactType,
    'recall' => $recall,
    'needsRecall' => false,
    'matched' => $matched,
    'message' => $message,
    'showContacts' => $showContacts,
    'contacts' => inpdev_owner_contacts(),
]);
