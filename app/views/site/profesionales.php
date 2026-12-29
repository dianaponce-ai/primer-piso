<?php $P = $c['profesionales']; $E = $c['empresa']; ?>
<section class="sec fic">
  <div class="wrap dos">
    <div>
      <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Profesionales</span></nav>
      <h1 class="h1-m"><?= e($P['titulo']) ?></h1>
      <p class="lead"><?= e($P['intro']) ?></p>
      <p><?= e($P['texto']) ?></p>
      <div class="actions">
        <a class="btn btn-wa" href="<?= e(wa_link('Hola! Soy profesional y quiero cotizar una obra con Primer Piso.')) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?> Mandar planos y cotizar</a>
        <a class="btn btn-line" href="mailto:<?= e($E['email']) ?>?subject=Planos%20para%20cotizar"><?= icon('mail') ?> <?= e($E['email']) ?></a>
      </div>
    </div>
    <figure class="alta"><video autoplay muted loop playsinline preload="metadata" poster="<?= e(media('pv-profesionales.webp')) ?>" aria-label="Planos y muestras de piso sobre una mesa"><source src="<?= e(media('pv-profesionales.mp4')) ?>" type="video/mp4"></video></figure>
  </div>
</section>
<section class="sec show">
  <div class="wrap">
    <header class="sec-h"><h2>Beneficios para profesionales</h2><span class="cota" aria-hidden="true"></span></header>
    <ol class="puntos puntos-grid cu"><?php foreach ($P['beneficios'] as $b): ?><li><h4><?= e($b['t']) ?></h4><p><?= e($b['d']) ?></p></li><?php endforeach; ?></ol>
  </div>
</section>
<?= view('partials/testimonios', ['c' => $c]) ?>
