<?php
require __DIR__ . '/lib.php';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);
if (user()) redirect($next);
$err = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim(mb_strtolower($_POST['email'] ?? ''));
    $key = 'login:' . ($_SERVER['REMOTE_ADDR'] ?? '') . ':' . $email;
    if (throttled($key)) $err = 'Забагато спроб входу. Зачекайте 15 хвилин або відновіть пароль.';
    else {
        $u = q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        if ($u && password_verify($_POST['pass'] ?? '', $u['pass'])) {
            if (password_needs_rehash($u['pass'], PASSWORD_DEFAULT)) q('UPDATE users SET pass = ? WHERE id = ?', [password_hash($_POST['pass'], PASSWORD_DEFAULT), $u['id']]);
            login_user((int)$u['id']); redirect($next);
        }
        attempt($key);
        $err = ($u && $u['pass'] === '') ? 'Для цього email ще не встановлено пароль (акаунт зі старого сайту). Натисніть «Забули пароль?» — надішлемо посилання для активації.' : 'Неправильний email або пароль.';
    }
}
page_start('Вхід');
?>
<section class="s"><div class="wrap narrow"><form class="form card authcard" method="post"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
<div class="eyebrow">Кабінет</div><h2>Вхід</h2>
<?php if ($err): ?><div class="note err"><?= e($err) ?></div><?php endif; ?>
<label>Email<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></label>
<label>Пароль<input type="password" name="pass" required autocomplete="current-password"></label>
<button class="btn" type="submit">Увійти</button>
<small><a href="/lms/forgot.php">Забули пароль?</a> · <a href="/lms/register.php">Зареєструватися</a></small>
<p class="help" style="margin:0">Були зареєстровані на старому сайті SetUp? Натисніть «Забули пароль?» — і встановіть новий.</p>
</form></div></section>
<?php page_end();
