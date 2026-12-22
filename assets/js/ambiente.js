/* Primer Piso — simulador de materiales sobre foto real */
const { crearRender, ZONAS } = await import('./render.js' + new URL(import.meta.url).search);

const $ = s => document.querySelector(s);
const PP = window.PP || {};
const cv = $('#lienzo');
if (cv && PP.amb) iniciar();

function iniciar() {
  const cat = PP.cat, A = PP.amb;
  const prod = id => PP.prods?.[id];
  const ini = A.inicio && prod(A.inicio) && A.pisos.includes(prod(A.inicio).lid) ? A.inicio : cat[A.pisos[0]].items[0].id;
  const estado = { sup: 'piso', piso: ini, pared: null };
  const carga = $('#amb-carga');
  let R = null;

  const foto = new Image();
  foto.crossOrigin = 'anonymous';
  foto.onload = () => {
    try { R = crearRender(cv, foto, ZONAS); } catch (_) { R = null; }
    if (!R) { carga.textContent = 'Tu navegador no muestra el simulador. Podés ver todas las opciones en el catálogo.'; return; }
    new ResizeObserver(() => R.dibujar()).observe(cv);
    R.hora(+hora.value);
    aplicar();
  };
  foto.onerror = () => { carga.textContent = 'No pudimos cargar la foto del ambiente.'; };
  foto.src = cv.dataset.foto;

  const aplicar = async () => {
    if (!R) return;
    const p = prod(estado.piso), w = estado.pared && prod(estado.pared);
    await Promise.all([p ? R.piso(p.g) : null, w ? R.pared(w.g) : null]);
    if (!w) R.quitar('w');
    carga.hidden = true;
  };

  // Hora del día
  const hora = $('#hora');
  const rotulo = h => {
    const hh = Math.floor(h), mm = Math.round((h - hh) * 60);
    $('#hora-t').textContent = String(hh).padStart(2, '0') + ':' + String(mm).padStart(2, '0');
    $('#hora-n').textContent = h < 12 ? 'Mañana' : h < 19 ? 'Tarde' : 'Noche';
  };
  hora.addEventListener('input', () => { rotulo(+hora.value); R?.hora(+hora.value); });
  rotulo(+hora.value);

  // Opciones
  const tira = $('#tira'), sp = $('#linea-piso'), sw = $('#linea-pared');
  if (prod(ini)) sp.value = prod(ini).lid;
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const pintarTira = () => {
    const lid = estado.sup === 'piso' ? sp.value : sw.value;
    const sel = estado[estado.sup];
    let html = estado.sup === 'pared' ? `<button type="button" class="op op-o${sel ? '' : ' on'}" data-op="" aria-pressed="${!sel}"><i></i><span>Pintura original</span></button>` : '';
    html += cat[lid].items.map(it => `<button type="button" class="op${it.id === sel ? ' on' : ''}" data-op="${esc(it.id)}" aria-pressed="${it.id === sel}"><img src="${esc(it.t)}" alt="" loading="lazy"><span>${esc(it.n)}</span></button>`).join('');
    tira.innerHTML = html;
  };
  const resumen = () => {
    const p = prod(estado.piso), w = estado.pared && prod(estado.pared);
    $('#amb-sel').innerHTML = `<b>Piso</b> ${esc(p.linea)} · ${esc(p.n)}<br><b>Pared</b> ${w ? esc(w.linea) + ' · ' + esc(w.n) : 'Pintura original'}`;
    const txt = 'Hola! Probé en el simulador de la web esta combinación y quiero asesorarme: piso ' + p.linea + ' · ' + p.n + (w ? ', pared ' + w.linea + ' · ' + w.n : '') + '.';
    $('#amb-wa').href = 'https://wa.me/' + PP.wa + '?text=' + encodeURIComponent(txt);
    const ids = [estado.piso, estado.pared].filter(Boolean);
    const ya = PP.muestras && ids.every(id => PP.muestras.tiene(id));
    $('#amb-guardar span').textContent = ya ? 'Guardadas en tus muestras' : 'Guardar muestras';
  };
  const actualizar = () => { pintarTira(); resumen(); aplicar(); };
  document.querySelectorAll('[data-sup]').forEach(b => b.addEventListener('click', () => {
    estado.sup = b.dataset.sup;
    document.querySelectorAll('[data-sup]').forEach(x => x.setAttribute('aria-pressed', x === b));
    sp.hidden = estado.sup !== 'piso'; sw.hidden = estado.sup !== 'pared';
    pintarTira();
  }));
  sp.addEventListener('change', () => { estado.piso = cat[sp.value].items[0].id; actualizar(); });
  sw.addEventListener('change', () => { estado.pared = cat[sw.value].items[0].id; actualizar(); });
  tira.addEventListener('click', e => { const b = e.target.closest('[data-op]'); if (b) { estado[estado.sup] = b.dataset.op || null; actualizar(); } });
  $('#amb-guardar').addEventListener('click', () => { PP.muestras?.agregar([estado.piso, estado.pared].filter(Boolean)); resumen(); });

  const poner = id => {
    const p = prod(id); if (!p) return;
    const esPiso = A.pisos.includes(p.lid);
    if (!esPiso && !A.paredes.includes(p.lid)) return;
    estado.sup = esPiso ? 'piso' : 'pared';
    estado[estado.sup] = id;
    (esPiso ? sp : sw).value = p.lid;
    document.querySelector(`[data-sup="${estado.sup}"]`)?.click();
    actualizar();
  };
  window.PPambiente = { poner };

  let pedido = null;
  try { pedido = sessionStorage.getItem('pp_ver'); sessionStorage.removeItem('pp_ver'); } catch (_) {}
  if (pedido && prod(pedido)) poner(pedido); else actualizar();
}
