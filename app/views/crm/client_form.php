<?php $v = fn($k) => e($c[$k] ?? ''); ?>
<header class="ph">
  <div><p class="eyebrow"><a href="<?= url('crm/clientes') ?>">Clientes</a></p><h1><?= $id ? e($c['name']) : 'Nuevo cliente' ?></h1></div>
</header>
<form method="post" class="card form-card">
  <?= csrf_field() ?>
  <fieldset class="chips chips-l"><legend class="lbl">Tipo</legend>
    <?php foreach (CLIENT_TYPES as $k => $l): ?><label><input type="radio" name="type" value="<?= e($k) ?>" <?= ($c['type'] ?? 'particular') === $k ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?>
  </fieldset>
  <div class="grid2">
    <label class="f<?= isset($errors['name']) ? ' err' : '' ?>"><span>Nombre y apellido</span><input name="name" required value="<?= $v('name') ?>" autofocus><?php if (isset($errors['name'])): ?><em><?= e($errors['name']) ?></em><?php endif; ?></label>
    <label class="f"><span>Empresa o estudio</span><input name="company" value="<?= $v('company') ?>"></label>
    <label class="f<?= isset($errors['email']) ? ' err' : '' ?>"><span>Email</span><input type="email" name="email" value="<?= $v('email') ?>"><?php if (isset($errors['email'])): ?><em><?= e($errors['email']) ?></em><?php endif; ?></label>
    <label class="f"><span>Teléfono / WhatsApp</span><input type="tel" name="phone" value="<?= $v('phone') ?>" placeholder="+54 9 11 …"></label>
    <label class="f"><span>Dirección</span><input name="address" value="<?= $v('address') ?>"></label>
    <label class="f"><span>Localidad</span><input name="city" value="<?= $v('city') ?>"></label>
    <label class="f"><span>CUIT</span><input name="cuit" value="<?= $v('cuit') ?>"></label>
    <label class="f"><span>Origen</span><select name="source"><option value="">—</option><?php foreach (CLIENT_SOURCES as $k => $l): ?><option value="<?= e($k) ?>" <?= ($c['source'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="f"><span>Etapa</span><select name="stage"><?php foreach (CLIENT_STAGES as $k => $l): ?><option value="<?= e($k) ?>" <?= ($c['stage'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="f"><span>Responsable</span><select name="owner_id"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($c['owner_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></label>
  </div>
  <label class="f"><span>Notas internas</span><textarea name="notes" rows="4" placeholder="Preferencias, medidas, contexto de la obra…"><?= $v('notes') ?></textarea></label>
  <div class="form-foot">
    <a class="b" href="<?= url($id ? 'crm/clientes/' . $id : 'crm/clientes') ?>">Cancelar</a>
    <button class="b b-primary" type="submit">Guardar ficha</button>
  </div>
</form>
