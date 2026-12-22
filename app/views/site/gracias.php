<?php
$E = $c['empresa'];
$S = $c['showroom'];
$canales = [
    'web' => ['sub' => 'Recibimos tu consulta', 'txt' => 'Te respondemos a la brevedad. Si preferís, podemos seguir por WhatsApp.', 'btn' => 'Seguir por WhatsApp', 'href' => wa_link('Hola! Acabo de enviar una consulta desde la web y quiero seguir por acá.')],
    'whatsapp' => ['sub' => 'Falta un solo paso: enviar el mensaje', 'txt' => 'Te abrimos WhatsApp con tu consulta ya escrita. Tocá enviar para que nos llegue. Si no se abrió o lo cerraste, volvé a abrirlo desde acá.', 'btn' => 'Abrir WhatsApp de nuevo', 'href' => wa_link()],
    'email' => ['sub' => 'Falta un solo paso: enviar el email', 'txt' => 'Te abrimos tu correo con la consulta ya escrita. Tocá enviar para que nos llegue. Si no se abrió, escribinos a ' . $E['email'] . '.', 'btn' => 'Abrir el email de nuevo', 'href' => 'mailto:' . $E['email']],
];
$G = $canales[$via];
$pasos = [
    ['Leemos tu consulta', 'Vemos qué necesitás y qué materiales van mejor con tu espacio.'],
    ['Te respondemos', 'Con opciones y precio para tu proyecto.'],
    ['Lo ves en persona', 'Vení al showroom de Núñez a tocar los materiales y comparar colores.'],
];
?>
<section class="sec fic gracias" data-gracias="<?= e($via) ?>"<?= $nueva ? ' data-ev-load="generate_lead"' : '' ?>>
  <div class="wrap dos">
    <div>
      <span class="gr-ok"><?= icon('check', 34) ?></span>
      <h1>¡Gracias<span id="gr-n"><?= $nombre !== '' ? ', ' . e($nombre) : '' ?></span>!</h1>
      <h2><?= e($G['sub']) ?></h2>
      <p class="lead"><?= e($G['txt']) ?></p>
      <div class="actions">
        <a class="btn btn-wa" id="gr-a" href="<?= e($G['href']) ?>"<?= $via === 'email' ? '' : ' target="_blank" rel="noopener" data-ev="whatsapp_click"' ?>><?= icon($via === 'email' ? 'mail' : 'wa') ?> <?= e($G['btn']) ?></a>
        <a class="btn btn-line" href="<?= url('obras') ?>">Ver obras terminadas <?= icon('arrow') ?></a>
      </div>
    </div>
    <figure class="alta"><img src="<?= e(media($S['img'], 1200)) ?>" alt="Asesoramiento en el showroom de Primer Piso"></figure>
  </div>
</section>
<section class="sec proceso">
  <div class="wrap">
    <header class="sec-h"><h2>Qué pasa ahora</h2></header>
    <ol class="steps">
      <?php foreach ($pasos as $i => [$t, $d]): ?><li><span class="step-n"><?= $i + 1 ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li><?php endforeach; ?>
    </ol>
  </div>
</section>
<?= view('partials/cta', ['c' => $c]) ?>
