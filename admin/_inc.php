<?php
// Спільне для адмінки: доступ за ролями, оформлення, дрібні помічники.
declare(strict_types=1);
require __DIR__ . '/../lms/lib.php';
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: frame-ancestors 'self'");

const ADMIN_NAV = [
    ['index.php', 'Огляд', 'editor', 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z'],
    ['contacts.php', 'Контакти', 'admin', 'M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5C15 14.17 10.33 13 8 13zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z'],
    ['leads.php', 'Заявки', 'admin', 'M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z'],
    ['posts.php', 'Блог', 'editor', 'M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zM16 18H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z'],
    ['courses.php', 'Курси', 'editor', 'M12 3L1 9l11 6 9-4.91V17h2V9L12 3zM5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z'],
    ['homework.php', 'Домашні завдання', 'editor', 'M19 3h-4.18C14.4 1.84 13.3 1 12 1s-2.4.84-2.82 2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 0c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm-2 14l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z'],
    ['analytics.php', 'Аналітика', 'editor', 'M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zm5.6 8H19v6h-2.8v-6z'],
    ['seo.php', 'SEO сторінок', 'editor', 'M15.5 14h-.79l-.28-.27A6.47 6.47 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z'],
    ['team.php', 'Команда', 'admin', 'M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z'],
];

function admin_require(string $role = 'editor'): array {
    $u = user();
    if (!$u) { flash('Увійдіть, щоб відкрити адмінку.', 'info'); redirect('/lms/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); }
    if (role_rank($u) < ['editor' => 1, 'admin' => 2][$role]) {
        http_response_code(403);
        admin_head('Немає доступу', '');
        echo '<div class="card"><h2>Немає доступу</h2><p>' . (is_staff($u) ? 'Цей розділ доступний лише адміністраторам.' : 'Адмінка доступна команді SetUp. Попросіть адміністратора додати вас у розділі «Команда».') . '</p><p><a class="btn" href="/lms/">До кабінету</a></p></div>';
        admin_foot(); exit;
    }
    // не рахувати візити команди у вбудованій статистиці
    if (empty($_COOKIE['setup_staff'])) setcookie('setup_staff', '1', ['expires' => time() + 86400 * 365, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    return $u;
}
function admin_head(string $title, string $active): void {
    $u = user();
    echo '<!DOCTYPE html><html lang="uk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>' . e($title) . ' · Адмінка SetUp</title><link rel="icon" href="/assets/img/favicon.png"><link rel="stylesheet" href="/admin/admin.css?v=3"><meta name="csrf" content="' . e(csrf()) . '"></head><body>
<aside class="side"><a class="brand" href="/admin/"><img src="/assets/img/wix/d1c1d1_e284615c5b734ff29925f74828d2952f.webp" alt="SetUp"><span>Адмінка</span></a><nav>';
    foreach (ADMIN_NAV as [$href, $name, $role, $icon]) {
        if ($u && role_rank($u) < ['editor' => 1, 'admin' => 2][$role]) continue;
        $badge = '';
        if ($href === 'leads.php' && $u && is_admin($u)) { $n = (int)q("SELECT COUNT(*) FROM leads WHERE status = 'new'")->fetchColumn(); if ($n) $badge = '<b class="bdg">' . $n . '</b>'; }
        if ($href === 'homework.php' && $u && is_staff($u)) { $n = (int)q("SELECT COUNT(*) FROM progress WHERE homework IS NOT NULL AND homework != '' AND (feedback IS NULL OR feedback = '' OR feedback_at < hw_at)")->fetchColumn(); if ($n) $badge = '<b class="bdg">' . $n . '</b>'; }
        echo '<a href="/admin/' . $href . '"' . ($active === $href ? ' class="on"' : '') . '><svg viewBox="0 0 24 24"><path d="' . $icon . '"/></svg>' . e($name) . $badge . '</a>';
    }
    echo '</nav><div class="me">' . ($u ? '<b>' . e($u['name']) . '</b><span>' . e(ROLES[$u['role']] ?? '') . '</span>' : '') . '<a href="/" target="_blank">Відкрити сайт ↗</a><a href="/lms/">Мій кабінет</a><a href="/lms/logout.php">Вийти</a></div></aside>
<main class="main"><button class="burger" onclick="document.body.classList.toggle(\'nav\')" aria-label="Меню">☰</button>';
    if ($f = flash()) echo '<div class="note ' . e($f[1]) . '">' . e($f[0]) . '</div>';
}
function admin_foot(string $js = ''): void {
    echo '</main><script src="/admin/admin.js?v=3"></script>' . $js . '</body></html>';
}
function field(string $name, string $label, $value = '', string $type = 'text', string $extra = '', string $help = ''): string {
    if ($type === 'textarea') $in = '<textarea name="' . e($name) . '" ' . $extra . '>' . e($value) . '</textarea>';
    else $in = '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" ' . $extra . '>';
    return '<label class="fl"><span>' . e($label) . '</span>' . $in . ($help ? '<small>' . $help . '</small>' : '') . '</label>';
}
function select_field(string $name, string $label, array $opts, $value, string $extra = ''): string {
    $h = '<label class="fl"><span>' . e($label) . '</span><select name="' . e($name) . '" ' . $extra . '>';
    foreach ($opts as $k => $v) $h .= '<option value="' . e($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . e($v) . '</option>';
    return $h . '</select></label>';
}
function pager(int $total, int $per, int $page, array $keep): string {
    $pages = (int)ceil($total / $per); if ($pages <= 1) return '';
    $h = '<div class="pager">';
    for ($i = 1; $i <= $pages; $i++) $h .= '<a href="?' . e(http_build_query($keep + ['p' => $i])) . '"' . ($i === $page ? ' class="on"' : '') . '>' . $i . '</a>';
    return $h . '</div>';
}
function ago(?string $dt): string {
    if (!$dt) return '—';
    $s = time() - strtotime($dt . (strlen($dt) <= 10 ? '' : ' UTC'));
    if ($s < 3600) return max(1, intdiv($s, 60)) . ' хв тому';
    if ($s < 86400) return intdiv($s, 3600) . ' год тому';
    if ($s < 86400 * 30) return intdiv($s, 86400) . ' дн тому';
    return substr($dt, 0, 10);
}
function source_label(string $s): string { return ['wix' => 'Старий сайт (Wix)', 'site' => 'Реєстрація', 'form' => 'Форма сайту', 'admin' => 'Додано вручну'][$s] ?? $s; }
// оцінка SEO-тегів
function seo_check(string $title, string $desc): array {
    $w = [];
    $tl = mb_strlen($title); $dl = mb_strlen($desc);
    if (!$tl) $w[] = ['err', 'Немає заголовка']; elseif ($tl < 25) $w[] = ['warn', "Заголовок короткий ($tl)"]; elseif ($tl > 65) $w[] = ['warn', "Заголовок задовгий ($tl, Google обріже після ~60)"];
    if (!$dl) $w[] = ['err', 'Немає опису']; elseif ($dl < 70) $w[] = ['warn', "Опис короткий ($dl)"]; elseif ($dl > 165) $w[] = ['warn', "Опис задовгий ($dl, Google обріже після ~160)"];
    return $w;
}
