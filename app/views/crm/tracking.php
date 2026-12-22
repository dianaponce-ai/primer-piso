<header class="ph"><div><p class="eyebrow">Configuraciones</p><h1>Medición</h1></div></header>
<?php if (!$on): ?><div class="mail-mode"><?= icon('eye', 16) ?><p><b>Los códigos están apagados en este sitio.</b> Cargalos acá y activalos cuando el sitio esté publicado, así las visitas de prueba no se suman a las métricas.</p></div><?php endif; ?>
<div class="cols cols-wide">
  <section class="card">
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label class="f"><span>Google Tag Manager</span><input name="gtm_id" value="<?= e($ids['gtm']) ?>" placeholder="GTM-XXXXXXX" autocomplete="off"></label>
      <label class="f"><span>Google Analytics 4</span><input name="ga4_id" value="<?= e($ids['ga4']) ?>" placeholder="G-XXXXXXXXXX" autocomplete="off"></label>
      <label class="f"><span>Píxel de Meta</span><input name="meta_pixel_id" value="<?= e($ids['pixel']) ?>" placeholder="ID numérico" inputmode="numeric" autocomplete="off"></label>
      <label class="radio-row"><input type="checkbox" name="tracking_on" value="1" <?= $on ? 'checked' : '' ?>><span><b>Activar en el sitio</b><small class="muted">Carga los códigos en todas las páginas públicas. El CRM nunca los carga.</small></span></label>
      <div class="form-foot"><button class="b b-primary">Guardar</button></div>
    </form>
  </section>
  <aside class="card">
    <header class="card-h"><h2>Cómo se usan</h2></header>
    <ul class="mail-vars">
      <li><code>GTM</code><span>El contenedor del sitio actual es GTM-WHLWD73B.</span></li>
      <li><code>GA4</code><span>Si Analytics ya está dentro de Tag Manager, dejalo vacío para no contar dos veces.</span></li>
      <li><code>Meta</code><span>El píxel registra las visitas para las campañas.</span></li>
    </ul>
  </aside>
</div>
