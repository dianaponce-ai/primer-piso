<header class="ph">
  <div><p class="eyebrow">CRM</p><h1>Correo</h1></div>
  <div class="ph-act">
    <a class="b" href="<?= url('crm/correo/plantillas') ?>"><?= icon('doc', 16) ?> Plantillas</a>
    <a class="b b-primary" href="<?= url('crm/correo/nuevo') ?>"><?= icon('plus', 16) ?> Nuevo correo</a>
  </div>
</header>
<?= view('crm/mail_mode', ['test' => $test]) ?>
<form class="filters" method="get">
  <div class="filters-r"><label class="search-f"><?= icon('search', 16) ?><input name="f" value="<?= e($f) ?>" placeholder="Asunto, cliente o email"></label></div>
</form>
<section class="card card-flush">
  <?php if (!$mails): ?><p class="empty">Todavía no hay correos. Escribí el primero desde la ficha de un cliente o con <a href="<?= url('crm/correo/nuevo') ?>">Nuevo correo</a>.</p><?php else: ?>
  <table class="tbl tbl-stack tbl-hover">
    <thead><tr><th>Asunto</th><th>Cliente</th><th>Para</th><th>Presupuesto</th><th>Envió</th><th class="r">Fecha</th></tr></thead>
    <tbody>
    <?php foreach ($mails as $m): ?>
      <tr onclick="location.href='<?= url('crm/correo/' . $m['id']) ?>'">
        <td data-l="Asunto"><b><?= e($m['subject']) ?></b><?php if ($m['test_mode']): ?> <span class="tag-test">Prueba</span><?php endif; ?><?php if ($m['status'] !== 'enviado'): ?> <span class="tag-err">Sin enviar</span><?php endif; ?></td>
        <td data-l="Cliente"><?= e($m['client_name'] ?? '—') ?></td>
        <td data-l="Para" class="muted"><?= e($m['to_email']) ?></td>
        <td data-l="Presupuesto" class="muted"><?= e($m['quote_number'] ?? '—') ?></td>
        <td data-l="Envió" class="muted"><?= e($m['user_name'] ?? '') ?></td>
        <td data-l="Fecha" class="r muted"><?= e(fecha($m['created_at'], true)) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
