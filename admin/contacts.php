<?php
require __DIR__ . '/_inc.php';
admin_require('admin');

$qs = trim((string)($_GET['q'] ?? '')); $f = (string)($_GET['f'] ?? ''); $src = (string)($_GET['src'] ?? ''); $course = (string)($_GET['course'] ?? '');
$where = []; $args = [];
if ($qs !== '') { $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.tags LIKE ? OR u.city LIKE ?)'; array_push($args, ...array_fill(0, 5, "%$qs%")); }
if ($f === 'accounts') $where[] = "u.pass != ''";
if ($f === 'noaccount') $where[] = "u.pass = ''";
if ($f === 'subscribed') $where[] = 'u.subscribed = 1';
if ($f === 'staff') $where[] = "u.role IN ('editor', 'admin')";
if ($src !== '') { $where[] = 'u.source = ?'; $args[] = $src; }
if ($course !== '') { $where[] = 'EXISTS(SELECT 1 FROM enrollments e WHERE e.user_id = u.id AND e.course = ?)'; $args[] = $course; }
$W = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$sql = "SELECT u.*, (SELECT GROUP_CONCAT(course, ', ') FROM enrollments e WHERE e.user_id = u.id) cs, (SELECT COUNT(*) FROM certificates c WHERE c.user_id = u.id) certs FROM users u $W";

// CSV для розсилок / Excel
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="setup-contacts-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ["Ім'я", 'Email', 'Телефон', 'Місто', 'Джерело', 'Акаунт', 'Роль', 'Розсилка', 'Курси', 'Сертифікатів', 'Мітки', 'Нотатки', 'Додано', 'Остання активність']);
    foreach (q("$sql ORDER BY u.created DESC", $args) as $r)
        fputcsv($o, [$r['name'], $r['email'], $r['phone'], $r['city'], source_label((string)$r['source']), $r['pass'] !== '' ? 'так' : 'ні', ROLES[$r['role']] ?? $r['role'], (int)$r['subscribed'] ? 'так' : 'ні', $r['cs'], $r['certs'], $r['tags'], $r['notes'], $r['created'], $r['last_seen']]);
    exit;
}
// новий контакт вручну
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'add') {
    check_csrf();
    $email = trim(mb_strtolower($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Перевірте email.', 'err');
    elseif ($ex = q('SELECT id FROM users WHERE email = ?', [$email])->fetch()) { flash('Такий контакт уже є.', 'info'); redirect('contact.php?id=' . $ex['id']); }
    else {
        q("INSERT INTO users(name, email, phone, pass, source, tags) VALUES(?, ?, ?, '', 'admin', ?)", [trim($_POST['name'] ?? '') ?: explode('@', $email)[0], $email, trim($_POST['phone'] ?? ''), trim($_POST['tags'] ?? '')]);
        flash('Контакт додано.'); redirect('contact.php?id=' . db()->lastInsertId());
    }
    redirect('contacts.php');
}
$total = (int)q("SELECT COUNT(*) FROM users u $W", $args)->fetchColumn();
$per = 50; $page = max(1, (int)($_GET['p'] ?? 1));
$rows = q("$sql ORDER BY COALESCE(u.last_seen, u.created) DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args)->fetchAll();
$keep = array_filter(['q' => $qs, 'f' => $f, 'src' => $src, 'course' => $course]);
admin_head('Контакти', 'contacts.php');
?>
<div class="ph"><div><h1>Контакти <span class="muted">· <?= $total ?></span></h1><p class="muted">Учасники курсів, люди з форм сайту і всі контакти зі старого сайту на Wix. Якщо в людини немає акаунта, вона активує його через «Реєстрацію» або «Забули пароль» з тим самим email.</p></div>
<div class="row"><a class="btn o" href="?<?= e(http_build_query($keep + ['export' => 'csv'])) ?>">Експорт CSV</a><button class="btn" onclick="document.getElementById('add').showModal()">+ Контакт</button></div></div>
<form class="filters card" method="get">
<input name="q" value="<?= e($qs) ?>" placeholder="Пошук: ім'я, email, телефон, мітка, місто">
<select name="f"><option value="">Усі</option><?php foreach (['accounts' => 'З акаунтом', 'noaccount' => 'Без акаунта', 'subscribed' => 'Підписані на розсилку', 'staff' => 'Команда'] as $k2 => $v): ?><option value="<?= $k2 ?>"<?= $f === $k2 ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
<select name="src"><option value="">Будь-яке джерело</option><?php foreach (['wix', 'site', 'form', 'admin'] as $s): ?><option value="<?= $s ?>"<?= $src === $s ? ' selected' : '' ?>><?= e(source_label($s)) ?></option><?php endforeach; ?></select>
<select name="course"><option value="">Будь-який курс</option><?php foreach (courses(true) as $cid => $c): ?><option value="<?= e($cid) ?>"<?= $course === $cid ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select>
<button class="btn">Знайти</button><?php if ($keep): ?><a href="contacts.php" class="muted">Скинути</a><?php endif; ?></form>
<div class="card flush"><table class="tbl hover">
<thead><tr><th>Ім'я</th><th>Контакти</th><th>Курси</th><th>Джерело</th><th class="r">Активність</th></tr></thead>
<?php foreach ($rows as $r): ?><tr onclick="location='contact.php?id=<?= (int)$r['id'] ?>'">
<td><a href="contact.php?id=<?= (int)$r['id'] ?>"><b><?= e($r['name']) ?></b></a><?= $r['role'] !== 'student' ? ' <span class="pill blue">' . e(ROLES[$r['role']]) . '</span>' : '' ?><?= $r['pass'] === '' ? ' <span class="pill">без акаунта</span>' : '' ?><?= $r['tags'] ? '<br><span class="muted small">' . e($r['tags']) . '</span>' : '' ?></td>
<td><a href="mailto:<?= e($r['email']) ?>" onclick="event.stopPropagation()"><?= e($r['email']) ?></a><?= $r['phone'] ? '<br><a class="muted" href="tel:' . e(preg_replace('/[^\d+]/', '', $r['phone'])) . '" onclick="event.stopPropagation()">' . e($r['phone']) . '</a>' : '' ?><?= (int)$r['subscribed'] ? ' <span class="pill green" title="Підписаний на розсилку">✉</span>' : '' ?></td>
<td><?= e($r['cs'] ?: '—') ?><?= $r['certs'] ? ' <span class="pill green">✦ ' . (int)$r['certs'] . '</span>' : '' ?></td>
<td class="muted small"><?= e(source_label((string)$r['source'])) ?></td>
<td class="r muted small"><?= e(ago($r['last_seen'] ?: $r['created'])) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="muted">Нічого не знайдено.</td></tr><?php endif; ?>
</table></div>
<?= pager($total, $per, $page, $keep) ?>
<dialog id="add" class="card"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="add"><h2>Новий контакт</h2>
<?= field('name', "Ім'я") ?><?= field('email', 'Email', '', 'email', 'required') ?><?= field('phone', 'Телефон', '', 'tel') ?><?= field('tags', 'Мітки', '', 'text', 'placeholder="через кому: партнер, тренер"') ?>
<div class="row"><button class="btn">Додати</button><button class="btn o" type="button" onclick="this.closest('dialog').close()">Скасувати</button></div></form></dialog>
<?php admin_foot();
