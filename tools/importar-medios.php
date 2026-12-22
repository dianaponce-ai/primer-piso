<?php
/**
 * Descarga todas las imágenes y el video del sitio en Framer a /assets/media,
 * para que el sitio nuevo deje de depender de framerusercontent.com.
 *
 * Uso en Hostinger (Terminal SSH):  php tools/importar-medios.php
 * Se puede correr varias veces: saltea lo que ya se bajó.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Solo por consola.'); }
define('ROOT', dirname(__DIR__));
$c = require ROOT . '/app/content.php';
$files = [];
array_walk_recursive($c, function ($v) use (&$files) {
    if (is_string($v) && preg_match('/^[A-Za-z0-9]{10,40}\.(webp|png|jpg|mp4)$/', $v)) $files[$v] = true;
});
$files['ap9kHhtfWpRJE4vORxYeA2yw0.png'] = true;
$dir = ROOT . '/assets/media';
if (!is_dir($dir)) mkdir($dir, 0755, true);
$ok = $skip = $fail = 0;
foreach (array_keys($files) as $f) {
    $dest = "$dir/$f";
    if (is_file($dest) && filesize($dest) > 0) { $skip++; continue; }
    $isVideo = str_ends_with($f, '.mp4');
    $url = 'https://framerusercontent.com/' . ($isVideo ? 'assets/' : 'images/') . $f . ($isVideo ? '' : '?width=1800');
    $ctx = stream_context_create(['http' => ['timeout' => 60, 'user_agent' => 'PrimerPiso-Importer/1.0']]);
    $data = @file_get_contents($url, false, $ctx);
    if ($data === false || strlen($data) < 200) { echo "✗ $f\n"; $fail++; continue; }
    file_put_contents($dest, $data);
    echo "✓ $f (" . round(strlen($data) / 1024) . " KB)\n";
    $ok++;
}
echo "\nDescargados: $ok · Ya estaban: $skip · Fallaron: $fail\n";
