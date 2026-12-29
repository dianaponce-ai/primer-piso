<?php $est = input('estado'); ?>
<header class="ph">
  <div><p class="eyebrow">Ventas</p><h1>Presupuestos</h1></div>
  <div class="ph-act">
    <div class="toggle"><a href="?<?= e(http_build_query(array_filter(['estado' => $est, 'q' => input('q')]))) ?>" class="<?= $board ? '' : 'on' ?>">Lista</a><a href="?vista=tablero" class="<?= $board ? 'on' : '' ?>">Tablero</a></div>
    <a class="b b-primary" href="<?= url('crm/presupuestos/nuevo') ?>"><?= icon('plus', 16) ?> Nuevo</a>
  </div>
</header>

<?php if ($board): ?>
  <div class="board">
    <?php foreach (['borrador', 'enviado', 'visto', 'negociacion', 'aceptado', 'rechazado'] as $s): $col = array_filter($list, fn($q) => $q['status'] === $s); ?>
      <section class="board-col" data-status="<?= e($s) ?>">
        <header><span class="dot st-bg-<?= e($s) ?>"></span><h2><?= e(QUOTE_STATUS[$s]) ?></h2><i><?= count($col) ?></i><b><?= e(money_both(array_sum(array_map(fn($q) => quote_amount($q, 'ARS'), $col)), array_sum(array_map(fn($q) => quote_amount($q, 'USD'), $col)))) ?></b></header>
        <div class="board-list">
          <?php foreach ($col as $q): ?>
            <a class="bcard" href="<?= url('crm/presupuestos/' . $q['id']) ?>" draggable="true" data-id="<?= $q['id'] ?>">
              <span class="bcard-n"><?= e($q['number']) ?></span>
              <b><?= e($q['client_name']) ?></b>
              <small><?= e(mb_strimwidth($q['title'], 0, 60, '…')) ?></small>
              <span class="bcard-f"><span><?= e(quote_total($q)) ?></span><span class="muted"><?= e(hace($q['updated_at'])) ?></span></span>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
  <p class="muted hint">Arrastrá una tarjeta a otra columna para cambiar su estado.</p>
<?php else: ?>
  <form class="filters" method="get">
    <div class="seg-f">
      <a href="?" class="<?= $est === '' ? 'on' : '' ?>">Todos <i><?= array_sum($counts) ?></i></a>
      <a href="?estado=abiertos" class="<?= $est === 'abiertos' ? 'on' : '' ?>">Abiertos</a>
      <?php foreach (QUOTE_STATUS as $k => $l): if (empty($counts[$k])) continue; ?><a href="?estado=<?= e($k) ?>" class="<?= $est === $k ? 'on' : '' ?>"><?= e($l) ?> <i><?= $counts[$k] ?></i></a><?php endforeach; ?>
    </div>
    <div class="filters-r"><?php if ($est): ?><input type="hidden" name="estado" value="<?= e($est) ?>"><?php endif; ?><label class="search-f"><?= icon('search', 16) ?><input name="q" value="<?= e(input('q')) ?>" placeholder="Número, obra o cliente"></label></div>
  </form>
  <section class="card card-flush">
    <?php if (!$list): ?><p class="empty">No hay presupuestos con esos filtros.</p><?php else: ?>
    <table class="tbl tbl-stack tbl-hover">
      <thead><tr><th>Número</th><th>Cliente</th><th>Obra</th><th>Estado</th><th>Emitido</th><th>Validez</th><th class="r">Total</th></tr></thead>
      <tbody>
      <?php foreach ($list as $q): $exp = $q['valid_until'] && in_array($q['status'], QUOTE_OPEN, true) && strtotime($q['valid_until']) < strtotime('+3 days'); ?>
        <tr onclick="location.href='<?= url('crm/presupuestos/' . $q['id']) ?>'">
          <td data-l="Número"><b><?= e($q['number']) ?></b></td>
          <td data-l="Cliente"><?= e($q['client_name']) ?><?php if ($q['company']): ?><small class="muted"> · <?= e($q['company']) ?></small><?php endif; ?></td>
          <td data-l="Obra" class="muted"><?= e(mb_strimwidth($q['title'], 0, 50, '…')) ?></td>
          <td data-l="Estado"><?= status_badge($q['status']) ?></td>
          <td data-l="Emitido" class="muted"><?= e(fecha($q['issue_date'])) ?></td>
          <td data-l="Validez" class="<?= $exp ? 'late-t' : 'muted' ?>"><?= e(fecha($q['valid_until'])) ?></td>
          <td data-l="Total" class="r"><b><?= e(quote_total($q)) ?></b></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>
<?php endif; ?>
