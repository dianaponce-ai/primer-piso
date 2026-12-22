<header class="ph"><div><p class="eyebrow">Sitio web</p><h1>Consultas</h1></div></header>
<div class="filters"><div class="seg-f">
  <?php foreach (['nueva' => 'Nuevas', 'atendida' => 'Atendidas', 'descartada' => 'Descartadas'] as $k => $l): ?><a href="?estado=<?= $k ?>" class="<?= $st === $k ? 'on' : '' ?>"><?= $l ?> <i><?= $counts[$k] ?? 0 ?></i></a><?php endforeach; ?>
</div></div>
<?php if (!$list): ?><section class="card"><p class="empty">No hay consultas en esta bandeja.</p></section><?php endif; ?>
<div class="inq-list">
<?php foreach ($list as $i): $wa = $i['phone'] ? wa_link('Hola ' . explode(' ', $i['client_name'])[0] . '! Te escribo de Primer Piso por tu consulta en la web.', $i['phone']) : null; ?>
  <article class="card inq">
    <header>
      <div class="who"><span class="av"><?= e(iniciales($i['client_name'])) ?></span><div><a href="<?= url('crm/clientes/' . $i['client_id']) ?>"><b><?= e($i['client_name']) ?></b></a><small><?= e(CLIENT_TYPES[$i['client_type']] ?? '') ?><?= $i['company'] ? ' · ' . e($i['company']) : '' ?><?= $i['interest'] ? ' · ' . e($i['interest']) : '' ?></small></div></div>
      <time><?= e(fecha($i['created_at'], true)) ?></time>
    </header>
    <p class="inq-msg"><?= nl2br(e((string)$i['message'])) ?></p>
    <footer>
      <span class="muted"><?= e($i['email']) ?><?= $i['phone'] ? ' · ' . e($i['phone']) : '' ?><?= $i['utm'] ? ' · ' . e(str_replace('&', ' · ', urldecode($i['utm']))) : '' ?></span>
      <div class="row-act">
        <?php if ($wa): ?><a class="b b-sm b-wa" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('wa', 14) ?> Responder</a><?php endif; ?>
        <a class="b b-sm" href="<?= url('crm/presupuestos/nuevo') ?>?cliente=<?= $i['client_id'] ?>"><?= icon('doc', 14) ?> Presupuestar</a>
        <?php foreach (['nueva' => 'Nueva', 'atendida' => 'Atendida', 'descartada' => 'Descartar'] as $k => $l): if ($k === $st) continue; ?>
          <form method="post" action="<?= url('crm/consultas/' . $i['id'] . '/estado') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= $k ?>"><input type="hidden" name="back" value="crm/consultas"><button class="b b-sm"><?= $l ?></button></form>
        <?php endforeach; ?>
      </div>
    </footer>
  </article>
<?php endforeach; ?>
</div>
