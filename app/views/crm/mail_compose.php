<?php $back = $back ?: ($client ? 'crm/clientes/' . $client['id'] : 'crm/correo'); ?>
<header class="ph">
  <div><p class="eyebrow"><a href="<?= url('crm/correo') ?>">Correo</a> / Nuevo</p><h1><?= $client ? 'Correo a ' . e($client['name']) : 'Nuevo correo' ?></h1></div>
</header>
<?= view('crm/mail_mode', ['test' => $test]) ?>
<div class="cols cols-wide">
  <section class="card">
    <?php if (!$client): ?>
      <form method="get" class="stack">
        <label class="f"><span>Cliente</span>
          <select name="cliente" required onchange="this.form.submit()">
            <option value="">Elegí un cliente…</option>
            <?php foreach ($clients as $cl): ?><option value="<?= $cl['id'] ?>"><?= e($cl['name']) ?> · <?= e($cl['email']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <p class="muted small">Aparecen los clientes que tienen email cargado.</p>
      </form>
    <?php else: ?>
      <form method="get" class="mail-tpl">
        <input type="hidden" name="cliente" value="<?= $client['id'] ?>">
        <?php if ($back): ?><input type="hidden" name="back" value="<?= e($back) ?>"><?php endif; ?>
        <label class="f"><span>Plantilla</span>
          <select name="plantilla" onchange="this.form.submit()">
            <option value="">Sin plantilla</option>
            <?php foreach ($templates as $t): ?><option value="<?= $t['id'] ?>" <?= $tpl && (int)$tpl['id'] === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <?php if ($clientQuotes): ?>
        <label class="f"><span>Presupuesto</span>
          <select name="presupuesto" onchange="this.form.submit()">
            <option value="">Ninguno</option>
            <?php foreach ($clientQuotes as $cq): ?><option value="<?= $cq['id'] ?>" <?= $quote && (int)$quote['id'] === (int)$cq['id'] ? 'selected' : '' ?>><?= e($cq['number']) ?> · <?= e(mb_strimwidth($cq['title'], 0, 40, '…')) ?></option><?php endforeach; ?>
          </select>
        </label>
        <?php endif; ?>
        <noscript><button class="b">Aplicar</button></noscript>
      </form>
      <form method="post" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="cliente" value="<?= $client['id'] ?>">
        <?php if ($quote): ?><input type="hidden" name="presupuesto" value="<?= $quote['id'] ?>"><?php endif; ?>
        <?php if ($tpl): ?><input type="hidden" name="template_id" value="<?= $tpl['id'] ?>"><?php endif; ?>
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <label class="f"><span>Para</span><input type="email" name="to" value="<?= e($client['email'] ?? '') ?>" required></label>
        <label class="f"><span>Asunto</span><input name="subject" value="<?= e($subject) ?>" required maxlength="200"></label>
        <label class="f"><span>Mensaje</span><textarea name="body" rows="14" required><?= e($body) ?></textarea></label>
        <div class="form-foot">
          <a class="b" href="<?= url($back) ?>">Cancelar</a>
          <button class="b b-primary"><?= icon('send', 16) ?> <?= $test ? 'Enviar de prueba' : 'Enviar' ?></button>
        </div>
      </form>
    <?php endif; ?>
  </section>
  <aside class="card">
    <header class="card-h"><h2>Datos que se completan solos</h2></header>
    <p class="muted small">Escribilos entre llaves en el asunto o el mensaje.</p>
    <ul class="mail-vars">
      <?php foreach (MAIL_VARS as $k => $l): ?><li><code><?= e($k) ?></code><span><?= e($l) ?></span></li><?php endforeach; ?>
    </ul>
    <?php if ($quote): ?><p class="muted small">Si el mensaje no incluye el link, el correo suma un botón para ver el presupuesto <?= e($quote['number']) ?>.</p><?php endif; ?>
  </aside>
</div>
