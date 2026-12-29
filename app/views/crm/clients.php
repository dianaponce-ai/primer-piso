<header class="ph">
  <div><p class="eyebrow">Fichas</p><h1>Clientes</h1></div>
  <div class="ph-act"><a class="b b-primary" href="<?= url('crm/clientes/nuevo') ?>"><?= icon('plus', 16) ?> Nuevo cliente</a></div>
</header>

<form class="filters" method="get">
  <div class="seg-f">
    <a href="<?= url('crm/clientes') ?>" class="<?= input('etapa') === '' ? 'on' : '' ?>">Todos <i><?= array_sum($counts) ?></i></a>
    <?php foreach (CLIENT_STAGES as $k => $l): ?><a href="?etapa=<?= e($k) ?>" class="<?= input('etapa') === $k ? 'on' : '' ?>"><?= e($l) ?> <i><?= $counts[$k] ?? 0 ?></i></a><?php endforeach; ?>
  </div>
  <div class="filters-r">
    <?php if (input('etapa')): ?><input type="hidden" name="etapa" value="<?= e(input('etapa')) ?>"><?php endif; ?>
    <select name="tipo" onchange="this.form.submit()" aria-label="Tipo"><option value="">Todos los tipos</option><?php foreach (CLIENT_TYPES as $k => $l): ?><option value="<?= e($k) ?>" <?= input('tipo') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <label class="search-f"><?= icon('search', 16) ?><input name="q" value="<?= e(input('q')) ?>" placeholder="Nombre, empresa, email o teléfono"></label>
  </div>
</form>

<section class="card card-flush">
  <?php if (!$list): ?><p class="empty">No hay clientes con esos filtros.</p><?php else: ?>
  <table class="tbl tbl-stack tbl-hover">
    <thead><tr><th>Cliente</th><th>Tipo</th><th>Etapa</th><th>Contacto</th><th class="r">Presupuestos</th><th class="r">Aceptado</th><th>Próximo paso</th></tr></thead>
    <tbody>
    <?php foreach ($list as $c): ?>
      <tr onclick="location.href='<?= url('crm/clientes/' . $c['id']) ?>'">
        <td data-l="Cliente"><div class="who"><span class="av av-s"><?= e(iniciales($c['name'])) ?></span><div><b><?= e($c['name']) ?></b><?php if ($c['company']): ?><small><?= e($c['company']) ?></small><?php endif; ?></div></div></td>
        <td data-l="Tipo" class="muted"><?= e(CLIENT_TYPES[$c['type']] ?? '') ?></td>
        <td data-l="Etapa"><?= stage_badge($c['stage']) ?></td>
        <td data-l="Contacto" class="muted"><?= e($c['email'] ?: $c['phone'] ?: '—') ?></td>
        <td data-l="Presupuestos" class="r"><?= (int)$c['quotes_n'] ?></td>
        <td data-l="Aceptado" class="r"><?= (float)$c['won'] || (float)$c['won_usd'] ? e(money_both((float)$c['won'], (float)$c['won_usd'])) : '—' ?></td>
        <td data-l="Próximo paso" class="<?= $c['next_due'] && strtotime($c['next_due']) < strtotime('today') ? 'late-t' : 'muted' ?>"><?= $c['next_due'] ? e(fecha($c['next_due'])) : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
