<?php
require __DIR__ . '/lib.php';
$u = user();
page_start('Кабінет');
?>
<section class="s lms-top"><div class="wrap">
<div class="sh"><div><div class="eyebrow"><?= $u ? 'Мій кабінет' : 'Освітня платформа' ?></div><h2><?= $u ? 'Привіт, ' . e(explode(' ', $u['name'])[0]) . '!' : 'Курси SetUp' ?></h2>
<p class="lead"><?= $u ? 'Продовжуйте з місця, де зупинилися. Уроки відкриваються по черзі після тесту. Дані й сертифікати — у <a href="/lms/profile.php">профілі</a>.' : 'Зареєструйтеся, щоб проходити курси: уроки, тести, домашні завдання і сертифікат.' ?></p></div>
<?php if (!$u): ?><div class="row"><a class="btn" href="/lms/register.php">Зареєструватися</a><a class="btn o" href="/lms/login.php">Увійти</a></div><?php endif; ?></div>
<div class="lcourses">
<?php foreach (courses() as $id => $c):
    $n = count($c['lessons']); $p = $u ? progress((int)$u['id'], $id) : []; $d = done_count($p); $pct = $n ? (int)round($d / $n * 100) : 0;
    $enrolled = $u && q('SELECT 1 FROM enrollments WHERE user_id = ? AND course = ?', [$u['id'], $id])->fetch();
    $cert = $u ? certificate_for((int)$u['id'], $id) : null;
?>
<a class="lc" href="<?= $u ? '/lms/course.php?c=' . e($id) : '/lms/register.php?c=' . e($id) ?>">
<div class="pic"><img src="<?= e($c['cover']) ?>" alt=""></div>
<div class="pb"><span class="dn"><?= $n ?> уроків<?= $cert ? ' · сертифікат отримано ✦' : '' ?></span><h3><?= e($c['title']) ?></h3><p><?= e($c['subtitle']) ?></p>
<?php if ($enrolled): ?><div class="bar"><i style="width:<?= $pct ?>%"></i></div><small><?= $d ?> з <?= $n ?> · <?= $pct ?>%</small><span class="btn sm"><?= $d === 0 ? 'Почати' : ($d >= $n ? 'Переглянути' : 'Продовжити') ?></span>
<?php else: ?><span class="btn sm o"><?= $u ? 'Записатися' : 'Зареєструватися й почати' ?></span><?php endif; ?></div></a>
<?php endforeach; ?>
</div>
<?php if ($u): $fb = q("SELECT * FROM progress WHERE user_id = ? AND feedback IS NOT NULL AND feedback != '' ORDER BY feedback_at DESC LIMIT 10", [$u['id']])->fetchAll(); if ($fb): ?>
<h3 style="margin:56px 0 20px">Відгуки тренера на домашні завдання</h3><div class="lessons">
<?php foreach ($fb as $f): $cc = course($f['course']); if (!$cc) continue; $l = $cc['lessons'][(int)$f['lesson'] - 1] ?? null; ?>
<a class="ls done" href="/lms/lesson.php?c=<?= e($f['course']) ?>&l=<?= (int)$f['lesson'] ?>#hw"><span class="no">✉</span><div><b><?= e($cc['title']) ?> · урок <?= (int)$f['lesson'] ?><?= $l ? '. ' . e($l['title']) : '' ?></b><small><?= e(mb_strimwidth($f['feedback'], 0, 140, '…')) ?></small></div><span class="st"><?= e(substr((string)$f['feedback_at'], 0, 10)) ?></span></a>
<?php endforeach; ?></div><?php endif; endif; ?>
</div></section>
<?php page_end();
