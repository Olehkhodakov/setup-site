<?php
require __DIR__ . '/lib.php';
$c = $_GET['c'] ?? $_POST['c'] ?? '';
if (user()) { if (course($c)) { enroll(user()['id'], $c); redirect('/lms/course.php?c=' . urlencode($c)); } redirect('/lms/'); }
$err = []; $v = ['name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!empty($_POST['website'])) redirect('/lms/');
    $v = ['name' => trim($_POST['name'] ?? ''), 'email' => trim(mb_strtolower($_POST['email'] ?? '')), 'phone' => trim($_POST['phone'] ?? '')];
    $pass = $_POST['pass'] ?? '';
    if (mb_strlen($v['name']) < 3) $err[] = "Вкажіть ім'я та прізвище.";
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Перевірте email.';
    if (mb_strlen($pass) < 8) $err[] = 'Пароль — щонайменше 8 символів.';
    if (empty($_POST['agree'])) $err[] = 'Потрібна згода на обробку персональних даних.';
    if (throttled('reg:' . ($_SERVER['REMOTE_ADDR'] ?? ''), 10, 3600)) $err[] = 'Забагато спроб. Спробуйте пізніше.';
    $ex = !$err ? q('SELECT * FROM users WHERE email = ?', [$v['email']])->fetch() : null;
    if ($ex && $ex['pass'] === '') {
        // контакт уже є (старий сайт, форма) — підтверджуємо, що пошта належить людині, листом
        attempt('reg:' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        if (course($c)) enroll((int)$ex['id'], $c);
        send_mail($ex['email'], 'Активуйте акаунт SetUp', "Вітаємо!\n\nВаш email уже є в базі SetUp (зі старого сайту або з форми). Щоб активувати кабінет і встановити пароль, перейдіть за посиланням (діє 24 години):\n" . make_reset_link((int)$ex['id'], 24) . "\n\nЯкщо це були не ви — проігноруйте лист.\nКоманда SetUp");
        flash('Цей email уже є в нашій базі. Ми надіслали на нього лист для активації акаунта — перевірте пошту (і «Спам»).', 'info');
        redirect('/lms/login.php');
    }
    if ($ex) $err[] = 'Цей email уже зареєстровано. <a href="/lms/login.php">Увійдіть</a> або відновіть пароль.';
    if (!$err) {
        attempt('reg:' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        q("INSERT INTO users(name, email, phone, pass, source, subscribed) VALUES(?, ?, ?, ?, 'site', 1)", [mb_substr($v['name'], 0, 120), $v['email'], mb_substr($v['phone'], 0, 40), password_hash($pass, PASSWORD_DEFAULT)]);
        $id = (int)db()->lastInsertId();
        login_user($id);
        if (course($c)) enroll($id, $c);
        send_mail($v['email'], 'Вітаємо в SetUp!', "Вітаємо, {$v['name']}!\n\nВи зареєструвалися на освітній платформі SetUp. Ваш кабінет: {$CFG['site_url']}/lms/\n\nУспіхів у навчанні!\nКоманда SetUp");
        flash('Вітаємо! Акаунт створено. Почнімо навчання ✦');
        redirect(course($c) ? '/lms/course.php?c=' . urlencode($c) : '/lms/');
    }
}
page_start('Реєстрація');
$cc = course($c);
?>
<section class="s"><div class="wrap"><div class="fbox auth">
<div class="auth-side"><div class="eyebrow">Навчання</div><h2><?= $cc ? 'Реєстрація на курс ' . e($cc['title']) : 'Створіть акаунт' ?></h2>
<p class="lead">Після реєстрації відкриється перший урок. Наступні уроки відкриваються по черзі — після тесту до попереднього. Прогрес зберігається, у кінці — сертифікат.</p>
<ul class="ticks"><li>Відеолекції та конспекти</li><li>Тест на самоперевірку в кожному уроці</li><li>Домашні завдання з перевіркою</li><li>Іменний сертифікат</li></ul></div>
<form class="form" method="post" autocomplete="on"><?= csrf_field() ?><input type="hidden" name="c" value="<?= e($c) ?>"><input name="website" class="hp" tabindex="-1" autocomplete="off">
<?php if ($err): ?><div class="note err"><?= implode('<br>', array_map(fn($x) => str_contains($x, '<a') ? $x : e($x), $err)) ?></div><?php endif; ?>
<?php if (!$cc): ?><label>Курс<select name="c"><option value="">Оберу пізніше</option><?php foreach (courses() as $k => $x): ?><option value="<?= e($k) ?>"><?= e($x['title']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<label>Ім'я та прізвище<input name="name" value="<?= e($v['name']) ?>" required autocomplete="name" placeholder="Ім'я Прізвище"></label>
<label>Email<input type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="email" placeholder="example@gmail.com"></label>
<label>Телефон <small>(необов'язково)</small><input name="phone" value="<?= e($v['phone']) ?>" type="tel" autocomplete="tel" placeholder="+380"></label>
<label>Пароль<input type="password" name="pass" required minlength="8" autocomplete="new-password" placeholder="Щонайменше 8 символів"></label>
<label class="chk"><input type="checkbox" name="agree" value="1" required> Погоджуюсь на обробку персональних даних і отримання листів від SetUp</label>
<button class="btn" type="submit">Зареєструватися</button>
<small>Вже маєте акаунт? <a href="/lms/login.php<?= $c ? '?next=' . urlencode('/lms/course.php?c=' . $c) : '' ?>">Увійти</a></small>
</form></div></div></section>
<?php page_end();
