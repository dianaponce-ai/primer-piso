<!doctype html>
<html lang="es-AR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Ingresar · CRM Primer Piso</title>
<link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/crm.css') ?>">
</head>
<body class="login">
  <div class="login-art" aria-hidden="true">
    <img src="<?= e(media('X99kGVxsh2Hk1TMR2LwKBoUzsHU.webp', 1600)) ?>" alt="">
    <div class="login-cap"><span>Showroom Núñez</span><span>Av. del Libertador 6600</span></div>
  </div>
  <div class="login-box">
    <img src="<?= asset('img/logo.png') ?>" alt="Primer Piso" width="220">
    <h1>CRM</h1>
    <p class="muted">Clientes, presupuestos y seguimientos.</p>
    <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label class="f"><span>Email</span><input type="email" name="email" required autocomplete="username" value="<?= e($email) ?>" autofocus></label>
      <label class="f"><span>Contraseña</span><input type="password" name="password" required autocomplete="current-password"></label>
      <button class="b b-primary b-lg" type="submit">Ingresar</button>
    </form>
  </div>
</body>
</html>
