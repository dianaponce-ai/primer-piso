<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', __DIR__);

$configFile = ROOT . '/config.php';
if (!is_file($configFile)) {
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
        header('Location: ' . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/install.php');
        exit;
    }
    $GLOBALS['CONFIG'] = [];
} else {
    $GLOBALS['CONFIG'] = require $configFile;
}

date_default_timezone_set(cfg('timezone', 'America/Argentina/Buenos_Aires'));
mb_internal_encoding('UTF-8');

if (cfg('debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

require APP . '/lib/helpers.php';
require APP . '/lib/db.php';
require APP . '/lib/auth.php';
require APP . '/lib/mailer.php';
require APP . '/lib/crm.php';
require APP . '/lib/correo.php';
require APP . '/lib/pdf.php';

function cfg(string $key, $default = null)
{
    $v = $GLOBALS['CONFIG'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

function content(): array
{
    static $c = null;
    return $c ??= require APP . '/content.php';
}
