<?php
$h = (int)date('G');
$saludo = $h < 13 ? 'Buen día' : ($h < 20 ? 'Buenas tardes' : 'Buenas noches');
$maxPipe = max(1, ...array_values(array_map(fn($p) => (float)$p["m"], $pipeline)));
?>
<header class="ph">
  <div>
    <p class="eyebrow"><?= e(fecha(date('Y-m-d'))) ?></p>
    <h1><?= e($saludo) ?>, <?= e(explode(' ', $me['name'])[0]) ?></h1>
  </div>
  <div class="ph-act">
    <a class="b" href="<?= url('crm/clientes/nuevo') ?>"><?= icon('plus', 16) ?> Cliente</a>
    <a class="b b-primary" href="<?= url('crm/presupuestos/nuevo') ?>"><?= icon('plus', 16) ?> Presupuesto</a>
  </div>
</header>

<section class="kpis">
  <a class="kpi" href="<?= url('crm/presupuestos') ?>?estado=abiertos"><span>En curso</span><b><?= e(money($kpi['abiertos_m'])) ?></b><small><?= $kpi['abiertos_usd'] ? e('+ ' . money($kpi['abiertos_usd'], 'USD')) . ' · ' : '' ?><?= $kpi['abiertos_n'] ?> presupuestos abiertos</small></a>
  <a class="kpi kpi-g" href="<?= url('crm/presupuestos') ?>?estado=aceptado"><span>Aceptado este mes</span><b><?= e(money($kpi['ganado_m'])) ?></b><small><?= $kpi['ganado_usd'] ? e('+ ' . money($kpi['ganado_usd'], 'USD')) . ' · ' : '' ?><?= $kpi['ganado_n'] ?> presupuestos</small></a>
  <div class="kpi"><span>Conversión 90 días</span><b><?= $kpi['conversion'] === null ? '—' : $kpi['conversion'] . '%' ?></b><small>aceptados sobre decididos</small></div>
  <a class="kpi" href="<?= url('crm/consultas') ?>"><span>Consultas nuevas</span><b><?= $kpi['consultas'] ?></b><small><?= $kpi['clientes_mes'] ?> clientes nuevos este mes</small></a>
</section>

<section class="card">
  <header class="card-h"><h2>Embudo</h2><a class="lnk" href="<?= url('crm/presupuestos') ?>?vista=tablero">Ver tablero <?= icon('arrow', 14) ?></a></header>
  <div class="pipe">
    <?php foreach ($pipeline as $s => $p): ?>
      <a class="pipe-r" href="<?= url('crm/presupuestos') ?>?estado=<?= e($s) ?>">
        <span class="pipe-l"><?= e(QUOTE_STATUS[$s]) ?><?= $s === 'aceptado' ? ' (mes)' : '' ?></span>
        <span class="pipe-bar"><i class="st-bg-<?= e($s) ?>" style="width:<?= max(2, round((float)$p['m'] / $maxPipe * 100)) ?>%"></i></span>
        <span class="pipe-n"><?= (int)$p['n'] ?></span>
        <span class="pipe-m"><?= e(money_both((float)$p['m'], (float)$p['usd'])) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<div class="cols">
  <section class="card">
    <header class="card-h"><h2>Agenda</h2><a class="lnk" href="<?= url('crm/seguimientos') ?>">Todos <?= icon('arrow', 14) ?></a></header>
    <?php if (!$agenda): ?><p class="empty">Sin seguimientos pendientes.</p><?php endif; ?>
    <ul class="agenda">
      <?php foreach ($agenda as $a): $late = strtotime($a['due_at']) < strtotime('today'); $today = date('Y-m-d', strtotime($a['due_at'])) === date('Y-m-d'); ?>
        <li class="<?= $late ? 'late' : ($today ? 'today' : '') ?>">
          <form method="post" action="<?= url('crm/seguimientos/' . $a['id'] . '/hecho') ?>"><?= csrf_field() ?><input type="hidden" name="back" value="crm"><button class="chk" aria-label="Marcar como hecho"><?= icon('check', 14) ?></button></form>
          <div>
            <a href="<?= url('crm/clientes/' . $a['client_id']) ?>"><b><?= e($a['client_name']) ?></b></a>
            <p><?= e(mb_strimwidth($a['body'], 0, 110, '…')) ?></p>
          </div>
          <time><?= $today ? 'Hoy ' . date('H:i', strtotime($a['due_at'])) : e(fecha($a['due_at'])) ?></time>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="card">
    <header class="card-h"><h2>Consultas nuevas</h2><a class="lnk" href="<?= url('crm/consultas') ?>">Todas <?= icon('arrow', 14) ?></a></header>
    <?php if (!$inquiries): ?><p class="empty">No hay consultas sin responder.</p><?php endif; ?>
    <ul class="feed">
      <?php foreach ($inquiries as $i): ?>
        <li><a href="<?= url('crm/clientes/' . $i['client_id']) ?>"><span class="av av-s"><?= e(iniciales($i['client_name'])) ?></span><div><b><?= e($i['client_name']) ?></b><small><?= e(CLIENT_TYPES[$i['client_type']] ?? '') ?><?= $i['interest'] ? ' · ' . e($i['interest']) : '' ?></small><p><?= e(mb_strimwidth((string)$i['message'], 0, 120, '…')) ?></p></div><time><?= e(hace($i['created_at'])) ?></time></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<?php if ($stale): ?>
<section class="card card-warn">
  <header class="card-h"><h2>Sin respuesta</h2><span class="muted">Enviados hace más de 3 días, sin contacto posterior</span></header>
  <table class="tbl">
    <tbody>
    <?php foreach ($stale as $q): ?>
      <tr><td><a href="<?= url('crm/presupuestos/' . $q['id']) ?>"><b><?= e($q['number']) ?></b></a></td><td><?= e($q['client_name']) ?></td><td><?= status_badge($q['status']) ?></td><td class="r"><?= e(quote_total($q)) ?></td><td class="r muted"><?= e(hace($q['sent_at'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>

<section class="card">
  <header class="card-h"><h2>Últimos presupuestos</h2><a class="lnk" href="<?= url('crm/presupuestos') ?>">Todos <?= icon('arrow', 14) ?></a></header>
  <?php if (!$recent): ?><p class="empty">Todavía no hay presupuestos. <a href="<?= url('crm/presupuestos/nuevo') ?>">Crear el primero</a></p><?php else: ?>
  <table class="tbl tbl-stack">
    <thead><tr><th>Número</th><th>Cliente</th><th>Obra</th><th>Estado</th><th class="r">Total</th><th class="r">Movimiento</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $q): ?>
      <tr onclick="location.href='<?= url('crm/presupuestos/' . $q['id']) ?>'"><td data-l="Número"><b><?= e($q['number']) ?></b></td><td data-l="Cliente"><?= e($q['client_name']) ?></td><td data-l="Obra" class="muted"><?= e(mb_strimwidth($q['title'], 0, 48, '…')) ?></td><td data-l="Estado"><?= status_badge($q['status']) ?></td><td data-l="Total" class="r"><?= e(quote_total($q)) ?></td><td data-l="Movimiento" class="r muted"><?= e(hace($q['updated_at'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
