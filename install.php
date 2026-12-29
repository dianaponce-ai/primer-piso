<?php
/**
 * Instalador del CRM de Primer Piso.
 * Crea las tablas, carga el catálogo y el primer usuario administrador.
 * Queda bloqueado una vez que existe un usuario.
 */
require __DIR__ . '/app/bootstrap.php';

$step = 'form';
$error = null;
$hasConfig = is_file(ROOT . '/config.php');

if ($hasConfig) {
    try {
        $installed = (int)val('SELECT COUNT(*) FROM users') > 0;
    } catch (Throwable $e) {
        $installed = false;
    }
    if ($installed) { http_response_code(403); exit('El CRM ya está instalado. Por seguridad, borrá install.php del servidor.'); }
}

if ($hasConfig && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10) {
        $error = 'Completá nombre, un email válido y una contraseña de al menos 10 caracteres.';
    } else {
        try {
            $sql = file_get_contents(APP . '/schema/' . (db_driver() === 'sqlite' ? 'sqlite' : 'mysql') . '.sql');
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) db()->exec($stmt);
            install_seed();
            insert('users', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'admin', 'active' => 1, 'created_at' => now()]);
            $step = 'done';
        } catch (Throwable $e) {
            $error = 'No se pudo instalar: ' . $e->getMessage();
        }
    }
}

function install_seed(): void
{
    $defaults = [
        'quote_prefix' => 'PP',
        'quote_valid_days' => '15',
        'quote_tax' => '0',
        'followup_days' => '3',
        'notify_email' => (string)cfg('mail.notify', 'info@primerpisoflooring.com.ar'),
        'gtm_id' => (string)cfg('tracking.gtm_id', ''),
        'meta_pixel_id' => (string)cfg('tracking.meta_pixel_id', ''),
        'quote_intro' => "Gracias por elegirnos. Te compartimos la propuesta para tu proyecto, armada a partir de lo que conversamos.",
        'quote_conditions' => "Precios expresados en la moneda indicada en cada ítem, sujetos a disponibilidad de stock.\nForma de pago: 50% para reservar el material y 50% contra entrega.\nEntrega o retiro a partir de las 72/96 h de abonado el material.\nLa colocación por nuestros instaladores incluye 10 años de garantía.\nReplanteo en obra sin cargo y sin compromiso.",
    ];
    foreach ($defaults as $k => $v) if (setting($k) === null) setting_set($k, $v);

    if ((int)val('SELECT COUNT(*) FROM products') === 0) {
        foreach (content()['categorias'] as $cat) {
            foreach ($cat['lineas'] as $l) {
                $unit = in_array($l['id'], ['perfiles', 'sidings'], true) ? 'ml' : 'm2';
                foreach ($l['items'] as [$nom, $img]) {
                    insert('products', ['category' => $cat['nombre'], 'line' => $l['n'], 'name' => $nom, 'unit' => $unit, 'price' => 0, 'currency' => 'ARS', 'image' => $img, 'active' => 1]);
                }
            }
        }
        foreach ([['Colocación', 'Mano de obra', 'm2'], ['Retiro de piso existente', 'Mano de obra', 'm2'], ['Nivelación de carpeta', 'Mano de obra', 'm2'], ['Movimiento de muebles', 'Mano de obra', 'gl'], ['Escalón revestido a medida', 'Carpintería', 'u'], ['Nariz de madera a medida', 'Carpintería', 'ml'], ['Zócalo', 'Terminaciones', 'ml'], ['Flete', 'Logística', 'gl']] as [$n, $line, $u]) {
            insert('products', ['category' => 'Servicios', 'line' => $line, 'name' => $n, 'unit' => $u, 'price' => 0, 'currency' => 'ARS', 'active' => 1]);
        }
    }
}
?><!doctype html>
<html lang="es-AR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Instalar CRM · Primer Piso</title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500&family=Inter:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/crm.css"></head>
<body class="login">
<div class="login-art" aria-hidden="true"></div>
<div class="login-box">
  <img src="assets/img/logo.png" alt="Primer Piso" width="220">
  <?php if (!$hasConfig): ?>
    <h1>Falta config.php</h1>
    <p class="muted">Copiá <b>config.example.php</b> como <b>config.php</b>, completá los datos de la base MySQL de Hostinger y recargá esta página.</p>
  <?php elseif ($step === 'done'): ?>
    <h1>Listo</h1>
    <p class="muted">Se crearon las tablas, el catálogo y tu usuario. Por seguridad, borrá <b>install.php</b> del servidor.</p>
    <a class="b b-primary b-lg" href="crm/ingresar">Ingresar al CRM</a>
  <?php else: ?>
    <h1>Instalar CRM</h1>
    <p class="muted">Creá el usuario administrador.</p>
    <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="stack">
      <label class="f"><span>Nombre</span><input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
      <label class="f"><span>Email</span><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
      <label class="f"><span>Contraseña (mínimo 10 caracteres)</span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
      <button class="b b-primary b-lg">Instalar</button>
    </form>
  <?php endif; ?>
</div>
</body></html>
