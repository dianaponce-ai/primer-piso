<header class="ph">
  <div><p class="eyebrow">Precios</p><h1>Catálogo</h1></div>
  <div class="ph-act"><button class="b b-primary" data-open="newprod"><?= icon('plus', 16) ?> Producto</button></div>
</header>
<form class="filters" method="get">
  <div class="seg-f"><?php foreach ($cats as $k): ?><a href="?cat=<?= rawurlencode($k) ?>" class="<?= $cat === $k && input('q') === '' ? 'on' : '' ?>"><?= e($k) ?></a><?php endforeach; ?></div>
  <div class="filters-r"><label class="search-f"><?= icon('search', 16) ?><input name="q" value="<?= e(input('q')) ?>" placeholder="Buscar producto"></label></div>
</form>
<form method="post" class="card card-flush">
  <?= csrf_field() ?><input type="hidden" name="cat" value="<?= e($cat) ?>">
  <table class="tbl tbl-stack">
    <thead><tr><th></th><th>Producto</th><th>Línea</th><th>Unidad</th><th>Moneda</th><th class="r">Precio</th><th>Activo</th></tr></thead>
    <tbody>
    <?php $line = null; foreach ($list as $p): ?>
      <tr>
        <td class="sw-td"><?php if ($p['image']): ?><img src="<?= e(media($p['image'], 120)) ?>" alt="" loading="lazy" width="40" height="40"><?php endif; ?></td>
        <td data-l="Producto"><b><?= e($p['name']) ?></b></td>
        <td data-l="Línea" class="muted"><?= e($p['line']) ?></td>
        <td data-l="Unidad"><select name="p[<?= $p['id'] ?>][unit]" aria-label="Unidad"><?php foreach (UNITS as $k => $l): ?><option value="<?= e($k) ?>" <?= $p['unit'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
        <td data-l="Moneda"><select name="p[<?= $p['id'] ?>][currency]" aria-label="Moneda"><option <?= $p['currency'] === 'ARS' ? 'selected' : '' ?>>ARS</option><option <?= $p['currency'] === 'USD' ? 'selected' : '' ?>>USD</option></select></td>
        <td data-l="Precio" class="r"><input class="in-price" name="p[<?= $p['id'] ?>][price]" value="<?= e(rtrim(rtrim(number_format((float)$p['price'], 2, '.', ''), '0'), '.')) ?>" inputmode="decimal" aria-label="Precio"></td>
        <td data-l="Activo"><input type="checkbox" name="p[<?= $p['id'] ?>][active]" value="1" <?= $p['active'] ? 'checked' : '' ?> aria-label="Activo"></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="form-foot pad"><span class="muted small">Los precios cargados se usan como sugerencia al armar presupuestos.</span><button class="b b-primary">Guardar precios</button></div>
</form>

<dialog class="modal" id="newprod">
  <form method="post" class="stack">
    <?= csrf_field() ?><input type="hidden" name="add" value="1">
    <header class="card-h"><h2>Nuevo producto</h2><button type="button" class="ic-btn" data-close aria-label="Cerrar"><?= icon('x', 18) ?></button></header>
    <label class="f"><span>Nombre</span><input name="name" required></label>
    <div class="grid2"><label class="f"><span>Categoría</span><input name="category" list="cats" value="<?= e($cat) ?>"></label><label class="f"><span>Línea</span><input name="line"></label></div>
    <datalist id="cats"><?php foreach ($cats as $k): ?><option value="<?= e($k) ?>"><?php endforeach; ?><option value="Servicios"></datalist>
    <div class="grid3"><label class="f"><span>Unidad</span><select name="unit"><?php foreach (UNITS as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label><label class="f"><span>Moneda</span><select name="currency"><option>ARS</option><option>USD</option></select></label><label class="f"><span>Precio</span><input name="price" inputmode="decimal"></label></div>
    <div class="form-foot"><button type="button" class="b" data-close>Cancelar</button><button class="b b-primary">Agregar</button></div>
  </form>
</dialog>
