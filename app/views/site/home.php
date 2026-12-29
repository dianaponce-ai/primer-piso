<?php
$E = $c['empresa']; $H = $c['hero']; $C = $c['categorias']; $O = $c['obras']; $A = $c['ambiente'];
$tablas = [
  ['k' => 'Showroom', 'h1' => true, 't' => $H['titulo'], 'd' => $H['texto'], 'video' => $H['video'], 'img' => $H['poster'],
   'b' => [['#cotizar', 'Cotizar mi proyecto'], ['#ambiente', 'Abrir el simulador']]],
  ['k' => 'Pisos', 't' => 'Pisos', 'd' => $C['pisos']['resumen'], 'img' => $C['pisos']['img'], 'b' => [[url('categoria/pisos'), 'Ver pisos'], ['#cotizar', 'Cotizar']]],
  ['k' => 'Exteriores', 't' => 'Exteriores', 'd' => $C['exteriores']['resumen'], 'img' => $C['exteriores']['img'], 'b' => [[url('categoria/exteriores'), 'Ver exteriores'], ['#cotizar', 'Cotizar']]],
  ['k' => 'Revestimientos', 't' => 'Revestimientos de interior', 'd' => $C['revestimientos']['resumen'], 'img' => $C['revestimientos']['img'], 'b' => [[url('categoria/revestimientos'), 'Ver revestimientos'], ['#cotizar', 'Cotizar']]],
  ['k' => 'Escaleras', 't' => 'Escaleras a medida', 'd' => 'Escalones, narices, filetes y marquetería en madera maciza, fabricados a tu medida.', 'img' => $c['escaleras']['img'], 'b' => [[url('categoria/pisos#escaleras'), 'Ver escaleras'], ['#cotizar', 'Cotizar']]],
];
$cat = catalog_json();
$total = array_sum(array_map(fn($l) => count($l['items']), $cat));
?>
<section class="tablas" aria-label="Qué hacemos">
  <?php foreach ($tablas as $i => $t): ?>
  <article class="tabla<?= $i === 0 ? ' on' : '' ?>">
    <div class="tb-f">
      <?php if (!empty($t['video'])): ?>
        <video muted loop playsinline autoplay preload="metadata" poster="<?= e(media($t['img'], 1800)) ?>" aria-hidden="true"><source src="<?= e(media($t['video'])) ?>" type="video/mp4"></video>
      <?php else: ?>
        <img src="<?= e(media($t['img'], 1600)) ?>" alt="" <?= $i < 3 ? '' : 'loading="lazy"' ?>>
      <?php endif; ?>
    </div>
    <button type="button" class="canto" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>"><span><?= e($t['k']) ?></span><?= icon('plus', 20) ?></button>
    <div class="dice">
      <?= !empty($t['h1']) ? '<h1>' . e($t['t']) . '</h1>' : '<h2>' . e($t['t']) . '</h2>' ?>
      <p><?= e($t['d']) ?></p>
      <div class="actions">
        <a class="btn btn-wa" href="<?= e($t['b'][0][0]) ?>"><span><?= e($t['b'][0][1]) ?></span><?= icon('arrow') ?></a>
        <a class="btn btn-ghost-l" href="<?= e($t['b'][1][0]) ?>"><?= e($t['b'][1][1]) ?></a>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
</section>

