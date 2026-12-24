<?php
require __DIR__ . '/_inc.php';
$me = admin_require('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = $_POST['act'] ?? ''; $role = (string)($_POST['role'] ?? 'editor');
    if (!isset(ROLES[$role])) $role = 'editor';
    if ($act === 'add') {
        $email = trim(mb_strtolower($_POST['email'] ?? '')); $name = trim($_POST['name'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $role === 'student') flash('Вкажіть email і роль.', 'err');
        else {
            $u = q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
            if ($u) q('UPDATE users SET role = ?, is_admin = ? WHERE id = ?', [$role, $role === 'admin' ? 1 : 0, $u['id']]);
            else { q("INSERT INTO users(name, email, pass, role, is_admin, source) VALUES(?, ?, '', ?, ?, 'admin')", [$name ?: explode('@', $email)[0], $email, $role, $role === 'admin' ? 1 : 0]); $u = q('SELECT * FROM users WHERE email = ?', [$email])->fetch(); }
            $msg = "Вітаємо!\n\n{$me['name']} додав(-ла) вас у команду сайту SetUp з роллю «" . ROLES[$role] . "».\nАдмінка: {$CFG['site_url']}/admin/\n";
            if ($u['pass'] === '') { $link = make_reset_link((int)$u['id'], 72); $msg .= "\nСпершу встановіть пароль (посилання діє 3 дні):\n$link\n"; }
            $ok = send_mail($email, 'Вас додано в команду SetUp', $msg . "\nКоманда SetUp");
            flash('Додано: ' . $email . ' — ' . ROLES[$role] . '.' . ($ok ? ' Лист із запрошенням надіслано.' : (isset($link) ? ' Лист не надіслався — передайте посилання вручну: ' . $link : '')), $ok ? 'ok' : 'info');
        }
    }
    if ($act === 'role') {
        $id = (int)($_POST['id'] ?? 0);
        $admins = (int)q("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        $target = q('SELECT * FROM users WHERE id = ?', [$id])->fetch();
        if ($target && $target['role'] === 'admin' && $role !== 'admin' && $admins <= 1) flash('Це останній адміністратор — спершу призначте іншого.', 'err');
        elseif ($target) { q('UPDATE users SET role = ?, is_admin = ? WHERE id = ?', [$role, $role === 'admin' ? 1 : 0, $id]); flash($role === 'student' ? 'Доступ до адмінки забрано.' : 'Роль змінено.'); }
    }
    redirect('team.php');
}
$team = q("SELECT * FROM users WHERE role IN ('admin', 'editor') ORDER BY role, name")->fetchAll();
admin_head('Команда', 'team.php');
?>
<div class="ph"><div><h1>Команда</h1><p class="muted">Хто має доступ до адмінки.</p></div></div>
<div class="grid2">
<div class="card flush"><table class="tbl">
<thead><tr><th>Людина</th><th>Роль</th><th class="r">Останній вхід</th></tr></thead>
<?php foreach ($team as $t): ?><tr><td><b><?= e($t['name']) ?></b><?= (int)$t['id'] === (int)$me['id'] ? ' <span class="muted small">(ви)</span>' : '' ?><br><span class="muted small"><?= e($t['email']) ?><?= $t['pass'] === '' ? ' · запрошення не прийнято' : '' ?></span></td>
<td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="act" value="role"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><select name="role" onchange="this.form.submit()"><?php foreach (ROLES as $k => $v): ?><option value="<?= $k ?>"<?= $t['role'] === $k ? ' selected' : '' ?>><?= $k === 'student' ? 'Забрати доступ' : e($v) ?></option><?php endforeach; ?></select></form></td>
<td class="r muted small"><?= e(ago($t['last_login'])) ?></td></tr><?php endforeach; ?>
</table></div>
<div><form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="add"><h2>Додати в команду</h2>
<?= field('email', 'Email', '', 'email', 'required placeholder="name@gmail.com"', 'Якщо людина вже є в контактах, їй просто додадуться права') ?><?= field('name', "Ім'я", '', 'text', 'placeholder="для нових людей"') ?>
<?= select_field('role', 'Роль', ['editor' => 'Редактор', 'admin' => 'Адміністратор'], 'editor') ?>
<button class="btn">Додати й надіслати запрошення</button></form>
<div class="card"><h2>Що може кожна роль</h2>
<p><b>Редактор</b> — блог, курси й уроки, домашні завдання та відгуки, SEO сторінок, перегляд аналітики.</p>
<p><b>Адміністратор</b> — усе, що редактор, а також контакти й заявки (персональні дані), коди аналітики та команда.</p>
<p class="muted small">Учасники курсів бачать лише свій кабінет.</p></div></div></div>
<?php admin_foot();
