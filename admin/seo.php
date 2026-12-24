<?php
require __DIR__ . '/_inc.php';
admin_require('editor');
// усі сторінки сайту з їхніми поточними заголовками/описами
function page_meta(string $path): array {
    $f = SITE_DIR . rtrim($path, '/') . '/index.html';
    $h = is_file($f) ? (string)file_get_contents($f, false, null, 0, 6000) : '';
    preg_match('~<title>(.*?)</title>~s', $h, $t); preg_match('~<meta name="description" content="([^"]*)"~', $h, $d); preg_match('~<meta property="og:image" content="([^"]*)"~', $h, $o);
    return ['title' => html_entity_decode($t[1] ?? '', ENT_QUOTES), 'desc' => html_entity_decode($d[1] ?? '', ENT_QUOTES), 'og' => $o[1] ?? ''];
}
$pages = [];
foreach (json_decode((string)@file_get_contents(LMS_DIR . '/seed/pages.json'), true) ?: [] as $p) $pages[$p['path']] = page_meta($p['path']) + ['kind' => 'Сторінка'];
foreach (q("SELECT * FROM courses WHERE page = ''") as $c) $pages['/courses/' . $c['id'] . '/'] = ['title' => $c['seo_title'] ?: 'Курс ' . $c['title'] . ' — SetUp', 'desc' => $c['seo_desc'] ?: ($c['text'] ?: $c['subtitle']), 'og' => $c['cover'], 'kind' => 'Курс', 'edit' => 'course.php?id=' . urlencode($c['id'])];
$pages['/blog'] = ['title' => 'Блог — SetUp', 'desc' => 'Статті про аргументацію, менеджмент і комунікацію, анонси, новини й конкурси SetUp.', 'og' => '', 'kind' => 'Блог'];
$ov = []; foreach (q('SELECT * FROM seo') as $r) $ov[$r['path']] = $r;

