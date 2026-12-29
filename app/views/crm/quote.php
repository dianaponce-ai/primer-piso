<?php
$link = quote_public_url($q);
$sums = quote_sums($q, $items);
$multi = count($sums) > 1;
$open = in_array($q['status'], QUOTE_OPEN, true);
$back = 'crm/presupuestos/' . $q['id'];
?>
<header class="ph">
  <div>
    <p class="eyebrow"><a href="<?= url('crm/presupuestos') ?>">Presupuestos</a> / <?= e($q['number']) ?></p>
    <h1><?= e($q['title']) ?></h1>
    <p class="muted"><?= status_badge($q['status']) ?> · <a href="<?= url('crm/clientes/' . $client['id']) ?>"><?= e($client['name']) ?></a> · Emitido <?= e(fecha($q['issue_date'])) ?><?= $q['valid_until'] ? ' · Válido hasta ' . e(fecha($q['valid_until'])) : '' ?></p>
  </div>
  <div class="ph-act">
    <a class="b" href="<?= url('crm/presupuestos/' . $q['id'] . '/editar') ?>"><?= icon('edit', 16) ?> Editar</a>
    <form method="post" action="<?= url('crm/presupuestos/' . $q['id'] . '/duplicar') ?>"><?= csrf_field() ?><button class="b"><?= icon('copy', 16) ?> Duplicar</button></form>
    <?php if (!empty($client['email'])): ?><a class="b" href="<?= url('crm/correo/nuevo') ?>?presupuesto=<?= $q['id'] ?>&back=<?= e(urlencode('crm/presupuestos/' . $q['id'])) ?>"><?= icon('mail', 16) ?> Correo</a><?php endif; ?>
    <button class="b b-primary" data-open="send"><?= icon('send', 16) ?> Enviar</button>
  </div>
</header>

