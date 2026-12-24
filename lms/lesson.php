<?php
require __DIR__ . '/lib.php';
$u = require_login(); $uid = (int)$u['id'];
$cid = $_GET['c'] ?? ''; $c = course($cid) ?? redirect('/lms/');
$no = max(1, (int)($_GET['l'] ?? 1)); $n = count($c['lessons']);
if ($no > $n) redirect('/lms/course.php?c=' . urlencode($cid));
enroll($uid, $cid);
$p = progress($uid, $cid);
if (!lesson_open($p, $no)) { flash('Спершу пройдіть попередній урок.', 'info'); redirect('/lms/course.php?c=' . urlencode($cid)); }
$L = $c['lessons'][$no - 1]; $row = $p[$no] ?? null; $result = null;
q('INSERT OR IGNORE INTO progress(user_id, course, lesson) VALUES(?, ?, ?)', [$uid, $cid, $no]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['act'] ?? '') === 'quiz') {
        $score = 0; $ans = $_POST['a'] ?? [];
        foreach ($L['quiz'] as $i => $qq) if (isset($ans[$i]) && (int)$ans[$i] === (int)$qq['a']) $score++;
        $passed = $score >= min(PASS_SCORE, count($L['quiz']));
        q("UPDATE progress SET quiz_score = MAX(quiz_score, ?), done = CASE WHEN ? THEN 1 ELSE done END, done_at = CASE WHEN ? AND done_at IS NULL THEN datetime('now') ELSE done_at END WHERE user_id = ? AND course = ? AND lesson = ?", [$score, $passed ? 1 : 0, $passed ? 1 : 0, $uid, $cid, $no]);
        $_SESSION['quiz'][$cid][$no] = ['score' => $score, 'ans' => array_map('intval', $ans), 'passed' => $passed];
        if ($passed && $no === $n) { issue_certificate($uid, $cid); flash('Вітаємо! Курс пройдено — сертифікат готовий ✦'); redirect('/lms/certificate.php?c=' . urlencode($cid)); }
        redirect("/lms/lesson.php?c=" . urlencode($cid) . "&l=$no#quiz");
    }
    if (($_POST['act'] ?? '') === 'hw') {
        $hw = trim(mb_substr($_POST['hw'] ?? '', 0, 8000));
        q("UPDATE progress SET homework = ?, hw_at = datetime('now') WHERE user_id = ? AND course = ? AND lesson = ?", [$hw, $uid, $cid, $no]);
        flash('Домашнє завдання збережено. Тренер побачить його в кабінеті.'); redirect("/lms/lesson.php?c=" . urlencode($cid) . "&l=$no#hw");
    }
}
$p = progress($uid, $cid); $row = $p[$no]; $res = $_SESSION['quiz'][$cid][$no] ?? null; unset($_SESSION['quiz'][$cid][$no]);
$done = (int)$row['done'] === 1;
page_start('Урок ' . $no . '. ' . $L['title'] . ' · ' . $c['title']);
?>
<section class="lhead"><div class="wrap"><a class="back dk" href="/lms/course.php?c=<?= e($cid) ?>">← <?= e($c['title']) ?></a>
<div class="eyebrow">Урок <?= $no ?> з <?= $n ?></div><h1><?= e($L['title']) ?></h1><p class="lead"><?= e($L['summary']) ?></p>
<div class="steps"><?php for ($i = 1; $i <= $n; $i++): $dd = (int)($p[$i]['done'] ?? 0); $op = lesson_open($p, $i); ?><<?= $op ? 'a href="/lms/lesson.php?c=' . e($cid) . '&l=' . $i . '"' : 'span' ?> class="<?= $i === $no ? 'cur' : ($dd ? 'ok' : ($op ? '' : 'lk')) ?>" title="Урок <?= $i ?>"><?= $i ?></<?= $op ? 'a' : 'span' ?>><?php endfor; ?></div>
</div></section>
<section class="s lbody"><div class="wrap lgrid"><article>
<?php if (!empty($L['video'])): ?><h2 class="lh">Лекція</h2><?= yt($L['video'], $L['video_title'] ?? $L['title']) ?><?php endif; ?>
<h2 class="lh">Про що говорили</h2>
<div class="lpoints"><?php foreach ($L['points'] as $i => $pt): ?><div class="lp"><span>0<?= $i + 1 ?></span><div><h3><?= e($pt['h']) ?></h3><p><?= e($pt['t']) ?></p></div></div><?php endforeach; ?></div>
<?php if (!empty($L['extra_videos'])): ?><h2 class="lh">Відео для аналізу</h2><div class="vgrid"><?php foreach ($L['extra_videos'] as $v) echo yt($v); ?></div><?php endif; ?>
<?php if (!empty($L['links'])): ?><h2 class="lh">Додаткові матеріали</h2><ul class="ticks"><?php foreach ($L['links'] as $lk): ?><li><a href="<?= e($lk['u']) ?>" target="_blank" rel="noopener"><?= e($lk['t']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>

<h2 class="lh" id="quiz">Тест на самоперевірку</h2>
<form class="quiz card" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="quiz">
<?php if ($res): ?><div class="note <?= $res['passed'] ? 'ok' : 'err' ?>"><?= $res['passed'] ? "Чудово! {$res['score']} з " . count($L['quiz']) . '. ' . ($no < $n ? 'Наступний урок відкрито.' : '') : "{$res['score']} з " . count($L['quiz']) . '. Потрібно щонайменше ' . PASS_SCORE . '. Перечитайте конспект і спробуйте ще раз.' ?></div><?php elseif ($done): ?><div class="note ok">Тест пройдено (<?= (int)$row['quiz_score'] ?> з <?= count($L['quiz']) ?>). Можна пройти ще раз.</div><?php endif; ?>
<?php foreach ($L['quiz'] as $i => $qq): ?><fieldset><legend><?= $i + 1 ?>. <?= e($qq['q']) ?></legend>
<?php foreach ($qq['o'] as $j => $o): $chk = $res && isset($res['ans'][$i]) && $res['ans'][$i] === $j; $cls = $res && $chk ? ($j === (int)$qq['a'] ? 'right' : 'wrong') : ''; ?>
<label class="opt <?= $cls ?>"><input type="radio" name="a[<?= $i ?>]" value="<?= $j ?>" required <?= $chk ? 'checked' : '' ?>><span><?= e($o) ?></span></label><?php endforeach; ?></fieldset><?php endforeach; ?>
<button class="btn" type="submit"><?= $done ? 'Пройти ще раз' : 'Перевірити' ?></button></form>

<h2 class="lh" id="hw">Домашнє завдання<?= !empty($L['homework_optional']) ? ' <small>(за бажанням)</small>' : '' ?></h2>
<div class="card hw"><div class="hwtext"><?= nl2br(e($L['homework'])) ?></div>
<form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="hw">
<label>Ваша відповідь<textarea name="hw" rows="7" placeholder="Напишіть відповідь або вставте посилання на документ"><?= e($row['homework'] ?? '') ?></textarea></label>
<?php if (!empty($row['hw_at'])): ?><small>Збережено: <?= e($row['hw_at']) ?> (UTC)</small><?php endif; ?>
<?php if (!empty($row['feedback'])): ?><div class="note ok"><b>Відгук тренера:</b><br><?= nl2br(e($row['feedback'])) ?></div><?php endif; ?>
<button class="btn o" type="submit"><?= !empty($row['homework']) ? 'Оновити відповідь' : 'Надіслати' ?></button></form></div>
</article>
<aside class="lside"><div class="card">
<b>Прогрес курсу</b><div class="bar"><i style="width:<?= (int)round(done_count($p) / $n * 100) ?>%"></i></div><small><?= done_count($p) ?> з <?= $n ?> уроків</small>
<?php if ($done && $no < $n): ?><a class="btn" href="/lms/lesson.php?c=<?= e($cid) ?>&l=<?= $no + 1 ?>">Наступний урок →</a>
<?php elseif ($done && $no === $n): ?><a class="btn g" href="/lms/certificate.php?c=<?= e($cid) ?>">Мій сертифікат ✦</a>
<?php else: ?><a class="btn o" href="#quiz">До тесту ↓</a><?php endif; ?>
<?php if ($no > 1): ?><a class="sm-link" href="/lms/lesson.php?c=<?= e($cid) ?>&l=<?= $no - 1 ?>">← Попередній урок</a><?php endif; ?>
</div></aside></div></section>
<?php page_end();
