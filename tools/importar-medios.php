<?php
/**
 * Descarga todas las imágenes y el video del sitio en Framer a /assets/media.
 * Uso por SSH:  php tools/importar-medios.php
 * También se puede hacer desde el CRM: Ajustes → Imágenes del sitio.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Solo por consola.'); }
define('ROOT', dirname(__DIR__));
require ROOT . '/app/lib/medios.php';
[$ok, $fail, $left] = media_import(1000, fn($l) => print($l . "\n"));
echo "\nDescargados: $ok · Fallaron: $fail · Pendientes: $left\n";
