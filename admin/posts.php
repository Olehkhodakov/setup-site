<?php
require __DIR__ . '/_inc.php';
admin_require('editor');
$qs = trim((string)($_GET['q'] ?? '')); $cat = (string)($_GET['cat'] ?? ''); $st = (string)($_GET['st'] ?? '');
$where = []; $args = [];
if ($qs !== '') { $where[] = '(title LIKE ? OR body LIKE ?)'; array_push($args, "%$qs%", "%$qs%"); }
if ($cat !== '') { $where[] = 'cat = ?'; $args[] = $cat; }
if ($st === 'draft') $where[] = "status = 'draft'";
if ($st === 'scheduled') $where[] = "status = 'published' AND date > date('now')";
if ($st === 'published') $where[] = "status = 'published' AND date <= date('now')";
$W = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int)q("SELECT COUNT(*) FROM posts $W", $args)->fetchColumn();
$per = 30; $page = max(1, (int)($_GET['p'] ?? 1));
$rows = q("SELECT p.*, (SELECT COALESCE(SUM(n), 0) FROM views v WHERE v.path = '/post/' || p.slug AND v.day >= date('now', '-30 day')) v30 FROM posts p $W ORDER BY date DESC, id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args)->fetchAll();
$keep = array_filter(['q' => $qs, 'cat' => $cat, 'st' => $st]);
admin_head('Блог', 'posts.php');
?>
<div class="ph"><div><h1>Блог <span class="muted">· <?= $total ?></span></h1><p class="muted">Записи відкриваються за адресою <code>/post/назва</code> — так само, як на старому сайті.</p></div><a class="btn" href="post.php">+ Новий запис</a></div>
<form class="filters card" method="get"><input name="q" value="<?= e($qs) ?>" placeholder="Пошук у заголовках і тексті">
<select name="cat"><option value="">Усі категорії</option><?php foreach (BLOG_CATS as $c): ?><option<?= $cat === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
<select name="st"><option value="">Будь-який статус</option><?php foreach (['published' => 'Опубліковані', 'scheduled' => 'Заплановані', 'draft' => 'Чернетки'] as $k => $v): ?><option value="<?= $k ?>"<?= $st === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
<button class="btn">Знайти</button><?php if ($keep): ?><a href="posts.php" class="muted">Скинути</a><?php endif; ?></form>
<div class="card flush"><table class="tbl hover">
<thead><tr><th style="width:72px"></th><th>Запис</th><th>Категорія</th><th>SEO</th><th class="r">Переглядів за 30 дн</th></tr></thead>
<?php foreach ($rows as $p): $sched = $p['status'] === 'published' && $p['date'] > date('Y-m-d'); $warn = seo_check($p['seo_title'] ?: $p['title'] . ' — блог SetUp', $p['seo_desc'] ?: ($p['excerpt'] ?: plain($p['body']))); ?>
<tr onclick="location='post.php?id=<?= (int)$p['id'] ?>'"><td><?= $p['cover'] ? '<img class="thumb" src="' . e($p['cover']) . '" alt="" loading="lazy">' : '<span class="thumb"></span>' ?></td>
<td><a href="post.php?id=<?= (int)$p['id'] ?>"><b><?= e($p['title']) ?></b></a><br><span class="muted small"><?= e(uk_date($p['date'])) ?><?= $p['status'] === 'draft' ? ' · <span class="pill">чернетка</span>' : ($sched ? ' · <span class="pill blue">заплановано</span>' : '') ?></span></td>
<td class="muted"><?= e($p['cat']) ?></td>
<td><?= $warn ? '<span class="pill warn" title="' . e(implode('; ', array_column($warn, 1))) . '">' . count($warn) . ' порад</span>' : '<span class="pill green">ок</span>' ?></td>
<td class="r"><?= (int)$p['v30'] ?> <a class="muted small" href="/post/<?= e($p['slug']) ?>" target="_blank" onclick="event.stopPropagation()">↗</a></td></tr>
<?php endforeach; ?>
</table></div>
<?= pager($total, $per, $page, $keep) ?>
<?php admin_foot();
