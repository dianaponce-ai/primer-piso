<?php
$isAdmin = ($me['role'] ?? '') === 'admin';
$items = [
    'tablero' => ['crm', 'Tablero', 'home'],
    'consultas' => ['crm/consultas', 'Consultas', 'mail'],
    'clientes' => ['crm/clientes', 'Clientes', 'users'],
    'presupuestos' => ['crm/presupuestos', 'Presupuestos', 'doc'],
    'seguimientos' => ['crm/seguimientos', 'Seguimientos', 'cal'],
    'correo' => ['crm/correo', 'Correo', 'send'],
    'plantillas' => ['crm/correo/plantillas', 'Plantillas de correo', 'doc'],
    'catalogo' => ['crm/catalogo', 'Catálogo', 'box'],
];
$conf = $isAdmin ? [
    'usuarios' => ['crm/usuarios', 'Usuarios', 'users'],
    'ajustes' => ['crm/ajustes', 'Presupuestos y avisos', 'gear'],
    'medicion' => ['crm/medicion', 'Medición', 'chart'],
    'cuenta' => ['crm/cuenta', 'Mi cuenta', 'eye'],
] : ['cuenta' => ['crm/cuenta', 'Mi cuenta', 'eye']];
$fl = flash();
?><!doctype html>
<html lang="es-AR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · CRM Primer Piso</title>
<link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/crm.css') ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta name="base" content="<?= e(base_path()) ?>">
</head>
<body>
<div class="app">
  <aside class="side" id="side">
    <a class="side-brand" href="<?= url('crm') ?>"><img src="<?= asset('img/logo-blanco.png') ?>" alt="Primer Piso" width="150"><span>CRM</span></a>
    <form class="side-search" action="<?= url('crm/buscar') ?>" method="get" role="search">
      <?= icon('search', 16) ?><input name="q" placeholder="Buscar cliente o presupuesto" aria-label="Buscar" value="<?= e($_GET['q'] ?? '') ?>">
    </form>
    <a class="side-new" href="<?= url('crm/presupuestos/nuevo') ?>"><?= icon('plus', 16) ?> Nuevo presupuesto</a>
    <nav class="side-nav" aria-label="CRM">
      <p class="side-g">CRM</p>
      <?php foreach ($items as $k => [$href, $label, $ic]): ?>
        <a href="<?= url($href) ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span>
          <?php if ($k === 'consultas' && $badges['consultas']): ?><b class="badge"><?= $badges['consultas'] ?></b><?php endif; ?>
          <?php if ($k === 'seguimientos' && $badges['seguimientos']): ?><b class="badge badge-a"><?= $badges['seguimientos'] ?></b><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <p class="side-g">Configuraciones</p>
      <?php foreach ($conf as $k => [$href, $label, $ic]): ?>
        <a href="<?= url($href) ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="<?= url() ?>" target="_blank" rel="noopener"><?= icon('link') ?><span>Ver sitio</span></a>
      <div class="me"><span class="av"><?= e(iniciales($me['name'] ?? '')) ?></span><div><b><?= e($me['name'] ?? '') ?></b><small><?= e(ROLES[$me['role'] ?? 'vendedor'] ?? '') ?></small></div><a href="<?= url('crm/salir') ?>" title="Salir" aria-label="Salir"><?= icon('out', 18) ?></a></div>
    </div>
  </aside>
  <div class="main">
    <header class="mbar"><button class="mbar-btn" id="menu" aria-label="Menú"><?= icon('menu', 22) ?></button><img src="<?= asset('img/logo.png') ?>" alt="Primer Piso" width="130"><a class="mbar-btn" href="<?= url('crm/presupuestos/nuevo') ?>" aria-label="Nuevo presupuesto"><?= icon('plus', 22) ?></a></header>
    <?php if ($fl): ?><div class="toast toast-<?= e($fl[1]) ?>" role="status"><?= icon($fl[1] === 'err' ? 'x' : 'check', 16) ?> <?= e($fl[0]) ?></div><?php endif; ?>
    <main class="content"><?= $_content ?></main>
  </div>
</div>
<script src="<?= asset('js/crm.js') ?>" defer></script>
</body>
</html>
