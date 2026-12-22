<?php
/** Descarga las imágenes y el video del sitio en Framer a /assets/media, para dejar de depender de framerusercontent.com. */

function media_pending(): array
{
    $files = [];
    static $c = null;
    $c ??= require ROOT . '/app/content.php';
    array_walk_recursive($c, function ($v) use (&$files) {
        if (is_string($v) && preg_match('/^[A-Za-z0-9]{10,40}\.(webp|png|jpg|mp4)$/', $v)) $files[$v] = true;
    });
    $files['ap9kHhtfWpRJE4vORxYeA2yw0.png'] = true;
    $dir = ROOT . '/assets/media';
    return array_values(array_filter(array_keys($files), fn($f) => !(is_file("$dir/$f") && filesize("$dir/$f") > 0)));
}

/** Baja hasta $max archivos pendientes. Devuelve [bajados, fallados, pendientes]. */
function media_import(int $max = 25, ?callable $log = null): array
{
    $dir = ROOT . '/assets/media';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $ok = $fail = 0;
    foreach (array_slice(media_pending(), 0, $max) as $f) {
        $isVideo = str_ends_with($f, '.mp4');
        $url = 'https://framerusercontent.com/' . ($isVideo ? 'assets/' : 'images/') . $f . ($isVideo ? '' : '?width=1800');
        $ctx = stream_context_create(['http' => ['timeout' => 60, 'user_agent' => 'PrimerPiso-Importer/1.0']]);
        $data = @file_get_contents($url, false, $ctx);
        if ($data === false || strlen($data) < 200) { $fail++; $log && $log("✗ $f"); continue; }
        file_put_contents("$dir/$f", $data);
        $ok++;
        $log && $log("✓ $f (" . round(strlen($data) / 1024) . ' KB)');
    }
    return [$ok, $fail, count(media_pending())];
}
