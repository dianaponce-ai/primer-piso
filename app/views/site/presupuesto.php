<?php
$E = $c['empresa'];
$open = in_array($q['status'], ['enviado', 'visto', 'negociacion'], true);
$sums = quote_sums($q, $items);
$multi = count($sums) > 1;
$cname = trim(preg_replace('/\s*\(prueba\)\s*$/i', '', (string)$client['name']));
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
  <a class="qbar-brand" href="<?= url() ?>"><img src="<?= asset('img/logo.png') ?>" alt="Primer Piso" width="150"></a>
  <div class="qbar-r"><?= status_badge($q['status']) ?><a class="qb" href="<?= url('p/' . $q['token'] . '/pdf') ?>"><?= icon('print', 16) ?> Descargar PDF</a></div>
</div>

<article class="sheet">
  <header class="cover">
    <img class="cover-logo" src="<?= asset('img/logo-blanco.png') ?>" alt="Primer Piso" width="190">
    <p class="cover-k">Propuesta <?= e($q['number']) ?></p>
    <h1 class="cover-t"><?= e($q['title']) ?></h1>
    <p class="cover-for">Para <?= e($cname) ?><?= $client['company'] ? ' · ' . e($client['company']) : '' ?></p>
  </header>

  <dl class="rotulo">
    <div><dt>Cliente</dt><dd><?= e($cname) ?><?php if ($client['email'] || $client['phone']): ?><small><?= e($client['email']) ?><?= $client['email'] && $client['phone'] ? ' · ' : '' ?><?= e($client['phone']) ?></small><?php endif; ?></dd></div>
    <div><dt>Obra</dt><dd><?= e($q['work_address'] ?: 'A definir') ?></dd></div>
    <div><dt>Emitido</dt><dd><?= e(fecha($q['issue_date'])) ?></dd></div>
    <div><dt>Válido hasta</dt><dd><?= e($q['valid_until'] ? fecha($q['valid_until']) : '—') ?></dd></div>
    <div class="rotulo-tot"><dt>Total</dt><dd><?php foreach ($sums as $cur => $t): ?><span><?= e(money($t['total'], $cur)) ?></span><?php endforeach; ?></dd></div>
  </dl>

  <?php if ($q['intro']): ?><p class="q-intro"><?= nl2br(e($q['intro'])) ?></p><?php endif; ?>

  <section class="partidas">
    <header class="partidas-h"><span>Partida</span><span>Cantidad</span><span>Unitario</span><span>Importe</span></header>
    <?php foreach ($items as $i => $it): $imp = $it['qty'] * $it['unit_price'] * (1 - $it['discount_pct'] / 100); ?>
    <div class="partida">
      <span class="pn"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
      <div class="pd"><b><?= e($it['description']) ?></b><?php if ($it['detail']): ?><small><?= e($it['detail']) ?></small><?php endif; ?></div>
      <span class="pq" data-l="Cantidad"><?= e(num($it['qty'])) ?> <?= e(UNITS[$it['unit']] ?? $it['unit']) ?></span>
      <span class="pu" data-l="Unitario"><?= e(money($it['unit_price'], item_currency($it, $q))) ?><?php if ((float)$it['discount_pct'] > 0): ?><small>−<?= e(num($it['discount_pct'])) ?>%</small><?php endif; ?></span>
      <span class="pi" data-l="Importe"><?= e(money($imp, item_currency($it, $q))) ?></span>
    </div>
    <?php endforeach; ?>
  </section>

  <div class="cierre">
    <section class="q-cond">
      <?php if ($q['conditions']): ?><p class="q-lbl">Condiciones</p><p><?= nl2br(e($q['conditions'])) ?></p><?php endif; ?>
    </section>
    <div class="q-tot">
      <?php foreach ($sums as $cur => $t): $in = $multi ? ($cur === 'USD' ? ' en dólares' : ' en pesos') : ''; ?>
      <div><span>Subtotal<?= $in ?></span><span><?= e(money($t['sub'], $cur)) ?></span></div>
      <?php if ((float)$q['discount_pct'] > 0): ?><div><span>Bonificación <?= e(num($q['discount_pct'])) ?>%</span><span>−<?= e(money($t['disc'], $cur)) ?></span></div><?php endif; ?>
      <?php if ((float)$q['tax_pct'] > 0): ?><div><span>IVA <?= e(num($q['tax_pct'])) ?>%</span><span><?= e(money($t['tax'], $cur)) ?></span></div><?php endif; ?>
      <div class="q-total"><span>Total<?= $in ?></span><span><?= e(money($t['total'], $cur)) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>

  <section class="q-guar">
    <div><b>Garantía de 10 años</b><span>en la colocación de Primer Piso</span></div>
    <div><b>Llave en mano</b><span>elegís, medimos y colocamos</span></div>
    <div><b>Showroom</b><span><?= e($E['direccion']) ?>, <?= e(explode(',', $E['barrio'])[0]) ?></span></div>
  </section>

  <?php if (!empty($ok) || $q['status'] === 'aceptado'): ?>
    <section class="q-accept done no-print"><?= icon('check', 28) ?><div><b>Presupuesto aceptado</b><p>Gracias. Te contactamos para coordinar la entrega y la colocación.</p></div></section>
  <?php elseif ($open): ?>
    <section class="q-accept no-print">
      <p class="q-lbl">Tu respuesta</p>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="aceptar">
        <label><span>Nombre y apellido</span><input name="nombre" required autocomplete="name" value="<?= e($cname) ?>"></label>
        <button type="submit" class="qb qb-primary"><?= icon('check', 18) ?> Aceptar presupuesto</button>
        <a class="qb" href="<?= e(wa_link('Hola! Tengo una consulta sobre el presupuesto ' . $q['number'] . '.')) ?>" target="_blank" rel="noopener"><?= icon('wa', 18) ?> Consultar por WhatsApp</a>
      </form>
    </section>
  <?php endif; ?>

  <footer class="q-ft">
    <span>Primer Piso</span><span><?= e($E['direccion']) ?>, <?= e($E['barrio']) ?></span><span><?= e($E['telefono']) ?></span><span>WhatsApp <?= e($E['whatsapp_txt']) ?></span><span><?= e($E['email']) ?></span>
  </footer>
</article>
</body>
</html>
