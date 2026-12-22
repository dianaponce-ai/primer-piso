<?php
$E = $c['empresa'];
$pre = $old ?: ['type' => input('sos', 'particular'), 'interest' => input('interes'), 'message' => input('linea') ? 'Me interesa: ' . input('linea') . '. ' : ''];
$f = fn($k) => e($pre[$k] ?? '');
?>
<section class="sec contact">
  <div class="wrap contact-in">
    <div class="contact-b">
      <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Contacto</span></nav>
      <h1>Hablemos de tu proyecto</h1>
      <p class="lead">Contanos sobre tu espacio y te respondemos a la brevedad.</p>
      <dl class="sr-data">
        <div><dt>WhatsApp</dt><dd><a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= e($E['whatsapp_txt']) ?></a></dd></div>
        <div><dt>Teléfono</dt><dd><a href="tel:+541148964896"><?= e($E['telefono']) ?></a></dd></div>
        <div><dt>Email</dt><dd><a href="mailto:<?= e($E['email']) ?>"><?= e($E['email']) ?></a></dd></div>
        <div><dt>Showroom</dt><dd><?= e($E['direccion']) ?>, <?= e($E['barrio']) ?><br><?= e($E['parking']) ?></dd></div>
        <div><dt>Horarios</dt><dd><?= e($E['horarios']) ?></dd></div>
      </dl>
    </div>

    <div class="contact-f">
      <?php if (!empty($sent)): ?>
        <div class="sent" data-ev-load="generate_lead">
          <?= icon('check', 36) ?>
          <h2>Recibimos tu consulta</h2>
          <p>Te escribimos a la brevedad. Si preferís, seguimos por WhatsApp.</p>
          <a class="btn btn-wa" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?> Escribinos</a>
        </div>
      <?php else: ?>
      <form method="post" action="<?= url('contacto') ?>" class="form" novalidate data-ev-submit="form_submit">
        <input type="hidden" name="_t" value="<?= time() ?>">
        <div class="hp" aria-hidden="true"><label>Sitio web <input name="sitio_web" tabindex="-1" autocomplete="off"></label></div>
        <fieldset class="seg">
          <legend>Sos</legend>
          <?php foreach (CLIENT_TYPES as $k => $lbl): ?>
            <label><input type="radio" name="sos" value="<?= e($k) ?>" <?= ($pre['type'] ?? 'particular') === $k ? 'checked' : '' ?>><span><?= e($k === 'estudio' ? 'Estudio de diseño / arquitectura' : $lbl) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <div class="row2">
          <label class="fld<?= isset($errors['nombre']) ? ' err' : '' ?>"><span>Nombre</span><input name="nombre" id="f-nombre" required autocomplete="name" value="<?= $f('name') ?>"><?php if (isset($errors['nombre'])): ?><em><?= e($errors['nombre']) ?></em><?php endif; ?></label>
          <label class="fld"><span>Empresa o estudio</span><input name="empresa" id="f-empresa" autocomplete="organization" value="<?= $f('company') ?>"></label>
        </div>
        <div class="row2">
          <label class="fld<?= isset($errors['email']) ? ' err' : '' ?>"><span>Email</span><input type="email" name="email" id="f-email" required autocomplete="email" value="<?= $f('email') ?>"><?php if (isset($errors['email'])): ?><em><?= e($errors['email']) ?></em><?php endif; ?></label>
          <label class="fld"><span>Teléfono</span><input type="tel" name="telefono" id="f-tel" autocomplete="tel" value="<?= $f('phone') ?>"></label>
        </div>
        <label class="fld"><span>Material</span>
          <select name="interes" id="f-interes">
            <option value="">Elegí una opción</option>
            <?php foreach (INTERESTS as $i): ?><option <?= ($pre['interest'] ?? '') === $i ? 'selected' : '' ?>><?= e($i) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="fld<?= isset($errors['mensaje']) ? ' err' : '' ?>"><span>Tu proyecto</span><textarea name="mensaje" id="f-msg" rows="5" required placeholder="Ambientes, metros aproximados, plazos…"><?= $f('message') ?></textarea><?php if (isset($errors['mensaje'])): ?><em><?= e($errors['mensaje']) ?></em><?php endif; ?></label>
        <button class="btn btn-dark btn-block" type="submit">Enviar consulta <?= icon('arrow') ?></button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</section>
