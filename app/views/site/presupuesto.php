<?php
$E = $c['empresa'];
$open = in_array($q['status'], ['enviado', 'visto', 'negociacion'], true);
$disc = (float)$q['subtotal'] * (float)$q['discount_pct'] / 100;
$net = (float)$q['subtotal'] - $disc;
$tax = $net * (float)$q['tax_pct'] / 100;
?><!doctype html>
<html lang="es-AR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Presupuesto <?= e($q['number']) ?> · Primer Piso</title>
<link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500&family=Inter:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/quote.css') ?>">
</head>
<body>
<div class="qbar no-print">
  <span><?= status_badge($q['status']) ?></span>
  <a class="qb" href="<?= url('p/' . $q['token'] . '/pdf') ?>"><?= icon('print', 16) ?> Descargar PDF</a>
</div>
<article class="sheet">
  <header class="q-hd">
    <img src="<?= asset('img/logo.png') ?>" alt="Primer Piso" width="220">
    <div class="q-meta">
      <p class="q-lbl">Presupuesto</p>
      <p class="q-num"><?= e($q['number']) ?></p>
      <p>Emitido <?= e(fecha($q['issue_date'])) ?><?php if ($q['valid_until']): ?><br>Válido hasta <?= e(fecha($q['valid_until'])) ?><?php endif; ?></p>
    </div>
  </header>

  <section class="q-parties">
    <div><p class="q-lbl">Para</p><p class="q-big"><?= e($client['name']) ?></p><p><?= e($client['company']) ?><?= $client['company'] ? '<br>' : '' ?><?= e($client['email']) ?><?= $client['phone'] ? ' · ' . e($client['phone']) : '' ?></p></div>
    <?php if ($q['work_address']): ?><div><p class="q-lbl">Obra</p><p><?= e($q['work_address']) ?></p></div><?php endif; ?>
    <div><p class="q-lbl">De</p><p>Primer Piso<br><?= e($E['direccion']) ?>, <?= e($E['barrio']) ?><br><?= e($E['telefono']) ?> · <?= e($E['email']) ?></p></div>
  </section>

  <h1 class="q-title"><?= e($q['title']) ?></h1>
  <?php if ($q['intro']): ?><p class="q-intro"><?= nl2br(e($q['intro'])) ?></p><?php endif; ?>

  <table class="q-items">
    <thead><tr><th>Ítem</th><th class="r">Cantidad</th><th class="r">Precio unit.</th><th class="r">Importe</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): $imp = $it['qty'] * $it['unit_price'] * (1 - $it['discount_pct'] / 100); ?>
      <tr>
        <td><b><?= e($it['description']) ?></b><?php if ($it['detail']): ?><small><?= e($it['detail']) ?></small><?php endif; ?></td>
        <td class="r" data-l="Cantidad"><?= e(num($it['qty'])) ?> <?= e(UNITS[$it['unit']] ?? $it['unit']) ?></td>
        <td class="r" data-l="Precio unit."><?= e(money($it['unit_price'], $q['currency'])) ?><?php if ((float)$it['discount_pct'] > 0): ?><small>−<?= e(num($it['discount_pct'])) ?>%</small><?php endif; ?></td>
        <td class="r imp" data-l="Importe"><?= e(money($imp, $q['currency'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="q-tot">
    <div><span>Subtotal</span><span><?= e(money($q['subtotal'], $q['currency'])) ?></span></div>
    <?php if ((float)$q['discount_pct'] > 0): ?><div><span>Bonificación <?= e(num($q['discount_pct'])) ?>%</span><span>−<?= e(money($disc, $q['currency'])) ?></span></div><?php endif; ?>
    <?php if ((float)$q['tax_pct'] > 0): ?><div><span>IVA <?= e(num($q['tax_pct'])) ?>%</span><span><?= e(money($tax, $q['currency'])) ?></span></div><?php endif; ?>
    <div class="q-total"><span>Total</span><span><?= e(money($q['total'], $q['currency'])) ?></span></div>
  </div>

  <?php if ($q['conditions']): ?>
  <section class="q-cond"><p class="q-lbl">Condiciones</p><p><?= nl2br(e($q['conditions'])) ?></p></section>
  <?php endif; ?>

  <section class="q-guar">
    <div><b>Garantía de 10 años</b><span>sobre la colocación realizada por Primer Piso</span></div>
    <div><b>Llave en mano</b><span>elegís, medimos y colocamos</span></div>
    <div><b>Showroom</b><span><?= e($E['direccion']) ?>, Núñez</span></div>
  </section>

  <?php if (!empty($ok) || $q['status'] === 'aceptado'): ?>
    <section class="q-accept done no-print"><?= icon('check', 28) ?><div><b>Presupuesto aceptado</b><p>Gracias. Te contactamos para coordinar la entrega y la colocación.</p></div></section>
  <?php elseif ($open): ?>
    <section class="q-accept no-print">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="aceptar">
        <label><span>Nombre y apellido</span><input name="nombre" required autocomplete="name" value="<?= e($client['name']) ?>"></label>
        <button type="submit" class="qb qb-primary"><?= icon('check', 18) ?> Aceptar presupuesto</button>
        <a class="qb" href="<?= e(wa_link('Hola! Tengo una consulta sobre el presupuesto ' . $q['number'] . '.')) ?>" target="_blank" rel="noopener"><?= icon('wa', 18) ?> Consultar por WhatsApp</a>
      </form>
    </section>
  <?php endif; ?>
  <footer class="q-ft">Primer Piso · primerpiso.ar · <?= e($E['whatsapp_txt']) ?></footer>
</article>
</body>
</html>
