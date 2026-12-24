<?php
require __DIR__ . '/_inc.php';
admin_require('editor');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'sort') {
    check_csrf();
    foreach ((array)($_POST['order'] ?? []) as $i => $cid) q('UPDATE courses SET sort = ? WHERE id = ?', [(int)$i, (string)$cid]);
    exit('ok');
}
$rows = q("SELECT c.*, (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) nl, (SELECT COUNT(*) FROM enrollments e WHERE e.course = c.id) ne, (SELECT COUNT(*) FROM certificates x WHERE x.course = c.id) nc FROM courses c ORDER BY sort, created")->fetchAll();
admin_head('Курси', 'courses.php');
?>
<div class="ph"><div><h1>Курси</h1><p class="muted">Курси кабінету: уроки, тести й домашні завдання. Опубліковані курси з'являються на головній, на сторінці «Курси» і в кабінеті. Порядок — перетягуванням.</p></div><a class="btn" href="course.php">+ Новий курс</a></div>
<div class="ccards" id="sortable">
<?php foreach ($rows as $c): ?><a class="ccard card" href="course.php?id=<?= e($c['id']) ?>" data-id="<?= e($c['id']) ?>" draggable="true">
<div class="pic"><?php if ($c['card_img'] ?: $c['cover']): ?><img src="<?= e($c['card_img'] ?: $c['cover']) ?>" alt=""><?php endif; ?><span class="pill <?= $c['status'] === 'published' ? 'green' : '' ?>"><?= $c['status'] === 'published' ? 'Опубліковано' : 'Чернетка' ?></span></div>
<h3><?= e($c['title']) ?></h3><p class="muted small"><?= e($c['subtitle']) ?></p>
<div class="stats"><span><b><?= (int)$c['nl'] ?></b> уроків</span><span><b><?= (int)$c['ne'] ?></b> учасників</span><span><b><?= (int)$c['nc'] ?></b> сертифікатів</span></div></a><?php endforeach; ?>
</div>
<?php admin_foot('<script>sortableCards("#sortable","courses.php")</script>');
