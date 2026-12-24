<?php
// SetUp — ядро сайту: БД (SQLite), користувачі й ролі, курси, блог, SEO, аналітика.
// Використовується кабінетом учасника (/lms/), адмінкою (/admin/) і публічними PHP-сторінками (blog.php, _page.php…).
// PHP 8+, PDO SQLite. Налаштування — lms/config.php (створюється автоматично при першому запуску).
declare(strict_types=1);
const LMS_DIR = __DIR__;
const SITE_DIR = __DIR__ . '/..';
const PASS_SCORE = 2; // мінімум правильних відповідей у тесті (або всі, якщо питань менше)
const ROLES = ['student' => 'Учасник', 'editor' => 'Редактор', 'admin' => 'Адміністратор'];
const BLOG_CATS = ['Статті', 'Новини', 'Анонси', 'Конкурси'];

if (!is_file(LMS_DIR . '/config.php')) {
    $key = bin2hex(random_bytes(12));
    file_put_contents(LMS_DIR . '/config.php', "<?php\n// Налаштування сайту. setup_key потрібен один раз, щоб створити першого адміністратора на /admin/\nreturn [\n  'site_url' => 'https://setup.org.ua',\n  'mail_from' => 'no-reply@setup.org.ua',\n  'admin_email' => 'office@setup.org.ua',\n  'setup_key' => '$key',\n  'db' => 'sqlite:' . __DIR__ . '/data/lms.sqlite',\n];\n");
}
$CFG = require LMS_DIR . '/config.php';

// ---------- session (одна сесія на кабінет і адмінку) ----------
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('setup_sid');
    session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 30, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
