<?php
// Завантаження зображень з адмінки → /assets/uploads/РРРР/ММ/. Відповідь: {"url": "..."}
require __DIR__ . '/_inc.php';
header('Content-Type: application/json; charset=utf-8');
$u = user();
if (!is_staff($u) || $_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(403); exit('{"error":"Немає доступу"}'); }
check_csrf();
$f = $_FILES['file'] ?? null;
if (!$f || $f['error'] !== UPLOAD_ERR_OK) { http_response_code(400); exit('{"error":"Файл не отримано (можливо, завеликий)"}'); }
if ($f['size'] > 8 * 1024 * 1024) { http_response_code(400); exit('{"error":"Файл більший за 8 МБ"}'); }
$types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
if (!isset($types[$mime]) || !@getimagesize($f['tmp_name'])) { http_response_code(400); exit('{"error":"Підтримуються JPG, PNG, WebP, GIF"}'); }
$dir = '/assets/uploads/' . date('Y/m');
if (!is_dir(SITE_DIR . $dir)) mkdir(SITE_DIR . $dir, 0755, true);
$base = slugify(pathinfo((string)$f['name'], PATHINFO_FILENAME));
$base = mb_substr(preg_replace('/[^a-z0-9-]/', '', strtr($base, ['а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'h', 'ґ' => 'g', 'д' => 'd', 'е' => 'e', 'є' => 'ie', 'ж' => 'zh', 'з' => 'z', 'и' => 'y', 'і' => 'i', 'ї' => 'i', 'й' => 'i', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch', 'ь' => '', 'ю' => 'iu', 'я' => 'ia'])), 0, 40) ?: 'img';
$name = $base . '-' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $types[$mime];
$dest = SITE_DIR . "$dir/$name";
// зменшуємо великі фото до 1600 px (якщо є GD) — швидше відкривається сайт
$done = false;
if (function_exists('imagecreatefromstring') && $mime !== 'image/gif') {
    [$w, $h] = getimagesize($f['tmp_name']);
    if ($w > 1600 && ($src = @imagecreatefromstring((string)file_get_contents($f['tmp_name'])))) {
        $nw = 1600; $nh = (int)round($h * 1600 / $w);
        $dst = imagecreatetruecolor($nw, $nh); imagealphablending($dst, false); imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $done = match ($mime) { 'image/png' => imagepng($dst, $dest, 8), 'image/webp' => imagewebp($dst, $dest, 82), default => imagejpeg($dst, $dest, 82) };
    }
}
if (!$done && !move_uploaded_file($f['tmp_name'], $dest)) { http_response_code(500); exit('{"error":"Не вдалося зберегти файл — перевірте права на папку assets/uploads"}'); }
echo json_encode(['url' => "$dir/$name"]);
