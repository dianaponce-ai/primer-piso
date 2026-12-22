<?php
$tiles = [
  ['Piso interior', 'Piso interior', $c['categorias']['pisos']['img']],
  ['Deck o exterior', 'Deck o exterior', $c['categorias']['exteriores']['img']],
  ['Revestimiento de pared', 'Pared', $c['categorias']['revestimientos']['img']],
  ['Escalera a medida', 'Escalera', $c['escaleras']['img']],
];
$donde = ['Casa', 'Departamento', 'Local u oficina', 'Obra en construcción'];
?>
<section class="cot" id="cotizar" aria-labelledby="cot-t">
  <div class="wrap">
    <header class="cot-h">
      <h2 id="cot-t">Armá tu consulta en un minuto</h2>
      <p>Tocá lo que necesitás y te llega una respuesta con opciones y precio para tu espacio.</p>
    </header>
    <form id="cot-f" novalidate>
      <fieldset>
        <legend>¿Qué querés renovar?</legend>
        <div class="tiles">
          <?php foreach ($tiles as [$v, $l, $img]): ?>
            <label class="tile"><input type="radio" name="que" value="<?= e($v) ?>"><img src="<?= e(media($img, 500)) ?>" alt="" loading="lazy"><span><?= e($l) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <fieldset>
        <legend>¿Dónde es?</legend>
        <div class="chips">
          <?php foreach ($donde as $d): ?><label class="chip"><input type="radio" name="donde" value="<?= e($d) ?>"><span><?= e($d) ?></span></label><?php endforeach; ?>
        </div>
      </fieldset>
      <fieldset>
        <legend>¿Cuántos metros, más o menos?</legend>
        <div class="metros">
          <div class="plano" id="plano" aria-hidden="true"></div>
          <div class="met-r">
            <output id="m2-t">40 m²</output>
            <input type="range" id="m2" name="m2" min="5" max="300" step="5" value="40" aria-label="Metros cuadrados aproximados">
            <label class="chk"><input type="checkbox" id="m2-no" name="m2_no" value="1"> Todavía no sé</label>
          </div>
        </div>
      </fieldset>
      <fieldset>
        <legend>¿Algo más para contarnos?</legend>
        <div class="datos">
          <label>Tu nombre<input id="c-nombre" name="nombre" autocomplete="name"></label>
          <label>Tu WhatsApp o email<input id="c-contacto" name="contacto" autocomplete="tel"></label>
          <label class="full">Comentario (opcional)<input id="c-msg" name="mensaje" placeholder="Plazos, estilo, piso actual"></label>
          <label class="chk full"><input type="checkbox" id="c-pro" name="pro" value="1"> Soy arquitecto, diseñador o constructor</label>
          <input type="text" name="sitio_web" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        </div>
      </fieldset>
      <div class="fin">
        <p id="resumen" aria-live="polite"></p>
        <div class="actions">
          <a class="btn btn-wa" id="cot-wa" target="_blank" rel="noopener" data-ev="generate_lead" href="<?= e(wa_link()) ?>"><?= icon('wa') ?><span>Enviar por WhatsApp</span></a>
          <button class="btn btn-line" id="cot-mail" type="submit"><?= icon('mail') ?><span>Enviar por email</span></button>
        </div>
        <p class="cot-err" id="cot-err" role="alert" hidden></p>
      </div>
    </form>
  </div>
</section>
