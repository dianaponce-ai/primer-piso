<?php $s = fn($k, $d = '') => e(setting($k, $d)); ?>
<header class="ph"><div><p class="eyebrow">Administración</p><h1>Ajustes</h1></div></header>
<div class="cols cols-wide">
  <form method="post" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="act" value="general">
    <header class="card-h"><h2>Presupuestos</h2></header>
    <div class="grid3">
      <label class="f"><span>Prefijo</span><input name="quote_prefix" value="<?= $s('quote_prefix', 'PP') ?>" maxlength="6"></label>
      <label class="f"><span>Validez (días)</span><input name="quote_valid_days" value="<?= $s('quote_valid_days', '15') ?>" inputmode="numeric"></label>
      <label class="f"><span>IVA por defecto %</span><input name="quote_tax" value="<?= $s('quote_tax', '0') ?>" inputmode="decimal"></label>
    </div>
    <label class="f"><span>Seguimiento automático después de enviar (días, 0 = no)</span><input name="followup_days" value="<?= $s('followup_days', '3') ?>" inputmode="numeric"></label>
    <label class="f"><span>Introducción por defecto</span><textarea name="quote_intro" rows="3"><?= $s('quote_intro') ?></textarea></label>
    <label class="f"><span>Condiciones por defecto</span><textarea name="quote_conditions" rows="6"><?= $s('quote_conditions') ?></textarea></label>
    <header class="card-h"><h2>Avisos y medición</h2></header>
    <label class="f"><span>Email que recibe consultas y aceptaciones</span><input type="email" name="notify_email" value="<?= $s('notify_email', (string)cfg('mail.notify', '')) ?>"></label>
    <div class="grid2">
      <label class="f"><span>Google Tag Manager</span><input name="gtm_id" value="<?= $s('gtm_id', (string)cfg('tracking.gtm_id', '')) ?>" placeholder="GTM-XXXXXXX"></label>
      <label class="f"><span>Píxel de Meta</span><input name="meta_pixel_id" value="<?= $s('meta_pixel_id', (string)cfg('tracking.meta_pixel_id', '')) ?>" placeholder="ID numérico"></label>
    </div>
    <div class="form-foot"><button class="b b-primary">Guardar ajustes</button></div>
  </form>
  <div>
    <section class="card">
      <header class="card-h"><h2>Equipo</h2></header>
      <ul class="users">
        <?php foreach ($users as $u): ?>
          <li class="<?= $u['active'] ? '' : 'off' ?>"><span class="av av-s"><?= e(iniciales($u['name'])) ?></span><div><b><?= e($u['name']) ?></b><small><?= e($u['email']) ?> · <?= $u['role'] === 'admin' ? 'Administrador' : 'Vendedor' ?><?= $u['last_login_at'] ? ' · ' . e(hace($u['last_login_at'])) : '' ?></small></div>
            <?php if ((int)$u['id'] !== (int)$me['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="user_toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="b b-sm"><?= $u['active'] ? 'Desactivar' : 'Activar' ?></button></form><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <form method="post" class="stack">
        <?= csrf_field() ?><input type="hidden" name="act" value="user_add">
        <div class="grid2"><label class="f"><span>Nombre</span><input name="name" required></label><label class="f"><span>Email</span><input type="email" name="email" required></label></div>
        <div class="grid2"><label class="f"><span>Contraseña inicial</span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label><label class="f"><span>Rol</span><select name="role"><option value="vendedor">Vendedor</option><option value="admin">Administrador</option></select></label></div>
        <div class="form-foot"><button class="b">Agregar usuario</button></div>
      </form>
    </section>
    <section class="card">
      <header class="card-h"><h2>Mi contraseña</h2></header>
      <form method="post" class="log-row"><?= csrf_field() ?><input type="hidden" name="act" value="password"><input type="password" name="password" minlength="10" required placeholder="Nueva contraseña" autocomplete="new-password" aria-label="Nueva contraseña"><button class="b">Cambiar</button></form>
    </section>
    <section class="card">
      <header class="card-h"><h2>Correo</h2></header>
      <p class="muted small">Servidor: <?= cfg('mail.smtp_host') ? e(cfg('mail.smtp_host')) . ' (SMTP)' : 'mail() de PHP' ?> · Remitente: <?= e(cfg('mail.from', '')) ?></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="test_mail"><button class="b b-sm"><?= icon('mail', 14) ?> Enviarme un mail de prueba</button></form>
    </section>
    <?php require_once APP . '/lib/medios.php'; $pend = count(media_pending()); ?>
    <section class="card">
      <header class="card-h"><h2>Imágenes del sitio</h2></header>
      <p class="muted small"><?= $pend ? $pend . ' imágenes y videos se cargan todavía desde Framer. Cada clic baja hasta 25 al servidor.' : 'Todas las imágenes y videos están en el servidor.' ?></p>
      <?php if ($pend): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="media"><button class="b b-sm"><?= icon('box', 14) ?> Traer imágenes al servidor</button></form><?php endif; ?>
    </section>
  </div>
</div>
