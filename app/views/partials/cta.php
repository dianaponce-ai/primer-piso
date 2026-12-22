<?php $E = $c['empresa']; ?>
<section class="cta">
  <div class="wrap cta-in">
    <div>
      <p class="kicker kicker-l">Visitanos</p>
      <h2>Showroom Núñez</h2>
      <p><?= e($E['direccion']) ?>, <?= e($E['barrio']) ?> · <?= e($E['parking']) ?><br><?= e($E['horarios']) ?></p>
    </div>
    <div class="actions">
      <a class="btn btn-wa" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?> Escribinos</a>
      <a class="btn btn-ghost-l" href="<?= e($E['maps']) ?>" target="_blank" rel="noopener"><?= icon('pin') ?> Abrir en Google Maps</a>
      <a class="btn btn-ghost-l" href="<?= url('contacto') ?>">Pedí un presupuesto <?= icon('arrow') ?></a>
    </div>
  </div>
</section>
