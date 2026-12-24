<?php
// sitemap.xml: статичні сторінки + блог і курси з БД; сторінки з «noindex» в адмінці не включаються
declare(strict_types=1);
define('PUBLIC_PAGE', true);
require __DIR__ . '/lms/lib.php';
header('Content-Type: application/xml; charset=utf-8');
$base = rtrim($CFG['site_url'], '/');
$noindex = array_flip(q('SELECT path FROM seo WHERE noindex = 1')->fetchAll(PDO::FETCH_COLUMN));
$urls = [];
foreach (json_decode((string)@file_get_contents(LMS_DIR . '/seed/pages.json'), true) ?: [] as $p) $urls[$p['path']] = $p['lastmod'];
$last = q("SELECT MAX(date) FROM posts WHERE status = 'published' AND date <= date('now')")->fetchColumn() ?: date('Y-m-d');
$urls['/blog'] = $last;
foreach (BLOG_CATS as $c) $urls['/blog/categories/' . mb_strtolower($c)] = $last;
foreach (q("SELECT slug, date, updated FROM posts WHERE status = 'published' AND date <= date('now') ORDER BY date DESC") as $p) $urls['/post/' . $p['slug']] = max($p['date'], substr((string)$p['updated'], 0, 10));
foreach (q("SELECT id, page, updated FROM courses WHERE status = 'published'") as $c) if (!$c['page']) $urls['/courses/' . $c['id'] . '/'] = substr((string)$c['updated'], 0, 10);
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $path => $mod) {
    if (isset($noindex[$path])) continue;
    echo '<url><loc>' . e($base . implode('/', array_map('rawurlencode', explode('/', $path)))) . '</loc><lastmod>' . e($mod) . "</lastmod></url>\n";
}
echo "</urlset>\n";
