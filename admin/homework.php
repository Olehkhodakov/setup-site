<?php
require __DIR__ . '/_inc.php';
$me = admin_require('editor');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $uid = (int)($_POST['uid'] ?? 0); $cid = (string)($_POST['course'] ?? ''); $no = (int)($_POST['lesson'] ?? 0); $fb = trim(mb_substr($_POST['feedback'] ?? '', 0, 6000));
    q("UPDATE progress SET feedback = ?, feedback_at = datetime('now') WHERE user_id = ? AND course = ? AND lesson = ?", [$fb, $uid, $cid, $no]);
    if ($fb !== '' && !empty($_POST['notify']) && ($u = q('SELECT * FROM users WHERE id = ?', [$uid])->fetch()) && ($c = course($cid))) {
        send_mail($u['email'], 'Відгук тренера: ' . $c['title'] . ', урок ' . $no, "Вітаємо, {$u['name']}!\n\nТренер залишив відгук на ваше домашнє завдання до уроку $no курсу {$c['title']}:\n\n$fb\n\nПереглянути: {$CFG['site_url']}/lms/lesson.php?c=" . rawurlencode($cid) . "&l=$no#hw\n\nКоманда SetUp");
    }
    flash('Відгук збережено' . (!empty($_POST['notify']) ? ' й надіслано учаснику' : '') . '.');
    redirect('homework.php?' . http_build_query(array_filter(['f' => $_GET['f'] ?? '', 'c' => $_GET['c'] ?? '', 'u' => $_GET['u'] ?? ''])));
}
$f = (string)($_GET['f'] ?? 'wait'); $cf = (string)($_GET['c'] ?? ''); $uf = (int)($_GET['u'] ?? 0);
$where = ["p.homework IS NOT NULL AND p.homework != ''"]; $args = [];
if ($f === 'wait') $where[] = "(p.feedback IS NULL OR p.feedback = '' OR p.feedback_at < p.hw_at)";
if ($cf !== '') { $where[] = 'p.course = ?'; $args[] = $cf; }
if ($uf) { $where[] = 'p.user_id = ?'; $args[] = $uf; }
$rows = q('SELECT p.*, u.name, u.email FROM progress p JOIN users u ON u.id = p.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY p.hw_at DESC LIMIT 200', $args)->fetchAll();
$keep = array_filter(['f' => $f, 'c' => $cf, 'u' => $uf ?: null]);
admin_head('Домашні завдання', 'homework.php');
?>
<div class="ph"><div><h1>Домашні завдання</h1><p class="muted">Відповіді учасників на завдання уроків. Відгук з'являється в уроці й у кабінеті учасника; можна одразу надіслати листом.</p></div></div>
<div class="tabs"><a href="?<?= e(http_build_query(['f' => 'wait'] + array_diff_key($keep, ['f' => 1]))) ?>"<?= $f === 'wait' ? ' class="on"' : '' ?>>Чекають відгуку</a><a href="?<?= e(http_build_query(['f' => 'all'] + array_diff_key($keep, ['f' => 1]))) ?>"<?= $f === 'all' ? ' class="on"' : '' ?>>Усі</a><span class="sep"></span>
<a href="?<?= e(http_build_query(array_diff_key($keep, ['c' => 1]))) ?>"<?= $cf === '' ? ' class="on"' : '' ?>>Усі курси</a><?php foreach (courses(true) as $cid => $c): ?><a href="?<?= e(http_build_query(['c' => $cid] + $keep)) ?>"<?= $cf === $cid ? ' class="on"' : '' ?>><?= e($c['title']) ?></a><?php endforeach; ?>
<?php if ($uf): ?><a class="on" href="?<?= e(http_build_query(array_diff_key($keep, ['u' => 1]))) ?>">✕ один учасник</a><?php endif; ?></div>
<?php if (!$rows): ?><div class="card"><p class="muted"><?= $f === 'wait' ? 'Усі домашні завдання перевірено ✦' : 'Ще немає відповідей.' ?></p></div><?php endif; ?>
<?php foreach ($rows as $r): $c = course($r['course']); $l = $c['lessons'][(int)$r['lesson'] - 1] ?? null; $old = $r['feedback'] && $r['feedback_at'] < $r['hw_at']; ?>
<div class="card"><div class="ch"><div><b><?= e($r['name']) ?></b> <span class="muted small"><?= e($r['email']) ?></span><br><span class="muted small"><?= e($c['title'] ?? $r['course']) ?> · урок <?= (int)$r['lesson'] ?><?= $l ? '. ' . e($l['title']) : '' ?> · <?= e(ago($r['hw_at'])) ?></span></div><?= $old ? '<span class="pill new">оновлено після відгуку</span>' : '' ?></div>
<?php if ($l && $l['homework']): ?><details class="hwd"><summary>Завдання</summary><p class="muted"><?= nl2br(e($l['homework'])) ?></p></details><?php endif; ?>
<blockquote><?= nl2br(e($r['homework'])) ?></blockquote>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="uid" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="course" value="<?= e($r['course']) ?>"><input type="hidden" name="lesson" value="<?= (int)$r['lesson'] ?>">
<textarea name="feedback" rows="3" placeholder="Відгук тренера"><?= e($r['feedback'] ?? '') ?></textarea>
<div class="row"><label class="chk"><input type="checkbox" name="notify" value="1" checked> Надіслати учаснику листом</label><button class="btn sm">Зберегти відгук</button></div></form></div>
<?php endforeach; ?>
<?php admin_foot();