<div class="q-layout">
  <section class="card q-doc">
    <header class="qd-cover">
      <img src="<?= asset('img/logo-blanco.png') ?>" alt="Primer Piso" width="130">
      <p class="qd-k">Propuesta <?= e($q['number']) ?></p>
      <p class="qd-t"><?= e($q['title']) ?></p>
    </header>
    <dl class="qd-rot">
      <div><dt>Cliente</dt><dd><a href="<?= url('crm/clientes/' . $client['id']) ?>"><?= e($client['name']) ?></a><?php if ($client['company']): ?><small><?= e($client['company']) ?></small><?php endif; ?></dd></div>
      <div><dt>Obra</dt><dd><?= e($q['work_address'] ?: 'A definir') ?></dd></div>
      <div><dt>Emitido</dt><dd><?= e(fecha($q['issue_date'])) ?></dd></div>
      <div><dt>Válido hasta</dt><dd><?= e($q['valid_until'] ? fecha($q['valid_until']) : '—') ?></dd></div>
      <div class="qd-rot-tot"><dt>Total</dt><dd><?php foreach ($sums as $cur => $t): ?><span><?= e(money($t['total'], $cur)) ?></span><?php endforeach; ?></dd></div>
    </dl>
    <div class="qd-body">
    <?php if ($q['intro']): ?><p class="q-intro"><?= nl2br(e($q['intro'])) ?></p><?php endif; ?>
    <table class="tbl tbl-items qd-items">
      <thead><tr><th class="n"></th><th>Partida</th><th class="r">Cant.</th><th class="r">Unitario</th><th class="r">Desc.</th><th class="r">Importe</th></tr></thead>
      <tbody>
      <?php foreach ($items as $i => $it): $imp = $it['qty'] * $it['unit_price'] * (1 - $it['discount_pct'] / 100); ?>
        <tr><td class="n"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></td><td><b><?= e($it['description']) ?></b><?php if ($it['detail']): ?><small class="muted"><?= e($it['detail']) ?></small><?php endif; ?></td><td class="r" data-l="Cantidad"><?= e(num($it['qty'])) ?> <?= e(UNITS[$it['unit']] ?? $it['unit']) ?></td><td class="r" data-l="Unitario"><?= e(money($it['unit_price'], item_currency($it, $q))) ?></td><td class="r muted<?= (float)$it['discount_pct'] ? '' : ' sin' ?>" data-l="Descuento"><?= (float)$it['discount_pct'] ? e(num($it['discount_pct'])) . '%' : '—' ?></td><td class="r imp" data-l="Importe"><?= e(money($imp, item_currency($it, $q))) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="qd-cierre">
      <?php if ($q['conditions']): ?><div class="q-cond"><span class="lbl">Condiciones</span><p><?= nl2br(e($q['conditions'])) ?></p></div><?php else: ?><div></div><?php endif; ?>
      <div class="totals qd-tot">
        <?php foreach ($sums as $cur => $t): $in = $multi ? ($cur === 'USD' ? ' en dólares' : ' en pesos') : ''; ?>
        <div><span>Subtotal<?= $in ?></span><span><?= e(money($t['sub'], $cur)) ?></span></div>
        <?php if ((float)$q['discount_pct'] > 0): ?><div><span>Bonificación <?= e(num($q['discount_pct'])) ?>%</span><span>−<?= e(money($t['disc'], $cur)) ?></span></div><?php endif; ?>
        <?php if ((float)$q['tax_pct'] > 0): ?><div><span>IVA <?= e(num($q['tax_pct'])) ?>%</span><span><?= e(money($t['tax'], $cur)) ?></span></div><?php endif; ?>
        <div class="tot"><span>Total<?= $in ?></span><span><?= e(money($t['total'], $cur)) ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if ($q['internal_notes']): ?><div class="notes"><span class="lbl">Notas internas</span><?= nl2br(e($q['internal_notes'])) ?></div><?php endif; ?>
    </div>
  </section>

  <aside class="q-side">
    <section class="card">
      <header class="card-h"><h2>Estado</h2></header>
      <ol class="q-steps">
        <li class="<?= $q['created_at'] ? 'ok' : '' ?>"><b>Creado</b><span><?= e(fecha($q['created_at'], true)) ?></span></li>
        <li class="<?= $q['sent_at'] ? 'ok' : '' ?>"><b>Enviado</b><span><?= e(fecha($q['sent_at'], true)) ?></span></li>
        <li class="<?= $q['viewed_at'] ? 'ok' : '' ?>"><b>Visto por el cliente</b><span><?= e(fecha($q['viewed_at'], true)) ?></span></li>
        <li class="<?= $q['decided_at'] ? ($q['status'] === 'aceptado' ? 'ok' : 'no') : '' ?>"><b><?= $q['status'] === 'rechazado' ? 'Rechazado' : 'Aceptado' ?></b><span><?= e(fecha($q['decided_at'], true)) ?></span></li>
      </ol>
      <?php if ($q['decision_note']): ?><p class="muted small"><?= e($q['decision_note']) ?></p><?php endif; ?>
      <form method="post" action="<?= url('crm/presupuestos/' . $q['id'] . '/estado') ?>" class="status-f">
        <?= csrf_field() ?>
        <select name="status" aria-label="Cambiar estado"><?php foreach (QUOTE_STATUS as $k => $l): ?><option value="<?= e($k) ?>" <?= $q['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <input name="note" placeholder="Motivo o comentario (opcional)">
        <button class="b">Actualizar</button>
      </form>
    </section>

    <section class="card">
      <header class="card-h"><h2>Link del cliente</h2></header>
      <?php if ($q['status'] === 'borrador'): ?>
        <p class="muted small">El link se activa cuando el presupuesto se envía.</p>
      <?php endif; ?>
      <div class="copy-row"><input readonly value="<?= e($link) ?>" id="qlink" aria-label="Link del presupuesto"><button class="b" data-copy="#qlink"><?= icon('copy', 14) ?></button></div>
      <div class="row-act"><a class="b b-sm" href="<?= url('p/' . $q['token']) ?>" target="_blank" rel="noopener"><?= icon('eye', 14) ?> Vista del cliente</a><a class="b b-sm" href="<?= url('crm/presupuestos/' . $q['id'] . '/pdf') ?>"><?= icon('print', 14) ?> PDF</a></div>
    </section>

    <section class="card">
      <header class="card-h"><h2>Seguimiento</h2></header>
      <form method="post" action="<?= url('crm/seguimientos/nuevo') ?>" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="client_id" value="<?= $client['id'] ?>"><input type="hidden" name="quote_id" value="<?= $q['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
        <select name="type" aria-label="Tipo"><?php foreach (ACT_TYPES as $k => $l): if ($k === 'sistema') continue; ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
        <textarea name="body" rows="2" required placeholder="Ej.: llamar para confirmar medidas"></textarea>
        <div class="log-row"><input type="date" name="due_date" aria-label="Fecha"><input type="time" name="due_time" value="10:00" aria-label="Hora"><button class="b b-primary">Guardar</button></div>
        <?php if (in_array($q['status'], ['enviado', 'visto'], true)): ?><label class="ck"><input type="checkbox" name="negociacion" value="1"> Pasar a “En negociación”</label><?php endif; ?>
      </form>
      <ol class="timeline timeline-s">
        <?php foreach ($acts as $a): ?>
          <li class="tl-<?= e($a['type']) ?><?= !$a['done_at'] ? ' tl-pend' : '' ?>"><span class="tl-dot"></span><div><p class="tl-h"><b><?= e(ACT_TYPES[$a['type']] ?? $a['type']) ?></b><span><?= e(fecha($a['done_at'] ?: $a['due_at'], true)) ?><?= !$a['done_at'] ? ' · pendiente' : '' ?></span></p><p><?= nl2br(e($a['body'])) ?></p></div></li>
        <?php endforeach; ?>
      </ol>
    </section>
    <?php if (($me['role'] ?? '') === 'admin'): ?>
      <form method="post" action="<?= url('crm/presupuestos/' . $q['id'] . '/eliminar') ?>" data-confirm="¿Eliminar el presupuesto <?= e($q['number']) ?>?" class="danger-zone"><?= csrf_field() ?><button class="b b-ghost-danger"><?= icon('trash', 14) ?> Eliminar presupuesto</button></form>
    <?php endif; ?>
  </aside>
</div>

<dialog class="modal" id="send">
  <form method="post" action="<?= url('crm/presupuestos/' . $q['id'] . '/enviar') ?>" class="stack">
    <?= csrf_field() ?>
    <header class="card-h"><h2>Enviar <?= e($q['number']) ?></h2><button type="button" class="ic-btn" data-close aria-label="Cerrar"><?= icon('x', 18) ?></button></header>
    <div class="chips chips-l"><label><input type="radio" name="via" value="email" checked><span><?= icon('mail', 14) ?> Email</span></label><label><input type="radio" name="via" value="whatsapp"><span><?= icon('wa', 14) ?> WhatsApp</span></label></div>
    <label class="f"><span>Para</span><input type="email" name="to" value="<?= e($client['email']) ?>" placeholder="email del cliente"></label>
    <label class="f"><span>Mensaje</span><textarea name="message" rows="4">Hola <?= e(explode(' ', $client['name'])[0]) ?>, te compartimos el presupuesto para <?= e($q['title']) ?>. Cualquier duda, estamos a disposición.</textarea></label>
    <p class="muted small">El cliente recibe un link para ver el presupuesto, descargarlo y aceptarlo online. Por WhatsApp se abre el chat con el link listo para enviar.<?= setting('followup_days', '3') !== '0' && $q['status'] === 'borrador' ? ' Se agenda un seguimiento a los ' . e(setting('followup_days', '3')) . ' días.' : '' ?></p>
    <div class="form-foot"><button type="button" class="b" data-close>Cancelar</button><button class="b b-primary" type="submit"><?= icon('send', 16) ?> Enviar</button></div>
  </form>
</dialog>
