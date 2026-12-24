<?php
require __DIR__ . '/_inc.php';
$me = admin_require('editor');
const CODE_KEYS = ['ga4' => ['Google Analytics 4 — ідентифікатор', 'G-XXXXXXXXXX', '/^G-[A-Z0-9]{4,15}$/'], 'gtm' => ['Google Tag Manager — контейнер', 'GTM-XXXXXXX', '/^GTM-[A-Z0-9]{4,10}$/'],
    'fb_pixel' => ['Meta (Facebook) Pixel — ID', '123456789012345', '/^\d{8,20}$/'], 'gsc_verify' => ['Google Search Console — код підтвердження', 'з тегу google-site-verification', '/^[\w-]{10,80}$/']];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin($me)) {
    check_csrf();
    $bad = [];
    foreach (CODE_KEYS as $k => [$label, , $re]) {
        $v = trim((string)($_POST[$k] ?? ''));
        if ($k === 'gsc_verify' && preg_match('~content="([^"]+)"~', $v, $m)) $v = $m[1];
        if ($v !== '' && !preg_match($re, $v)) { $bad[] = $label; continue; }
        set_setting($k, $v);
    }
    set_setting('head_code', trim((string)($_POST['head_code'] ?? '')));
    flash($bad ? 'Не збережено (перевірте формат): ' . implode(', ', $bad) : 'Збережено. Коди вже додані на всі сторінки сайту.', $bad ? 'err' : 'ok');
    redirect('analytics.php#settings');
}
$days = in_array((int)($_GET['d'] ?? 30), [7, 30, 90, 365], true) ? (int)($_GET['d'] ?? 30) : 30;
$from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days')); $prevFrom = date('Y-m-d', strtotime('-' . (2 * $days - 1) . ' days'));
$views = (int)q('SELECT COALESCE(SUM(n), 0) FROM views WHERE day >= ?', [$from])->fetchColumn();
$vis = (int)q('SELECT COUNT(*) FROM visits WHERE day >= ?', [$from])->fetchColumn();
$pViews = (int)q('SELECT COALESCE(SUM(n), 0) FROM views WHERE day >= ? AND day < ?', [$prevFrom, $from])->fetchColumn();
$regs = (int)q("SELECT COUNT(*) FROM users WHERE pass != '' AND created >= ?", [$from])->fetchColumn();
$leadsN = (int)q('SELECT COUNT(*) FROM leads WHERE created >= ?', [$from])->fetchColumn();
$series = array_column(q('SELECT day, SUM(n) n FROM views WHERE day >= ? GROUP BY day', [$from])->fetchAll(), 'n', 'day');
$vseries = array_column(q('SELECT day, COUNT(*) n FROM visits WHERE day >= ? GROUP BY day', [$from])->fetchAll(), 'n', 'day');
$top = q('SELECT path, SUM(n) n FROM views WHERE day >= ? GROUP BY path ORDER BY n DESC LIMIT 20', [$from])->fetchAll();
$refs = q('SELECT host, SUM(n) n FROM refs WHERE day >= ? GROUP BY host ORDER BY n DESC LIMIT 15', [$from])->fetchAll();
$titles = array_column(q('SELECT slug, title FROM posts')->fetchAll(), 'title', 'slug');
$delta = $pViews ? round(($views - $pViews) / $pViews * 100) : null;
admin_head('Аналітика', 'analytics.php');
?>
<div class="ph"><div><h1>Аналітика</h1><p class="muted">Вбудована статистика сайту (без cookie і без банера згоди). Для глибшої аналітики підключіть Google Analytics нижче.</p></div>
<div class="tabs"><?php foreach ([7 => '7 днів', 30 => '30 днів', 90 => '90 днів', 365 => 'Рік'] as $k => $v): ?><a href="?d=<?= $k ?>"<?= $days === $k ? ' class="on"' : '' ?>><?= $v ?></a><?php endforeach; ?></div></div>
<div class="kpis"><div class="kpi"><b><?= $views ?></b><span>переглядів<?= $delta !== null ? ' · <em class="' . ($delta >= 0 ? 'up' : 'down') . '">' . ($delta >= 0 ? '+' : '') . $delta . '%</em> до попереднього періоду' : '' ?></span></div>
<div class="kpi"><b><?= $vis ?></b><span>відвідувачів (унікальних за день)</span></div><div class="kpi"><b><?= $regs ?></b><span>реєстрацій у кабінеті</span></div><div class="kpi"><b><?= $leadsN ?></b><span>заявок з форм</span></div></div>
<div class="card"><h2>Перегляди по днях</h2>
<?php $step = $days > 90 ? 7 : 1; $bins = [];
for ($i = $days - 1; $i >= 0; $i -= $step) { $n = 0; $v = 0; for ($j = 0; $j < $step && $i - $j >= 0; $j++) { $dd = date('Y-m-d', strtotime('-' . ($i - $j) . ' days')); $n += (int)($series[$dd] ?? 0); $v += (int)($vseries[$dd] ?? 0); } $bins[] = [date('Y-m-d', strtotime("-$i days")), $n, $v]; }
$max = max(1, ...array_column($bins, 1)); echo '<div class="bars' . ($days > 30 ? ' dense' : '') . '">';
foreach ($bins as [$lbl, $n, $v]) echo '<div class="b" title="' . e(uk_date($lbl)) . ($step > 1 ? ' (тиждень)' : '') . ': ' . $n . ' переглядів, ' . $v . ' відвідувачів"><i style="height:' . round($n / $max * 100) . '%"></i><em style="height:' . round($v / $max * 100) . '%"></em></div>';
echo '</div>'; ?><p class="muted small"><span class="lg a"></span>перегляди <span class="lg b"></span>відвідувачі</p></div>
<div class="grid2"><div class="card flush"><h2 class="pad">Популярні сторінки</h2><table class="tbl">
<?php foreach ($top as $t): $name = str_starts_with($t['path'], '/post/') ? ($titles[substr($t['path'], 6)] ?? $t['path']) : $t['path']; ?><tr><td><a href="<?= e($t['path']) ?>" target="_blank"><?= e($name) ?></a><?= $name !== $t['path'] ? '<br><span class="muted small">' . e($t['path']) . '</span>' : '' ?></td><td class="r"><b><?= (int)$t['n'] ?></b></td></tr><?php endforeach; ?>
<?php if (!$top) echo '<tr><td class="muted">Даних ще немає — статистика почне збиратися після запуску сайту.</td></tr>'; ?></table></div>
<div class="card flush"><h2 class="pad">Звідки приходять</h2><table class="tbl">
<?php foreach ($refs as $r): ?><tr><td><?= e($r['host']) ?></td><td class="r"><b><?= (int)$r['n'] ?></b></td></tr><?php endforeach; ?>
<?php if (!$refs) echo '<tr><td class="muted">Поки немає переходів з інших сайтів.</td></tr>'; ?></table></div></div>

