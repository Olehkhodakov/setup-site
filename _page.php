<?php
// Віддає статичні сторінки сайту, додаючи те, що редагується в адмінці:
// SEO-заголовки/описи, коди аналітики, актуальні картки курсів, програму уроків і свіжі записи блогу.
// Якщо щось піде не так — сторінка віддається як є (статичний HTML завжди робочий).
declare(strict_types=1);
define('PUBLIC_PAGE', true);
$p = trim((string)($_GET['p'] ?? ''), '/');
$root = realpath(__DIR__);
$file = realpath(__DIR__ . '/' . ($p === '' ? '' : $p . '/') . 'index.html');
if (!$file || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || preg_match('~/(lms|admin|assets)/~', substr($file, strlen($root)))) { http_response_code(404); readfile(__DIR__ . '/404/index.html'); exit; }
$html = file_get_contents($file);
$path = '/' . ($p === '' ? '' : $p . (is_dir(__DIR__ . '/' . $p) && !in_array($p, ['volunteer', 'career-consulting'], true) ? '/' : ''));
header('Content-Type: text/html; charset=utf-8');
try {
    require __DIR__ . '/lms/lib.php';
    $ov = seo_override($path);
    if ($ov) {
        if ($ov['title'] !== '') { $t = e($ov['title']); $html = preg_replace(['~<title>.*?</title>~s', '~(<meta property="og:title" content=")[^"]*~'], ["<title>$t</title>", '${1}' . $t], $html, 1); }
        if ($ov['description'] !== '') { $d = e($ov['description']); $html = preg_replace(['~(<meta name="description" content=")[^"]*~', '~(<meta property="og:description" content=")[^"]*~'], ['${1}' . $d, '${1}' . $d], $html, 1); }
        if ($ov['og_image'] !== '') { $i = e(str_starts_with($ov['og_image'], '/') ? rtrim($CFG['site_url'], '/') . $ov['og_image'] : $ov['og_image']); $html = preg_replace('~(<meta property="og:image" content=")[^"]*~', '${1}' . $i, $html, 1); }
        if ((int)$ov['noindex']) $html = str_replace('</head>', '<meta name="robots" content="noindex"></head>', $html);
    }
    $html = str_replace('</head>', analytics_head() . '</head>', $html);
    if (str_contains($html, '<!--dyn:courses-->')) {
        $cards = implode('', array_map('course_card_html', published_courses()));
        $html = preg_replace('~<!--dyn:courses-->.*?<!--/dyn:courses-->~s', str_replace(['\\', '$'], ['\\\\', '\$'], $cards), $html);
    }
    if (str_contains($html, '<!--dyn:blog-latest-->')) {
        $cards = implode('', array_map('blog_card_html', q("SELECT * FROM posts WHERE status = 'published' AND date <= date('now') ORDER BY date DESC, id DESC LIMIT 3")->fetchAll()));
        $html = preg_replace('~<!--dyn:blog-latest-->.*?<!--/dyn:blog-latest-->~s', str_replace(['\\', '$'], ['\\\\', '\$'], $cards), $html);
    }
    $html = preg_replace_callback('~<!--dyn:program:([\w-]+)-->.*?<!--/dyn:program:\1-->~s', function ($m) {
        $r = q('SELECT * FROM courses WHERE id = ?', [$m[1]])->fetch();
        if (!$r) return $m[0];
        $c = course_row_to_array($r);
        $o = '';
        foreach ($c['lessons'] as $i => $l)
            $o .= '<a class="ls open" href="/lms/register.php?c=' . e($c['id']) . '"><span class="no">' . ($i + 1) . '</span><div><b>Урок ' . ($i + 1) . '. ' . e($l['title']) . '</b><small>' . e($l['summary']) . '</small></div><span class="st">' . ($i === 0 ? '🔓 Відкрито' : '🔒 Після реєстрації') . '</span></a>';
        return $o;
    }, $html);
    echo $html;
    track_view($path);
} catch (Throwable $e) {
    error_log('[_page.php] ' . $e->getMessage());
    echo $html;
}
