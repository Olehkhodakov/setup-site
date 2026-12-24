<?php
require __DIR__ . '/_inc.php';
$me = admin_require('editor');
$id = (int)($_GET['id'] ?? 0);
$p = $id ? (q('SELECT * FROM posts WHERE id = ?', [$id])->fetch() ?: redirect('posts.php')) : ['id' => 0, 'slug' => '', 'title' => '', 'date' => date('Y-m-d'), 'cat' => 'Статті', 'cover' => '', 'body' => '', 'excerpt' => '', 'seo_title' => '', 'seo_desc' => '', 'status' => 'draft'];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['act'] ?? '') === 'delete' && $id) { q('DELETE FROM posts WHERE id = ?', [$id]); flash('Запис видалено.'); redirect('posts.php'); }
    $d = [
        'title' => trim($_POST['title'] ?? ''), 'slug' => slugify(trim($_POST['slug'] ?? '') ?: trim($_POST['title'] ?? '')),
        'date' => preg_match('/^\d{4}-\d\d-\d\d$/', $_POST['date'] ?? '') ? $_POST['date'] : date('Y-m-d'),
        'cat' => in_array($_POST['cat'] ?? '', BLOG_CATS, true) ? $_POST['cat'] : 'Статті', 'cover' => trim($_POST['cover'] ?? ''),
        'body' => trim((string)($_POST['body'] ?? '')), 'excerpt' => trim($_POST['excerpt'] ?? ''), 'seo_title' => trim($_POST['seo_title'] ?? ''), 'seo_desc' => trim($_POST['seo_desc'] ?? ''),
        'status' => ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft',
    ];
    $d['body'] = preg_replace('~<script\b[^>]*>.*?</script>~is', '', $d['body']); // скрипти в тексті запису не потрібні
    if ($d['title'] === '') $err[] = 'Вкажіть заголовок.';
    if (q('SELECT 1 FROM posts WHERE slug = ? AND id != ?', [$d['slug'], $id])->fetch()) $err[] = 'Запис з такою адресою вже є — змініть адресу.';
    if (!$err) {
        if ($id) {
            $oldSlug = $p['slug'];
            q("UPDATE posts SET title = ?, slug = ?, date = ?, cat = ?, cover = ?, body = ?, excerpt = ?, seo_title = ?, seo_desc = ?, status = ?, updated = datetime('now') WHERE id = ?", [...array_values($d), $id]);
            if ($oldSlug !== $d['slug']) flash('Збережено. Увага: адреса змінилась — старе посилання /post/' . $oldSlug . ' перестане працювати.', 'info');
            else flash('Збережено.');
        } else {
            q('INSERT INTO posts(title, slug, date, cat, cover, body, excerpt, seo_title, seo_desc, status, author) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...array_values($d), $me['id']]);
            $id = (int)db()->lastInsertId(); flash($d['status'] === 'published' ? 'Запис опубліковано.' : 'Чернетку збережено.');
        }
        redirect('post.php?id=' . $id);
    }
    $p = $d + ['id' => $id];
}
$url = '/post/' . $p['slug'];
admin_head($p['title'] ?: 'Новий запис', 'posts.php');
?>
<form method="post" id="pform" class="editor-wrap"><?= csrf_field() ?>
<div class="ph"><div><a class="back" href="posts.php">← Блог</a><h1><?= $id ? 'Редагування запису' : 'Новий запис' ?></h1></div>
<div class="row"><?php if ($id): ?><a class="btn o" href="<?= e($url) ?>" target="_blank"><?= $p['status'] === 'published' ? 'Відкрити на сайті ↗' : 'Передперегляд ↗' ?></a><?php endif; ?><button class="btn">Зберегти</button></div></div>
<?php if ($err): ?><div class="note err"><?= implode('<br>', array_map('e', $err)) ?></div><?php endif; ?>
<div class="ed-grid"><div>
<input class="ttl" name="title" value="<?= e($p['title']) ?>" placeholder="Заголовок запису" required>
<div class="slugrow muted small">setup.org.ua/post/<input name="slug" value="<?= e($p['slug']) ?>" placeholder="адреса-створиться-із-заголовка"></div>
<div class="rte" data-name="body"><div class="tb">
<button type="button" data-cmd="formatBlock" data-arg="h2" title="Заголовок">H2</button><button type="button" data-cmd="formatBlock" data-arg="h3" title="Підзаголовок">H3</button><button type="button" data-cmd="formatBlock" data-arg="p" title="Звичайний текст">¶</button>
<i></i><button type="button" data-cmd="bold" title="Жирний"><b>B</b></button><button type="button" data-cmd="italic" title="Курсив"><i>I</i></button><button type="button" data-cmd="createLink" title="Посилання">🔗</button><button type="button" data-cmd="unlink" title="Прибрати посилання">⛓</button>
<i></i><button type="button" data-cmd="insertUnorderedList" title="Список">•</button><button type="button" data-cmd="insertOrderedList" title="Нумерований список">1.</button><button type="button" data-cmd="formatBlock" data-arg="blockquote" title="Цитата">❝</button>
<i></i><button type="button" data-cmd="image" title="Зображення">🖼</button><button type="button" data-cmd="video" title="Відео YouTube">▶</button><button type="button" data-cmd="removeFormat" title="Очистити форматування">⌫</button>
<span class="sp"></span><button type="button" data-cmd="html" title="HTML-код">&lt;/&gt;</button></div>
<div class="area article" contenteditable="true"><?= $p['body'] ?></div><textarea class="src" spellcheck="false"></textarea><textarea name="body" hidden><?= e($p['body']) ?></textarea></div>
</div><aside>
<div class="card"><h3>Публікація</h3>
<?= select_field('status', 'Статус', ['published' => 'Опубліковано', 'draft' => 'Чернетка'], $p['status']) ?>
<?= field('date', 'Дата', $p['date'], 'date', '', 'Майбутня дата — запис з’явиться автоматично цього дня') ?>
<?= select_field('cat', 'Категорія', array_combine(BLOG_CATS, BLOG_CATS), $p['cat']) ?></div>
<div class="card"><h3>Обкладинка</h3><div class="cover" id="coverPrev"><?= $p['cover'] ? '<img src="' . e($p['cover']) . '" alt="">' : '' ?></div>
<input type="hidden" name="cover" value="<?= e($p['cover']) ?>" id="coverIn"><div class="row"><button type="button" class="btn o sm" data-upload="#coverIn">Завантажити</button><button type="button" class="lnk" onclick="coverIn.value='';coverPrev.innerHTML=''">Прибрати</button></div></div>
<div class="card seo-box"><h3>Як виглядатиме в Google</h3>
<div class="gprev"><span class="gu">setup.org.ua › post › <?= e($p['slug'] ?: '…') ?></span><span class="gt" data-for="seo_title" data-fallback="title" data-suffix=" — блог SetUp"></span><span class="gd" data-for="seo_desc" data-fallback="excerpt"></span></div>
<?= field('seo_title', 'SEO-заголовок', $p['seo_title'], 'text', 'data-count="60" placeholder="Як заголовок запису"') ?>
<?= field('seo_desc', 'SEO-опис', $p['seo_desc'], 'textarea', 'rows="3" data-count="160" placeholder="Перші речення тексту"') ?>
<?= field('excerpt', 'Короткий опис (для карток і соцмереж)', $p['excerpt'], 'textarea', 'rows="2"') ?></div>
</aside></div></form>
<?php if ($id): ?><form method="post" onsubmit="return confirm('Видалити запис назавжди? Посилання на нього перестане працювати.')" style="margin-top:24px"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><button class="lnk danger">Видалити запис</button></form><?php endif; ?>
<?php admin_foot();
