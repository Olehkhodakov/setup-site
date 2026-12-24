<?php
require __DIR__ . '/lib.php';
$code = strtoupper(trim($_GET['code'] ?? '')); $r = null;
if ($code) $r = q('SELECT c.*, u.name FROM certificates c JOIN users u ON u.id = c.user_id WHERE c.code = ?', [$code])->fetch();
page_start('Перевірка сертифіката');
?>
<section class="s"><div class="wrap narrow"><form class="form card authcard" method="get"><div class="eyebrow">Сертифікати</div><h2>Перевірка сертифіката</h2>
<label>Номер сертифіката<input name="code" value="<?= e($code) ?>" placeholder="DEBATE-2026-XXXXXX" required></label><button class="btn" type="submit">Перевірити</button>
<?php if ($code): ?><?php if ($r): ?><div class="note ok">Сертифікат дійсний: <b><?= e($r['name']) ?></b>, курс <b><?= e(course($r['course'])['title'] ?? $r['course']) ?></b>, виданий <?= e(substr($r['issued'], 0, 10)) ?>.</div><?php else: ?><div class="note err">Сертифікат з таким номером не знайдено.</div><?php endif; ?><?php endif; ?>
</form></div></section>
<?php page_end();
