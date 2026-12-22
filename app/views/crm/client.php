<?php
$wa = $c['phone'] ? wa_link('Hola ' . explode(' ', $c['name'])[0] . '! Te escribo de Primer Piso.', $c['phone']) : null;
$back = 'crm/clientes/' . $c['id'];
?>
<header class="ph ph-client">
  <div class="who who-l">
    <span class="av av-l"><?= e(iniciales($c['name'])) ?></span>
    <div>
      <p class="eyebrow"><a href="<?= url('crm/clientes') ?>">Clientes</a> / <?= e(CLIENT_TYPES[$c['type']] ?? '') ?></p>
      <h1><?= e($c['name']) ?></h1>
      <p class="muted"><?= $c['company'] ? e($c['company']) . ' · ' : '' ?><?= stage_badge($c['stage']) ?><?= $c['source'] ? ' · ' . e(CLIENT_SOURCES[$c['source']] ?? $c['source']) : '' ?></p>
    </div>
  </div>
  <div class="ph-act">
    <?php if ($wa): ?><a class="b b-wa" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('wa', 16) ?> WhatsApp</a><?php endif; ?>
    <?php if ($c['email']): ?><a class="b" href="<?= url('crm/correo/nuevo') ?>?cliente=<?= $c['id'] ?>"><?= icon('mail', 16) ?> Correo</a><?php endif; ?>
    <a class="b" href="<?= url('crm/clientes/' . $c['id'] . '/editar') ?>"><?= icon('edit', 16) ?> Editar</a>
    <a class="b b-primary" href="<?= url('crm/presupuestos/nuevo') ?>?cliente=<?= $c['id'] ?>"><?= icon('plus', 16) ?> Presupuesto</a>
  </div>
</header>

