<?php $interesMap = ['pisos' => 'Pisos de madera', 'exteriores' => 'Decks', 'revestimientos' => 'Revestimientos']; ?>
<section class="phero">
  <figure class="phero-img"><img src="<?= e(media($cat['hero'] ?? $cat['img'], 1800)) ?>"<?= !empty($cat['hero_pos']) ? ' style="object-position: ' . e($cat['hero_pos']) . '"' : '' ?> alt="<?= e($cat['nombre']) ?>"></figure>
  <div class="wrap phero-in">
    <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span><?= e($cat['nombre']) ?></span></nav>
    <h1><?= e($cat['nombre']) ?></h1>
    <p class="phero-sub"><?= e($cat['lead'] ?? $cat['resumen']) ?></p>
  </div>
</section>

<nav class="lines-nav" aria-label="Líneas">
  <div class="wrap scroll-x">
    <?php foreach ($cat['lineas'] as $l): ?><a href="#<?= e($l['id']) ?>"><?= e($l['n']) ?></a><?php endforeach; ?>
  </div>
</nav>

<?php if (!empty($cat['ambiente'])): $am = $cat['ambiente']; ?>
<section class="cat-amb">
  <div class="wrap"><figure><img src="<?= e(media($am['img'], 1600)) ?>" alt="<?= e($am['alt']) ?>" style="object-position: <?= e($am['pos'] ?? '50% 50%') ?>" loading="lazy"><figcaption><?= e($am['alt']) ?></figcaption></figure></div>
</section>
<?php endif; ?>

<?php foreach ($cat['lineas'] as $i => $l): $n = count($l['items']); ?>
<section class="line" id="<?= e($l['id']) ?>">
  <div class="wrap">
    <header class="line-h">
      <div class="line-t">
                <h2><?= e($l['n']) ?></h2>
        <?php if ($n): ?><span class="line-c"><?= $n ?> <?= $n === 1 ? 'opción' : 'opciones' ?></span><?php endif; ?>
      </div>
      <p><?= e($l['d']) ?></p>
      <div class="actions">
        <a class="btn btn-sm btn-wa" href="<?= e(wa_link('Hola! Quiero consultar stock y precio de ' . $cat['nombre'] . ' · ' . $l['n'] . '.')) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa', 16) ?> Consultá stock y precio</a>
        <a class="btn btn-sm btn-line" href="#cotizar">Cotizar</a>
      </div>
    </header>
    <?php if ($n && !empty($l['img'])): ?><figure class="line-img line-img-s"><img src="<?= e(media($l['img'], 1600)) ?>" alt="<?= e($l['n']) ?>" loading="lazy"></figure><?php endif; ?>
    <?php if ($n): ?>
      <div class="swatches">
        <?php if (!empty($l['banner'])): ?><figure class="line-img line-banner"><img src="<?= e(media($l['banner'], 1800)) ?>" alt="Muestrario de <?= e($l['n']) ?> en el showroom" loading="lazy"></figure><?php endif; ?>
        <?php foreach ($l['items'] as [$nom, $img]): ?>
          <button type="button" class="sw" data-p="<?= e($l['id'] . '-' . slug($nom)) ?>">
            <span class="sw-img"><img src="<?= e(media($img, 500)) ?>" alt="<?= e($nom . ', ' . $l['n']) ?>" loading="lazy"></span>
            <span class="sw-n"><?= e($nom) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    <?php elseif (!empty($l['img']) && !empty($l['img2'])): ?>
      <div class="line-dos">
        <figure class="line-img"><img src="<?= e(media($l['img'], 1200)) ?>" alt="<?= e($l['n']) ?>" loading="lazy"></figure>
        <figure class="line-img"><img src="<?= e(media($l['img2'], 1200)) ?>" alt="<?= e($l['n']) ?>" loading="lazy"></figure>
      </div>
    <?php elseif (!empty($l['img'])): ?>
      <figure class="line-img"><img src="<?= e(media($l['img'], 1600)) ?>" alt="<?= e($l['n']) ?>" loading="lazy"></figure>
    <?php endif; ?>
    <?php if (!empty($l['fotos'])): ?><?= view('partials/fotos', ['fotos' => $l['fotos'], 'clase' => 'fotos']) ?><?php endif; ?>
  </div>
  <?php if (!empty($l['videos'])): ?><?= view('partials/videos', ['videos' => $l['videos'], 'rotulo' => 'Videos de ' . $l['n']]) ?><?php endif; ?>
</section>
<?php endforeach; ?>

<section class="sec faq-h">
  <div class="wrap faq-h-in">
    <div>
      <h2>Dudas frecuentes</h2>
      <a class="lnk" href="<?= url('preguntas-frecuentes') ?>">Ver todas las preguntas <?= icon('arrow') ?></a>
    </div>
    <div class="acc">
      <?php foreach ($cat['faq'] as [$qq, $aa]): ?><details><summary><?= e($qq) ?><?= icon('plus', 18) ?></summary><p><?= e($aa) ?></p></details><?php endforeach; ?>
    </div>
  </div>
</section>

