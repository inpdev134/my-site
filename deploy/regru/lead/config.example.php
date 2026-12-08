<?php declare(strict_types=1);
/**
 * Пример конфигурации приёмщика заявок inpdev.
 *
 * Скопируйте в config.php (вне web-root, $HOME/inpdev-lead/config.php),
 * пропишите реальные значения и установите chmod 600.
 * config.php в репозиторий не попадает (см. .gitignore).
 */

return [
    // --- MySQL на хостинге reg.ru (база только для заявок) ---
    'db' => [
        'dsn' => 'mysql:host=localhost;dbname=u3746102_default;charset=utf8mb4',
        'user' => 'u3746102_default',
        'pass' => 'CHANGE_ME',
    ],

    // Секрет для HMAC-хэша IP (не хранить сырой IP в БД).
    'secret' => 'CHANGE_ME_LONG_RANDOM_SECRET',

    // Разрешённые источники запроса (Origin/Referer).
    'allowed_origins' => [
        'https://inpdev.ru',
        'https://www.inpdev.ru',
        'http://localhost',
        'https://localhost',
    ],

    // --- Уведомления (пусто = уведомления отключены, заявка всё равно пишется в БД) ---
    'telegram_bot_token' => '',
    'telegram_chat_id' => '',
    'telegram_it_chat_id' => '',
    'telegram_tutoring_chat_id' => '',
    'email_to' => '',
    'email_it_to' => '',
    'email_tutoring_to' => '',

    'site_name' => 'inpdev',
];
