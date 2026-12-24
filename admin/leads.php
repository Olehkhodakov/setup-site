<?php
require __DIR__ . '/_inc.php';
admin_require('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['act'] ?? '') === 'done') q("UPDATE leads SET status = CASE status WHEN 'new' THEN 'done' ELSE 'new' END WHERE id = ?", [$id]);
    if (($_POST['act'] ?? '') === 'del') q('DELETE FROM leads WHERE id = ?', [$id]);
    if (($_POST['act'] ?? '') === 'all_done') q("UPDATE leads SET status = 'done' WHERE status = 'new'");
    redirect('leads.php?' . http_build_query(array_filter(['s' => $_GET['s'] ?? '', 'k' => $_GET['k'] ?? ''])));
}
$s = (string)($_GET['s'] ?? ''); $kind = (string)($_GET['k'] ?? '');
$where = []; $args = [];
if ($s !== '') { $where[] = 'status = ?'; $args[] = $s; }
if ($kind !== '') { $where[] = 'kind = ?'; $args[] = $kind; }
$W = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int)q("SELECT COUNT(*) FROM leads $W", $args)->fetchColumn();
$per = 40; $page = max(1, (int)($_GET['p'] ?? 1));
$rows = q("SELECT l.*, u.id uid FROM leads l LEFT JOIN users u ON u.email = l.email $W ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args)->fetchAll();
$kinds = q('SELECT kind, COUNT(*) n FROM leads GROUP BY kind ORDER BY n DESC')->fetchAll();
admin_head('Заявки', 'leads.php');
?>
<div class="ph"><div><h1>Заявки <span class="muted">· <?= $total ?></span></h1><p class="muted">Усі форми сайту: запити на тренінги, волонтерство, підписки. Кожна заявка також приходить листом на <?= e($CFG['admin_email']) ?>, а людина з'являється в «Контактах».</p></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="all_done"><button class="btn o">Позначити всі опрацьованими</button></form></div>
<div class="tabs"><a href="leads.php"<?= $s === '' ? ' class="on"' : '' ?>>Усі</a><a href="?s=new"<?= $s === 'new' ? ' class="on"' : '' ?>>Нові</a><a href="?s=done"<?= $s === 'done' ? ' class="on"' : '' ?>>Опрацьовані</a>
<span class="sep"></span><?php foreach ($kinds as $k): ?><a href="?<?= e(http_build_query(array_filter(['s' => $s, 'k' => $k['kind']]))) ?>"<?= $kind === $k['kind'] ? ' class="on"' : '' ?>><?= e($k['kind']) ?> <small><?= (int)$k['n'] ?></small></a><?php endforeach; ?></div>
<?php if (!$rows): ?><div class="card"><p class="muted">Поки порожньо.</p></div><?php endif; ?>
<?php foreach ($rows as $l): $ex = json_decode((string)$l['extra'], true) ?: []; ?>
<div class="card lead<?= $l['status'] === 'new' ? ' new' : '' ?>"><div class="ch"><div><b><?= e($l['kind']) ?></b> <?= $l['status'] === 'new' ? '<span class="pill new">нова</span>' : '' ?><br>
<span class="muted small"><?= e($l['created']) ?> UTC<?= $l['page'] ? ' · зі сторінки ' . e($l['page']) : '' ?></span></div>
<div class="row"><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="done"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="btn sm <?= $l['status'] === 'new' ? '' : 'o' ?>"><?= $l['status'] === 'new' ? '✓ Опрацьовано' : 'Повернути в нові' ?></button></form>
<form method="post" onsubmit="return confirm('Видалити заявку?')"><?= csrf_field() ?><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="lnk">Видалити</button></form></div></div>
<p><?= $l['uid'] ? '<a href="contact.php?id=' . (int)$l['uid'] . '"><b>' . e($l['name'] ?: $l['email']) . '</b></a>' : '<b>' . e($l['name']) . '</b>' ?> · <a href="mailto:<?= e($l['email']) ?>"><?= e($l['email']) ?></a><?= $l['phone'] ? ' · <a href="tel:' . e(preg_replace('/[^\d+]/', '', $l['phone'])) . '">' . e($l['phone']) . '</a>' : '' ?></p>
<?php foreach ($ex as $k => $v) if ($v !== '') echo '<p class="small"><b>' . e($k) . ':</b> ' . e($v) . '</p>'; ?>
<?php if ($l['message']): ?><blockquote><?= nl2br(e($l['message'])) ?></blockquote><?php endif; ?></div>
<?php endforeach; ?>
<?= pager($total, $per, $page, array_filter(['s' => $s, 'k' => $kind])) ?>
<?php admin_foot();
