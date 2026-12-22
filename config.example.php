<?php
/**
 * Copiá este archivo como config.php y completá los datos.
 * config.php NO se sube a GitHub (está en .gitignore).
 */
return [
    'app_url'   => 'https://primerpiso.ar',      // sin barra final
    'base_path' => '',                           // '' si el sitio está en la raíz del dominio
    'timezone'  => 'America/Argentina/Buenos_Aires',
    'debug'     => false,
    'noindex'   => false,                        // true en sitios de prueba: no indexa y no carga GTM ni el píxel

    // Base de datos MySQL de Hostinger (hPanel > Bases de datos > MySQL)
    'db' => [
        'driver' => 'mysql',
        'host'   => 'localhost',
        'port'   => 3306,
        'name'   => 'u000000000_primerpiso',
        'user'   => 'u000000000_crm',
        'pass'   => 'CAMBIAR',
    ],
    // Para probar en local sin MySQL:
    // 'db' => ['driver' => 'sqlite', 'path' => __DIR__ . '/storage/crm.sqlite'],

    'mail' => [
        'from'      => 'info@primerpiso.ar',
        'from_name' => 'Primer Piso',
        'notify'    => 'info@primerpisoflooring.com.ar',     // recibe consultas y aceptaciones
        // SMTP recomendado (Hostinger: smtp.hostinger.com, 465, ssl). Vacío = mail() de PHP.
        'smtp_host'   => '',
        'smtp_port'   => 465,
        'smtp_secure' => 'ssl',
        'smtp_user'   => 'info@primerpiso.ar',
        'smtp_pass'   => '',
    ],

    'tracking' => [
        'gtm_id'        => 'GTM-WHLWD73B',       // contenedor que ya usa el sitio actual
        'meta_pixel_id' => '',
    ],
];
