<?php
require __DIR__ . '/_inc.php';
admin_require('editor');
$id = (string)($_GET['id'] ?? '');
$c = $id !== '' ? (q('SELECT * FROM courses WHERE id = ?', [$id])->fetch() ?: redirect('courses.php')) : ['id' => '', 'title' => '', 'subtitle' => '', 'cover' => '', 'card_img' => '', 'page' => '', 'price' => 'Безкоштовно', 'facts' => "Онлайн\nСертифікат", 'text' => '', 'about' => '', 'status' => 'draft', 'seo_title' => '', 'seo_desc' => ''];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = $_POST['act'] ?? 'save';
    if ($act === 'delete' && $id !== '') {
        $n = (int)q('SELECT COUNT(*) FROM enrollments WHERE course = ?', [$id])->fetchColumn();
        if ($n && ($_POST['confirm'] ?? '') !== $id) flash("На курсі $n учасників. Щоб видалити, введіть ідентифікатор курсу «{$id}».", 'err');
        else { q('DELETE FROM courses WHERE id = ?', [$id]); q('DELETE FROM enrollments WHERE course = ?', [$id]); q('DELETE FROM progress WHERE course = ?', [$id]); flash('Курс видалено.'); redirect('courses.php'); }
        redirect('course.php?id=' . urlencode($id));
    }
    if ($act === 'lesson_add' && $id !== '') {
        $n = (int)q('SELECT COALESCE(MAX(n), 0) + 1 FROM lessons WHERE course_id = ?', [$id])->fetchColumn();
        q('INSERT INTO lessons(course_id, n, title, data) VALUES(?, ?, ?, ?)', [$id, $n, trim($_POST['title'] ?? '') ?: "Урок $n", json_encode(['summary' => '', 'points' => [], 'quiz' => [], 'homework' => ''], JSON_UNESCAPED_UNICODE)]);
        redirect('lesson.php?id=' . db()->lastInsertId());
    }
    if ($act === 'lesson_sort' && $id !== '') {
        foreach ((array)($_POST['order'] ?? []) as $i => $lid) q('UPDATE lessons SET n = ? WHERE id = ? AND course_id = ?', [$i + 1, (int)$lid, $id]);
        exit('ok');
    }
    $d = ['title' => trim($_POST['title'] ?? ''), 'subtitle' => trim($_POST['subtitle'] ?? ''), 'cover' => trim($_POST['cover'] ?? ''), 'card_img' => trim($_POST['card_img'] ?? ''),
        'price' => trim($_POST['price'] ?? ''), 'facts' => trim($_POST['facts'] ?? ''), 'text' => trim($_POST['text'] ?? ''), 'about' => trim((string)($_POST['about'] ?? '')),
        'status' => ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft', 'seo_title' => trim($_POST['seo_title'] ?? ''), 'seo_desc' => trim($_POST['seo_desc'] ?? '')];
    if ($d['title'] === '') $err[] = 'Вкажіть назву курсу.';
    if ($id === '') {
        $nid = trim(mb_strtolower($_POST['id'] ?? '')) ?: slugify($d['title']);
        $nid = preg_replace('/[^a-z0-9-]/', '', $nid);
        if ($nid === '' || q('SELECT 1 FROM courses WHERE id = ?', [$nid])->fetch() || is_file(SITE_DIR . "/courses/$nid/index.html")) $err[] = 'Ідентифікатор (адреса) має бути латиницею й не повторюватися, напр. «public-speaking».';
        if (!$err) {
            q('INSERT INTO courses(id, title, subtitle, cover, card_img, price, facts, text, about, status, seo_title, seo_desc, sort) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, (SELECT COALESCE(MAX(sort), 0) + 1 FROM courses))', [$nid, ...array_values($d)]);
            flash('Курс створено. Тепер додайте уроки.'); redirect('course.php?id=' . urlencode($nid));
        }
    } elseif (!$err) {
        q("UPDATE courses SET title = ?, subtitle = ?, cover = ?, card_img = ?, price = ?, facts = ?, text = ?, about = ?, status = ?, seo_title = ?, seo_desc = ?, updated = datetime('now') WHERE id = ?", [...array_values($d), $id]);
        flash('Збережено.'); redirect('course.php?id=' . urlencode($id));
    }
    $c = $d + $c;
}
$lessons = $id !== '' ? q('SELECT * FROM lessons WHERE course_id = ? ORDER BY n, id', [$id])->fetchAll() : [];
$stats = $id !== '' ? q('SELECT lesson, COUNT(*) n FROM progress WHERE course = ? AND done = 1 GROUP BY lesson', [$id])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$enrolled = $id !== '' ? (int)q('SELECT COUNT(*) FROM enrollments WHERE course = ?', [$id])->fetchColumn() : 0;
$url = $c['page'] ?: '/courses/' . ($id ?: '…') . '/';
admin_head($c['title'] ?: 'Новий курс', 'courses.php');
?>
<div class="ph"><div><a class="back" href="courses.php">← Курси</a><h1><?= $id ? e($c['title']) : 'Новий курс' ?></h1><?php if ($id): ?><p class="muted"><?= $enrolled ?> учасників · сторінка курсу: <a href="<?= e($url) ?>" target="_blank"><?= e($url) ?> ↗</a></p><?php endif; ?></div>
<?php if ($id): ?><div class="row"><a class="btn o" href="/lms/course.php?c=<?= e($id) ?>" target="_blank">Відкрити в кабінеті ↗</a></div><?php endif; ?></div>
<?php if ($err): ?><div class="note err"><?= implode('<br>', array_map('e', $err)) ?></div><?php endif; ?>
<div class="ed-grid">
<div>
<?php if ($id): ?><div class="card"><div class="ch"><h2>Уроки <span class="muted">· <?= count($lessons) ?></span></h2><span class="muted small">Перетягніть, щоб змінити порядок. Уроки відкриваються учасникам по черзі.</span></div>
<div class="lsort" id="lsort"><?php foreach ($lessons as $l): $dd = json_decode((string)$l['data'], true) ?: []; ?>
<a class="lrow" href="lesson.php?id=<?= (int)$l['id'] ?>" data-id="<?= (int)$l['id'] ?>" draggable="true"><span class="no"><?= (int)$l['n'] ?></span><div><b><?= e($l['title']) ?></b><span class="muted small"><?= !empty($dd['video']) ? '▶ відео · ' : '' ?><?= count($dd['quiz'] ?? []) ?> питань у тесті<?= !empty($dd['homework']) ? ' · домашка' : '' ?></span></div><span class="muted small"><?= (int)($stats[$l['n']] ?? 0) ?> пройшли</span></a>
<?php endforeach; ?></div>
<form method="post" class="row" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="act" value="lesson_add"><input name="title" placeholder="Назва нового уроку" style="flex:1"><button class="btn o">+ Урок</button></form>
<?php if ($enrolled): ?><p class="muted small">Порада: якщо курс уже проходять, додавайте нові уроки в кінець — інакше прогрес учасників зсунеться.</p><?php endif; ?></div><?php endif; ?>
<form method="post" class="card form" id="cform"><?= csrf_field() ?><input type="hidden" name="act" value="save"><h2>Про курс</h2>
<?= field('title', 'Назва', $c['title'], 'text', 'required placeholder="Debate+"') ?>
<?php if (!$id): ?><?= field('id', 'Ідентифікатор (адреса сторінки)', '', 'text', 'placeholder="public-speaking" pattern="[a-z0-9-]+"', 'Латиницею. Сторінка курсу: setup.org.ua/courses/<b>ідентифікатор</b>/. Змінити потім не можна.') ?><?php endif; ?>
<?= field('subtitle', 'Підзаголовок', $c['subtitle'], 'text', 'placeholder="Курс дебатів: критичне мислення, аргументація…"') ?>
<?= field('text', 'Короткий опис для картки курсу', $c['text'], 'textarea', 'rows="3"') ?>
<div class="two"><?= field('price', 'Вартість (напис на картці)', $c['price'], 'text', 'placeholder="Безкоштовно"') ?><?= field('facts', 'Факти — кожен з нового рядка', $c['facts'], 'textarea', 'rows="4" placeholder="Онлайн\n4 місяці\nСертифікат"') ?></div>
<?php if (!$c['page']): ?><label class="fl"><span>Опис на сторінці курсу</span></label>
<div class="rte" data-name="about"><div class="tb"><button type="button" data-cmd="formatBlock" data-arg="h2">H2</button><button type="button" data-cmd="formatBlock" data-arg="h3">H3</button><button type="button" data-cmd="formatBlock" data-arg="p">¶</button><i></i><button type="button" data-cmd="bold"><b>B</b></button><button type="button" data-cmd="italic"><i>I</i></button><button type="button" data-cmd="createLink">🔗</button><i></i><button type="button" data-cmd="insertUnorderedList">•</button><button type="button" data-cmd="insertOrderedList">1.</button><i></i><button type="button" data-cmd="image">🖼</button><button type="button" data-cmd="video">▶</button><span class="sp"></span><button type="button" data-cmd="html">&lt;/&gt;</button></div>
<div class="area article" contenteditable="true"><?= $c['about'] ?></div><textarea class="src" spellcheck="false"></textarea><textarea name="about" hidden><?= e($c['about']) ?></textarea></div>
<?php else: ?><p class="muted small">Цей курс має окрему оформлену сторінку <a href="<?= e($c['page']) ?>" target="_blank"><?= e($c['page']) ?></a>: спікери, FAQ, відгуки. Програма уроків на ній оновлюється автоматично з цього розділу.</p><?php endif; ?>
</form></div>
<aside>
<div class="card"><h3>Публікація</h3><?= select_field('status', 'Статус', ['published' => 'Опубліковано — видно всім', 'draft' => 'Чернетка — бачить лише команда'], $c['status'], 'form="cform"') ?><button class="btn" form="cform">Зберегти</button></div>
<div class="card"><h3>Зображення</h3><p class="muted small">Обкладинка — фон у шапці курсу; картка — для списку курсів.</p>
<label class="fl"><span>Обкладинка</span></label><div class="cover" id="cvP"><?= $c['cover'] ? '<img src="' . e($c['cover']) . '" alt="">' : '' ?></div><input type="hidden" name="cover" value="<?= e($c['cover']) ?>" id="cvI" form="cform"><button type="button" class="btn o sm" data-upload="#cvI">Завантажити</button>
<label class="fl" style="margin-top:16px"><span>Картка</span></label><div class="cover" id="ciP"><?= $c['card_img'] ? '<img src="' . e($c['card_img']) . '" alt="">' : '' ?></div><input type="hidden" name="card_img" value="<?= e($c['card_img']) ?>" id="ciI" form="cform"><button type="button" class="btn o sm" data-upload="#ciI">Завантажити</button></div>
<?php if (!$c['page']): ?><div class="card seo-box"><h3>SEO сторінки курсу</h3>
<div class="gprev"><span class="gu">setup.org.ua › courses › <?= e($id ?: '…') ?></span><span class="gt" data-for="seo_title" data-fallback="title" data-prefix="Курс " data-suffix=" — SetUp"></span><span class="gd" data-for="seo_desc" data-fallback="text"></span></div>
<?= field('seo_title', 'SEO-заголовок', $c['seo_title'], 'text', 'data-count="60" form="cform"') ?><?= field('seo_desc', 'SEO-опис', $c['seo_desc'], 'textarea', 'rows="3" data-count="160" form="cform"') ?></div>
<?php else: ?><div class="card"><h3>SEO</h3><p class="muted small">Заголовок і опис сторінки <?= e($c['page']) ?> редагуються в розділі <a href="seo.php?path=<?= e(urlencode($c['page'])) ?>">SEO сторінок</a>.</p></div><?php endif; ?>
<?php if ($id): ?><form class="card danger" method="post" onsubmit="return confirm('Видалити курс разом з уроками і прогресом учасників?')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><h3>Видалення</h3>
<?php if ($enrolled): ?><?= field('confirm', 'Введіть «' . $id . '» для підтвердження', '', 'text') ?><?php endif; ?><button class="btn o sm">Видалити курс</button></form><?php endif; ?>
</aside></div>
<?php admin_foot($id ? '<script>sortableCards("#lsort","course.php?id=' . e(urlencode($id)) . '","lesson_sort")</script>' : '');
