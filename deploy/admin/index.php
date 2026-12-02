<?php declare(strict_types=1);
if (PHP_SAPI === 'cli') { http_response_code(403); exit('web only'); }

function env(string $k, string $default): string {
    $v = getenv($k);
    return ($v === false || $v === '') ? $default : $v;
}

function db(): PDO {
    // Через nginx (docker-стек) DB задаётся fastcgi-параметрами (см. deploy/nginx.conf).
    // При локальном запуске php -S — localhost:3307.
    $host = env('ADMIN_DB_HOST', env('DB_HOST', '127.0.0.1'));
    $port = env('ADMIN_DB_PORT', env('DB_PORT', '3307'));
    $user = env('ADMIN_DB_USER', env('DB_USER', 'inpdev'));
    $pass = env('ADMIN_DB_PASS', env('DB_PASS', 'demo-secret-change-me'));
    $name = env('ADMIN_DB_NAME', env('DB_NAME', 'inpdev'));
    $p = new PDO('mysql:host='.$host.';port='.$port.';dbname='.$name.';charset=utf8mb4',
        $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $p->exec('SET NAMES utf8mb4');
    return $p;
}
function H(array $r, string $k): string { return isset($r[$k]) ? (string) $r[$k] : ''; }

$page = $_GET['page'] ?? 'site';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = db();
$body = '';

if ($method === 'POST') {
    if ($page === 'site') {
        $pdo->beginTransaction();
        foreach ($_POST as $k => $v) {
            if (!str_starts_with((string) $k, 'sf_')) continue;
            $col = substr((string) $k, 3);
            $st = $pdo->prepare("UPDATE site_settings SET `{$col}` = ? WHERE id = 1");
            $st->execute([$v]);
        }
        $pdo->commit();
        $body = '<p>Saved site settings OK</p>';
    } elseif ($page === 'faq') {
        $pdo->beginTransaction();
        foreach ($_POST as $k => $v) {
            if (!str_starts_with((string) $k, 'faq_')) continue;
            if (str_starts_with($k, 'faq_ids_')) { /* noop */ }
            if (str_starts_with($k, 'faq_sort_')) { /* noop */ }
        }
        // обработка FAQ: для каждой строки — update по id
        foreach ($_POST as $k => $v) {
            if (!str_starts_with((string) $k, 'faq_q_')) continue;
        }
        // (упрощённо: используем ключи вида faq_<id>_q)
        foreach ($_POST as $k => $v) {
            if (!str_starts_with((string) $k, 'faq_')) continue;
            $key = (string) $k;
            if (str_starts_with($key, 'faq_ids_')) continue;
            if (str_starts_with($key, 'faq_sort_')) continue;
            if (str_starts_with($key, 'faq_q_')) {
                $id = (int) substr($key, 6);
                $q = (string) $v;
                $st = $pdo->prepare('UPDATE faq SET q = ? WHERE id = ?');
                $st->execute([$q, $id]);
            }
            if (str_starts_with($key, 'faq_a_')) {
                $id = (int) substr($key, 6);
                $a = (string) $v;
                $st = $pdo->prepare('UPDATE faq SET a = ? WHERE id = ?');
                $st->execute([$a, $id]);
            }
        }
        $pdo->commit();
        $body = '<p>Saved FAQ OK</p>';
    }
}

switch ($page) {
    case 'site':
        $r = $pdo->query('SELECT * FROM site_settings WHERE id = 1')->fetchAll();
        $r = $r[0] ?? [];
        $fields = [
            ['sf_name','Бренд','text'], ['sf_owner_name_short','Краткое имя','text'], ['sf_owner_name_full','Полное имя','text'],
            ['sf_legacy','Статус','text'], ['sf_copyright_year','Год','text'], ['sf_city','Город','text'],
            ['sf_city2','Второй город','text'], ['sf_region','Регион','text'], ['sf_location_line','Локация','text'],
            ['sf_lead_endpoint','Endpoint','text'], ['sf_cancellation','Отмена','text'], ['sf_subhead','Hero lede','textarea'],
            ['sf_about_text','About','textarea'], ['sf_about_music','About music','textarea'], ['sf_home_hero_kicker','Home hero kicker','text'],
            ['sf_home_hero_role','Home hero role','text'], ['sf_home_who_kicker','Home who kicker','text'],
            ['sf_home_who_title','Home who title','text'], ['sf_home_who_more','Home who more','textarea'],
            ['sf_home_dirs_kicker','Home dirs kicker','text'], ['sf_home_dirs_title','Home dirs title','text'],
            ['sf_home_it_title','Home it title','text'], ['sf_home_it_desc','Home it desc','textarea'],
            ['sf_home_it_price','Home it price','text'], ['sf_home_tutoring_title','Home tut title','text'],
            ['sf_home_tutoring_desc','Home tut desc','textarea'], ['sf_home_tutoring_price','Home tut price','text'],
            ['sf_it_hero_kicker','IT hero kicker','text'], ['sf_it_hero_title','IT hero title','text'],
            ['sf_it_hero_lede','IT hero lede','textarea'], ['sf_it_hero_cta','IT hero cta','text'],
            ['sf_it_hero_cta_secondary','IT hero cta secondary','text'], ['sf_it_services_kicker','IT svc kicker','text'],
            ['sf_it_services_title','IT svc title','text'], ['sf_it_services_lead','IT svc lead','textarea'],
            ['sf_it_steps_kicker','IT steps kicker','text'], ['sf_it_steps_title','IT steps title','text'],
            ['sf_it_cases_kicker','IT cases kicker','text'], ['sf_it_cases_title','IT cases title','text'],
            ['sf_it_prices_kicker','IT prices kicker','text'], ['sf_it_prices_title','IT prices title','text'],
            ['sf_it_prices_note','IT prices note','textarea'], ['sf_it_faq_kicker','IT faq kicker','text'],
            ['sf_it_faq_title','IT faq title','text'], ['sf_it_cta_title','IT cta title','text'], ['sf_it_cta_text','IT cta text','textarea'],
            ['sf_tutoring_hero_kicker','Tut hero kicker','text'], ['sf_tutoring_hero_title','Tut hero title','text'],
            ['sf_tutoring_hero_lede','Tut hero lede','textarea'], ['sf_tutoring_hero_cta','Tut hero cta','text'],
            ['sf_tutoring_aud_kicker','Tut aud kicker','text'], ['sf_tutoring_aud_title','Tut aud title','text'],
            ['sf_tutoring_steps_kicker','Tut steps kicker','text'], ['sf_tutoring_steps_title','Tut steps title','text'],
            ['sf_tutoring_case_kicker','Tut case kicker','text'], ['sf_tutoring_case_title','Tut case title','text'],
            ['sf_tutoring_prices_kicker','Tut prices kicker','text'], ['sf_tutoring_prices_title','Tut prices title','text'],
            ['sf_tutoring_prices_note','Tut prices note','textarea'], ['sf_tutoring_faq_kicker','Tut faq kicker','text'],
            ['sf_tutoring_faq_title','Tut faq title','text'], ['sf_tutoring_cta_title','Tut cta title','text'], ['sf_tutoring_cta_text','Tut cta text','textarea'],
            ['sf_music_card_title','Music card title','text'], ['sf_music_card_cta','Music card cta','text'],
            ['sf_music_url','Music url','text'], ['sf_telegram','Telegram','text'], ['sf_max_url','MAX','text'],
            ['sf_vk_url','VK','text'], ['sf_email','Email','text'], ['sf_phone','Phone','text'], ['sf_phone_href','Phone href','text'],
            ['sf_inn','INN','text'], ['sf_github','GitHub','text'], ['sf_price_range','Price range','text'],
            ['sf_cta_primary','CTA primary','text'], ['sf_cta_secondary','CTA secondary','text'], ['sf_cta_github','CTA github','text'],
            ['sf_services_intro','Services intro','textarea'], ['sf_tutoring_intro','Tutoring intro','textarea'],
            ['sf_tutoring_card_title','Tutoring card title','text'], ['sf_tutoring_card_desc','Tutoring card desc','textarea'],
            ['sf_terminal_offstage_cmd','Terminal cmd','text'], ['sf_terminal_offstage_out','Terminal out','text'],
            ['sf_video_src','Video src','text'], ['sf_video_poster','Video poster','text'],
        ];
        $body = '<h1>Site settings</h1><form method="post" action="?page=site">';
        foreach ($fields as [$k, $label, $type]) {
            $col = substr($k, 3);
            $v = htmlspecialchars((string)($r[$col] ?? ''), ENT_QUOTES, 'UTF-8');
            if ($type === 'textarea') {
                $body .= '<label>'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'<br><textarea name="'.$k.'">'.htmlspecialchars($v, ENT_QUOTES, 'UTF-8').'</textarea></label>';
            } else {
                $body .= '<label>'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'<br><input type="text" name="'.$k.'" value="'.$v.'"></label>';
            }
        }
        $body .= '</form>';
        break;
    case 'faq':
        $rows = $pdo->query('SELECT * FROM faq ORDER BY sort_order, id')->fetchAll();
        $body = '<h1>FAQ</h1>';
        foreach ($rows as $r) {
            $id = h($r, 'id'); $scope = h($r, 'scope'); $q = h($r, 'q'); $a = h($r, 'a'); $sort = h($r, 'sort_order');
            $body .= '<h3>'.htmlspecialchars($q, ENT_QUOTES, 'UTF-8').'</h3><p><em>'.$scope.'</em></p><p>'.htmlspecialchars($a, ENT_QUOTES, 'UTF-8').'</p>';
            $body .= '<form method="post" action="?page=faq" style="border:1px solid #ccc;padding:8px;margin:8px 0">';
            $body .= '<input type="hidden" name="faq_ids_'.$id.'" value="'.$id.'">';
            $body .= '<label>Q: <input type="text" name="faq_q_'.$id.'" value="'.htmlspecialchars($q, ENT_QUOTES, 'UTF-8').'"></label><br>';
            $body .= '<label>A: <textarea name="faq_a_'.$id.'">'.htmlspecialchars($a, ENT_QUOTES, 'UTF-8').'</textarea></label><br>';
            $body .= '<button>Save</button>';
            $body .= '</form>';
        }
        break;
    case 'pages':
        foreach ($pdo->query('SELECT * FROM pages ORDER BY slug')->fetchAll() as $r) {
            $body .= '<h2>'.h($r, 'slug').' — '.h($r, 'title').'</h2>';
        }
        break;
    default:
        $body = '<p>unknown page</p>';
}

header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>admin</title><style>body{font-family:sans-serif}label{display:block;margin:8px 0}textarea{width:100%}</style></head><body><h1>Simple local admin</h1>';
echo '<p><a href="?page=site">site</a> | <a href="?page=faq">faq</a> | <a href="?page=pages">pages</a></p>';
echo '<pre>'.htmlspecialchars($body, ENT_QUOTES, 'UTF-8').'</pre>';
echo '</body></html>';
?>
