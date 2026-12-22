<?php $s = fn($k, $d = '') => e(setting($k, $d)); ?>
<header class="ph"><div><p class="eyebrow">Configuraciones</p><h1>Presupuestos y avisos</h1></div></header>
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
    <header class="card-h"><h2>Avisos</h2></header>
    <label class="f"><span>Email que recibe consultas y aceptaciones</span><input type="email" name="notify_email" value="<?= e(notify_email()) ?>"></label>
    <div class="form-foot"><button class="b b-primary">Guardar ajustes</button></div>
  </form>
  <div>
    <section class="card" id="smtp">
      <header class="card-h"><h2>Correo saliente</h2><?= mail_cfg('smtp_host') ? '<span class="tag-test">SMTP activo</span>' : '' ?></header>
      <p class="muted small">Los correos del CRM y los avisos de consultas salen desde esta casilla. Con los datos de la casilla de la empresa (Hostinger, Gmail o el proveedor que use) llegan bien y no van a spam.</p>
      <form method="post" class="stack" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="act" value="smtp">
        <label class="f"><span>Remitente</span><input type="email" name="smtp_from" value="<?= e((string)mail_cfg('from', '')) ?>" placeholder="info@primerpisoflooring.com.ar"></label>
        <div class="grid2">
          <label class="f"><span>Servidor</span><input name="smtp_host" value="<?= e((string)mail_cfg('smtp_host', '')) ?>" placeholder="smtp.hostinger.com"></label>
          <label class="f"><span>Puerto</span><input name="smtp_port" value="<?= e((string)mail_cfg('smtp_port', '465')) ?>" inputmode="numeric"></label>
        </div>
        <div class="grid2">
          <label class="f"><span>Seguridad</span><select name="smtp_secure"><?php $sec = (string)mail_cfg('smtp_secure', 'ssl'); foreach (['ssl' => 'SSL (465)', 'tls' => 'TLS (587)'] as $k => $l): ?><option value="<?= $k ?>" <?= $sec === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
          <label class="f"><span>Usuario</span><input name="smtp_user" value="<?= e((string)mail_cfg('smtp_user', '')) ?>" placeholder="la casilla completa"></label>
        </div>
        <label class="f"><span>Contraseña de la casilla</span><input type="password" name="smtp_pass" value="" placeholder="<?= mail_cfg('smtp_pass') ? 'Guardada. Dejala vacía para no cambiarla.' : '' ?>" autocomplete="new-password"></label>
        <div class="form-foot"><button class="b">Guardar casilla</button></div>
      </form>
      <form method="post" class="hint"><?= csrf_field() ?><input type="hidden" name="act" value="test_mail"><button class="b b-sm"><?= icon('mail', 14) ?> Enviarme un mail de prueba</button></form>
    </section>
    <?php require_once APP . '/lib/medios.php'; $pend = count(media_pending()); ?>
    <section class="card">
      <header class="card-h"><h2>Imágenes del sitio</h2></header>
      <p class="muted small"><?= $pend ? $pend . ' imágenes y videos se cargan todavía desde Framer. Cada clic baja hasta 25 al servidor.' : 'Todas las imágenes y videos están en el servidor.' ?></p>
      <?php if ($pend): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="media"><button class="b b-sm"><?= icon('box', 14) ?> Traer imágenes al servidor</button></form><?php endif; ?>
    </section>
  </div>
</div>