<form class="card form" id="settings" method="post"><?= csrf_field() ?><h2>Коди аналітики й маркетингу</h2>
<p class="muted small">Додаються на всі сторінки сайту автоматично. <?= is_admin($me) ? '' : 'Змінювати може лише адміністратор.' ?></p>
<div class="two"><?php foreach (CODE_KEYS as $k => [$label, $ph]) echo field($k, $label, setting($k), 'text', 'placeholder="' . e($ph) . '"' . (is_admin($me) ? '' : ' disabled')); ?></div>
<?= field('head_code', 'Інший код у <head> (напр. Hotjar, TikTok Pixel)', setting('head_code'), 'textarea', 'rows="4" spellcheck="false" class="mono"' . (is_admin($me) ? '' : ' disabled'), 'Вставляйте лише код від перевірених сервісів') ?>
<?php if (is_admin($me)): ?><button class="btn">Зберегти</button><?php endif; ?>
<details style="margin-top:20px"><summary><b>Як підключити Google Search Console</b></summary><ol class="small"><li>Відкрийте search.google.com/search-console → «Додати ресурс» → «Префікс URL»: <code>https://setup.org.ua</code>.</li><li>Оберіть спосіб «HTML-тег», скопіюйте тег і вставте в поле «Google Search Console» вище — збережіть.</li><li>Натисніть «Підтвердити» в Search Console.</li><li>У розділі «Файли Sitemap» додайте <code>sitemap.xml</code>.</li></ol></details></form>
<?php admin_foot();
