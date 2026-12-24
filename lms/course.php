<?php
require __DIR__ . '/lib.php';
$u = require_login();
$cid = $_GET['c'] ?? ''; $c = course($cid) ?? redirect('/lms/');
enroll((int)$u['id'], $cid);
$p = progress((int)$u['id'], $cid); $n = count($c['lessons']); $d = done_count($p); $pct = (int)round($d / $n * 100);
$cert = $d >= $n ? issue_certificate((int)$u['id'], $cid) : null;
$next = 1; for ($i = 1; $i <= $n; $i++) { if (!(int)($p[$i]['done'] ?? 0)) { $next = $i; break; } $next = $n; }
page_start($c['title']);
?>
<section class="dhero lms-hero"><div class="dh-img" style="background-image:url('<?= e($c['cover']) ?>')"></div><div class="wrap"><div class="dh-panel">
<a class="back" href="/lms/">← Мій кабінет</a><h1>Курс <?= e($c['title']) ?></h1><p><?= e($c['subtitle']) ?></p>
<div class="bar big"><i style="width:<?= $pct ?>%"></i></div><p style="margin:0"><?= $d ?> з <?= $n ?> уроків пройдено · <?= $pct ?>%</p>
<div class="row"><?php if ($cert): ?><a class="btn g" href="/lms/certificate.php?c=<?= e($cid) ?>">Мій сертифікат ✦</a><?php else: ?><a class="btn w" href="/lms/lesson.php?c=<?= e($cid) ?>&l=<?= $next ?>"><?= $d ? 'Продовжити' : 'Почати' ?> · урок <?= $next ?></a><?php endif; ?></div>
</div></div></section>
<section class="s"><div class="wrap"><div class="lessons">
<?php foreach ($c['lessons'] as $i => $l): $no = $i + 1; $done = (int)($p[$no]['done'] ?? 0); $open = lesson_open($p, $no); ?>
<<?= $open ? 'a href="/lms/lesson.php?c=' . e($cid) . '&l=' . $no . '"' : 'div' ?> class="ls <?= $done ? 'done' : ($open ? 'open' : 'lock') ?>">
<span class="no"><?= $done ? '✓' : ($open ? $no : '🔒') ?></span><div><b>Урок <?= $no ?>. <?= e($l['title']) ?></b><small><?= e($l['summary']) ?></small></div>
<span class="st"><?= $done ? 'Пройдено' : ($open ? 'Відкрито' : 'Після уроку ' . ($no - 1)) ?></span></<?= $open ? 'a' : 'div' ?>>
<?php endforeach; ?>
</div>
<p class="help" style="margin-top:24px;color:var(--grey2)">Щоб відкрити наступний урок, пройдіть тест на самоперевірку (щонайменше <?= PASS_SCORE ?> з 3 правильних). Курс Debate+ — благодійний внесок 300 грн/міс: <a href="https://prt.mn/bEJTwwzNKd" target="_blank" rel="noopener">підтримати SetUp</a>.</p>
</div></section>
<?php page_end();
