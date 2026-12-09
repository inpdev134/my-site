<?php declare(strict_types=1);
/**
 * inpdev standalone lead receiver — логика приёма заявки.
 * Валидация, защита, лимитирование и уведомления.
 */

if (!defined('INPDEV_PDO')) {
    exit('bootstrap required');
}

function inpdev_client_ip(): string
{
    foreach (['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key] ?? '')) {
            return trim(explode(',', $_SERVER[$key])[0]);
        }
    }
    return '0.0.0.0';
}

function inpdev_ip_hash(string $ip): string
{
    $secret = INPDEV_SECRET ?: 'change-me';
    return hash_hmac('sha256', $ip, $secret);
}

function inpdev_origin_allowed(string $origin): bool
{
    $allowed = INPDEV_ALLOWED_ORIGINS;
    if (!$allowed) {
        return false;
    }
    $host = strtolower(parse_url($origin, PHP_URL_HOST) ?: '');
    if (!$host) {
        return false;
    }
    foreach ($allowed as $item) {
        $item = (string) $item;
        $itemHost = strtolower(parse_url($item, PHP_URL_HOST) ?: $item);
        if ($itemHost === $host) {
            return true;
        }
    }
    return false;
}

function inpdev_rate_limit_exceeded(\PDO $pdo, string $ipHash): bool
{
    // Лимит: 3 заявки за 10 минут по хэшу IP.
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS c FROM `leads`
         WHERE `ip_hash` = ? AND `created_at` >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)'
    );
    $stmt->execute([$ipHash]);
    return (int) $stmt->fetchColumn() >= 3;
}

function inpdev_validate(array $data): array
{
    $errors = [];

    $leadType = $data['lead_type'] ?? '';
    if ($leadType === '' || !in_array($leadType, ['it', 'tutoring'], true)) {
        $errors[] = 'Тип заявки заполнен некорректно.';
    }

    $name = $data['name'] ?? '';
    if (!is_string($name) || trim($name) === '') {
        $errors[] = 'Заполните поле «имя».';
    } elseif (mb_strlen(trim($name)) > 80) {
        $errors[] = 'Поле «имя» слишком длинное.';
    }

    $contact = $data['contact'] ?? '';
    if (!is_string($contact) || trim($contact) === '' || mb_strlen(trim($contact)) > 255) {
        $errors[] = 'Заполните поле «контакт».';
    }

    $service = $data['service'] ?? null;
    if ($service !== null && $service !== '' && (!is_string($service) || mb_strlen($service) > 120)) {
        $errors[] = 'Поле «услуга» слишком длинное.';
    }

    $audience = $data['audience'] ?? null;
    if ($audience !== null && $audience !== '' && (!is_string($audience) || mb_strlen($audience) > 120)) {
        $errors[] = 'Поле «кто учится» слишком длинное.';
    }

    $format = $data['format'] ?? null;
    if ($format !== null && $format !== '' && !in_array($format, ['online', 'offline', 'any'], true)) {
        $errors[] = 'Поле «формат» заполнено некорректно.';
    }

    $message = $data['message'] ?? '';
    if (!is_string($message) || trim($message) === '' || mb_strlen(trim($message)) > 2000) {
        $errors[] = 'Заполните поле «сообщение».';
    }

    $consent = $data['consent'] ?? null;
    if (!in_array($consent, ['1', 'on', 'yes', 'true', 'y'], true)) {
        $errors[] = 'Необходимо согласие на обработку персональных данных.';
    }

    return $errors;
}

function inpdev_contact_type(string $contact): string
{
    $contact = trim($contact);
    if ($contact === '') {
        return 'unknown';
    }

    if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
        return 'email';
    }

    $candidate = $contact;

    // Telegram: @username, t.me/username, https://t.me/..., telegram.me/...
    if (preg_match('/^telegram\s*:\s*(@?[A-Za-z0-9_]{4,32})$/i', $candidate)) {
        return 'telegram';
    }

    if (preg_match('/^telegram\s+(@?[A-Za-z0-9_]{4,32})$/i', $candidate)) {
        return 'telegram';
    }

    if (preg_match('/^@[A-Za-z0-9_]{4,32}$/', $candidate)) {
        return 'telegram';
    }

    if (preg_match('~^(?:https?://)?(?:www\.)?(?:t\.me|telegram\.me|telegram\.dog)/[A-Za-z0-9_+]+(?:[/?#].*)?$~i', $candidate)) {
        return 'telegram';
    }

    if (preg_match('~^tg://resolve\?domain=[A-Za-z0-9_]+$~i', $candidate)) {
        return 'telegram';
    }

    // Телефон: +7 / 8 / 9, международный формат, пробелы, скобки, дефисы, тире.
    $phone = preg_replace('/^tel:/i', '', $contact);
    $phone = trim((string) $phone);
    $normalized = preg_replace('/[\s().\-\x{2013}\x{2014}]+/u', '', $phone) ?? '';

    if (preg_match('/^(?:\+?\d{7,15})$/', $normalized)) {
        return 'phone';
    }

    return 'unknown';
}

function inpdev_is_phone_contact(string $contact): bool
{
    return inpdev_contact_type($contact) === 'phone';
}