<section class="amb" id="ambiente" aria-labelledby="amb-t">
  <div class="wrap amb-in">
    <figure class="esc">
      <canvas id="lienzo" data-foto="<?= e(media($A['foto'], 1800)) ?>" role="img" aria-label="Render del ambiente con el piso y la pared elegidos"></canvas>
      <p class="carga" id="amb-carga">Preparando el render…</p>
      <figcaption class="hora">
        <label for="hora"><?= icon('sun', 18) ?><output id="hora-t">16:30</output><em id="hora-n">Tarde</em></label>
        <input type="range" id="hora" min="7" max="22" step="0.25" value="16.5" aria-label="Hora del día">
      </figcaption>
    </figure>
    <div class="mesa">
      <p class="kicker"><?= e($A['kicker']) ?></p>
      <h2 id="amb-t"><?= e($A['titulo']) ?></h2>
      <p class="amb-x"><?= e($A['texto']) ?></p>
      <div class="mesa-c">
        <div class="seg" role="group" aria-label="Superficie">
          <button type="button" data-sup="piso" aria-pressed="true">Piso</button>
          <button type="button" data-sup="pared" aria-pressed="false">Pared</button>
        </div>
        <label class="sel"><span class="vh">Línea</span>
          <select id="linea-piso"><?php foreach ($A['pisos'] as $id): ?><option value="<?= e($id) ?>"><?= e($cat[$id]['n']) ?></option><?php endforeach; ?></select>
          <select id="linea-pared" hidden><?php foreach ($A['paredes'] as $id): ?><option value="<?= e($id) ?>"><?= e($cat[$id]['n']) ?></option><?php endforeach; ?></select>
        </label>
      </div>
      <div class="tira" id="tira" role="group" aria-label="Opciones"></div>
      <p id="amb-sel" class="amb-sel" aria-live="polite"></p>
      <div class="actions">
        <button class="btn btn-line" type="button" id="amb-guardar"><?= icon('stack') ?><span>Guardar muestras</span></button>
        <a class="btn btn-wa" id="amb-wa" target="_blank" rel="noopener" data-ev="whatsapp_click" href="<?= e(wa_link()) ?>"><?= icon('wa') ?><span>Consultar</span></a>
      </div>
      <p class="nota"><?= e($A['nota']) ?></p>
    </div>
  </div>
</section>

<?php $S = $c['showroom']; ?>
<section class="sec persona">
  <div class="wrap dos">
    <div class="p-f">
      <img src="<?= e(media($S['img'], 1200)) ?>" alt="Asesoramiento en la mesa del showroom" loading="lazy">
      <img class="sobre" src="<?= e(media($S['img2'], 800)) ?>" alt="Showroom de Primer Piso sobre Av. del Libertador" loading="lazy">
    </div>
    <div>
      <h2><?= e($c['persona']) ?></h2>
      <p class="lead"><?= e($c['manifiesto']) ?></p>
      <dl class="cifras"><?php foreach ($c['cifras'] as $f): ?><div><dt><?= e($f['n']) ?></dt><dd><?= e($f['l']) ?></dd></div><?php endforeach; ?></dl>
      <div class="actions">
        <a class="btn btn-dark" href="<?= url('showroom') ?>">Conocé el showroom <?= icon('arrow') ?></a>
        <a class="lnk" href="<?= url('nosotros') ?>">Quiénes somos <?= icon('arrow') ?></a>
      </div>
    </div>
  </div>
</section>

<section class="sec lin" aria-labelledby="lin-t">
  <div class="wrap">
    <header class="sec-h sec-h-row">
      <div><h2 id="lin-t">Todas nuestras líneas</h2><p class="lead"><?= $total ?> pisos, decks, paneles y terminaciones, con stock para entrega.</p></div>
      <div class="sc-nav"><button class="sc-btn sc-prev" type="button" data-mueve="-1" aria-label="Anterior"><?= icon('arrow', 20) ?></button><button class="sc-btn" type="button" data-mueve="1" aria-label="Siguiente"><?= icon('arrow', 20) ?></button></div>
    </header>
  </div>
  <ul class="corre cartas" tabindex="0">
    <?php foreach ($C as $cs => $cc): foreach ($cc['lineas'] as $l): $n = count($l['items']); ?>
      <li><a href="<?= url('categoria/' . $cs . '#' . $l['id']) ?>">
        <div class="abanico">
          <?php if ($n): foreach (array_slice($l['items'], 0, 5) as [$nom, $img]): ?><span><img src="<?= e(media($img, 400)) ?>" alt="<?= e($nom) ?>" loading="lazy"></span><?php endforeach;
          elseif (!empty($l['img'])): ?><span><img src="<?= e(media($l['img'], 600)) ?>" alt="<?= e($l['n']) ?>" loading="lazy"></span>
          <?php else: ?><span class="vacio"><?= icon('grid', 40) ?></span><?php endif; ?>
        </div>
        <h3><?= e($l['n']) ?></h3>
        <p><?= $n ? $n . ($n === 1 ? ' opción' : ' opciones') : 'A medida' ?> en <?= e(mb_strtolower($cc['nombre'])) ?></p>
      </a></li>
    <?php endforeach; endforeach; ?>
  </ul>
</section>

