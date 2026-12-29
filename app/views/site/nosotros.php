<?php $N = $c['nosotros']; ?>
<section class="sec fic">
  <div class="wrap dos">
    <div>
      <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Nosotros</span></nav>
      <h1 class="h1-m"><?= e($N['titulo']) ?></h1>
      <?php foreach ($N['parrafos'] as $i => $p): ?><p class="<?= $i === 0 ? 'lead' : '' ?>"><?= e($p) ?></p><?php endforeach; ?>
    </div>
    <figure class="alta"><img src="<?= e(media($N['imgs'][1], 1200)) ?>" alt="Recepción del showroom de Primer Piso"></figure>
  </div>
</section>
<section class="franja">
  <div class="wrap"><dl class="cifras cifras-wide"><?php foreach ($c['cifras'] as $f): ?><div><dt><?= e($f['n']) ?></dt><dd><?= e($f['l']) ?></dd></div><?php endforeach; ?></dl></div>
</section>
<section class="cara inv">
  <figure class="cara-f"><img src="<?= e(media($N['imgs'][0], 1400)) ?>" alt="Clienta guardando una muestra en la bolsa de Primer Piso" loading="lazy"></figure>
  <div class="cara-t">
    <h2><?= e($N['bajada']) ?></h2>
    <ul class="ok"><?php foreach ($c['pilares'] as $p): ?><li><?= icon('check', 20) ?><span><b><?= e($p['t']) ?>.</b> <?= e($p['d']) ?></span></li><?php endforeach; ?></ul>
  </div>
</section>
<section class="sec vid-s">
  <div class="wrap">
    <header class="sec-h sec-h-row"><div><h2>Conocenos en video</h2></div><div class="sc-nav"><button class="sc-btn sc-prev" type="button" data-mueve="-1" aria-label="Anterior"><?= icon('arrow', 20) ?></button><button class="sc-btn" type="button" data-mueve="1" aria-label="Siguiente"><?= icon('arrow', 20) ?></button></div></header>
  </div>
  <?= view('partials/videos', ['videos' => ['equipo', 'deposito', 'deposito-detalle', 'fachada'], 'rotulo' => 'Conocenos en video']) ?>
</section>
<?= view('partials/testimonios', ['c' => $c]) ?>
