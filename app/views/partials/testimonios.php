<section class="sec testi">
  <div class="wrap">
    <header class="sec-h sec-h-row">
      <div><p class="kicker">Clientes</p><h2>Testimonios</h2></div>
      <div class="sc-nav"><button class="sc-btn sc-prev" aria-label="Anterior"><?= icon('arrow', 20) ?></button><button class="sc-btn sc-next" aria-label="Siguiente"><?= icon('arrow', 20) ?></button></div>
    </header>
    <div class="scroller" tabindex="0">
      <?php foreach ($c['testimonios'] as $t): ?>
        <blockquote class="tq"><p><?= e($t['t']) ?></p><footer><?= e($t['a']) ?></footer></blockquote>
      <?php endforeach; ?>
    </div>
  </div>
</section>
