<?php
require __DIR__ . '/lib.php';
$u = require_login(); $cid = $_GET['c'] ?? ''; $c = course($cid) ?? redirect('/lms/');
$n = count($c['lessons']); $p = progress((int)$u['id'], $cid);
if (done_count($p) < $n) { flash('Сертифікат стане доступним після всіх уроків.', 'info'); redirect('/lms/course.php?c=' . urlencode($cid)); }
$cert = issue_certificate((int)$u['id'], $cid);
$months = ['січня','лютого','березня','квітня','травня','червня','липня','серпня','вересня','жовтня','листопада','грудня'];
$t = strtotime($cert['issued']); $date = date('j', $t) . ' ' . $months[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
page_start('Сертифікат · ' . $c['title']);
?>
<section class="s"><div class="wrap"><div class="row noprint" style="margin-bottom:24px"><a class="back dk" href="/lms/course.php?c=<?= e($cid) ?>">← До курсу</a><button class="btn" onclick="print()">Завантажити PDF / друк</button></div>
<div class="cert"><i class="b1"></i><i class="b2"></i><i class="b3"></i>
<img class="clogo" src="/assets/img/wix/d1c1d1_e284615c5b734ff29925f74828d2952f.webp" alt="SetUp">
<div class="ck">Сертифікат</div><p class="cs">засвідчує, що</p><h1><?= e($u['name']) ?></h1>
<p class="cs">успішно завершив(-ла) онлайн-курс</p><h2><?= e($c['title']) ?></h2><p class="cd"><?= e($c['subtitle']) ?> · <?= $n ?> уроків з тестами та домашніми завданнями</p>
<div class="cf"><div><b><?= e($date) ?></b><span>Дата видачі</span></div><div><b>Олег Ходаков</b><span>Голова ГО «SetUp»</span></div><div><b><?= e($cert['code']) ?></b><span>Перевірка: setup.org.ua/lms/verify.php</span></div></div></div>
</div></section>
<?php page_end();
