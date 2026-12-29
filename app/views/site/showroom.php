<?php $S = $c['showroom']; $E = $c['empresa']; ?>
<section class="sec fic">
  <div class="wrap dos">
    <div>
      <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Showroom</span></nav>
      <h1>Showroom Núñez</h1>
      <p class="lead"><?= e($S['texto']) ?></p>
      <dl class="sr-data">
        <div><dt>Dirección</dt><dd><?= e($E['direccion']) ?>, <?= e($E['barrio']) ?><br><?= e($E['parking']) ?></dd></div>
        <div><dt>Horarios</dt><dd>Lunes a viernes de 9 a 18 h<br>Sábados de 9 a 13 h</dd></div>
        <div><dt>WhatsApp</dt><dd><a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= e($E['whatsapp_txt']) ?></a></dd></div>
        <div><dt>Teléfono</dt><dd><a href="tel:+541148964896"><?= e($E['telefono']) ?></a></dd></div>
        <div><dt>Email</dt><dd><a href="mailto:<?= e($E['email']) ?>"><?= e($E['email']) ?></a></dd></div>
      </dl>
      <div class="actions">
        <a class="btn btn-wa" href="<?= e(wa_link('Hola! Quiero coordinar una visita al showroom de Primer Piso.')) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?> Coordinar mi visita</a>
        <a class="btn btn-line" href="<?= e($E['maps']) ?>" target="_blank" rel="noopener"><?= icon('pin') ?> Cómo llegar</a>
      </div>
    </div>
    <figure class="alta"><img src="<?= e(media($S['img2'], 1200)) ?>" alt="Showroom de Primer Piso sobre Av. del Libertador"></figure>
  </div>
</section>
<section class="sec show">
  <div class="wrap">
    <header class="sec-h"><h2><?= e($S['titulo']) ?></h2><span class="cota" aria-hidden="true"></span></header>
    <ol class="puntos puntos-grid">
      <?php foreach ($S['puntos'] as $p): ?><li><h4><?= e($p['t']) ?></h4><p><?= e($p['d']) ?></p></li><?php endforeach; ?>
    </ol>
  </div>
</section>
<section class="cine">
  <button type="button" class="vid vid-cine" data-video="<?= e(media('pv-showroom.mp4')) ?>" aria-label="Ver video: recorrido por el showroom">
    <img src="<?= e(media('pv-showroom.webp')) ?>" alt="" loading="lazy">
    <span class="vid-p"><?= icon('play', 34) ?></span>
    <span class="vid-d">Recorré el showroom · 0:44</span>
  </button>
</section>
<section class="sec">
  <div class="wrap">
    <header class="sec-h"><h2>El showroom por dentro</h2><span class="cota" aria-hidden="true"></span></header>
    <?= view('partials/fotos', ['fotos' => $c['showroom_fotos'], 'clase' => 'masonry masonry-2']) ?>
  </div>
</section>
<section class="sec vid-s vid-papel">
  <div class="wrap">
    <header class="sec-h sec-h-row"><div><h2>Encuentros y charlas</h2><p class="lead">Un encuentro en el showroom para hablar de maderas, parquet y restauración.</p></div></header>
  </div>
  <?= view('partials/videos', ['videos' => $c['videos_eventos'], 'rotulo' => 'Encuentros y charlas']) ?>
</section>
<section class="map">
  <iframe title="Mapa del showroom" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=Av.+del+Libertador+6600,+Nu%C3%B1ez,+CABA&amp;output=embed"></iframe>
</section>
