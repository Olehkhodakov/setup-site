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
// імпорт CSV з Wix (Contacts → Export). Нові email додаються, наявні не змінюються.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'import') {
    check_csrf();
    $tmp = $_FILES['csv']['tmp_name'] ?? '';
    if (!$tmp || !is_uploaded_file($tmp)) { flash('Виберіть CSV-файл.', 'err'); redirect('contacts.php'); }
    $raw = (string)file_get_contents($tmp);
    if (str_starts_with($raw, "\xEF\xBB\xBF")) $raw = substr($raw, 3);
    $line1 = strtok($raw, "\n");
    $del = substr_count((string)$line1, ';') > substr_count((string)$line1, ',') ? ';' : ',';
    $fh = fopen('php://temp', 'w+'); fwrite($fh, $raw); rewind($fh);
    $head = array_map(fn($h) => mb_strtolower(trim((string)$h)), fgetcsv($fh, 0, $del, '"', '\\') ?: []);
    $col = function (array $want, array $not = []) use ($head) {
        foreach ($head as $i => $h) { foreach ($want as $w) if (str_contains($h, $w)) { foreach ($not as $n) if (str_contains($h, $n)) continue 3; return $i; } }
        return null;
    };
    $cE = $col(['email'], ['status', 'subscri', 'bounce', 'label']); $cF = $col(['first name', "ім'я"]); $cL = $col(['last name', 'прізвище']);
    $cN = $col(['name'], ['first', 'last', 'company']); $cP = $col(['phone', 'телефон']); $cC = $col(['city', 'місто']);
    $cS = $col(['subscriber status', 'email subscriber', 'subscription']); $cCr = $col(['created']); $cA = $col(['last activity date', 'last seen']) ?? $col(['last activity']); $cT = $col(['labels', 'мітки']);
    if ($cE === null) { flash('У файлі не знайдено колонки з email.', 'err'); redirect('contacts.php'); }
    $st = db()->prepare("INSERT OR IGNORE INTO users(name, email, phone, pass, source, subscribed, tags, city, created, last_seen) VALUES(?, ?, ?, '', 'wix', ?, ?, ?, ?, ?)");
    $g = fn($r, $c) => $c === null ? '' : trim((string)($r[$c] ?? ''));
    $dt = function (string $v, string $fmt) { $t = $v !== '' ? strtotime($v) : false; return $t ? date($fmt, $t) : null; };
    $added = 0; $seen = 0;
    db()->beginTransaction();
    while (($r = fgetcsv($fh, 0, $del, '"', '\\')) !== false) {
        $email = mb_strtolower($g($r, $cE));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
        $seen++;
        $name = trim($g($r, $cF) . ' ' . $g($r, $cL)) ?: ($g($r, $cN) ?: explode('@', $email)[0]);
        $sv = mb_strtolower($g($r, $cS));
        $sub = ($sv !== '' && str_contains($sv, 'subscribed') && !str_contains($sv, 'unsub') && !str_contains($sv, 'never')) ? 1 : 0;
        $phone = ltrim($g($r, $cP), "'"); $tags = implode(', ', array_filter(array_merge(['wix-контакт'], array_map('trim', explode(';', str_replace(',', ';', $g($r, $cT)))))));
        $st->execute([mb_substr($name, 0, 120), $email, mb_substr($phone, 0, 40), $sub, mb_substr($tags, 0, 200), mb_substr($g($r, $cC), 0, 80), $dt($g($r, $cCr), 'Y-m-d') ?? date('Y-m-d'), $dt($g($r, $cA), 'Y-m-d H:i:s')]);
        $added += $st->rowCount();
    }
    db()->commit();
    flash("Імпорт: у файлі $seen контактів з email, додано нових $added, решта вже були в базі.");
    redirect('contacts.php?src=wix');
}
$total = (int)q("SELECT COUNT(*) FROM users u $W", $args)->fetchColumn();
$per = 50; $page = max(1, (int)($_GET['p'] ?? 1));
$rows = q("$sql ORDER BY COALESCE(u.last_seen, u.created) DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args)->fetchAll();
$keep = array_filter(['q' => $qs, 'f' => $f, 'src' => $src, 'course' => $course]);
admin_head('Контакти', 'contacts.php');
?>
<div class="ph"><div><h1>Контакти <span class="muted">· <?= $total ?></span></h1><p class="muted">Учасники курсів, люди з форм сайту і всі контакти зі старого сайту на Wix. Якщо в людини немає акаунта, вона активує його через «Реєстрацію» або «Забули пароль» з тим самим email.</p></div>
<div class="row"><a class="btn o" href="?<?= e(http_build_query($keep + ['export' => 'csv'])) ?>">Експорт CSV</a><button class="btn o" onclick="document.getElementById('imp').showModal()">Імпорт CSV з Wix</button><button class="btn" onclick="document.getElementById('add').showModal()">+ Контакт</button></div></div>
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
<dialog id="imp" class="card"><form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="import"><h2>Імпорт контактів з Wix</h2>
<p class="muted">Wix → Contacts → Export → CSV. Нові email додаються з міткою «wix-контакт», наявні контакти не змінюються. Файл можна завантажувати повторно.</p>
<label>CSV-файл<input type="file" name="csv" accept=".csv,text/csv" required></label>
<div class="row"><button class="btn">Імпортувати</button><button class="btn o" type="button" onclick="this.closest('dialog').close()">Скасувати</button></div></form></dialog>
<dialog id="add" class="card"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="add"><h2>Новий контакт</h2>
<?= field('name', "Ім'я") ?><?= field('email', 'Email', '', 'email', 'required') ?><?= field('phone', 'Телефон', '', 'tel') ?><?= field('tags', 'Мітки', '', 'text', 'placeholder="через кому: партнер, тренер"') ?>
<div class="row"><button class="btn">Додати</button><button class="btn o" type="button" onclick="this.closest('dialog').close()">Скасувати</button></div></form></dialog>
<?php admin_foot();
