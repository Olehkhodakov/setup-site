<?php
require __DIR__ . '/lib.php';
$u = require_login(); $uid = (int)$u['id'];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'profile') {
        $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? ''); $city = trim($_POST['city'] ?? '');
        if (mb_strlen($name) < 2) $err[] = "Вкажіть ім'я.";
        if (!$err) { q('UPDATE users SET name = ?, phone = ?, city = ?, subscribed = ? WHERE id = ?', [mb_substr($name, 0, 120), mb_substr($phone, 0, 40), mb_substr($city, 0, 80), empty($_POST['subscribed']) ? 0 : 1, $uid]); flash('Профіль збережено.'); redirect('/lms/profile.php'); }
    }
    if ($act === 'pass') {
        $old = $_POST['old'] ?? ''; $new = $_POST['new'] ?? '';
        if ($u['pass'] !== '' && !password_verify($old, $u['pass'])) $err[] = 'Поточний пароль неправильний.';
        if (mb_strlen($new) < 8) $err[] = 'Новий пароль — щонайменше 8 символів.';
        if (!$err) { q('UPDATE users SET pass = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $uid]); flash('Пароль змінено.'); redirect('/lms/profile.php'); }
    }
    if ($act === 'delete') {
        if (is_staff($u)) $err[] = 'Акаунт команди може видалити лише інший адміністратор.';
        elseif (!password_verify($_POST['confirm'] ?? '', $u['pass'])) $err[] = 'Щоб видалити акаунт, введіть свій пароль.';
        else { q('DELETE FROM users WHERE id = ?', [$uid]); $_SESSION = []; session_destroy(); session_start(); flash('Акаунт і всі ваші дані видалено.'); redirect('/lms/'); }
    }
    $u = q('SELECT * FROM users WHERE id = ?', [$uid])->fetch();
}
$certs = q('SELECT * FROM certificates WHERE user_id = ? ORDER BY issued DESC', [$uid])->fetchAll();
page_start('Профіль');
?>
<section class="s lms-top"><div class="wrap">
<div class="sh"><div><div class="eyebrow">Мій кабінет</div><h2>Профіль</h2><p class="lead">Ваші дані, пароль і сертифікати.</p></div></div>
<?php if ($err): ?><div class="note err"><?= implode('<br>', array_map('e', $err)) ?></div><?php endif; ?>
<div class="pgrid2">
<form class="form card" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="profile"><h3>Особисті дані</h3>
<label>Ім'я та прізвище<input name="name" value="<?= e($u['name']) ?>" required autocomplete="name"></label>
<label>Email<input value="<?= e($u['email']) ?>" disabled><small>Щоб змінити email, напишіть нам на office@setup.org.ua</small></label>
<label>Телефон<input name="phone" value="<?= e($u['phone']) ?>" type="tel" autocomplete="tel"></label>
<label>Місто<input name="city" value="<?= e($u['city'] ?? '') ?>" autocomplete="address-level2"></label>
<label class="chk"><input type="checkbox" name="subscribed" value="1" <?= (int)$u['subscribed'] ? 'checked' : '' ?>> Отримувати розсилку SetUp: анонси курсів і подій</label>
<button class="btn" type="submit">Зберегти</button></form>
<div>
<form class="form card" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="pass"><h3><?= $u['pass'] === '' ? 'Встановити пароль' : 'Змінити пароль' ?></h3>
<?php if ($u['pass'] !== ''): ?><label>Поточний пароль<input type="password" name="old" required autocomplete="current-password"></label><?php endif; ?>
<label>Новий пароль<input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
<button class="btn o" type="submit">Зберегти пароль</button></form>
<div class="card" style="margin-top:24px"><h3>Мої сертифікати</h3>
<?php if (!$certs): ?><p class="help">Сертифікат з'явиться тут після проходження всіх уроків курсу.</p><?php endif; ?>
<?php foreach ($certs as $ct): $cc = course($ct['course']); ?><p><a href="/lms/certificate.php?c=<?= e($ct['course']) ?>"><b><?= e($cc['title'] ?? $ct['course']) ?></b></a> · <?= e(uk_date($ct['issued'])) ?> · <code><?= e($ct['code']) ?></code></p><?php endforeach; ?>
</div></div></div>
<details class="card" style="margin-top:32px"><summary>Видалити акаунт</summary>
<form class="form" method="post" style="margin-top:16px" onsubmit="return confirm('Видалити акаунт, прогрес і сертифікати назавжди?')"><?= csrf_field() ?><input type="hidden" name="act" value="delete">
<p class="help">Буде видалено профіль, прогрес у курсах, домашні завдання й сертифікати. Цю дію не можна скасувати.</p>
<label>Ваш пароль<input type="password" name="confirm" required autocomplete="current-password"></label><button class="btn o" type="submit">Видалити назавжди</button></form></details>
</div></section>
<?php page_end();
