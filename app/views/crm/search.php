<header class="ph"><div><p class="eyebrow">Búsqueda</p><h1>“<?= e($s) ?>”</h1></div></header>
<div class="cols">
  <section class="card"><header class="card-h"><h2>Clientes</h2><span class="muted"><?= count($clients) ?></span></header>
    <?php if (!$clients): ?><p class="empty">Sin resultados.</p><?php endif; ?>
    <ul class="feed"><?php foreach ($clients as $c): ?><li><a href="<?= url('crm/clientes/' . $c['id']) ?>"><span class="av av-s"><?= e(iniciales($c['name'])) ?></span><div><b><?= e($c['name']) ?></b><small><?= e($c['company'] ?: $c['email'] ?: $c['phone']) ?></small></div><?= stage_badge($c['stage']) ?></a></li><?php endforeach; ?></ul>
  </section>
  <section class="card"><header class="card-h"><h2>Presupuestos</h2><span class="muted"><?= count($quotes) ?></span></header>
    <?php if (!$quotes): ?><p class="empty">Sin resultados.</p><?php endif; ?>
    <ul class="qlist"><?php foreach ($quotes as $q): ?><li><a href="<?= url('crm/presupuestos/' . $q['id']) ?>"><div><b><?= e($q['number']) ?></b><small><?= e($q['client_name']) ?> · <?= e(mb_strimwidth($q['title'], 0, 40, '…')) ?></small></div><div class="r"><?= status_badge($q['status']) ?><small><?= e(money($q['total'], $q['currency'])) ?></small></div></a></li><?php endforeach; ?></ul>
  </section>
</div>
