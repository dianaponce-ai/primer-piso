<header class="ph">
  <div>
    <p class="eyebrow"><a href="<?= url('crm/correo') ?>">Correo</a> / <?= e(fecha($m['created_at'], true)) ?></p>
    <h1><?= e($m['subject']) ?></h1>
    <p class="muted">Para <?= e($m['to_email']) ?><?php if ($m['client_name']): ?> · <a href="<?= url('crm/clientes/' . $m['client_id']) ?>"><?= e($m['client_name']) ?></a><?php endif; ?><?php if ($m['quote_number']): ?> · <a href="<?= url('crm/presupuestos/' . $m['quote_id']) ?>"><?= e($m['quote_number']) ?></a><?php endif; ?><?= $m['user_name'] ? ' · Envió ' . e($m['user_name']) : '' ?></p>
  </div>
  <div class="ph-act"><?php if ($m['client_id']): ?><a class="b" href="<?= url('crm/correo/nuevo') ?>?cliente=<?= (int)$m['client_id'] ?><?= $m['quote_id'] ? '&presupuesto=' . (int)$m['quote_id'] : '' ?>"><?= icon('mail', 16) ?> Escribir otro</a><?php endif; ?></div>
</header>
<?php if ($m['test_mode']): ?><div class="mail-mode"><?= icon('eye', 16) ?><p><b>Enviado en modo prueba.</b> Llegó a <?= e($m['sent_to']) ?>, no al cliente.</p></div><?php endif; ?>
<?php if ($m['status'] !== 'enviado'): ?><div class="alert">Este correo no se pudo enviar.</div><?php endif; ?>
<section class="card mail-body"><?= nl2br(e($m['body'])) ?></section>
