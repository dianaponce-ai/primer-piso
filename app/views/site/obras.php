<section class="phero phero-plain">
  <div class="wrap phero-in">
    <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Obras</span></nav>
    <h1>Obras</h1>
    <p class="phero-sub">Pisos, decks y escaleras en casas, departamentos y locales.</p>
    <div class="fil" role="group" aria-label="Filtrar obras">
      <button type="button" data-fil="" aria-pressed="true">Todas</button>
      <?php foreach ($c['obras_tipos'] as $k => $l): ?><button type="button" data-fil="<?= e($k) ?>" aria-pressed="false"><?= e($l) ?></button><?php endforeach; ?>
    </div>
  </div>
</section>
<section class="sec vid-s">
  <div class="wrap">
    <header class="sec-h sec-h-row"><div><h2>Obras en video</h2></div></header>
  </div>
  <?= view('partials/videos', ['videos' => $c['videos_obras'], 'rotulo' => 'Obras en video']) ?>
</section>
<section class="sec sec-t0">
  <div class="wrap">
    <div class="masonry" id="galeria" data-fotos>
      <?php foreach ($c['obras'] as $o): ?>
        <button type="button" class="ob" data-tipo="<?= e($o['tipo']) ?>" data-full="<?= e(media($o['img'], 1780)) ?>" data-cap="<?= e($o['alt']) ?>"><img src="<?= e(media($o['img'], 900)) ?>" alt="<?= e($o['alt']) ?>" loading="lazy"></button>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?= view('partials/testimonios', ['c' => $c]) ?>
