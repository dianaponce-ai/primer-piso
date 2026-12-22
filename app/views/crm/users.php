<header class="ph"><div><p class="eyebrow">Configuraciones</p><h1>Usuarios</h1></div></header>
<div class="cols cols-wide">
  <section class="card">
    <header class="card-h"><h2>Equipo</h2><span class="muted small"><?= count(array_filter($users, fn($u) => $u['active'])) ?> activos</span></header>
    <div class="u-list">
      <?php foreach ($users as $u): $self = (int)$u['id'] === (int)$me['id']; ?>
        <div class="u-row<?= $u['active'] ? '' : ' off' ?>">
          <span class="av av-s"><?= e(iniciales($u['name'])) ?></span>
          <div><b><?= e($u['name']) ?><?= $self ? ' <small class="muted">· vos</small>' : '' ?></b><small class="muted"><?= e($u['email']) ?><?= $u['last_login_at'] ? ' · ' . e(hace($u['last_login_at'])) : '' ?></small></div>
          <?php if ($self): ?>
            <span class="role-tag<?= $u['role'] === 'admin' ? ' admin' : '' ?>"><?= e(ROLES[$u['role']] ?? $u['role']) ?></span><span></span>
          <?php else: ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="role"><input type="hidden" name="id" value="<?= $u['id'] ?>">
              <select name="role" aria-label="Rol de <?= e($u['name']) ?>" onchange="this.form.submit()"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            </form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="b b-sm"><?= $u['active'] ? 'Desactivar' : 'Activar' ?></button></form>
          <?php endif; ?>
          <details class="u-clave">
            <summary><?= icon('edit', 14) ?> Cambiar clave</summary>
            <?php if ($self): ?>
              <p class="muted small">Tu clave se cambia en <a href="<?= url('crm/cuenta') ?>">Mi cuenta</a>.</p>
            <?php else: ?>
              <form method="post" class="log-row"><?= csrf_field() ?><input type="hidden" name="act" value="pass"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                <input type="password" name="password" minlength="10" required autocomplete="new-password" placeholder="Nueva clave (mínimo 10 caracteres)" aria-label="Nueva clave de <?= e($u['name']) ?>">
                <button class="b b-sm">Guardar clave</button>
              </form>
            <?php endif; ?>
          </details>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <div>
    <form method="post" class="card stack">
      <?= csrf_field() ?><input type="hidden" name="act" value="add">
      <header class="card-h"><h2>Nuevo usuario</h2></header>
      <label class="f"><span>Nombre</span><input name="name" required></label>
      <label class="f"><span>Email</span><input type="email" name="email" required></label>
      <label class="f"><span>Contraseña inicial</span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
      <label class="f"><span>Rol</span><select name="role"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
      <div class="form-foot"><button class="b b-primary">Agregar usuario</button></div>
    </form>
    <section class="card">
      <header class="card-h"><h2>Roles</h2></header>
      <ul class="users">
        <li><span class="role-tag">Ventas</span><div><small>Consultas, clientes, presupuestos, seguimientos y catálogo.</small></div></li>
        <li><span class="role-tag admin">Administración</span><div><small>Todo lo de Ventas, más usuarios, ajustes de presupuestos, avisos, medición e imágenes.</small></div></li>
      </ul>
    </section>
  </div>
</div>
