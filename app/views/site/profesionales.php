<?php $P = $c['profesionales']; ?>
<section class="phero">
  <figure class="phero-img"><img src="<?= e(media($P['hero'], 2000)) ?>" alt="Obra profesional"></figure>
  <div class="wrap phero-in">
    <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Profesionales</span></nav>
    <h1>Profesionales</h1>
    <p class="phero-sub">Estudios, arquitectos, diseñadores y constructores.</p>
  </div>
</section>
<section class="sec">
  <div class="wrap pro-in">
    <div>
      <p class="kicker">Programa profesional</p>
      <p class="manif-txt sm"><?= e($P['intro']) ?></p>
      <p class="lead"><?= e($P['texto']) ?></p>
      <div class="actions">
        <a class="btn btn-wa" href="<?= e(wa_link('Hola! Soy profesional y quiero cotizar una obra con Primer Piso.')) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?> Pedí tu cotización</a>
        <a class="btn btn-line" href="<?= url('contacto') ?>?sos=estudio">Enviar planos por mail</a>
      </div>
    </div>
    <figure><img src="<?= e(media($P['img'], 1000)) ?>" alt="Materiales para obra" loading="lazy"></figure>
  </div>
</section>
<section class="pilares pilares-dark">
  <div class="wrap pil-grid">
    <?php foreach ($P['beneficios'] as $b): ?><div class="pil"><h3><?= e($b['t']) ?></h3><p><?= e($b['d']) ?></p></div><?php endforeach; ?>
  </div>
</section>
<section class="sec faq-h">
  <div class="wrap faq-h-in">
    <div><p class="kicker">Preguntas frecuentes</p><h2>Especificación</h2><a class="lnk" href="<?= url('preguntas-frecuentes') ?>">Ver todas las preguntas <?= icon('arrow') ?></a></div>
    <div class="acc">
      <?php foreach ([$c['faq']['Elegir el piso'][0], $c['faq']['Instalación'][3], $c['faq']['Instalación'][4]] as [$qq, $aa]): ?><details><summary><?= e($qq) ?><?= icon('plus', 18) ?></summary><p><?= e($aa) ?></p></details><?php endforeach; ?>
    </div>
  </div>
</section>
<?= view('partials/cta', ['c' => $c]) ?>
