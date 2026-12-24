<?php
// Форми сайту: зберігаються в адмінці («Заявки», контакт додається в «Контакти») і дублюються листом на пошту.
declare(strict_types=1);
define('PUBLIC_PAGE', true);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
if (!empty($_POST['website'])) { exit('ok'); }                 // бот
$f = fn($k) => trim(mb_substr(strip_tags((string)($_POST[$k] ?? '')), 0, 4000));
$email = filter_var($f('email'), FILTER_VALIDATE_EMAIL);
if (!$email) { http_response_code(400); exit('bad email'); }
$email = mb_strtolower($email);
$kind = $f('kind') ?: 'Форма сайту';
$extra = [];
foreach ($_POST as $k => $v) if (strncmp((string)$k, 'x_', 2) === 0 && is_string($v)) $extra[str_replace('_', ' ', mb_substr(strip_tags((string)$k), 2, 60))] = $f($k);
$TO = 'office@setup.org.ua'; $saved = false;
try {
    require __DIR__ . '/lms/lib.php';
    $TO = $CFG['admin_email'] ?? $TO;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (throttled('form:' . $ip, 20, 3600)) { http_response_code(429); exit('too many'); }
    attempt('form:' . $ip);
    $page = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH) ?: '';
    q('INSERT INTO leads(kind, name, email, phone, message, extra, page) VALUES(?, ?, ?, ?, ?, ?, ?)', [$kind, $f('name'), $email, $f('phone'), $f('message'), json_encode($extra, JSON_UNESCAPED_UNICODE), mb_substr($page, 0, 300)]);
    // контакт: створити або доповнити
    $u = q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
    $sub = (int)(stripos($kind, 'розсил') !== false || ($extra['Розсилка'] ?? '') === 'так');
    if (!$u) q("INSERT INTO users(name, email, phone, pass, source, subscribed, tags, city) VALUES(?, ?, ?, '', 'form', ?, ?, ?)", [$f('name') ?: explode('@', $email)[0], $email, $f('phone'), $sub, mb_strtolower($kind), $extra['Місто'] ?? '']);
    else {
        $tags = array_filter(array_map('trim', explode(',', (string)$u['tags'])));
        if (!in_array(mb_strtolower($kind), $tags, true)) $tags[] = mb_strtolower($kind);
        q('UPDATE users SET phone = COALESCE(NULLIF(phone, \'\'), ?), subscribed = MAX(subscribed, ?), tags = ? WHERE id = ?', [$f('phone'), $sub, implode(', ', $tags), $u['id']]);
    }
    $saved = true;
} catch (Throwable $e) { error_log('[send.php] ' . $e->getMessage()); }
$ex = ''; foreach ($extra as $k => $v) $ex .= "$k: $v\n";
$body = "Форма: $kind\nІм'я: {$f('name')}\nEmail: $email\nТелефон: {$f('phone')}\n$ex\n{$f('message')}\n\n— setup.org.ua, " . date('Y-m-d H:i') . ($saved ? "\nЗаявка є в адмінці: https://setup.org.ua/admin/leads.php" : '');
$subj = '=?UTF-8?B?' . base64_encode("[setup.org.ua] $kind") . '?=';
$h = "From: SetUp site <no-reply@setup.org.ua>\r\nReply-To: $email\r\nContent-Type: text/plain; charset=UTF-8";
$mailed = @mail($TO, $subj, $body, $h);
if (!$mailed && !$saved) { http_response_code(500); exit('fail'); }
echo 'ok';
