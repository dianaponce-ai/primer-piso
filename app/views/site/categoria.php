<?php $interesMap = ['pisos' => 'Pisos de madera', 'exteriores' => 'Decks', 'revestimientos' => 'Revestimientos']; ?>
<section class="phero">
  <figure class="phero-img"><img src="<?= e(media($cat['hero'] ?? $cat['img'], 1800)) ?>" alt="<?= e($cat['nombre']) ?>"></figure>
  <div class="wrap phero-in">
    <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span><?= e($cat['nombre']) ?></span></nav>
    <h1><?= e($cat['nombre']) ?></h1>
    <p class="phero-sub"><?= e($cat['seo_t']) ?></p>
  </div>
</section>

<nav class="lines-nav" aria-label="Líneas">
  <div class="wrap scroll-x">
    <?php foreach ($cat['lineas'] as $l): ?><a href="#<?= e($l['id']) ?>"><?= e($l['n']) ?></a><?php endforeach; ?>
  </div>
</nav>

<section class="sec cat-intro">
  <div class="wrap cat-intro-in">
    <p class="manif-txt sm"><?= e($cat['lead'] ?? $cat['resumen']) ?></p>
    <ul class="mini-pil"><?php foreach ($c['pilares'] as $p): ?><li><?= icon('check', 16) ?><?= e($p['t']) ?></li><?php endforeach; ?></ul>
  </div>
</section>

<?php foreach ($cat['lineas'] as $i => $l): $n = count($l['items']); ?>
<section class="line" id="<?= e($l['id']) ?>">
  <div class="wrap">
    <header class="line-h">
      <div class="line-t">
        <span class="line-n"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <h2><?= e($l['n']) ?></h2>
        <?php if ($n): ?><span class="line-c"><?= $n ?> <?= $n === 1 ? 'opción' : 'opciones' ?></span><?php endif; ?>
      </div>
      <p><?= e($l['d']) ?></p>
      <div class="actions">
        <a class="btn btn-sm btn-wa" href="<?= e(wa_link('Hola! Quiero consultar stock y precio de ' . $cat['nombre'] . ' · ' . $l['n'] . '.')) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa', 16) ?> Consultá stock y precio</a>
        <a class="btn btn-sm btn-line" href="<?= url('contacto') ?>?interes=<?= rawurlencode($interesMap[$slug] ?? 'Otro') ?>&amp;linea=<?= rawurlencode($l['n']) ?>">Pedir presupuesto</a>
      </div>
    </header>
    <?php if ($n && !empty($l['img'])): ?><figure class="line-img line-img-s"><img src="<?= e(media($l['img'], 1600)) ?>" alt="<?= e($l['n']) ?>" loading="lazy"></figure><?php endif; ?>
    <?php if ($n): ?>
      <div class="swatches" data-gallery>
        <?php foreach ($l['items'] as [$nom, $img]): ?>
          <a class="sw" href="<?= e(media($img, 1200)) ?>" data-lb data-cap="<?= e($l['n'] . ' · ' . $nom) ?>">
            <span class="sw-img"><img src="<?= e(media($img, 500)) ?>" alt="<?= e($l['n'] . ' ' . $nom) ?>" loading="lazy"></span>
            <span class="sw-n"><?= e($nom) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php elseif (!empty($l['img'])): ?>
      <figure class="line-img"><img src="<?= e(media($l['img'], 1600)) ?>" alt="<?= e($l['n']) ?>" loading="lazy"></figure>
    <?php endif; ?>
  </div>
</section>
<?php endforeach; ?>

<section class="sec faq-h">
  <div class="wrap faq-h-in">
    <div>
      <p class="kicker">Preguntas frecuentes</p>
      <h2>Dudas sobre <?= e(mb_strtolower($cat['nombre'])) ?></h2>
      <a class="lnk" href="<?= url('preguntas-frecuentes') ?>">Ver todas las preguntas <?= icon('arrow') ?></a>
    </div>
    <div class="acc">
      <?php foreach ($cat['faq'] as [$qq, $aa]): ?><details><summary><?= e($qq) ?><?= icon('plus', 18) ?></summary><p><?= e($aa) ?></p></details><?php endforeach; ?>
    </div>
  </div>
</section>

<?= view('partials/cta', ['c' => $c]) ?>