<section class="sec vid-s vid-papel">
  <div class="wrap">
    <header class="sec-h sec-h-row"><div><h2>Miralo en video</h2><p class="lead">Materiales, obras y el showroom, en menos de un minuto cada uno.</p></div><div class="sc-nav"><button class="sc-btn sc-prev" type="button" data-mueve="-1" aria-label="Anterior"><?= icon('arrow', 20) ?></button><button class="sc-btn" type="button" data-mueve="1" aria-label="Siguiente"><?= icon('arrow', 20) ?></button></div></header>
  </div>
  <?= view('partials/videos', ['videos' => $c['videos_inicio'], 'rotulo' => 'Miralo en video']) ?>
</section>

<?php $X = $c['escaleras']; ?>
<section class="cara">
  <figure class="cara-f"><img src="<?= e(media($X['img'], 1400)) ?>" alt="Escalera de madera con baranda de vidrio" loading="lazy"></figure>
  <div class="cara-t">
    <h2><?= e($X['titulo']) ?></h2>
    <p class="lead"><?= e($X['texto']) ?></p>
    <div class="actions">
      <a class="btn btn-wa" href="<?= url('categoria/pisos#escaleras') ?>">Ver escaleras <?= icon('arrow') ?></a>
      <a class="btn btn-ghost-l" href="<?= url('categoria/pisos#marqueteria') ?>">Ver marquetería <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<section class="sec met">
  <div class="wrap">
    <header class="sec-h"><h2>Tu piso nuevo en tres pasos</h2><span class="cota" aria-hidden="true"></span></header>
    <ol class="steps">
      <?php foreach ($c['proceso'] as $i => $p): ?><li><span class="step-n"><?= $i + 1 ?></span><h3><?= e($p['t']) ?></h3><p><?= e($p['d']) ?></p></li><?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="sec obh">
  <div class="wrap">
    <header class="sec-h sec-h-row"><h2>Trabajos hechos por nosotros</h2><a class="lnk" href="<?= url('obras') ?>">Ver todas las obras <?= icon('arrow') ?></a></header>
    <div class="mos" data-fotos>
      <?php foreach ([2, 26, 18, 0, 19, 27, 4] as $k): $o = $O[$k]; ?>
        <button type="button" class="ob" data-full="<?= e(media($o['img'], 1780)) ?>" data-cap="<?= e($o['alt']) ?>"><img src="<?= e(media($o['img'], 900)) ?>" alt="<?= e($o['alt']) ?>" loading="lazy"></button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $P = $c['profesionales']; $R = $c['renovacion']; ?>
<section class="duo">
  <div class="d1">
    <h2>¿Trabajás en arquitectura o construcción?</h2>
    <p><?= e($P['texto']) ?></p>
    <div class="actions">
      <a class="btn btn-wa" href="<?= e(wa_link('Hola! Soy profesional y quiero cotizar una obra con Primer Piso.')) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?><span>Cotizar una obra</span></a>
      <a class="btn btn-ghost-l" href="<?= url('profesionales') ?>">Programa profesional <?= icon('arrow') ?></a>
    </div>
  </div>
  <div class="d2">
    <h2><?= e($R['titulo']) ?></h2>
    <ul class="ok"><?php foreach ($R['items'] as $it): ?><li><?= icon('check', 20) ?><?= e($it) ?></li><?php endforeach; ?></ul>
    <div class="actions"><a class="btn btn-dark" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?><span>Asesorate por WhatsApp</span></a></div>
  </div>
</section>

<?= view('partials/testimonios', ['c' => $c]) ?>

<?php $F = $c['faq']; $fq = [$F['Elegir el piso'][0], $F['Elegir el piso'][1], $F['Instalación'][3], $F['Instalación'][4]]; ?>
<section class="sec faq-h">
  <div class="wrap faq-h-in">
    <div>
      <h2>¿Qué piso te conviene?</h2>
      <p class="lead"><?= e($c['faq_intro']) ?></p>
      <a class="lnk" href="<?= url('preguntas-frecuentes') ?>">Ver la guía completa <?= icon('arrow') ?></a>
    </div>
    <div class="acc"><?php foreach ($fq as [$qq, $aa]): ?><details><summary><?= e($qq) ?><?= icon('plus', 18) ?></summary><p><?= e($aa) ?></p></details><?php endforeach; ?></div>
  </div>
</section>
