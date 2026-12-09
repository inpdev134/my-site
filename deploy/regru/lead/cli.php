#!/usr/bin/env php
<?php declare(strict_types=1);
/**
 * inpdev — CLI-утилита приёмщика заявок.
 * Запуск из $HOME/inpdev-lead/:
 *   php cli.php migrate
 *   php cli.php list [limit]
 *   php cli.php export [--from=YYYY-MM-DD] [--to=YYYY-MM-DD] [--type=it|tutoring]
 *   php cli.php prune [days]
 *   php cli.php test-telegram
 *   php cli.php test-email
 */

require __DIR__ . '/bootstrap.php';

$pdo = INPDEV_PDO;
$command = $argv[1] ?? 'help';

switch ($command) {
    case 'migrate':
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `leads` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                `lead_type` varchar(16) NOT NULL DEFAULT 'it',
                `name` varchar(80) NOT NULL,
                `contact` varchar(255) NOT NULL,
                `service` varchar(120) DEFAULT NULL,
                `audience` varchar(120) DEFAULT NULL,
                `format` varchar(16) DEFAULT NULL,
                `message` text NOT NULL,
                `recall` tinyint(1) NOT NULL DEFAULT 0,
                `source` varchar(255) DEFAULT NULL,
                `user_agent` varchar(255) DEFAULT NULL,
                `ip_hash` char(64) NOT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `leads_created_at` (`created_at`),
                KEY `leads_lead_type` (`lead_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $recallColumn = $pdo->query("SHOW COLUMNS FROM `leads` LIKE 'recall'")->fetch();
        if (!$recallColumn) {
            $pdo->exec("ALTER TABLE `leads` ADD COLUMN `recall` tinyint(1) NOT NULL DEFAULT 0 AFTER `message`");
        }
        echo "leads table ensured\n";
        break;

    case 'list':
        $limit = (int) ($argv[2] ?? 20);
        $stmt = $pdo->query("SELECT id, lead_type, name, contact, service, created_at FROM leads ORDER BY created_at DESC LIMIT $limit");
        foreach ($stmt->fetchAll() as $r) {
            printf("%s  %-10s %-25s %-30s %s\n", $r['created_at'], $r['lead_type'], $r['name'], $r['contact'], $r['service'] ?: '-');
        }
        break;

    case 'export':
        $from = $to = $type = null;
        foreach (array_slice($argv, 2) as $a) {
            if (strpos($a, '--from=') === 0) $from = substr($a, 7);
            elseif (strpos($a, '--to=') === 0) $to = substr($a, 5);
            elseif (strpos($a, '--type=') === 0) $type = substr($a, 7);
        }
        $sql = "SELECT * FROM leads WHERE 1";
        $params = [];
        if ($from) { $sql .= " AND created_at >= ?"; $params[] = $from.' 00:00:00'; }
        if ($to)   { $sql .= " AND created_at <= ?"; $params[] = $to.' 23:59:59'; }
        if ($type) { $sql .= " AND lead_type = ?"; $params[] = $type; }
        $sql .= " ORDER BY created_at";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $out = fopen('php://stdout', 'w');
        fputcsv($out, ['id','lead_type','name','contact','service','audience','format','message','source','ip_hash','created_at']);
        foreach ($rows as $r) {
            fputcsv($out, array_values($r));
        }
        fclose($out);
        break;

    case 'prune':
        $days = (int) ($argv[2] ?? 90);
        $stmt = $pdo->prepare("DELETE FROM leads WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        $stmt->execute([$days]);
        echo "deleted ".$stmt->rowCount()." rows older than $days days\n";
        break;

    case 'test-telegram':
        $ch = curl_init('https://api.telegram.org/bot'.INPDEV_TELEGRAM_TOKEN.'/sendMessage');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['chat_id' => INPDEV_TELEGRAM_CHAT_ID, 'text' => 'Тест приёмщика заявок inpdev']),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        echo $res ? "telegram ok\n" : "telegram failed\n";
        break;

    case 'test-email':
        $ok = @mail(INPDEV_EMAIL_TO, 'Тест приёмщика заявок inpdev', 'Проверка доставки почты.',
            'From: inpdev <noreply@'.($_SERVER['SERVER_NAME'] ?? 'localhost').">\r\n");
        echo $ok ? "email ok\n" : "email failed\n";
        break;

    default:
        echo "Доступные команды: migrate, list [limit], export [--from=] [--to=] [--type=], prune [days], test-telegram, test-email\n";
}
