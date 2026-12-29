<?php
$v = fn($k) => e($q[$k] ?? '');
if (!$items) $items = [['description' => '', 'detail' => '', 'unit' => 'm2', 'qty' => 1, 'unit_price' => 0, 'currency' => $q['currency'] ?? 'ARS', 'discount_pct' => 0, 'product_id' => null]];
$fmt = fn($n) => rtrim(rtrim(number_format((float)$n, 2, '.', ''), '0'), '.');
?>
<header class="ph">
  <div><p class="eyebrow"><a href="<?= url('crm/presupuestos') ?>">Presupuestos</a><?= $id ? ' / ' . e($q['number']) : '' ?></p><h1><?= $id ? 'Editar presupuesto' : 'Nuevo presupuesto' ?></h1></div>
</header>
<?php if ($errors): ?><div class="alert"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

<form method="post" class="qform" id="qform" data-currency="<?= e($q['currency'] ?? 'ARS') ?>">
  <?= csrf_field() ?>
  <section class="card">
    <div class="grid2">
      <div class="f<?= isset($errors['client_id']) ? ' err' : '' ?>">
        <span>Cliente</span>
        <select name="client_id" id="client_id" data-newclient>
          <option value="">Elegí un cliente…</option>
          <?php foreach ($clients as $cl): ?><option value="<?= $cl['id'] ?>" <?= (int)($q['client_id'] ?? 0) === (int)$cl['id'] ? 'selected' : '' ?>><?= e($cl['name']) ?><?= $cl['company'] ? ' · ' . e($cl['company']) : '' ?></option><?php endforeach; ?>
          <option value="0">＋ Cliente nuevo</option>
        </select>
        <div class="newclient" hidden>
          <input name="new_client_name" placeholder="Nombre y apellido">
          <input name="new_client_email" type="email" placeholder="Email">
          <input name="new_client_phone" placeholder="Teléfono">
        </div>
      </div>
      <label class="f<?= isset($errors['title']) ? ' err' : '' ?>"><span>Obra</span><input name="title" required value="<?= $v('title') ?>" placeholder="Ej.: Piso de ingeniería roble americano · living y comedor"></label>
      <label class="f"><span>Dirección de la obra</span><input name="work_address" value="<?= $v('work_address') ?>"></label>
      <div class="grid3">
        <label class="f"><span>Emisión</span><input type="date" name="issue_date" value="<?= $v('issue_date') ?>"></label>
        <label class="f"><span>Validez</span><input type="date" name="valid_until" value="<?= $v('valid_until') ?>"></label>
        <label class="f"><span>Moneda general</span><select name="currency" id="currency" title="Al cambiarla se aplica a todos los ítems"><option value="ARS" <?= ($q['currency'] ?? '') === 'ARS' ? 'selected' : '' ?>>Pesos</option><option value="USD" <?= ($q['currency'] ?? '') === 'USD' ? 'selected' : '' ?>>Dólares</option></select></label>
      </div>
    </div>
    <label class="f"><span>Introducción</span><textarea name="intro" rows="2"><?= $v('intro') ?></textarea></label>
  </section>

  <section class="card">
    <header class="card-h"><h2>Ítems</h2><span class="muted small">Escribí para buscar en el catálogo. Cada ítem puede ir en pesos o en dólares.</span></header>
    <div class="items" id="items">
      <div class="it it-h" aria-hidden="true"><span>Descripción</span><span>Cant.</span><span>Unidad</span><span>Moneda</span><span>Unitario</span><span>Desc. %</span><span class="r">Importe</span><span></span></div>
      <?php foreach ($items as $i => $it): ?>
        <div class="it" data-row>
          <div class="it-d">
            <input name="items[<?= $i ?>][description]" value="<?= e($it['description']) ?>" placeholder="Producto o servicio" data-ac autocomplete="off" aria-label="Descripción">
            <input name="items[<?= $i ?>][detail]" value="<?= e($it['detail'] ?? '') ?>" placeholder="Detalle (medidas, terminación, ambiente)" class="it-sub" aria-label="Detalle">
            <input type="hidden" name="items[<?= $i ?>][product_id]" value="<?= e($it['product_id'] ?? '') ?>" data-pid>
          </div>
          <input name="items[<?= $i ?>][qty]" value="<?= e($fmt($it['qty'])) ?>" inputmode="decimal" data-qty aria-label="Cantidad">
          <select name="items[<?= $i ?>][unit]" data-unit aria-label="Unidad"><?php foreach (UNITS as $k => $l): ?><option value="<?= e($k) ?>" <?= ($it['unit'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
          <select name="items[<?= $i ?>][currency]" data-cur aria-label="Moneda"><?php foreach (['ARS' => '$', 'USD' => 'US$'] as $k => $l): ?><option value="<?= $k ?>" <?= item_currency($it, $q) === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
          <input name="items[<?= $i ?>][unit_price]" value="<?= e($fmt($it['unit_price'])) ?>" inputmode="decimal" data-price aria-label="Precio unitario">
          <input name="items[<?= $i ?>][discount_pct]" value="<?= e($fmt($it['discount_pct'])) ?>" inputmode="decimal" data-disc aria-label="Descuento">
          <span class="it-tot r" data-tot>—</span>
          <button type="button" class="ic-btn" data-del aria-label="Quitar ítem"><?= icon('x', 16) ?></button>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="items-foot">
      <div class="row-act">
        <button type="button" class="b b-sm" data-add><?= icon('plus', 14) ?> Ítem</button>
        <button type="button" class="b b-sm" data-add-preset="Colocación|Mano de obra por instalador recomendado|m2">+ Colocación</button>
        <button type="button" class="b b-sm" data-add-preset="Retiro de piso existente||m2">+ Retiro de piso</button>
        <button type="button" class="b b-sm" data-add-preset="Zócalos||ml">+ Zócalos</button>
        <button type="button" class="b b-sm" data-add-preset="Movimiento de muebles||gl">+ Muebles</button>
      </div>
      <div class="totals" id="totals">
        <div><span>Subtotal</span><span data-sub>—</span></div>
        <div class="tot-in"><span>Bonificación general %</span><input name="discount_pct" value="<?= e($fmt($q['discount_pct'] ?? 0)) ?>" inputmode="decimal" data-gdisc aria-label="Bonificación general"></div>
        <div class="tot-in"><span>IVA %</span><input name="tax_pct" value="<?= e($fmt($q['tax_pct'] ?? 0)) ?>" inputmode="decimal" data-tax aria-label="IVA"></div>
        <div class="tot"><span>Total</span><span data-total>—</span></div>
      </div>
    </div>
  </section>

  <section class="card">
    <div class="grid2">
      <label class="f"><span>Condiciones</span><textarea name="conditions" rows="5"><?= $v('conditions') ?></textarea></label>
      <label class="f"><span>Notas internas</span><textarea name="internal_notes" rows="5" placeholder="Solo las ve el equipo"><?= $v('internal_notes') ?></textarea></label>
    </div>
  </section>

  <div class="form-foot sticky-foot">
    <a class="b" href="<?= url($id ? 'crm/presupuestos/' . $id : 'crm/presupuestos') ?>">Cancelar</a>
    <span class="foot-total">Total <b data-total>—</b></span>
    <button class="b b-primary" type="submit">Guardar presupuesto</button>
  </div>
</form>

<template id="row-tpl">
  <div class="it" data-row>
    <div class="it-d">
      <input name="items[__][description]" placeholder="Producto o servicio" data-ac autocomplete="off" aria-label="Descripción">
      <input name="items[__][detail]" placeholder="Detalle (medidas, terminación, ambiente)" class="it-sub" aria-label="Detalle">
      <input type="hidden" name="items[__][product_id]" data-pid>
    </div>
    <input name="items[__][qty]" value="1" inputmode="decimal" data-qty aria-label="Cantidad">
    <select name="items[__][unit]" data-unit aria-label="Unidad"><?php foreach (UNITS as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
    <select name="items[__][currency]" data-cur aria-label="Moneda"><option value="ARS">$</option><option value="USD">US$</option></select>
    <input name="items[__][unit_price]" value="0" inputmode="decimal" data-price aria-label="Precio unitario">
    <input name="items[__][discount_pct]" value="0" inputmode="decimal" data-disc aria-label="Descuento">
    <span class="it-tot r" data-tot>—</span>
    <button type="button" class="ic-btn" data-del aria-label="Quitar ítem"><?= icon('x', 16) ?></button>
  </div>
</template>
