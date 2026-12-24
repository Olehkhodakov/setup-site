<?php
require __DIR__ . '/lib.php';
$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim(mb_strtolower($_POST['email'] ?? ''));
    if (!throttled('forgot:' . ($_SERVER['REMOTE_ADDR'] ?? ''), 5, 3600)) {
        attempt('forgot:' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($u = q('SELECT * FROM users WHERE email = ?', [$email])->fetch()) {
            send_mail($u['email'], 'Пароль до кабінету SetUp', "Вітаємо, {$u['name']}!\n\nЩоб встановити пароль, перейдіть за посиланням (діє 2 години):\n" . make_reset_link((int)$u['id']) . "\n\nЯкщо ви не просили — просто проігноруйте цей лист.\nКоманда SetUp");
        }
    }
    $sent = true;
}
page_start('Відновлення пароля');
?>
<section class="s"><div class="wrap narrow"><form class="form card authcard" method="post"><?= csrf_field() ?>
<div class="eyebrow">Кабінет</div><h2>Відновлення пароля</h2>
<?php if ($sent): ?><div class="note ok">Якщо такий email зареєстровано, ми надіслали лист із посиланням. Перевірте також «Спам».</div>
<?php else: ?><p class="help">Вкажіть email, з яким реєструвалися. Надішлемо посилання для нового пароля.</p>
<label>Email<input type="email" name="email" required autocomplete="email"></label><button class="btn" type="submit">Надіслати посилання</button><?php endif; ?>
<small><a href="/lms/login.php">← Повернутися до входу</a></small>
</form></div></section>
<?php page_end();
