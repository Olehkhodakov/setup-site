<?php
require __DIR__ . '/lib.php';
$t = $_GET['t'] ?? $_POST['t'] ?? '';
$r = $t ? q('SELECT * FROM resets WHERE token = ? AND expires > ?', [hash('sha256', $t), time()])->fetch() : null;
$err = '';
if ($r && $_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $p = $_POST['pass'] ?? '';
    if (mb_strlen($p) < 8) $err = 'Пароль — щонайменше 8 символів.';
    else {
        q('UPDATE users SET pass = ? WHERE id = ?', [password_hash($p, PASSWORD_DEFAULT), $r['user_id']]);
        q('DELETE FROM resets WHERE user_id = ?', [$r['user_id']]);
        login_user((int)$r['user_id']); flash('Пароль змінено.'); redirect('/lms/');
    }
}
page_start('Новий пароль');
?>
<section class="s"><div class="wrap narrow"><form class="form card authcard" method="post"><?= csrf_field() ?><input type="hidden" name="t" value="<?= e($t) ?>">
<div class="eyebrow">Кабінет</div><h2>Новий пароль</h2>
<?php if (!$r): ?><div class="note err">Посилання недійсне або застаріло.</div><a class="btn o" href="/lms/forgot.php">Надіслати нове</a>
<?php else: ?><?php if ($err): ?><div class="note err"><?= e($err) ?></div><?php endif; ?>
<label>Новий пароль<input type="password" name="pass" required minlength="8" autocomplete="new-password"></label><button class="btn" type="submit">Зберегти</button><?php endif; ?>
</form></div></section>
<?php page_end();