function inpdev_email(string $to, string $subject, string $text): void
{
    if ($to === '') {
        return;
    }
    $headers = [
        'From: ' . INPDEV_SITE_NAME . ' <noreply@' . ($_SERVER['SERVER_NAME'] ?? 'inpdev.ru') . '>',
        'Content-Type: text/plain; charset=utf-8',
    ];
    @mail($to, $subject, $text, implode("\r\n", $headers));
}

function inpdev_notify(array $lead): void
{
    $typeLabel = $lead['lead_type'] === 'tutoring' ? 'наставничество' : 'IT-услуги';
    $subject = 'Новая заявка: '.$typeLabel.' inpdev';
    $lines = array_filter([
        $subject,
        'Тип: '.$typeLabel,
        'Имя: '.$lead['name'],
        'Контакт: '.$lead['contact'],
        'Услуга: '.($lead['service'] ?: 'не указана'),
        $lead['audience'] ? 'Кто учится: '.$lead['audience'] : null,
        $lead['format'] ? 'Формат: '.$lead['format'] : null,
        inpdev_contact_type((string) $lead['contact']) === 'phone' ? 'Перезвонить по телефону: '.(($lead['recall'] ?? false) ? 'да' : 'нет') : null,
        'Сообщение: '.$lead['message'],
        'Время: '.date('d.m.Y H:i'),
    ]);
    $text = implode("\n", $lines);

    if ($lead['lead_type'] === 'tutoring') {
        $chat = INPDEV_TELEGRAM_TUTORING_CHAT_ID ?: INPDEV_TELEGRAM_CHAT_ID;
        $to = INPDEV_EMAIL_TUTORING_TO ?: INPDEV_EMAIL_TO;
    } else {
        $chat = INPDEV_TELEGRAM_IT_CHAT_ID ?: INPDEV_TELEGRAM_CHAT_ID;
        $to = INPDEV_EMAIL_IT_TO ?: INPDEV_EMAIL_TO;
    }

    // Для надёжности шлём в оба чата, если заданы отдельные.
    if (INPDEV_TELEGRAM_TOKEN) {
        $targets = $lead['lead_type'] === 'tutoring'
            ? array_unique(array_filter([INPDEV_TELEGRAM_TUTORING_CHAT_ID, INPDEV_TELEGRAM_CHAT_ID]))
            : array_unique(array_filter([INPDEV_TELEGRAM_IT_CHAT_ID, INPDEV_TELEGRAM_CHAT_ID]));
        foreach ($targets as $c) {
            if ($c === '') continue;
            $url = 'https://api.telegram.org/bot'.INPDEV_TELEGRAM_TOKEN.'/sendMessage';
            $data = json_encode(['chat_id' => $c, 'text' => $text, 'disable_web_page_preview' => true]);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true, CURLOPT_POSTFIELDS => $data,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 5,
            ]);
            curl_exec($ch);
            curl_close($ch);
    }
    }
    if ($to !== '') {
        @mail($to, $subject, $text,
            'From: '.INPDEV_SITE_NAME.' <noreply@'.($_SERVER['SERVER_NAME'] ?? 'inpdev.ru').">\r\n".
            'Content-Type: text/plain; charset=utf-8');
    }
}

function inpdev_find_matching_lead(array $validated, string $ipHash, string $source, string $userAgent): ?int
{
    $pdo = INPDEV_PDO;
    $stmt = $pdo->prepare(
        "SELECT `id` FROM `leads`
         WHERE `lead_type` = ?
           AND `name` = ?
           AND `contact` = ?
           AND `message` = ?
           AND `ip_hash` = ?
           AND `source` = ?
           AND `user_agent` = ?
           AND COALESCE(`service`, '') = COALESCE(?, '')
           AND COALESCE(`audience`, '') = COALESCE(?, '')
           AND COALESCE(`format`, '') = COALESCE(?, '')
         ORDER BY `id` DESC
         LIMIT 1"
    );
    $stmt->execute([
        $validated['lead_type'],
        $validated['name'],
        $validated['contact'],
        $validated['message'],
        $ipHash,
        $source,
        $userAgent,
        $validated['service'] ?? null,
        $validated['audience'] ?? null,
        $validated['format'] ?? null,
    ]);

    $id = $stmt->fetchColumn();
    return $id === false ? null : (int) $id;
}

function inpdev_set_recall(int $leadId, bool $recall): void
{
    $pdo = INPDEV_PDO;
    $stmt = $pdo->prepare('UPDATE `leads` SET `recall` = ? WHERE `id` = ?');
    $stmt->execute([$recall ? 1 : 0, $leadId]);
}

function inpdev_store(array $validated, string $ipHash, string $source, string $userAgent, bool $recall = false): void
{
    $pdo = INPDEV_PDO;
    $stmt = $pdo->prepare(
        'INSERT INTO `leads`
         (`lead_type`,`name`,`contact`,`service`,`audience`,`format`,`message`,`recall`,`source`,`user_agent`,`ip_hash`)
         VALUES (?,?,?,?,?,?,?,?,?,?,?)'
    );
    $stmt->execute([
        $validated['lead_type'],
        $validated['name'],
        $validated['contact'],
        $validated['service'] ?? null,
        $validated['audience'] ?? null,
        $validated['format'] ?? null,
        $validated['message'],
        $recall ? 1 : 0,
        $source,
        $userAgent,
        $ipHash,
    ]);
}

function inpdev_render(string $file, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require $file;
    return ob_get_clean();
}

function inpdev_response(int $code, string $html): void
{
    http_response_code($code);
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
    echo $html;
    exit;
}
