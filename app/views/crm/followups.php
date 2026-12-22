<header class="ph">
  <div><p class="eyebrow">Agenda</p><h1>Seguimientos</h1></div>
  <div class="ph-act"><button class="b b-primary" data-open="newact"><?= icon('plus', 16) ?> Agendar</button></div>
</header>
<div class="cols cols-wide">
  <div>
    <?php $any = false; foreach ($groups as $g => $list): if (!$list) continue; $any = true; ?>
      <section class="card">
        <header class="card-h"><h2><?= e($g) ?></h2><span class="muted"><?= count($list) ?></span></header>
        <ul class="agenda agenda-l">
          <?php foreach ($list as $a): $late = $g === 'Vencidos'; $wa = $a['client_phone'] ? wa_link('Hola ' . explode(' ', $a['client_name'])[0] . '! Te escribo de Primer Piso.', $a['client_phone']) : null; ?>
            <li class="<?= $late ? 'late' : ($g === 'Hoy' ? 'today' : '') ?>">
              <form method="post" action="<?= url('crm/seguimientos/' . $a['id'] . '/hecho') ?>"><?= csrf_field() ?><input type="hidden" name="back" value="crm/seguimientos"><button class="chk" aria-label="Marcar como hecho"><?= icon('check', 14) ?></button></form>
              <div>
                <a href="<?= url('crm/clientes/' . $a['client_id']) ?>"><b><?= e($a['client_name']) ?></b></a>
                <small class="muted"><?= e(ACT_TYPES[$a['type']] ?? '') ?><?= $a['quote_number'] ? ' · ' . e($a['quote_number']) : '' ?><?= $a['user_name'] ? ' · ' . e($a['user_name']) : '' ?></small>
                <p><?= nl2br(e($a['body'])) ?></p>
              </div>
              <div class="ag-r"><time><?= e(fecha($a['due_at'], true)) ?></time><?php if ($wa): ?><a class="ic-btn" href="<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?= icon('wa', 16) ?></a><?php endif; ?></div>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
    <?php if (!$any): ?><section class="card"><p class="empty">Nada pendiente. Agendá el próximo contacto desde la ficha de cada cliente.</p></section><?php endif; ?>
  </div>
  <section class="card">
    <header class="card-h"><h2>Hechos recientemente</h2></header>
    <ol class="timeline timeline-s">
      <?php foreach ($recent as $a): ?>
        <li class="tl-<?= e($a['type']) ?>"><span class="tl-dot"></span><div><p class="tl-h"><a href="<?= url('crm/clientes/' . $a['client_id']) ?>"><b><?= e($a['client_name']) ?></b></a><span><?= e(hace($a['done_at'])) ?></span></p><p><?= e(mb_strimwidth($a['body'], 0, 140, '…')) ?></p></div></li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>

<dialog class="modal" id="newact">
  <form method="post" action="<?= url('crm/seguimientos/nuevo') ?>" class="stack">
    <?= csrf_field() ?><input type="hidden" name="back" value="crm/seguimientos">
    <header class="card-h"><h2>Agendar seguimiento</h2><button type="button" class="ic-btn" data-close aria-label="Cerrar"><?= icon('x', 18) ?></button></header>
    <label class="f"><span>Cliente</span><select name="client_id" required><option value="">Elegí…</option><?php foreach ($clients as $cl): ?><option value="<?= $cl['id'] ?>"><?= e($cl['name']) ?></option><?php endforeach; ?></select></label>
    <label class="f"><span>Tipo</span><select name="type"><?php foreach (ACT_TYPES as $k => $l): if ($k === 'sistema' || $k === 'nota') continue; ?><option value="<?= e($k) ?>" <?= $k === 'llamada' ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="f"><span>Qué hay que hacer</span><textarea name="body" rows="3" required></textarea></label>
    <div class="grid2"><label class="f"><span>Fecha</span><input type="date" name="due_date" required value="<?= date('Y-m-d', strtotime('+1 day')) ?>"></label><label class="f"><span>Hora</span><input type="time" name="due_time" value="10:00"></label></div>
    <div class="form-foot"><button type="button" class="b" data-close>Cancelar</button><button class="b b-primary">Agendar</button></div>
  </form>
</dialog>
