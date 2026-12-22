<?php $E = $c['empresa']; $H = $c['hero']; ?>
<section class="hero">
  <video class="hero-media" autoplay muted loop playsinline preload="metadata" poster="<?= e(media($H['poster'], 1800)) ?>">
    <source src="<?= e(media($H['video'])) ?>" type="video/mp4">
  </video>
  <div class="hero-grid" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
  <div class="wrap hero-in">
    <p class="kicker kicker-l"><?= e($H['kicker']) ?></p>
    <h1><?= e($H['titulo']) ?></h1>
    <p class="hero-txt"><?= e($H['texto']) ?></p>
    <div class="actions">
      <a class="btn btn-wa" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?> Escribinos por WhatsApp</a>
      <a class="btn btn-ghost-l" href="<?= url('showroom') ?>">Conocé el showroom <?= icon('arrow') ?></a>
    </div>
  </div>
  <div class="hero-foot wrap">
    <span><?= icon('pin', 15) ?> <?= e($E['direccion']) ?> · <?= e($E['barrio']) ?></span>
    <span class="coord">34°32′ S · 58°28′ O</span>
  </div>
</section>

<section class="pilares">
  <div class="wrap pil-grid">
    <?php foreach ($c['pilares'] as $p): ?>
      <div class="pil"><h3><?= e($p['t']) ?></h3><p><?= e($p['d']) ?></p></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="sec manif">
  <div class="wrap manif-in">
    <p class="manif-txt"><?= e($c['manifiesto']) ?></p>
    <dl class="cifras">
      <?php foreach ($c['cifras'] as $f): ?><div><dt><?= e($f['n']) ?></dt><dd><?= e($f['l']) ?></dd></div><?php endforeach; ?>
    </dl>
  </div>
</section>

<section class="sec cats">
  <div class="wrap">
    <header class="sec-h"><p class="kicker">Catálogo</p><h2>Materiales</h2><span class="cota" aria-hidden="true"></span></header>
    <div class="cat-grid">
      <?php foreach ($c['categorias'] as $slug => $cat): ?>
        <a class="cat" href="<?= url('categoria/' . $slug) ?>">
          <figure><img src="<?= e(media($cat['img'], 1000)) ?>" alt="<?= e($cat['nombre']) ?>" loading="lazy"></figure>
          <div class="cat-b">
            <h3><?= e($cat['nombre']) ?></h3>
            <p><?= e($cat['resumen']) ?></p>
            <span class="lnk">Ver <?= e(mb_strtolower($cat['nombre'])) ?> <?= icon('arrow') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $S = $c['showroom']; ?>
<section class="sec show">
  <div class="wrap show-in">
    <figure class="show-img"><img src="<?= e(media($S['img'], 1400)) ?>" alt="Showroom de Primer Piso en Núñez" loading="lazy"><figcaption>Showroom · Av. del Libertador 6600</figcaption></figure>
    <div class="show-b">
      <p class="kicker">Showroom</p>
      <h2><?= e($S['titulo']) ?></h2>
      <p class="lead"><?= e($S['texto']) ?></p>
      <ol class="puntos">
        <?php foreach ($S['puntos'] as $p): ?><li><h4><?= e($p['t']) ?></h4><p><?= e($p['d']) ?></p></li><?php endforeach; ?>
      </ol>
      <a class="btn btn-dark" href="<?= url('showroom') ?>">Cómo llegar <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<section class="sec proceso">
  <div class="wrap">
    <header class="sec-h"><p class="kicker">Método</p><h2>Llave en mano</h2><span class="cota" aria-hidden="true"></span></header>
    <ol class="steps">
      <?php foreach ($c['proceso'] as $i => $p): ?>
        <li><span class="step-n"><?= $i + 1 ?></span><h3><?= e($p['t']) ?></h3><p><?= e($p['d']) ?></p></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<?php $P = $c['profesionales']; $R = $c['renovacion']; ?>
<section class="duo">
  <div class="duo-a">
    <div class="duo-in">
      <p class="kicker kicker-l"><?= e($P['kicker']) ?></p>
      <h2><?= e($P['titulo']) ?></h2>
      <p><?= e($P['texto']) ?></p>
      <div class="actions">
        <a class="btn btn-wa" href="<?= e(wa_link('Hola! Soy profesional y quiero cotizar una obra con Primer Piso.')) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?> Cotizá tu obra</a>
        <a class="btn btn-ghost-l" href="<?= url('profesionales') ?>">Programa profesional <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
  <div class="duo-b">
    <div class="duo-in">
      <p class="kicker"><?= e($R['kicker']) ?></p>
      <h2><?= e($R['titulo']) ?></h2>
      <ul class="checks"><?php foreach ($R['items'] as $it): ?><li><?= icon('check', 18) ?><?= e($it) ?></li><?php endforeach; ?></ul>
      <a class="btn btn-dark" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click">Asesorate por WhatsApp <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<?php $X = $c['escaleras']; ?>
<section class="sec esc">
  <div class="wrap esc-in">
    <div class="esc-b">
      <p class="kicker">Carpintería propia</p>
      <h2><?= e($X['titulo']) ?></h2>
      <p class="lead"><?= e($X['texto']) ?></p>
      <a class="btn btn-dark" href="<?= url('categoria/pisos#escaleras') ?>">Ver escaleras <?= icon('arrow') ?></a>
    </div>
    <figure class="esc-img"><img src="<?= e(media($X['img'], 1200)) ?>" alt="Escalera caracol de madera con escalones a medida y baranda metálica" loading="lazy"></figure>
  </div>
</section>

<?= view('partials/testimonios', ['c' => $c]) ?>

<section class="sec obras-h">
  <div class="wrap">
    <header class="sec-h sec-h-row">
      <div><p class="kicker">Obras</p><h2>Trabajos recientes</h2></div>
      <a class="lnk" href="<?= url('obras') ?>">Ver todas las obras <?= icon('arrow') ?></a>
    </header>
    <div class="mosaic" data-gallery>
      <?php foreach (array_slice($c['obras'], 0, 6) as $i => $o): ?>
        <a href="<?= e(media($o, 1780)) ?>" class="m<?= $i ?>" data-lb><img src="<?= e(media($o, 900)) ?>" alt="Obra de Primer Piso" loading="lazy"></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec faq-h">
  <div class="wrap faq-h-in">
    <div>
      <p class="kicker">Preguntas frecuentes</p>
      <h2>Dudas habituales</h2>
      <p class="lead"><?= e($c['faq_intro']) ?></p>
      <a class="lnk" href="<?= url('preguntas-frecuentes') ?>">Ver la guía completa <?= icon('arrow') ?></a>
    </div>
    <div class="acc">
      <?php foreach ([$c['faq']['Elegir el piso'][0], $c['faq']['Instalación'][3], $c['faq']['Instalación'][4]] as [$qq, $aa]): ?>
        <details><summary><?= e($qq) ?><?= icon('plus', 18) ?></summary><p><?= e($aa) ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?= view('partials/cta', ['c' => $c]) ?>
