<?php
// Блог із БД: /blog, /blog/categories/<категорія>, /post/<slug> (ті самі адреси, що були на Wix)
declare(strict_types=1);
define('PUBLIC_PAGE', true);
require __DIR__ . '/lms/lib.php';
start_session();
$staff = is_staff(user()); // редактор бачить чернетки (передперегляд)
$catUrl = fn(string $c) => '/blog/categories/' . mb_strtolower($c);
$live = "status = 'published' AND date <= date('now')";

function bhero(string $title, string $sub): string { return strtr((string)file_get_contents(LMS_DIR . '/partials/hero-blog.html'), ['{{H1}}' => $title, '{{SUB}}' => $sub]); }
function subscribe_box(): string { return (string)file_get_contents(LMS_DIR . '/partials/subscribe.html'); }

$slug = $_GET['slug'] ?? null; $cat = $_GET['cat'] ?? null;

if ($slug !== null) {
    $p = q('SELECT * FROM posts WHERE slug = ?' . ($staff ? '' : " AND $live"), [$slug])->fetch();
    if (!$p) render_404();
    $others = q("SELECT * FROM posts WHERE $live AND cat = ? AND id != ? ORDER BY date DESC LIMIT 3", [$p['cat'], $p['id']])->fetchAll();
    if (count($others) < 3) $others = q("SELECT * FROM posts WHERE $live AND id != ? ORDER BY date DESC LIMIT 3", [$p['id']])->fetchAll();
    $desc = $p['seo_desc'] ?: ($p['excerpt'] ?: plain($p['body']) ?: $p['title']);
    $ld = json_encode(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $p['title'], 'datePublished' => $p['date'], 'dateModified' => substr((string)$p['updated'], 0, 10),
        'image' => $p['cover'] ? rtrim($CFG['site_url'], '/') . $p['cover'] : null, 'mainEntityOfPage' => rtrim($CFG['site_url'], '/') . '/post/' . rawurlencode($p['slug']),
        'author' => ['@type' => 'Organization', 'name' => 'ГО «SetUp»'], 'publisher' => ['@type' => 'Organization', 'name' => 'ГО «SetUp»']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $draft = $p['status'] !== 'published' || $p['date'] > date('Y-m-d');
    $body = '<section class="art-hero"><div class="wrap" style="max-width:860px">' . ($draft ? '<div class="note info">Передперегляд: запис не опубліковано або запланований на ' . e(uk_date($p['date'])) . '.</div>' : '') .
        '<a class="back" href="' . e($catUrl($p['cat'])) . '">← Блог · ' . e($p['cat']) . '</a><h1>' . e($p['title']) . '</h1><time datetime="' . e($p['date']) . '">' . e(uk_date($p['date'])) . '</time></div></section>
<section class="s" style="padding-top:40px"><div class="wrap" style="max-width:860px">' . ($p['cover'] ? '<img class="art-cover" src="' . e($p['cover']) . '" alt="">' : '') . '<article class="article">' . $p['body'] . '</article>
<div class="row" style="margin-top:40px"><a class="btn" href="/blog">Усі записи</a><a class="btn o" href="https://prt.mn/bEJTwwzNKd" target="_blank" rel="noopener">Підтримати SetUp</a>' . ($staff ? '<a class="btn o" href="/admin/post.php?id=' . (int)$p['id'] . '">Редагувати</a>' : '') . '</div></div></section>
<section class="s alt"><div class="wrap"><div class="sh"><div><h2>Читайте також.</h2></div></div><div class="g3">' . implode('', array_map('blog_card_html', $others)) . '</div></div></section>';
    render_public('layout-blog', ['path' => '/post/' . $p['slug'], 'title' => ($p['seo_title'] ?: $p['title'] . ' — блог SetUp'), 'desc' => $desc, 'og' => $p['cover'], 'ogtype' => 'article',
        'head' => '<script type="application/ld+json">' . $ld . '</script>', 'progress' => '<div class="progress"></div>', 'noindex' => $draft], $body);
    exit;
}

$counts = array_column(q("SELECT cat, COUNT(*) n FROM posts WHERE $live GROUP BY cat")->fetchAll(), 'n', 'cat');
$total = array_sum($counts);
$chips = function (?string $active) use ($counts, $catUrl) {
    $h = '<div class="chips bcats"><a href="/blog"' . ($active === null ? ' class=on' : '') . '>Усі</a>';
    foreach (BLOG_CATS as $c) if (!empty($counts[$c])) $h .= '<a href="' . e($catUrl($c)) . '"' . ($c === $active ? ' class=on' : '') . '>' . e($c) . ' <small>' . (int)$counts[$c] . '</small></a>';
    return $h . '</div>';
};

if ($cat !== null) {
    $name = null; foreach (BLOG_CATS as $c) if (mb_strtolower($c) === mb_strtolower($cat)) $name = $c;
    if (!$name) render_404();
    $items = q("SELECT * FROM posts WHERE $live AND cat = ? ORDER BY date DESC, id DESC", [$name])->fetchAll();
    $descs = ['Статті' => 'Статті SetUp про аргументацію, менеджмент, комунікацію й навчання.', 'Новини' => 'Новини громадської організації SetUp.', 'Анонси' => 'Анонси подій, курсів, екскурсій і майстер-класів SetUp.', 'Конкурси' => 'Конкурси й тендери на закупівлю послуг ГО SetUp.'];
    $body = bhero(e($name) . '.', e($descs[$name])) . '<section class="s"><div class="wrap">' . $chips($name) . '<div class="g3 bgrid">' . implode('', array_map('blog_card_html', $items)) . '</div></div></section>' . subscribe_box();
    render_public('layout-blog', ['path' => $catUrl($name), 'title' => "$name — блог SetUp", 'desc' => $descs[$name]], $body);
    exit;
}

// індекс блогу: по 9 свіжих у кожній категорії
$side = '<nav class="side">'; $secs = '';
foreach (BLOG_CATS as $c) {
    if (empty($counts[$c])) continue;
    $id = slugify($c);
    $side .= '<a href="#' . e($id) . '">' . e($c) . '</a>';
    $items = q("SELECT * FROM posts WHERE $live AND cat = ? ORDER BY date DESC, id DESC LIMIT 9", [$c])->fetchAll();
    $secs .= '<div id="' . e($id) . '" class="bsec"><div class="bsh"><h2>' . e($c) . '</h2><a class="btn o sm" href="' . e($catUrl($c)) . '">Усі ' . (int)$counts[$c] . arrow() . '</a></div><div class="slider posts"><button class="prev" aria-label="Назад">' . arrow() . '</button><div class="track">' .
        implode('', array_map('blog_card_html', $items)) . '</div><button class="next" aria-label="Далі">' . arrow() . '</button></div></div>';
}
$side .= '</nav>';
$body = bhero('Блог.<br>Читай, слідкуй.', $total . ' записів з 2022 року: статті, новини, анонси подій і конкурси.') . '<section class="s"><div class="wrap cwrap">' . $side . '<div class="cmain">' . $secs . '</div></div></section>' . subscribe_box();
render_public('layout-blog', ['path' => '/blog', 'title' => 'Блог — SetUp', 'desc' => 'Статті про аргументацію, менеджмент і комунікацію, анонси, новини й конкурси SetUp.'], $body);
