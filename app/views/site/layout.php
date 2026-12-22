<?php
$E = $c['empresa'];
$gtm = setting('gtm_id') ?: cfg('tracking.gtm_id');
$pixel = setting('meta_pixel_id') ?: cfg('tracking.meta_pixel_id');
$appUrl = rtrim((string)cfg('app_url', 'https://primerpiso.ar'), '/');
$canon = $appUrl . '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '', '/');
$menu = [
    'pisos' => ['categoria/pisos', 'Pisos'],
    'exteriores' => ['categoria/exteriores', 'Exteriores'],
    'revestimientos' => ['categoria/revestimientos', 'Revestimientos'],
    'obras' => ['obras', 'Obras'],
    'showroom' => ['showroom', 'Showroom'],
    'nosotros' => ['nosotros', 'Nosotros'],
    'contacto' => ['contacto', 'Contacto'],
];
?><!doctype html>
<html lang="es-AR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($canon) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:image" content="<?= e(media('ap9kHhtfWpRJE4vORxYeA2yw0.png', 1200)) ?>">
<meta property="og:locale" content="es_AR">
<meta name="theme-color" content="#2E382F">
<link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500&family=Inter:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'HomeAndConstructionBusiness', 'name' => 'Primer Piso',
    'url' => $appUrl, 'image' => media('ap9kHhtfWpRJE4vORxYeA2yw0.png', 1200), 'telephone' => $E['telefono'], 'email' => $E['email'],
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $E['direccion'], 'addressLocality' => 'Núñez, Ciudad Autónoma de Buenos Aires', 'addressCountry' => 'AR'],
    'openingHoursSpecification' => [
        ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday','Tuesday','Wednesday','Thursday','Friday'], 'opens' => '09:00', 'closes' => '18:00'],
        ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Saturday', 'opens' => '09:00', 'closes' => '13:00'],
    ],
    'sameAs' => [$E['instagram']],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php if ($gtm): ?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= e($gtm) ?>');</script>
<?php endif; ?>
<?php if ($pixel): ?>
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= e($pixel) ?>');fbq('track','PageView');</script>
<?php endif; ?>
</head>
<body class="pg-<?= e($nav ?: 'x') ?>">
<?php if ($gtm): ?><noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e($gtm) ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript><?php endif; ?>

<div class="topbar">
  <div class="wrap topbar-in">
    <?php foreach ($c['pilares'] as $p): ?><span><?= icon('check', 14) ?><?= e($p['t']) ?></span><?php endforeach; ?>
  </div>
</div>

<header class="hd" id="hd">
  <div class="wrap hd-in">
    <a class="brand" href="<?= url() ?>" aria-label="Primer Piso, inicio"><img src="<?= asset('img/logo.png') ?>" alt="Primer Piso" width="200" height="38"></a>
    <nav class="nav" id="nav" aria-label="Principal">
      <?php foreach ($menu as $k => [$href, $label]): ?>
        <a href="<?= url($href) ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a class="nav-pro" href="<?= url('profesionales') ?>"<?= $nav === 'profesionales' ? ' aria-current="page"' : '' ?>>Profesionales</a>
    </nav>
    <a class="btn btn-wa hd-wa" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= icon('wa') ?><span>WhatsApp</span></a>
    <button class="burger" id="burger" aria-label="Abrir menú" aria-expanded="false" aria-controls="nav"><?= icon('menu', 24) ?></button>
  </div>
</header>

<main id="main">
<?= $_content ?>
</main>

<footer class="ft">
  <div class="wrap">
    <div class="ft-top">
      <div class="ft-brand">
        <img src="<?= asset('img/logo-blanco.png') ?>" alt="Primer Piso" width="210" height="40">
        <p><?= e($E['direccion']) ?><br><?= e($E['barrio']) ?> · <?= e($E['parking']) ?></p>
        <p class="ft-hours"><?= icon('clock', 16) ?> <?= e($E['horarios']) ?></p>
      </div>
      <div>
        <h4>Productos</h4>
        <a href="<?= url('categoria/pisos') ?>">Pisos</a>
        <a href="<?= url('categoria/exteriores') ?>">Exteriores</a>
        <a href="<?= url('categoria/revestimientos') ?>">Revestimientos de interior</a>
        <a href="<?= url('categoria/pisos#escaleras') ?>">Escaleras a medida</a>
      </div>
      <div>
        <h4>Primer Piso</h4>
        <a href="<?= url('nosotros') ?>">Nosotros</a>
        <a href="<?= url('obras') ?>">Obras</a>
        <a href="<?= url('showroom') ?>">Showroom</a>
        <a href="<?= url('profesionales') ?>">Profesionales</a>
        <a href="<?= url('preguntas-frecuentes') ?>">Preguntas frecuentes</a>
      </div>
      <div>
        <h4>Contacto</h4>
        <a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" data-ev="whatsapp_click"><?= e($E['whatsapp_txt']) ?></a>
        <a href="tel:+541148964896"><?= e($E['telefono']) ?></a>
        <a href="mailto:<?= e($E['email']) ?>"><?= e($E['email']) ?></a>
        <a href="<?= e($E['instagram']) ?>" target="_blank" rel="noopener">Instagram</a>
      </div>
    </div>
    <div class="ft-bot">
      <span>© <?= date('Y') ?> Primer Piso</span>
      <span>Desarrollado por <a href="https://nifty-agency.com" target="_blank" rel="noopener">Nifty Agency</a></span>
    </div>
  </div>
</footer>

<a class="wa-float" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" aria-label="Escribinos por WhatsApp" data-ev="whatsapp_click"><?= icon('wa', 26) ?></a>

<div class="lb" id="lb" hidden>
  <button class="lb-x" aria-label="Cerrar"><?= icon('x', 26) ?></button>
  <button class="lb-prev" aria-label="Anterior"><?= icon('arrow', 26) ?></button>
  <figure><img alt=""><figcaption></figcaption></figure>
  <button class="lb-next" aria-label="Siguiente"><?= icon('arrow', 26) ?></button>
</div>

<script src="<?= asset('js/site.js') ?>" defer></script>
</body>
</html>
