<header class="ph">
  <div><p class="eyebrow"><a href="<?= url('crm/correo') ?>">Correo</a></p><h1>Plantillas de correo</h1></div>
  <div class="ph-act"><a class="b b-primary" href="?nueva=1#editor"><?= icon('plus', 16) ?> Nueva plantilla</a></div>
</header>
<div class="cols cols-wide">
  <div>
    <section class="card card-flush">
      <?php if (!$templates): ?><p class="empty">No hay plantillas.</p><?php else: ?>
      <ul class="tpl-list">
        <?php foreach ($templates as $t): ?>
        <li>
          <div><b><?= e($t['name']) ?></b><small class="muted"><?= e($t['subject']) ?></small></div>
          <div class="tpl-act">
            <a class="b b-sm" href="?editar=<?= $t['id'] ?>#editor"><?= icon('edit', 14) ?> Editar</a>
            <form method="post" onsubmit="return confirm('¿Eliminar la plantilla <?= e(addslashes($t['name'])) ?>?')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="b b-sm b-ghost-danger" aria-label="Eliminar"><?= icon('x', 14) ?></button></form>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
    <?php if ($edit || $nueva): ?>
    <section class="card" id="editor">
      <header class="card-h"><h2><?= $edit ? 'Editar plantilla' : 'Nueva plantilla' ?></h2></header>
      <form method="post" class="stack">
        <?= csrf_field() ?><input type="hidden" name="act" value="save"><?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
        <label class="f"><span>Nombre</span><input name="name" value="<?= e($edit['name'] ?? '') ?>" required maxlength="120"></label>
        <label class="f"><span>Asunto</span><input name="subject" value="<?= e($edit['subject'] ?? '') ?>" required maxlength="200"></label>
        <label class="f"><span>Mensaje</span><textarea name="body" rows="12" required><?= e($edit['body'] ?? '') ?></textarea></label>
        <div class="form-foot"><a class="b" href="<?= url('crm/correo/plantillas') ?>">Cancelar</a><button class="b b-primary">Guardar</button></div>
      </form>
    </section>
    <?php endif; ?>
  </div>
  <aside>
    <?php if ($isAdmin): ?>
    <section class="card" id="modo">
      <header class="card-h"><h2>Envío</h2></header>
      <form method="post" class="stack">
        <?= csrf_field() ?><input type="hidden" name="act" value="modo">
        <label class="radio-row"><input type="radio" name="modo" value="prueba" <?= $test ? 'checked' : '' ?>><span><b>Modo prueba</b><small class="muted">Cada correo le llega a quien lo escribe.</small></span></label>
        <label class="radio-row"><input type="radio" name="modo" value="real" <?= $test ? '' : 'checked' ?>><span><b>A los clientes</b><small class="muted">Los correos llegan al email de cada cliente.</small></span></label>
        <div class="form-foot"><button class="b">Guardar</button></div>
      </form>
    </section>
    <?php endif; ?>
    <section class="card">
      <header class="card-h"><h2>Datos que se completan solos</h2></header>
      <ul class="mail-vars">
        <?php foreach (MAIL_VARS as $k => $l): ?><li><code><?= e($k) ?></code><span><?= e($l) ?></span></li><?php endforeach; ?>
      </ul>
    </section>
  </aside>
</div>
