<?php $N = $c['nosotros']; ?>
<section class="phero phero-plain">
  <div class="wrap phero-in">
    <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Nosotros</span></nav>
    <h1><?= e($N['titulo']) ?></h1>
    <p class="phero-sub"><?= e($N['bajada']) ?></p>
  </div>
</section>
<section class="sec">
  <div class="wrap about">
    <figure class="about-a"><img src="<?= e(media($N['imgs'][0], 1400)) ?>" alt="Primer Piso" loading="lazy"></figure>
    <div class="about-b">
      <?php foreach ($N['parrafos'] as $i => $p): ?><p class="<?= $i === 0 ? 'lead' : '' ?>"><?= e($p) ?></p><?php endforeach; ?>
    </div>
    <figure class="about-c"><img src="<?= e(media($N['imgs'][1], 1200)) ?>" alt="Showroom Primer Piso" loading="lazy"></figure>
  </div>
</section>
<section class="sec manif">
  <div class="wrap">
    <dl class="cifras cifras-wide">
      <?php foreach ($c['cifras'] as $f): ?><div><dt><?= e($f['n']) ?></dt><dd><?= e($f['l']) ?></dd></div><?php endforeach; ?>
    </dl>
  </div>
</section>
<section class="pilares">
  <div class="wrap pil-grid">
    <?php foreach ($c['pilares'] as $p): ?><div class="pil"><h3><?= e($p['t']) ?></h3><p><?= e($p['d']) ?></p></div><?php endforeach; ?>
  </div>
</section>
<?= view('partials/testimonios', ['c' => $c]) ?>
<?= view('partials/cta', ['c' => $c]) ?>
