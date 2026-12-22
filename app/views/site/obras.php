<section class="phero phero-plain">
  <div class="wrap phero-in">
    <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Obras</span></nav>
    <h1>Obras</h1>
    <p class="phero-sub">Pisos, decks y escaleras en casas, departamentos y locales.</p>
  </div>
</section>
<section class="sec">
  <div class="wrap">
    <div class="masonry" data-gallery>
      <?php foreach ($c['obras'] as $o): ?>
        <a href="<?= e(media($o, 1780)) ?>" data-lb><img src="<?= e(media($o, 900)) ?>" alt="Obra realizada por Primer Piso" loading="lazy"></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?= view('partials/testimonios', ['c' => $c]) ?>
<?= view('partials/cta', ['c' => $c]) ?>
