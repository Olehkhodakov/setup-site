<?php
require __DIR__ . '/_inc.php';
$me = admin_require('admin');
$id = (int)($_GET['id'] ?? 0);
$r = q('SELECT * FROM users WHERE id = ?', [$id])->fetch() ?: redirect('contacts.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $email = trim(mb_strtolower($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Перевірте email.', 'err');
        elseif (q('SELECT 1 FROM users WHERE email = ? AND id != ?', [$email, $id])->fetch()) flash('Цей email уже в іншого контакту.', 'err');
        else {
            q('UPDATE users SET name = ?, email = ?, phone = ?, city = ?, tags = ?, notes = ?, subscribed = ? WHERE id = ?',
                [trim($_POST['name'] ?? '') ?: $r['name'], $email, trim($_POST['phone'] ?? ''), trim($_POST['city'] ?? ''), trim($_POST['tags'] ?? ''), trim($_POST['notes'] ?? ''), empty($_POST['subscribed']) ? 0 : 1, $id]);
            flash('Збережено.');
        }
    }
    if ($act === 'invite') {
        $link = make_reset_link($id, 72);
        $ok = send_mail($r['email'], 'Ваш кабінет SetUp', "Вітаємо, {$r['name']}!\n\nДля вас створено кабінет на освітній платформі SetUp. Щоб увійти, встановіть пароль за посиланням (діє 3 дні):\n$link\n\nКоманда SetUp");
        flash($ok ? 'Лист із посиланням для входу надіслано.' : 'Не вдалося надіслати лист. Посилання (діє 3 дні): ' . $link, $ok ? 'ok' : 'info');
    }
    if ($act === 'enroll' && course((string)($_POST['course'] ?? ''))) { enroll($id, (string)$_POST['course']); flash('Записано на курс.'); }
    if ($act === 'unenroll') { q('DELETE FROM enrollments WHERE user_id = ? AND course = ?', [$id, (string)($_POST['course'] ?? '')]); flash('Знято з курсу (прогрес збережено).'); }
    if ($act === 'delete') {
        if ($id === (int)$me['id']) flash('Не можна видалити себе.', 'err');
        else { q('DELETE FROM users WHERE id = ?', [$id]); flash('Контакт видалено.'); redirect('contacts.php'); }
    }
    redirect('contact.php?id=' . $id);
}
$en = q('SELECT * FROM enrollments WHERE user_id = ?', [$id])->fetchAll();
$leads = q('SELECT * FROM leads WHERE email = ? ORDER BY id DESC', [$r['email']])->fetchAll();
admin_head($r['name'], 'contacts.php');
?>
<div class="ph"><div><a class="back" href="contacts.php">← Контакти</a><h1><?= e($r['name']) ?></h1>
<p class="muted"><?= e(source_label((string)$r['source'])) ?> · додано <?= e(substr((string)$r['created'], 0, 10)) ?> · <?= $r['pass'] !== '' ? 'має акаунт, останній вхід: ' . e(ago($r['last_login'])) : 'акаунт не активовано' ?><?= $r['role'] !== 'student' ? ' · <b>' . e(ROLES[$r['role']]) . '</b>' : '' ?></p></div>
<div class="row"><a class="btn o" href="mailto:<?= e($r['email']) ?>">Написати</a><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="invite"><button class="btn o" title="Надіслати посилання для встановлення пароля"><?= $r['pass'] === '' ? 'Запросити в кабінет' : 'Надіслати посилання для входу' ?></button></form></div></div>
<div class="grid2">
<form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="save"><h2>Дані</h2>
<?= field('name', "Ім'я", $r['name'], 'text', 'required') ?><?= field('email', 'Email', $r['email'], 'email', 'required') ?>
<div class="two"><?= field('phone', 'Телефон', $r['phone'], 'tel') ?><?= field('city', 'Місто', $r['city']) ?></div>
<?= field('tags', 'Мітки', $r['tags'], 'text', '', 'Через кому. Напр.: волонтер, партнер, тренер') ?>
<?= field('notes', 'Нотатки команди', $r['notes'], 'textarea', 'rows="4"', 'Бачить лише команда') ?>
<label class="chk"><input type="checkbox" name="subscribed" value="1" <?= (int)$r['subscribed'] ? 'checked' : '' ?>> Підписаний на розсилку</label>
<button class="btn">Зберегти</button></form>
<div>
<div class="card"><h2>Курси</h2>
<?php foreach ($en as $e2): $c = course($e2['course']); if (!$c) continue; $p = progress($id, $e2['course']); $n = count($c['lessons']); $d = done_count($p, $n); $cert = certificate_for($id, $e2['course']); ?>
<div class="crow"><div><b><?= e($c['title']) ?></b> <span class="muted small">з <?= e(substr($e2['created'], 0, 10)) ?></span><div class="bar"><i style="width:<?= $n ? round($d / $n * 100) : 0 ?>%"></i></div><span class="muted small"><?= $d ?> з <?= $n ?> уроків<?= $cert ? ' · сертифікат ' . e($cert['code']) : '' ?></span>
<?php foreach ($p as $no => $pr) if (!empty($pr['homework'])): ?><details class="hwd"><summary>Домашка до уроку <?= (int)$no ?></summary><p><?= nl2br(e($pr['homework'])) ?></p><?php if ($pr['feedback']): ?><p class="muted"><b>Відгук:</b> <?= nl2br(e($pr['feedback'])) ?></p><?php endif; ?><a href="homework.php?u=<?= $id ?>">Відповісти →</a></details><?php endif; ?></div>
<form method="post" onsubmit="return confirm('Зняти з курсу?')"><?= csrf_field() ?><input type="hidden" name="act" value="unenroll"><input type="hidden" name="course" value="<?= e($e2['course']) ?>"><button class="lnk">Зняти</button></form></div>
<?php endforeach; if (!$en) echo '<p class="muted">Ще не записаний(-а) на курси.</p>'; ?>
<form method="post" class="row" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="enroll"><select name="course"><?php foreach (courses(true) as $cid => $c): ?><option value="<?= e($cid) ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select><button class="btn o sm">Записати на курс</button></form></div>
<div class="card"><h2>Заявки з форм</h2><?php if (!$leads) echo '<p class="muted">Немає.</p>'; foreach ($leads as $l): ?><details class="hwd"><summary><b><?= e($l['kind']) ?></b> · <?= e(substr($l['created'], 0, 16)) ?></summary><?php if ($l['message']) echo '<p>' . nl2br(e($l['message'])) . '</p>'; foreach (json_decode((string)$l['extra'], true) ?: [] as $k => $v) echo '<p class="small"><b>' . e($k) . ':</b> ' . e($v) . '</p>'; ?></details><?php endforeach; ?></div>
<form class="card danger" method="post" onsubmit="return confirm('Видалити контакт разом з прогресом і сертифікатами?')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><h2>Видалення</h2><p class="muted small">Видаляє контакт, акаунт, прогрес і сертифікати. Заявки з форм лишаються.</p><button class="btn o sm">Видалити контакт</button></form>
</div></div>
<?php admin_foot();
