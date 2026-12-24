<?php
require __DIR__ . '/_inc.php';

// ---------- перший запуск: створити адміністратора (потрібен setup_key з lms/config.php) ----------
if (!q("SELECT 1 FROM users WHERE role = 'admin'")->fetch()) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        if (throttled('setup', 5, 3600)) $err = 'Забагато спроб. Спробуйте за годину.';
        elseif (empty($CFG['setup_key']) || !hash_equals((string)$CFG['setup_key'], (string)($_POST['key'] ?? ''))) { attempt('setup'); $err = 'Неправильний ключ.'; }
        else {
            $email = trim(mb_strtolower($_POST['email'] ?? '')); $pass = $_POST['pass'] ?? ''; $name = trim($_POST['name'] ?? '') ?: 'Адміністратор';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($pass) < 10) $err = 'Потрібні email і пароль від 10 символів.';
            else {
                $ex = q('SELECT id FROM users WHERE email = ?', [$email])->fetch();
                if ($ex) q("UPDATE users SET role = 'admin', is_admin = 1, pass = ? WHERE id = ?", [password_hash($pass, PASSWORD_DEFAULT), $ex['id']]);
                else q("INSERT INTO users(name, email, pass, role, is_admin, source) VALUES(?, ?, ?, 'admin', 1, 'admin')", [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                login_user((int)($ex['id'] ?? db()->lastInsertId()));
                flash('Готово! Ви адміністратор. Інших людей у команду можна додати в розділі «Команда».'); redirect('/admin/');
            }
        }
    }
    admin_head('Перший запуск', '');
    echo '<div class="card narrow"><div class="eyebrow">Перший запуск</div><h1>Створити адміністратора</h1><p class="muted">Ключ — у файлі <code>lms/config.php</code> на хостингу, рядок <code>setup_key</code>. Він потрібен лише один раз. Якщо ваш email уже є в базі (наприклад, зі старого сайту), акаунт отримає права адміністратора.</p>'
        . ($err ? '<div class="note err">' . e($err) . '</div>' : '') . '<form method="post" class="form">' . csrf_field()
        . field('key', 'Ключ налаштування', '', 'text', 'required autocomplete="off"') . field('name', "Ім'я", '', 'text', 'autocomplete="name"') . field('email', 'Email', '', 'email', 'required autocomplete="email"')
        . field('pass', 'Пароль (від 10 символів)', '', 'password', 'required minlength="10" autocomplete="new-password"') . '<button class="btn">Створити</button></form></div>';
    admin_foot(); exit;
}