$path = (string)($_GET['path'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $path = (string)($_POST['path'] ?? '');
    if (!isset($pages[$path]) && !preg_match('~^/[\w/%.-]*$~u', $path)) redirect('seo.php');
    if (($_POST['act'] ?? '') === 'reset') q('DELETE FROM seo WHERE path = ?', [$path]);
    else q("INSERT OR REPLACE INTO seo(path, title, description, og_image, noindex, updated) VALUES(?, ?, ?, ?, ?, datetime('now'))", [$path, trim($_POST['title'] ?? ''), trim($_POST['description'] ?? ''), trim($_POST['og_image'] ?? ''), empty($_POST['noindex']) ? 0 : 1]);
    flash('SEO збережено. Зміни вже на сайті.'); redirect('seo.php?path=' . urlencode($path));
}
// блог: перевірка записів
$posts = q("SELECT id, slug, title, seo_title, seo_desc, excerpt, body FROM posts WHERE status = 'published'")->fetchAll();
$postIssues = 0; foreach ($posts as $p) if (seo_check($p['seo_title'] ?: $p['title'] . ' — блог SetUp', $p['seo_desc'] ?: ($p['excerpt'] ?: plain($p['body'])))) $postIssues++;
$v30 = array_column(q("SELECT path, SUM(n) n FROM views WHERE day >= date('now', '-30 day') GROUP BY path")->fetchAll(), 'n', 'path');
admin_head('SEO сторінок', 'seo.php');
if ($path !== '' && isset($pages[$path])):
    $pg = $pages[$path]; $o = $ov[$path] ?? ['title' => '', 'description' => '', 'og_image' => '', 'noindex' => 0];
?>
<div class="ph"><div><a class="back" href="seo.php">← SEO сторінок</a><h1><?= e($path) ?></h1><p class="muted"><a href="<?= e($path) ?>" target="_blank">Відкрити сторінку ↗</a></p></div></div>
<div class="ed-grid"><form class="card form seo-box" method="post"><?= csrf_field() ?><input type="hidden" name="path" value="<?= e($path) ?>">
<h2>Заголовок і опис для Google та соцмереж</h2><p class="muted small">Залиште поле порожнім, щоб використовувати текст за замовчуванням (показаний сірим).</p>
<div class="gprev"><span class="gu">setup.org.ua<?= e(str_replace('/', ' › ', rtrim($path, '/'))) ?></span><span class="gt" data-for="title" data-default="<?= e($pg['title']) ?>"></span><span class="gd" data-for="description" data-default="<?= e($pg['desc']) ?>"></span></div>
<?= field('title', 'SEO-заголовок', $o['title'], 'text', 'data-count="60" placeholder="' . e($pg['title']) . '"') ?>
<?= field('description', 'SEO-опис', $o['description'], 'textarea', 'rows="3" data-count="160" placeholder="' . e($pg['desc']) . '"') ?>
<label class="fl"><span>Картинка для соцмереж (1200×630)</span></label><div class="cover" id="ogP"><?php $og = $o['og_image'] ?: $pg['og']; if ($og) echo '<img src="' . e($og) . '" alt="">'; ?></div><input type="hidden" name="og_image" id="ogI" value="<?= e($o['og_image']) ?>"><button type="button" class="btn o sm" data-upload="#ogI">Завантажити свою</button>
<label class="chk" style="margin-top:16px"><input type="checkbox" name="noindex" value="1" <?= (int)$o['noindex'] ? 'checked' : '' ?>> Сховати сторінку від пошукових систем (noindex)</label>
<div class="row"><button class="btn">Зберегти</button><?php if (isset($ov[$path])): ?><button class="btn o" name="act" value="reset" formnovalidate>Повернути як було</button><?php endif; ?></div></form>
<aside><div class="card"><h3>Поради</h3><ul class="tips"><li>Заголовок: 30–60 символів, головне слово — на початку.</li><li>Опис: 70–160 символів, що людина отримає на сторінці + заклик.</li><li>Кожна сторінка — унікальний заголовок і опис.</li><li>Перегляди за 30 днів: <b><?= (int)($v30[$path] ?? 0) ?></b></li></ul></div></aside></div>
<?php else: ?>
<div class="ph"><div><h1>SEO сторінок</h1><p class="muted">Заголовки й описи, які бачать Google і соцмережі. Тут можна переписати їх для будь-якої сторінки без програміста. Для записів блогу SEO редагується в самому записі.</p></div></div>
<div class="kpis"><a class="kpi" href="posts.php"><b><?= count($posts) ?></b><span>записів блогу · <?= $postIssues ?> з порадами щодо SEO</span></a><a class="kpi" href="/sitemap.xml" target="_blank"><b>sitemap.xml</b><span>оновлюється автоматично ↗</span></a><a class="kpi" href="analytics.php#settings"><b>Search Console</b><span>підключення — в «Аналітиці»</span></a></div>
<div class="card flush"><table class="tbl hover"><thead><tr><th>Сторінка</th><th>Заголовок / опис</th><th>Перевірка</th><th class="r">Переглядів за 30 дн</th></tr></thead>
<?php foreach ($pages as $pth => $pg): $o = $ov[$pth] ?? null; $t = ($o['title'] ?? '') ?: $pg['title']; $dsc = ($o['description'] ?? '') ?: $pg['desc']; $w = seo_check($t, $dsc); $href = $pg['edit'] ?? 'seo.php?path=' . urlencode($pth); ?>
<tr onclick="location='<?= e($href) ?>'"><td><a href="<?= e($href) ?>"><b><?= e($pth) ?></b></a><br><span class="muted small"><?= e($pg['kind']) ?><?= $o ? ' · змінено' : '' ?><?= !empty($o['noindex']) ? ' · <b>noindex</b>' : '' ?></span></td>
<td class="small"><b><?= e($t) ?></b><br><span class="muted"><?= e(mb_strimwidth($dsc, 0, 120, '…')) ?></span></td>
<td><?php if (!$w) echo '<span class="pill green">ок</span>'; foreach ($w as [$lvl, $msg]) echo '<span class="pill ' . ($lvl === 'err' ? 'new' : 'warn') . '">' . e($msg) . '</span> '; ?></td>
<td class="r"><?= (int)($v30[$pth] ?? $v30[rtrim($pth, '/')] ?? 0) ?></td></tr><?php endforeach; ?>
</table></div>
<?php endif; admin_foot();
