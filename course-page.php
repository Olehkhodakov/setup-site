<?php
// Сторінка курсу, створеного в адмінці (для курсів без окремої статичної сторінки): /courses/<id>/
declare(strict_types=1);
define('PUBLIC_PAGE', true);
require __DIR__ . '/lms/lib.php';
start_session();
$staff = is_staff(user());
$r = q('SELECT * FROM courses WHERE id = ?' . ($staff ? '' : " AND status = 'published'"), [(string)($_GET['slug'] ?? '')])->fetch();
if (!$r) render_404();
$c = course_row_to_array($r);
$n = count($c['lessons']);
$chips = '<div class="chips">' . implode('', array_map(fn($f) => '<span>' . e($f) . '</span>', $c['facts_list'])) . '</div>';
$cta = '<div class="row" style="margin-top:24px"><a class="btn w" href="/lms/register.php?c=' . e($c['id']) . '">Зареєструватися й почати' . arrow() . '</a><a class="btn w" href="/lms/login.php?next=' . e(urlencode('/lms/course.php?c=' . $c['id'])) . '">Я вже маю акаунт</a></div>';
$hero = strtr((string)file_get_contents(LMS_DIR . '/partials/hero-courses.html'), ['{{H1}}' => 'Курс ' . e($c['title']), '{{SUB}}' => e($c['subtitle']), '{{EXTRA}}' => $chips . $cta]);
if ($c['cover']) $hero = preg_replace("~background-image:url\('[^']*'\)~", "background-image:url('" . e($c['cover']) . "')", $hero, 1);
$prog = '';
foreach ($c['lessons'] as $i => $l)
    $prog .= '<a class="ls open" href="/lms/register.php?c=' . e($c['id']) . '"><span class="no">' . ($i + 1) . '</span><div><b>Урок ' . ($i + 1) . '. ' . e($l['title']) . '</b><small>' . e($l['summary']) . '</small></div><span class="st">' . ($i === 0 ? '🔓 Відкрито' : '🔒 Після реєстрації') . '</span></a>';
$body = $hero . ($r['status'] !== 'published' ? '<div class="wrap"><div class="note info" style="margin-top:24px">Чернетка: курс бачать лише редактори.</div></div>' : '') .
    '<section class="s"><div class="wrap" style="max-width:980px">' . ($c['about'] ? '<div class="article">' . $c['about'] . '</div>' : '<p class="lead">' . e($c['text']) . '</p>') .
    ($n ? '<div id="lessons" style="margin-top:64px"><h2 style="margin-bottom:28px">Програма уроків</h2><div class="lessons pub">' . $prog . '</div></div>' : '') .
    '<div class="fbox" style="margin-top:64px"><div class="form"><div class="eyebrow">Реєстрація</div><h3>Готові розпочати?</h3><ul class="ticks"><li>' . $n . ' уроків з конспектами та відео</li><li>Тест на самоперевірку в кожному уроці</li><li>Домашні завдання з перевіркою</li><li>Сертифікат з номером для перевірки</li></ul>' .
    '<div class="row"><a class="btn" href="/lms/register.php?c=' . e($c['id']) . '">Зареєструватися' . arrow() . '</a></div></div></div></div></section>';
render_public('layout-courses', ['path' => '/courses/' . $c['id'] . '/', 'title' => $c['seo_title'] ?: 'Курс ' . $c['title'] . ' — SetUp', 'desc' => $c['seo_desc'] ?: ($c['text'] ?: $c['subtitle']), 'og' => $c['cover'], 'noindex' => $r['status'] !== 'published'], $body);
