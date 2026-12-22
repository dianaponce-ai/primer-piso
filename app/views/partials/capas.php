<?php $E = $c['empresa']; ?>
<nav class="dock" aria-label="Accesos rápidos">
  <button type="button" data-open="d-menu"><?= icon('grid', 22) ?>Productos</button>
  <a href="<?= url() ?>#ambiente"><?= icon('room', 22) ?>Simulador</a>
  <button type="button" data-open="d-muestras"><?= icon('stack', 22) ?>Muestras<b class="mu-n">0</b></button>
  <a class="dock-wa" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa', 22) ?>WhatsApp</a>
</nav>

<a class="wa-float" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" aria-label="Escribinos por WhatsApp" data-ev="whatsapp_click"><?= icon('wa', 26) ?></a>

<dialog id="d-menu" class="sheet" aria-label="Menú">
  <button class="x" type="button" data-close aria-label="Cerrar"><?= icon('x', 24) ?></button>
  <div class="menu-c">
    <?php foreach ($c['categorias'] as $slug => $cat): ?>
      <a href="<?= url('categoria/' . $slug) ?>"><img src="<?= e(media($cat['img'], 600)) ?>" alt="" loading="lazy"><span><?= e($slug === 'revestimientos' ? 'Revestimientos de interior' : $cat['nombre']) ?></span></a>
    <?php endforeach; ?>
  </div>
  <ul class="menu-l">
    <li><a href="<?= url('obras') ?>">Obras</a></li>
    <li><a href="<?= url('nosotros') ?>">Nosotros</a></li>
    <li><a href="<?= url('profesionales') ?>">Profesionales</a></li>
    <li><a href="<?= url('showroom') ?>">Showroom</a></li>
    <li><a href="<?= url('preguntas-frecuentes') ?>">Preguntas frecuentes</a></li>
    <li><a href="<?= url('contacto') ?>">Contacto</a></li>
  </ul>
</dialog>

<dialog id="d-muestras" class="sheet side" aria-labelledby="mu-t">
  <button class="x" type="button" data-close aria-label="Cerrar"><?= icon('x', 24) ?></button>
  <h2 id="mu-t">Tus muestras</h2>
  <div id="mu-l"></div>
</dialog>

<dialog id="d-prod" class="prod" aria-labelledby="pr-n">
  <button class="x" type="button" data-close aria-label="Cerrar"><?= icon('x', 24) ?></button>
  <figure class="pr-f"><img id="pr-i" alt=""></figure>
  <div class="pr-t">
    <p class="kicker" id="pr-l"></p>
    <h2 id="pr-n"></h2>
    <p id="pr-d"></p>
    <div class="actions">
      <button class="btn btn-dark" type="button" id="pr-g"><?= icon('stack') ?><span>Guardar muestra</span></button>
      <a class="btn btn-line" id="pr-v" href="<?= url() ?>#ambiente"><?= icon('room') ?><span>Ver en el simulador</span></a>
      <a class="btn btn-wa" id="pr-w" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?><span>Consultar precio</span></a>
    </div>
    <div class="pr-nav">
      <button class="sc-btn sc-prev" type="button" data-pr="-1" aria-label="Opción anterior"><?= icon('arrow', 20) ?></button>
      <span id="pr-c"></span>
      <button class="sc-btn" type="button" data-pr="1" aria-label="Opción siguiente"><?= icon('arrow', 20) ?></button>
    </div>
  </div>
</dialog>

<dialog id="d-foto" class="foto" aria-label="Foto de obra">
  <button class="x" type="button" data-close aria-label="Cerrar"><?= icon('x', 24) ?></button>
  <img id="fo-i" alt="">
  <div class="fo-nav">
    <button class="sc-btn sc-prev" type="button" data-fo="-1" aria-label="Foto anterior"><?= icon('arrow', 20) ?></button>
    <p id="fo-t"></p>
    <button class="sc-btn" type="button" data-fo="1" aria-label="Foto siguiente"><?= icon('arrow', 20) ?></button>
  </div>
</dialog>
