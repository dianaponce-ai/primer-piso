<header class="ph"><div><p class="eyebrow">Configuraciones</p><h1>Mi cuenta</h1></div></header>
<div class="cols">
  <section class="card">
    <header class="card-h"><h2>Datos</h2><span class="role-tag<?= $me['role'] === 'admin' ? ' admin' : '' ?>"><?= e(ROLES[$me['role']] ?? '') ?></span></header>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="act" value="datos">
      <label class="f"><span>Nombre</span><input name="name" value="<?= e($me['name']) ?>" required></label>
      <label class="f"><span>Email</span><input value="<?= e($me['email']) ?>" disabled></label>
      <div class="form-foot"><button class="b">Guardar</button></div>
    </form>
  </section>
  <section class="card">
    <header class="card-h"><h2>Contraseña</h2></header>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="act" value="password">
      <label class="f"><span>Nueva contraseña</span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
      <div class="form-foot"><button class="b">Cambiar contraseña</button></div>
    </form>
  </section>
</div>
