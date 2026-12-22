<?php $S = $c['showroom']; $E = $c['empresa']; ?>
<section class="sec sr">
  <div class="wrap sr-in">
    <div class="sr-b">
      <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Showroom</span></nav>
      <h1>Showroom Núñez</h1>
      <p class="phero-sub">Pisos de madera, vinílicos y decks · <?= e($E['direccion']) ?>, <?= e($E['barrio']) ?></p>
      <p class="lead"><?= e($S['texto']) ?></p>
      <dl class="sr-data">
        <div><dt>Dirección</dt><dd><?= e($E['direccion']) ?>, <?= e($E['barrio']) ?><br>A minutos de Vicente López y Belgrano</dd></div>
        <div><dt>Horarios</dt><dd>Lunes a viernes de 9 a 18 h<br>Sábados de 9 a 13 h</dd></div>
        <div><dt>Superficie</dt><dd>300 m² en dos plantas</dd></div>
        <div><dt>Estacionamiento</dt><dd><?= e($E['parking']) ?></dd></div>
      </dl>
      <div class="actions">
        <a class="btn btn-wa" href="<?= e(wa_link('Hola! Quiero coordinar una visita al showroom de Primer Piso.')) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?> Coordiná tu visita</a>
        <a class="btn btn-line" href="<?= e($E['maps']) ?>" target="_blank" rel="noopener"><?= icon('pin') ?> Abrir en Google Maps</a>
      </div>
    </div>
    <figure class="sr-img"><img src="<?= e(media($S['img2'], 1200)) ?>" alt="Showroom de Primer Piso" loading="lazy"></figure>
  </div>
</section>
<section class="sec show">
  <div class="wrap">
    <header class="sec-h"><p class="kicker">En persona</p><h2><?= e($S['titulo']) ?></h2><span class="cota" aria-hidden="true"></span></header>
    <ol class="puntos puntos-grid">
      <?php foreach ($S['puntos'] as $p): ?><li><h4><?= e($p['t']) ?></h4><p><?= e($p['d']) ?></p></li><?php endforeach; ?>
    </ol>
  </div>
</section>
<section class="map">
  <iframe title="Mapa del showroom" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=Av.+del+Libertador+6600,+Nu%C3%B1ez,+CABA&amp;output=embed"></iframe>
</section>