<div class="client-grid">
  <div class="client-main">
    <section class="card">
      <header class="card-h"><h2>Registrar</h2></header>
      <form method="post" action="<?= url('crm/seguimientos/nuevo') ?>" class="log-form" data-log>
        <?= csrf_field() ?>
        <input type="hidden" name="client_id" value="<?= $c['id'] ?>">
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <div class="chips" role="radiogroup" aria-label="Tipo">
          <?php foreach (ACT_TYPES as $k => $l): if ($k === 'sistema') continue; ?>
            <label><input type="radio" name="type" value="<?= e($k) ?>" <?= $k === 'nota' ? 'checked' : '' ?>><span><?= e($l) ?></span></label>
          <?php endforeach; ?>
        </div>
        <textarea name="body" rows="3" required placeholder="Qué se habló, qué quedó pendiente…"></textarea>
        <div class="log-row">
          <label class="f f-inline"><span>Recordar el</span><input type="date" name="due_date"></label>
          <label class="f f-inline"><input type="time" name="due_time" value="10:00" aria-label="Hora"></label>
          <?php $openQ = array_filter($quotes, fn($q) => in_array($q['status'], QUOTE_OPEN, true)); if ($openQ): ?>
            <label class="f f-inline"><span>Presupuesto</span><select name="quote_id"><option value="">—</option><?php foreach ($openQ as $q): ?><option value="<?= $q['id'] ?>"><?= e($q['number']) ?></option><?php endforeach; ?></select></label>
          <?php endif; ?>
          <button class="b b-primary" type="submit">Guardar</button>
        </div>
      </form>
    </section>

    <?php if ($pending): ?>
    <section class="card">
      <header class="card-h"><h2>Pendientes</h2></header>
      <ul class="agenda">
        <?php foreach ($pending as $a): $late = strtotime((string)$a['due_at']) < strtotime('today'); ?>
          <li class="<?= $late ? 'late' : '' ?>">
            <form method="post" action="<?= url('crm/seguimientos/' . $a['id'] . '/hecho') ?>"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button class="chk" aria-label="Marcar como hecho"><?= icon('check', 14) ?></button></form>
            <div><b><?= e(ACT_TYPES[$a['type']] ?? $a['type']) ?><?= $a['quote_number'] ? ' · ' . e($a['quote_number']) : '' ?></b><p><?= nl2br(e($a['body'])) ?></p></div>
            <time><?= e(fecha($a['due_at'], true)) ?></time>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <section class="card">
      <header class="card-h"><h2>Historial</h2><span class="muted"><?= count($done) ?> movimientos</span></header>
      <?php if (!$done): ?><p class="empty">Sin movimientos todavía.</p><?php endif; ?>
      <ol class="timeline">
        <?php foreach ($done as $a): ?>
          <li class="tl-<?= e($a['type']) ?>">
            <span class="tl-dot"></span>
            <div>
              <p class="tl-h"><b><?= e(ACT_TYPES[$a['type']] ?? $a['type']) ?></b><?= $a['quote_number'] ? ' · <a href="' . url('crm/presupuestos/' . $a['quote_id']) . '">' . e($a['quote_number']) . '</a>' : '' ?><span><?= e(fecha($a['done_at'], true)) ?><?= $a['user_name'] ? ' · ' . e($a['user_name']) : '' ?></span></p>
              <p><?= nl2br(e($a['body'])) ?></p>
            </div>
            <?php if ($a['type'] !== 'sistema'): ?><form method="post" action="<?= url('crm/seguimientos/' . $a['id'] . '/eliminar') ?>" data-confirm="¿Borrar este registro?"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button class="ic-btn" aria-label="Borrar"><?= icon('trash', 14) ?></button></form><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>

  <aside class="client-side">
    <section class="card">
      <dl class="facts">
        <div><dt>Aceptado</dt><dd class="big"><?= e(money($won)) ?></dd></div>
        <div><dt>En curso</dt><dd class="big"><?= e(money($open)) ?></dd></div>
      </dl>
    </section>
    <section class="card">
      <header class="card-h"><h2>Datos</h2></header>
      <dl class="facts facts-list">
        <div><dt>Email</dt><dd><?= $c['email'] ? '<a href="mailto:' . e($c['email']) . '">' . e($c['email']) . '</a>' : '—' ?></dd></div>
        <div><dt>Teléfono</dt><dd><?= e($c['phone'] ?: '—') ?></dd></div>
        <div><dt>CUIT</dt><dd><?= e($c['cuit'] ?: '—') ?></dd></div>
        <div><dt>Dirección</dt><dd><?= e(trim(($c['address'] ?? '') . ($c['city'] ? ', ' . $c['city'] : ''), ', ') ?: '—') ?></dd></div>
        <div><dt>Responsable</dt><dd><?= e($c['owner_name'] ?: '—') ?></dd></div>
        <div><dt>Alta</dt><dd><?= e(fecha($c['created_at'])) ?></dd></div>
      </dl>
      <?php if ($c['notes']): ?><div class="notes"><?= nl2br(e($c['notes'])) ?></div><?php endif; ?>
    </section>
    <section class="card">
      <header class="card-h"><h2>Presupuestos</h2><a class="lnk" href="<?= url('crm/presupuestos/nuevo') ?>?cliente=<?= $c['id'] ?>"><?= icon('plus', 14) ?> Nuevo</a></header>
      <?php if (!$quotes): ?><p class="empty">Sin presupuestos.</p><?php endif; ?>
      <ul class="qlist">
        <?php foreach ($quotes as $q): ?>
          <li><a href="<?= url('crm/presupuestos/' . $q['id']) ?>"><div><b><?= e($q['number']) ?></b><small><?= e(mb_strimwidth($q['title'], 0, 42, '…')) ?></small></div><div class="r"><?= status_badge($q['status']) ?><small><?= e(money($q['total'], $q['currency'])) ?></small></div></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php if ($inq): ?>
    <section class="card">
      <header class="card-h"><h2>Correos</h2><?php if ($c['email']): ?><a class="lnk" href="<?= url('crm/correo/nuevo') ?>?cliente=<?= $c['id'] ?>"><?= icon('plus', 14) ?> Escribir</a><?php endif; ?></header>
      <?php if (!$mails): ?><p class="empty"><?= $c['email'] ? 'Todavía no le escribiste.' : 'Cargá un email en los datos para poder escribirle.' ?></p><?php else: ?>
      <ul class="mail-list">
        <?php foreach ($mails as $m): ?><li><a href="<?= url('crm/correo/' . $m['id']) ?>"><b><?= e(mb_strimwidth($m['subject'], 0, 46, '…')) ?><?php if ($m['test_mode']): ?> <span class="tag-test">Prueba</span><?php endif; ?></b><span><?= e(hace($m['created_at'])) ?></span></a></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
    <section class="card">
      <header class="card-h"><h2>Consultas</h2></header>
      <ul class="feed feed-s">
        <?php foreach ($inq as $i): ?>
          <li><div><small><?= e(fecha($i['created_at'], true)) ?> · <?= e($i['interest'] ?: 'Sitio web') ?></small><p><?= nl2br(e((string)$i['message'])) ?></p>
            <?php if ($i['status'] === 'nueva'): ?><form method="post" action="<?= url('crm/consultas/' . $i['id'] . '/estado') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="atendida"><input type="hidden" name="back" value="<?= e($back) ?>"><button class="b b-sm">Marcar atendida</button></form><?php endif; ?>
          </div></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
    <?php if (($me['role'] ?? '') === 'admin'): ?>
      <form method="post" action="<?= url('crm/clientes/' . $c['id'] . '/eliminar') ?>" data-confirm="Se borra el cliente con sus presupuestos e historial. ¿Seguir?" class="danger-zone"><?= csrf_field() ?><button class="b b-ghost-danger"><?= icon('trash', 14) ?> Eliminar cliente</button></form>
    <?php endif; ?>
  </aside>
</div>