if (!defined('PUBLIC_PAGE')) {
    start_session();
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ---------- db ----------
function db(): PDO {
    static $pdo = null; global $CFG;
    if ($pdo) return $pdo;
    if (!is_dir(LMS_DIR . '/data')) mkdir(LMS_DIR . '/data', 0750, true);
    $pdo = new PDO($CFG['db'], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA foreign_keys = ON'); $pdo->exec('PRAGMA journal_mode = WAL'); $pdo->exec('PRAGMA busy_timeout = 4000');
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE COLLATE NOCASE, phone TEXT, pass TEXT NOT NULL DEFAULT '', is_admin INTEGER DEFAULT 0, created TEXT DEFAULT CURRENT_TIMESTAMP, last_login TEXT);
    CREATE TABLE IF NOT EXISTS enrollments(user_id INTEGER, course TEXT, created TEXT DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(user_id, course), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
    CREATE TABLE IF NOT EXISTS progress(user_id INTEGER, course TEXT, lesson INTEGER, quiz_score INTEGER DEFAULT 0, done INTEGER DEFAULT 0, homework TEXT, hw_at TEXT, done_at TEXT, feedback TEXT, feedback_at TEXT, PRIMARY KEY(user_id, course, lesson), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
    CREATE TABLE IF NOT EXISTS certificates(code TEXT PRIMARY KEY, user_id INTEGER, course TEXT, issued TEXT DEFAULT CURRENT_TIMESTAMP, UNIQUE(user_id, course), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
    CREATE TABLE IF NOT EXISTS resets(token TEXT PRIMARY KEY, user_id INTEGER, expires INTEGER);
    CREATE TABLE IF NOT EXISTS attempts(key TEXT, at INTEGER);
    CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT);
    CREATE TABLE IF NOT EXISTS posts(id INTEGER PRIMARY KEY, slug TEXT NOT NULL UNIQUE, title TEXT NOT NULL, date TEXT NOT NULL, cat TEXT DEFAULT 'Статті', cover TEXT DEFAULT '', body TEXT DEFAULT '', excerpt TEXT DEFAULT '', seo_title TEXT DEFAULT '', seo_desc TEXT DEFAULT '', status TEXT DEFAULT 'published', author INTEGER, updated TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS courses(id TEXT PRIMARY KEY, title TEXT NOT NULL, subtitle TEXT DEFAULT '', cover TEXT DEFAULT '', card_img TEXT DEFAULT '', page TEXT DEFAULT '', price TEXT DEFAULT '', facts TEXT DEFAULT '', text TEXT DEFAULT '', about TEXT DEFAULT '', status TEXT DEFAULT 'draft', sort INTEGER DEFAULT 0, seo_title TEXT DEFAULT '', seo_desc TEXT DEFAULT '', created TEXT DEFAULT CURRENT_TIMESTAMP, updated TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS lessons(id INTEGER PRIMARY KEY, course_id TEXT NOT NULL, n INTEGER NOT NULL, title TEXT NOT NULL, data TEXT DEFAULT '{}', FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE ON UPDATE CASCADE);
    CREATE TABLE IF NOT EXISTS seo(path TEXT PRIMARY KEY, title TEXT DEFAULT '', description TEXT DEFAULT '', og_image TEXT DEFAULT '', noindex INTEGER DEFAULT 0, updated TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS views(day TEXT, path TEXT, n INTEGER DEFAULT 0, PRIMARY KEY(day, path));
    CREATE TABLE IF NOT EXISTS visits(day TEXT, h TEXT, PRIMARY KEY(day, h));
    CREATE TABLE IF NOT EXISTS refs(day TEXT, host TEXT, n INTEGER DEFAULT 0, PRIMARY KEY(day, host));
    CREATE TABLE IF NOT EXISTS leads(id INTEGER PRIMARY KEY, kind TEXT, name TEXT, email TEXT, phone TEXT, message TEXT, extra TEXT, page TEXT, status TEXT DEFAULT 'new', created TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE INDEX IF NOT EXISTS lessons_course ON lessons(course_id, n);
    CREATE INDEX IF NOT EXISTS posts_date ON posts(status, date);
    ");
    // міграції старої схеми
    $cols = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    foreach (['role' => "TEXT DEFAULT 'student'", 'source' => "TEXT DEFAULT 'site'", 'wix_id' => 'TEXT', 'subscribed' => 'INTEGER DEFAULT 0', 'tags' => "TEXT DEFAULT ''", 'notes' => "TEXT DEFAULT ''", 'city' => "TEXT DEFAULT ''", 'last_seen' => 'TEXT'] as $c => $def)
        if (!in_array($c, $cols, true)) $pdo->exec("ALTER TABLE users ADD COLUMN $c $def");
    if (!in_array('role', $cols, true)) $pdo->exec("UPDATE users SET role = 'admin' WHERE is_admin = 1");
    $pc = array_column($pdo->query('PRAGMA table_info(progress)')->fetchAll(), 'name');
    foreach (['feedback' => 'TEXT', 'feedback_at' => 'TEXT'] as $c => $def) if (!in_array($c, $pc, true)) $pdo->exec("ALTER TABLE progress ADD COLUMN $c $def");
    seed_once($pdo);
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }

// ---------- початкові дані: блог, курси, контакти з Wix ----------
function seed_once(PDO $pdo): void {
    $done = $pdo->query("SELECT v FROM settings WHERE k = 'seeded'")->fetchColumn();
    if ($done) return;
    $pdo->beginTransaction();
    try {
        $sp = LMS_DIR . '/seed/posts.json';
        if (is_file($sp) && !(int)$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn()) {
            $st = $pdo->prepare('INSERT OR IGNORE INTO posts(slug, title, date, cat, cover, body, status) VALUES(?, ?, ?, ?, ?, ?, ?)');
            foreach (json_decode(file_get_contents($sp), true) ?: [] as $p) $st->execute([$p['slug'], $p['title'], $p['date'], $p['cat'], $p['cover'], $p['body'], 'published']);
        }
        $sc = LMS_DIR . '/seed/courses.json';
        if (is_file($sc) && !(int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn()) {
            $st = $pdo->prepare("INSERT INTO courses(id, title, subtitle, cover, card_img, page, price, facts, text, status, sort) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', ?)");
            $sl = $pdo->prepare('INSERT INTO lessons(course_id, n, title, data) VALUES(?, ?, ?, ?)');
            foreach (json_decode(file_get_contents($sc), true) ?: [] as $i => $c) {
                $st->execute([$c['id'], $c['title'], $c['subtitle'] ?? '', $c['cover'] ?? '', $c['card_img'] ?? '', $c['page'] ?? '', $c['price'] ?? '', implode("\n", $c['facts'] ?? []), $c['text'] ?? '', $i]);
                foreach ($c['lessons'] ?? [] as $n => $l) { $t = $l['title']; unset($l['title']); $sl->execute([$c['id'], $n + 1, $t, json_encode($l, JSON_UNESCAPED_UNICODE)]); }
            }
        }
        import_wix_contacts($pdo);
        $pdo->exec("INSERT OR REPLACE INTO settings(k, v) VALUES('seeded', datetime('now'))");
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}
// Контакти, вивантажені з Wix (lms/data/wix_contacts.json). Акаунтів без пароля: людина активує його через «Реєстрація» / «Забули пароль».
function import_wix_contacts(PDO $pdo): int {
    $f = LMS_DIR . '/data/wix_contacts.json';
    if (!is_file($f)) return 0;
    $st = $pdo->prepare("INSERT OR IGNORE INTO users(name, email, phone, pass, source, wix_id, subscribed, tags, city, created, last_seen) VALUES(?, ?, ?, '', 'wix', ?, ?, ?, ?, ?, ?)");
    $n = 0;
    foreach (json_decode(file_get_contents($f), true) ?: [] as $c) {
        $email = mb_strtolower(trim($c['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
        $name = trim(trim($c['first'] ?? '') . ' ' . trim($c['last'] ?? '')) ?: explode('@', $email)[0];
        $tags = ($c['member'] ?? '') === 'ACTIVE' ? 'wix-учасник' : 'wix-контакт';
        $st->execute([$name, $email, $c['phone'] ?? '', $c['id'] ?? '', ($c['subscr'] ?? '') === 'SUBSCRIBED' ? 1 : 0, $tags, $c['city'] ?? '', ($c['created'] ?? '') ?: date('Y-m-d'), ($c['lastActivity'] ?? '') ?: null]);
        $n += $st->rowCount();
    }
    return $n;
}

// ---------- helpers ----------
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $to): never { header('Location: ' . $to); exit; }
function csrf(): string { start_session(); if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">'; }
function check_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? ''))) { http_response_code(400); exit('Сесія застаріла. Оновіть сторінку й спробуйте ще раз.'); } }
function flash(?string $msg = null, string $type = 'ok') { if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; } $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function safe_next(?string $n): string { return ($n && preg_match('~^/(lms|admin)/[\w./?=&%-]*$~', $n)) ? $n : '/lms/'; }
function setting(string $k, string $def = ''): string { static $s = null; if ($s === null) $s = array_column(q('SELECT k, v FROM settings')->fetchAll(), 'v', 'k'); return (string)($s[$k] ?? $def); }
function set_setting(string $k, string $v): void { q('INSERT OR REPLACE INTO settings(k, v) VALUES(?, ?)', [$k, $v]); }
function slugify(string $s): string {
    $s = mb_strtolower(trim($s));
    $s = preg_replace('/[^0-9a-zа-яіїєґ]+/u', '-', $s);
    return trim((string)$s, '-') ?: 'post-' . date('YmdHis');
}
function uk_date(string $d): string {
    static $m = ['січня', 'лютого', 'березня', 'квітня', 'травня', 'червня', 'липня', 'серпня', 'вересня', 'жовтня', 'листопада', 'грудня'];
    $t = strtotime($d); return $t ? date('j', $t) . ' ' . $m[(int)date('n', $t) - 1] . ' ' . date('Y', $t) : $d;
}
function plain(string $html, int $len = 155): string {
    $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('>', '> ', $html)), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($t) <= $len) return $t;
    $t = mb_substr($t, 0, $len - 5); return mb_substr($t, 0, (int)mb_strrpos($t, ' ')) . '…';
}

function throttled(string $key, int $max = 8, int $win = 900): bool {
    q('DELETE FROM attempts WHERE at < ?', [time() - $win]);
    return (int)q('SELECT COUNT(*) FROM attempts WHERE key = ?', [$key])->fetchColumn() >= $max;
}
function attempt(string $key): void { q('INSERT INTO attempts(key, at) VALUES(?, ?)', [$key, time()]); }

// ---------- auth & roles ----------
function user(): ?array {
    static $u = false;
    if ($u === false) { start_session(); $u = !empty($_SESSION['uid']) ? (q('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']])->fetch() ?: null) : null; }
    return $u;
}
function role_rank(?array $u): int { return ['student' => 0, 'editor' => 1, 'admin' => 2][$u['role'] ?? 'student'] ?? 0; }
function is_staff(?array $u): bool { return role_rank($u) >= 1; }
function is_admin(?array $u): bool { return role_rank($u) >= 2; }
function require_login(string $back = '/lms/login.php'): array {
    $u = user();
    if (!$u) { flash('Увійдіть, щоб продовжити.', 'info'); redirect($back . '?next=' . urlencode($_SERVER['REQUEST_URI'])); }
    return $u;
}
function login_user(int $id): void { start_session(); session_regenerate_id(true); $_SESSION['uid'] = $id; q("UPDATE users SET last_login = datetime('now'), last_seen = datetime('now') WHERE id = ?", [$id]); }
// одноразове посилання (відновлення пароля, активація імпортованого акаунта, запрошення в команду)
function make_reset_link(int $uid, int $hours = 2): string {
    global $CFG;
    $t = bin2hex(random_bytes(24));
    q('DELETE FROM resets WHERE user_id = ? OR expires < ?', [$uid, time()]);
    q('INSERT INTO resets(token, user_id, expires) VALUES(?, ?, ?)', [hash('sha256', $t), $uid, time() + 3600 * $hours]);
    return rtrim($CFG['site_url'], '/') . '/lms/reset.php?t=' . $t;
}

// ---------- courses ----------
function course_row_to_array(array $r, bool $withLessons = true): array {
    $c = $r + ['facts_list' => array_values(array_filter(array_map('trim', explode("\n", (string)$r['facts']))))];
    if ($withLessons) {
        $c['lessons'] = [];
        foreach (q('SELECT * FROM lessons WHERE course_id = ? ORDER BY n, id', [$r['id']]) as $l) {
            $d = json_decode((string)$l['data'], true) ?: [];
            $c['lessons'][] = ['id' => (int)$l['id'], 'title' => $l['title']] + $d + ['video' => '', 'summary' => '', 'points' => [], 'links' => [], 'extra_videos' => [], 'homework' => '', 'quiz' => []];
        }
    }
    return $c;
}
// Курси для кабінету: опубліковані; співробітники бачать і чернетки (для перевірки)
function courses(bool $all = false): array {
    static $cache = [];
    $all = $all || is_staff(user());
    if (isset($cache[(int)$all])) return $cache[(int)$all];
    $rows = q('SELECT * FROM courses ' . ($all ? '' : "WHERE status = 'published' ") . 'ORDER BY sort, created')->fetchAll();
    $out = []; foreach ($rows as $r) $out[$r['id']] = course_row_to_array($r);
    return $cache[(int)$all] = $out;
}
function course(string $id): ?array { return courses()[$id] ?? null; }
function course_url(array $c): string { return $c['page'] ?: '/courses/' . $c['id'] . '/'; }
function enroll(int $uid, string $cid): void { if (course($cid)) q('INSERT OR IGNORE INTO enrollments(user_id, course) VALUES(?, ?)', [$uid, $cid]); }
function progress(int $uid, string $cid): array {
    $rows = q('SELECT * FROM progress WHERE user_id = ? AND course = ?', [$uid, $cid])->fetchAll();
    $p = []; foreach ($rows as $r) $p[(int)$r['lesson']] = $r; return $p;
}
function done_count(array $p, ?int $max = null): int { return count(array_filter($p, fn($r) => (int)$r['done'] === 1 && ($max === null || (int)$r['lesson'] <= $max))); }
function lesson_open(array $p, int $n): bool { return $n === 1 || (int)($p[$n - 1]['done'] ?? 0) === 1; }
function certificate_for(int $uid, string $cid): ?array { return q('SELECT * FROM certificates WHERE user_id = ? AND course = ?', [$uid, $cid])->fetch() ?: null; }
function issue_certificate(int $uid, string $cid): array {
    if ($c = certificate_for($uid, $cid)) return $c;
    $code = strtoupper($cid) . '-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    q('INSERT INTO certificates(code, user_id, course) VALUES(?, ?, ?)', [$code, $uid, $cid]);
    return certificate_for($uid, $cid);
}

// ---------- mail ----------
function send_mail(string $to, string $subject, string $body): bool {
    global $CFG;
    $h = "From: SetUp <{$CFG['mail_from']}>\r\nReply-To: {$CFG['admin_email']}\r\nContent-Type: text/plain; charset=UTF-8";
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $h);
}

// ---------- публічні блоки (ті самі класи, що в статичному сайті) ----------
function arrow(): string { static $a = null; return $a ??= (string)@file_get_contents(LMS_DIR . '/partials/AR.html'); }
function blog_card_html(array $p): string {
    return '<a class="post" href="/post/' . e($p['slug']) . '"><div class="pic">' . ($p['cover'] ? '<img src="' . e($p['cover']) . '" alt="" loading="lazy">' : '<i></i>') .
        '</div><div class="pb"><time datetime="' . e($p['date']) . '">' . e(uk_date($p['date'])) . '</time><h3>' . e($p['title']) . '</h3></div></a>';
}
function course_card_html(array $c): string {
    $facts = array_slice($c['facts_list'], 0, 3);
    return '<a class="course" href="' . e(course_url($c)) . '" data-cat="courses"><span class="tag">' . e($c['price'] ?: 'Безкоштовно') . '</span><div class="pic"><img src="' . e($c['card_img'] ?: $c['cover']) . '" alt="' . e($c['title']) . '" loading="lazy"></div><div class="body">' .
        '<h3>Курс ' . e($c['title']) . '</h3><div class="chips">' . implode('', array_map(fn($f) => '<span>' . e($f) . '</span>', $facts)) . '</div><p>' . e($c['text'] ?: $c['subtitle']) . '</p><span class="btn w">Дивитись курс' . arrow() . '</span></div></a>';
}
function published_courses(): array {
    $out = []; foreach (q("SELECT * FROM courses WHERE status = 'published' ORDER BY sort, created")->fetchAll() as $r) $out[] = course_row_to_array($r, false);
    return $out;
}

// ---------- аналітика й SEO ----------
function analytics_head(): string {
    $h = '';
    if ($v = setting('gsc_verify')) $h .= '<meta name="google-site-verification" content="' . e($v) . '">';
    if ($g = setting('gtm')) $h .= "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . e($g) . "');</script>";
    if ($g = setting('ga4')) $h .= '<script async src="https://www.googletagmanager.com/gtag/js?id=' . e($g) . '"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config","' . e($g) . '");</script>';
    if ($p = setting('fb_pixel')) $h .= "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','" . e($p) . "');fbq('track','PageView');</script>";
    return $h . setting('head_code');
}
function seo_override(string $path): ?array { return q('SELECT * FROM seo WHERE path = ?', [$path])->fetch() ?: null; }
function is_bot(): bool { return (bool)preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget|python|headless|lighthouse|monitor/i', $_SERVER['HTTP_USER_AGENT'] ?? ''); }
// вбудована статистика без cookie: перегляди, унікальні відвідувачі за день (хеш IP+браузер), джерела переходів
function track_view(string $path): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || is_bot() || !empty($_COOKIE['setup_staff'])) return;
    try {
        $day = date('Y-m-d');
        q('INSERT INTO views(day, path, n) VALUES(?, ?, 1) ON CONFLICT(day, path) DO UPDATE SET n = n + 1', [$day, mb_substr($path, 0, 300)]);
        q('INSERT OR IGNORE INTO visits(day, h) VALUES(?, ?)', [$day, substr(hash('sha256', $day . ($_SERVER['REMOTE_ADDR'] ?? '') . ($_SERVER['HTTP_USER_AGENT'] ?? '') . setting('salt', 'setup')), 0, 16)]);
        $ref = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_HOST);
        if ($ref && !str_ends_with($ref, $_SERVER['HTTP_HOST'] ?? 'setup.org.ua')) q('INSERT INTO refs(day, host, n) VALUES(?, ?, 1) ON CONFLICT(day, host) DO UPDATE SET n = n + 1', [$day, preg_replace('/^www\./', '', $ref)]);
    } catch (Throwable) {}
}

// Публічна PHP-сторінка в оформленні сайту
function render_public(string $layout, array $o, string $body): void {
    global $CFG;
    $path = $o['path'] ?? '/';
    $ov = seo_override($path);
    $title = ($ov['title'] ?? '') ?: $o['title'];
    $desc = ($ov['description'] ?? '') ?: ($o['desc'] ?? '');
    $og = ($ov['og_image'] ?? '') ?: ($o['og'] ?? '/assets/img/wix/d1c1d1_5c8ce06ebf124916969ef55dc757dd60.webp');
    if (str_starts_with($og, '/')) $og = rtrim($CFG['site_url'], '/') . $og;
    $head = analytics_head() . ($o['head'] ?? '') . (!empty($ov['noindex']) || !empty($o['noindex']) ? '<meta name="robots" content="noindex">' : '');
    $tpl = (string)@file_get_contents(LMS_DIR . "/partials/$layout.html");
    $canon = rtrim($CFG['site_url'], '/') . implode('/', array_map('rawurlencode', explode('/', $path)));
    echo strtr($tpl, ['{{TITLE}}' => e($title), '{{DESC}}' => e($desc), '{{CANON}}' => e($canon), '{{OGIMG}}' => e($og), '{{OGTYPE}}' => $o['ogtype'] ?? 'website',
        '{{HEAD}}' => $head, '{{BODYATTR}}' => isset($o['bodyclass']) ? ' class="' . e($o['bodyclass']) . '"' : '', '{{PROGRESS}}' => $o['progress'] ?? '', '{{BODY}}' => $body]);
    if (empty($o['notrack'])) track_view($path);
}
function render_404(): never {
    http_response_code(404);
    $f = SITE_DIR . '/404/index.html';
    echo is_file($f) ? file_get_contents($f) : 'Сторінку не знайдено';
    exit;
}

// ---------- оформлення кабінету ----------
function page_start(string $title, string $active = '/lms/'): void {
    $GLOBALS['__page_title'] = $title;
    ob_start();
    $u = user();
    echo '<div class="lmsbar"><div class="wrap"><a href="/lms/" class="lb-home">Мій кабінет</a>';
    if ($u) echo '<a href="/lms/profile.php">Профіль</a><span class="lb-user">' . e($u['name']) . '</span>' . (is_staff($u) ? '<a href="/admin/">Адмінка</a>' : '') . '<a href="/lms/logout.php">Вийти</a>';
    else echo '<a href="/lms/login.php">Увійти</a><a href="/lms/register.php" class="btn sm">Зареєструватися</a>';
    echo '</div></div><div class="lms">';
    if ($f = flash()) echo '<div class="wrap"><div class="note ' . e($f[1]) . '">' . e($f[0]) . '</div></div>';
}
function page_end(): void {
    echo '</div>';
    $body = (string)ob_get_clean();
    if ($u = user()) q("UPDATE users SET last_seen = datetime('now') WHERE id = ?", [$u['id']]);
    render_public('layout-lms', ['path' => strtok($_SERVER['REQUEST_URI'] ?? '/lms/', '?'), 'title' => $GLOBALS['__page_title'] . ' — SetUp', 'noindex' => true, 'notrack' => true, 'bodyclass' => 'lmsbody'], $body);
}
function yt(string $id, string $title = ''): string {
    if (preg_match('~(?:youtu\.be/|v=|embed/)([\w-]{11})~', $id, $m)) $id = $m[1];
    if (!preg_match('/^[\w-]{11}$/', $id)) return '';
    return '<div class="vid"><iframe src="https://www.youtube-nocookie.com/embed/' . e($id) . '?rel=0" title="' . e($title ?: 'Відео') . '" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe></div>';
}
