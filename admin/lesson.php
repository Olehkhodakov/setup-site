<?php
require __DIR__ . '/_inc.php';
admin_require('editor');
$id = (int)($_GET['id'] ?? 0);
$l = q('SELECT * FROM lessons WHERE id = ?', [$id])->fetch() ?: redirect('courses.php');
$c = q('SELECT * FROM courses WHERE id = ?', [$l['course_id']])->fetch();
$d = (json_decode((string)$l['data'], true) ?: []) + ['video' => '', 'video_title' => '', 'summary' => '', 'points' => [], 'links' => [], 'extra_videos' => [], 'homework' => '', 'homework_optional' => false, 'quiz' => []];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['act'] ?? '') === 'delete') {
        q('DELETE FROM lessons WHERE id = ?', [$id]);
        $i = 1; foreach (q('SELECT id FROM lessons WHERE course_id = ? ORDER BY n, id', [$l['course_id']])->fetchAll(PDO::FETCH_COLUMN) as $lid) q('UPDATE lessons SET n = ? WHERE id = ?', [$i++, $lid]);
        flash('Урок видалено.'); redirect('course.php?id=' . urlencode($l['course_id']));
    }
    $title = trim($_POST['title'] ?? '');
    $points = []; foreach ((array)($_POST['ph'] ?? []) as $i => $h) { $t = trim($_POST['pt'][$i] ?? ''); if (trim($h) !== '' || $t !== '') $points[] = ['h' => trim($h), 't' => $t]; }
    $links = []; foreach (preg_split('/\R/', (string)($_POST['links'] ?? '')) as $line) { if (!trim($line)) continue; $parts = array_map('trim', explode('|', $line, 2)); $u = $parts[1] ?? $parts[0]; if (filter_var($u, FILTER_VALIDATE_URL)) $links[] = ['t' => count($parts) > 1 ? $parts[0] : $u, 'u' => $u]; }
    $extra = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)($_POST['extra_videos'] ?? '')))));
    $quiz = [];
    foreach ((array)($_POST['qq'] ?? []) as $i => $qq) {
        $opts = array_values(array_filter(array_map('trim', (array)($_POST['qo'][$i] ?? [])), 'strlen'));
        if (trim($qq) === '' && !$opts) continue;
        $a = (int)($_POST['qa'][$i] ?? 0);
        if (count($opts) < 2) { $err[] = 'Питання «' . trim($qq) . '»: потрібно щонайменше 2 варіанти відповіді.'; continue; }
        // правильна відповідь рахується серед непорожніх варіантів
        $raw = (array)($_POST['qo'][$i] ?? []); $map = []; $k = 0; foreach ($raw as $j => $o) if (trim($o) !== '') $map[$j] = $k++;
        $quiz[] = ['q' => trim($qq), 'o' => $opts, 'a' => $map[$a] ?? 0];
    }
    if ($title === '') $err[] = 'Вкажіть назву уроку.';
    $new = ['video' => trim($_POST['video'] ?? ''), 'video_title' => trim($_POST['video_title'] ?? ''), 'summary' => trim($_POST['summary'] ?? ''), 'points' => $points, 'links' => $links, 'extra_videos' => $extra,
        'homework' => trim($_POST['homework'] ?? ''), 'homework_optional' => !empty($_POST['homework_optional']), 'quiz' => $quiz];
    if (preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([\w-]{11})~', $new['video'], $m)) $new['video'] = $m[1];
    if ($new['video'] !== '' && !preg_match('/^[\w-]{11}$/', $new['video'])) $err[] = 'Відео: вставте посилання на YouTube.';
    if (!$err) {
        q('UPDATE lessons SET title = ?, data = ? WHERE id = ?', [$title, json_encode($new, JSON_UNESCAPED_UNICODE), $id]);
        q("UPDATE courses SET updated = datetime('now') WHERE id = ?", [$l['course_id']]);
        flash('Урок збережено.'); redirect('lesson.php?id=' . $id);
    }
    $l['title'] = $title; $d = $new;
}
$sib = q('SELECT id, n FROM lessons WHERE course_id = ? ORDER BY n, id', [$l['course_id']])->fetchAll();
$pos = array_search($id, array_map('intval', array_column($sib, 'id')), true);
if (!$d['quiz']) $d['quiz'] = [['q' => '', 'o' => ['', '', ''], 'a' => 0]];
if (!$d['points']) $d['points'] = [['h' => '', 't' => '']];
admin_head('Урок ' . $l['n'] . '. ' . $l['title'], 'courses.php');
?>
<form method="post" class="editor-wrap"><?= csrf_field() ?>
<div class="ph"><div><a class="back" href="course.php?id=<?= e(urlencode($l['course_id'])) ?>">← <?= e($c['title']) ?></a><h1>Урок <?= (int)$l['n'] ?></h1></div>
<div class="row"><?php if ($pos > 0): ?><a class="btn o sm" href="?id=<?= (int)$sib[$pos - 1]['id'] ?>">← Урок <?= $pos ?></a><?php endif; ?><?php if ($pos < count($sib) - 1): ?><a class="btn o sm" href="?id=<?= (int)$sib[$pos + 1]['id'] ?>">Урок <?= $pos + 2 ?> →</a><?php endif; ?>
<a class="btn o" target="_blank" href="/lms/lesson.php?c=<?= e(urlencode($l['course_id'])) ?>&l=<?= (int)$l['n'] ?>">Переглянути ↗</a><button class="btn">Зберегти</button></div></div>
<?php if ($err): ?><div class="note err"><?= implode('<br>', array_map('e', $err)) ?></div><?php endif; ?>
<div class="ed-grid"><div>
<div class="card form"><input class="ttl" name="title" value="<?= e($l['title']) ?>" placeholder="Назва уроку" required>
<?= field('summary', 'Коротко про урок', $d['summary'], 'textarea', 'rows="2"', 'Показується в списку уроків і під заголовком') ?></div>
<div class="card form"><h2>Лекція</h2><div class="two"><?= field('video', 'Відео YouTube', $d['video'], 'text', 'placeholder="https://youtu.be/…"') ?><?= field('video_title', 'Назва відео', $d['video_title']) ?></div>
<?= $d['video'] ? yt($d['video']) : '' ?></div>
<div class="card form"><h2>Конспект «Про що говорили»</h2><div class="rep" id="points">
<?php foreach ($d['points'] as $pt): ?><div class="repi"><input name="ph[]" value="<?= e($pt['h']) ?>" placeholder="Тезис"><textarea name="pt[]" rows="2" placeholder="Пояснення"><?= e($pt['t']) ?></textarea><button type="button" class="lnk" data-rm>✕</button></div><?php endforeach; ?>
</div><button type="button" class="btn o sm" data-add="#points">+ Тезис</button></div>
<div class="card form"><h2>Тест на самоперевірку</h2><p class="muted small">Щоб відкрити наступний урок, треба відповісти правильно щонайменше на <?= PASS_SCORE ?> питання (або на всі, якщо їх менше). Позначте правильний варіант кружечком.</p>
<div class="rep" id="quiz"><?php foreach ($d['quiz'] as $i => $qq): ?><div class="repi quizq" data-i="<?= $i ?>"><input name="qq[<?= $i ?>]" value="<?= e($qq['q']) ?>" placeholder="Питання">
<?php for ($j = 0; $j < max(3, count($qq['o']) + 1) && $j < 6; $j++): ?><label class="qopt"><input type="radio" name="qa[<?= $i ?>]" value="<?= $j ?>" <?= (int)$qq['a'] === $j ? 'checked' : '' ?>><input name="qo[<?= $i ?>][]" value="<?= e($qq['o'][$j] ?? '') ?>" placeholder="Варіант <?= $j + 1 ?>"></label><?php endfor; ?>
<button type="button" class="lnk" data-rm>✕ прибрати питання</button></div><?php endforeach; ?></div>
<button type="button" class="btn o sm" data-addq="#quiz">+ Питання</button></div>
<div class="card form"><h2>Домашнє завдання</h2><?= field('homework', 'Завдання', $d['homework'], 'textarea', 'rows="5"') ?>
<label class="chk"><input type="checkbox" name="homework_optional" value="1" <?= $d['homework_optional'] ? 'checked' : '' ?>> За бажанням</label></div>
</div><aside>
<div class="card form"><h3>Додаткові матеріали</h3><?= field('links', 'Посилання — кожне з нового рядка', implode("\n", array_map(fn($x) => $x['t'] . ' | ' . $x['u'], $d['links'])), 'textarea', 'rows="5" placeholder="Назва | https://…"') ?>
<?= field('extra_videos', 'Відео для аналізу — посилання YouTube, кожне з нового рядка', implode("\n", $d['extra_videos']), 'textarea', 'rows="4"') ?></div>
<div class="card"><h3>Статистика</h3><?php $st = q('SELECT COUNT(*) n, SUM(done) d, SUM(CASE WHEN COALESCE(LENGTH(homework), 0) > 0 THEN 1 ELSE 0 END) h FROM progress WHERE course = ? AND lesson = ?', [$l['course_id'], $l['n']])->fetch(); ?>
<p><b><?= (int)$st['n'] ?></b> відкрили · <b><?= (int)$st['d'] ?></b> пройшли тест · <b><?= (int)$st['h'] ?></b> здали домашку</p></div>
</aside></div></form>
<form method="post" onsubmit="return confirm('Видалити урок? Наступні уроки зсунуться на одну позицію.')" style="margin-top:24px"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><button class="lnk danger">Видалити урок</button></form>
<?php admin_foot();