$u = admin_require('editor');
$d7 = date('Y-m-d', strtotime('-6 days')); $d30 = date('Y-m-d', strtotime('-29 days'));
$k = [
    'contacts' => (int)q('SELECT COUNT(*) FROM users')->fetchColumn(),
    'accounts' => (int)q("SELECT COUNT(*) FROM users WHERE pass != ''")->fetchColumn(),
    'students' => (int)q('SELECT COUNT(DISTINCT user_id) FROM enrollments')->fetchColumn(),
    'certs' => (int)q('SELECT COUNT(*) FROM certificates')->fetchColumn(),
    'leads' => (int)q("SELECT COUNT(*) FROM leads WHERE status = 'new'")->fetchColumn(),
    'hw' => (int)q("SELECT COUNT(*) FROM progress WHERE homework IS NOT NULL AND homework != '' AND (feedback IS NULL OR feedback = '' OR feedback_at < hw_at)")->fetchColumn(),
    'views7' => (int)q('SELECT COALESCE(SUM(n), 0) FROM views WHERE day >= ?', [$d7])->fetchColumn(),
    'visitors7' => (int)q('SELECT COUNT(*) FROM visits WHERE day >= ?', [$d7])->fetchColumn(),
    'posts' => (int)q("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn(),
];
$series = array_column(q('SELECT day, SUM(n) n FROM views WHERE day >= ? GROUP BY day', [$d30])->fetchAll(), 'n', 'day');
$vis = array_column(q('SELECT day, COUNT(*) n FROM visits WHERE day >= ? GROUP BY day', [$d30])->fetchAll(), 'n', 'day');
admin_head('Огляд', 'index.php');
?>
<div class="ph"><div><h1>Вітаємо, <?= e(explode(' ', $u['name'])[0]) ?>!</h1><p class="muted">Що відбувається на сайті й у навчанні.</p></div><div class="row"><a class="btn" href="post.php">+ Запис у блог</a><a class="btn o" href="course.php">+ Курс</a></div></div>
<div class="kpis">
<?php if (is_admin($u)): ?><a class="kpi" href="contacts.php"><b><?= $k['contacts'] ?></b><span>контактів · <?= $k['accounts'] ?> з акаунтом</span></a>
<a class="kpi<?= $k['leads'] ? ' hot' : '' ?>" href="leads.php"><b><?= $k['leads'] ?></b><span>нових заявок</span></a><?php endif; ?>
<a class="kpi" href="courses.php"><b><?= $k['students'] ?></b><span>учасників курсів · <?= $k['certs'] ?> сертифікатів</span></a>
<a class="kpi<?= $k['hw'] ? ' hot' : '' ?>" href="homework.php"><b><?= $k['hw'] ?></b><span>домашок чекають відгуку</span></a>
<a class="kpi" href="analytics.php"><b><?= $k['views7'] ?></b><span>переглядів за 7 днів · <?= $k['visitors7'] ?> відвідувачів</span></a>
<a class="kpi" href="posts.php"><b><?= $k['posts'] ?></b><span>записів у блозі</span></a>
</div>
<div class="card"><div class="ch"><h2>Відвідуваність за 30 днів</h2><a href="analytics.php">Детальніше →</a></div>
<?php $max = max(1, ...array_values($series ?: [0])); echo '<div class="bars">'; for ($i = 29; $i >= 0; $i--) { $day = date('Y-m-d', strtotime("-$i days")); $n = (int)($series[$day] ?? 0); $v = (int)($vis[$day] ?? 0);
    echo '<div class="b" title="' . e(uk_date($day)) . ': ' . $n . ' переглядів, ' . $v . ' відвідувачів"><i style="height:' . round($n / $max * 100) . '%"></i><em style="height:' . round($v / $max * 100) . '%"></em></div>'; } echo '</div>'; ?>
<p class="muted small"><span class="lg a"></span>перегляди <span class="lg b"></span>унікальні відвідувачі · рахується без cookie, візити команди не враховуються</p></div>
<div class="grid2">
<?php if (is_admin($u)): ?><div class="card"><div class="ch"><h2>Останні заявки</h2><a href="leads.php">Усі →</a></div>
<?php $L = q('SELECT * FROM leads ORDER BY id DESC LIMIT 6')->fetchAll(); if (!$L) echo '<p class="muted">Поки немає. Сюди потрапляють усі форми сайту.</p>'; ?>
<table class="tbl"><?php foreach ($L as $l): ?><tr><td><b><?= e($l['kind']) ?></b><br><span class="muted small"><?= e($l['name'] ?: $l['email']) ?></span></td><td class="r muted small"><?= e(ago($l['created'])) ?><?= $l['status'] === 'new' ? ' <span class="pill new">нова</span>' : '' ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
<div class="card"><div class="ch"><h2>Нові учасники</h2><?php if (is_admin($u)): ?><a href="contacts.php?f=accounts">Усі →</a><?php endif; ?></div>
<?php $R = q("SELECT u.*, (SELECT GROUP_CONCAT(course, ', ') FROM enrollments e WHERE e.user_id = u.id) cs FROM users u WHERE pass != '' ORDER BY created DESC LIMIT 6")->fetchAll(); if (!$R) echo '<p class="muted">Поки ніхто не зареєструвався.</p>'; ?>
<table class="tbl"><?php foreach ($R as $r): ?><tr><td><?= is_admin($u) ? '<a href="contact.php?id=' . (int)$r['id'] . '">' . e($r['name']) . '</a>' : e($r['name']) ?><br><span class="muted small"><?= e($r['cs'] ?: 'без курсу') ?></span></td><td class="r muted small"><?= e(ago($r['created'])) ?></td></tr><?php endforeach; ?></table></div>
</div>
<?php admin_foot();
