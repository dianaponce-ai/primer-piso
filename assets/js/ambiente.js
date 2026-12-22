/* Primer Piso — ambiente 3D: piso y pared del catálogo con la luz de cada hora */
import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js';

const $ = s => document.querySelector(s);
const PP = window.PP || {};
const cv = $('#lienzo');
if (cv && PP.amb) iniciar();

function iniciar() {
  const cat = PP.cat, A = PP.amb;
  const estado = { sup: 'piso', piso: cat[A.pisos[0]].items[0].id, pared: cat[A.paredes[0]].items[0].id };
  const prod = id => PP.prods?.[id];

  // Escena
  let renderer;
  try { renderer = new THREE.WebGLRenderer({ canvas: cv, antialias: true, preserveDrawingBuffer: true }); }
  catch (_) { $('#amb-carga').textContent = 'Tu navegador no muestra el ambiente 3D. Podés ver todas las opciones en el catálogo.'; return; }
  renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;

  const scene = new THREE.Scene();
  const cam = new THREE.PerspectiveCamera(42, 1, 0.1, 100);
  const W = 7, D = 5.4, H = 2.9;

  const mat = c => new THREE.MeshStandardMaterial({ color: c, roughness: .92 });
  const piso = new THREE.Mesh(new THREE.PlaneGeometry(W, D), new THREE.MeshStandardMaterial({ color: 0xc9a98a, roughness: .62 }));
  piso.rotation.x = -Math.PI / 2; piso.receiveShadow = true; scene.add(piso);

  const fondo = new THREE.Mesh(new THREE.PlaneGeometry(W, H), new THREE.MeshStandardMaterial({ color: 0xd8d3ca, roughness: .8 }));
  fondo.position.set(0, H / 2, -D / 2); fondo.receiveShadow = true; scene.add(fondo);

  const izq = new THREE.Mesh(new THREE.PlaneGeometry(D, H), mat(0xf1eee8));
  izq.rotation.y = Math.PI / 2; izq.position.set(-W / 2, H / 2, 0); izq.receiveShadow = true; scene.add(izq);

  // Pared derecha con ventanal
  const der = new THREE.Group();
  const vx = W / 2, vW = 2.6, vH = 2.1, vY = .35, vZ = -.4;
  const tramo = (w, h, z, y) => { const m = new THREE.Mesh(new THREE.PlaneGeometry(w, h), mat(0xf1eee8)); m.rotation.y = -Math.PI / 2; m.position.set(vx, y, z); m.receiveShadow = true; m.castShadow = true; der.add(m); };
  const z0 = -D / 2, z1 = vZ - vW / 2, z2 = vZ + vW / 2, z3 = D / 2;
  tramo(z1 - z0, H, (z0 + z1) / 2, H / 2);
  tramo(z3 - z2, H, (z2 + z3) / 2, H / 2);
  tramo(vW, vY, vZ, vY / 2);
  tramo(vW, H - vY - vH, vZ, vY + vH + (H - vY - vH) / 2);
  const marco = new THREE.MeshStandardMaterial({ color: 0x2e382f, roughness: .5, metalness: .2 });
  [[vW, .05, vZ, vY], [vW, .05, vZ, vY + vH], [.05, vH, z1, vY + vH / 2], [.05, vH, z2, vY + vH / 2], [.04, vH, vZ, vY + vH / 2]].forEach(([w, h, z, y]) => {
    const b = new THREE.Mesh(new THREE.BoxGeometry(.08, h, w), marco); b.position.set(vx, y, z); b.castShadow = true; der.add(b);
  });
  const cielo = new THREE.Mesh(new THREE.PlaneGeometry(vW, vH), new THREE.MeshBasicMaterial({ color: 0xcfe3f2 }));
  cielo.rotation.y = -Math.PI / 2; cielo.position.set(vx + .3, vY + vH / 2, vZ); der.add(cielo);
  scene.add(der);

  const techo = new THREE.Mesh(new THREE.PlaneGeometry(W, D), new THREE.MeshStandardMaterial({ color: 0xf6f4f0, roughness: 1, emissive: 0x9a958c, emissiveIntensity: .35 }));
  techo.rotation.x = Math.PI / 2; techo.position.y = H; scene.add(techo);

  // Zócalo
  const zoc = new THREE.MeshStandardMaterial({ color: 0xf4f2ee, roughness: .6 });
  const z1m = new THREE.Mesh(new THREE.BoxGeometry(W, .08, .02), zoc); z1m.position.set(0, .04, -D / 2 + .01); scene.add(z1m);
  const z2m = new THREE.Mesh(new THREE.BoxGeometry(.02, .08, D), zoc); z2m.position.set(-W / 2 + .01, .04, 0); scene.add(z2m);

  // Muebles simples, para dar escala
  const tela = new THREE.MeshStandardMaterial({ color: 0x8b8f84, roughness: 1 });
  const caja = (w, h, d, m, x, y, z) => { const b = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), m); b.position.set(x, y, z); b.castShadow = b.receiveShadow = true; scene.add(b); return b; };
  caja(2.3, .42, .9, tela, -.6, .21, -D / 2 + .65);
  caja(2.3, .45, .2, tela, -.6, .64, -D / 2 + .3);
  caja(.22, .55, .9, tela, -1.86, .3, -D / 2 + .65);
  caja(.22, .55, .9, tela, .66, .3, -D / 2 + .65);
  const roble = new THREE.MeshStandardMaterial({ color: 0x3a2d22, roughness: .5 });
  caja(1.1, .05, .6, roble, -.6, .36, -.6);
  [[-1.08, -.85], [-.12, -.85], [-1.08, -.35], [-.12, -.35]].forEach(([x, z]) => caja(.04, .34, .04, roble, x, .17, z));
  const maceta = new THREE.Mesh(new THREE.CylinderGeometry(.22, .17, .5, 24), new THREE.MeshStandardMaterial({ color: 0xe8e2d8, roughness: .8 }));
  maceta.position.set(-2.9, .25, -1.9); maceta.castShadow = true; scene.add(maceta);
  const hojas = new THREE.Mesh(new THREE.IcosahedronGeometry(.55, 1), new THREE.MeshStandardMaterial({ color: 0x4f6b3c, roughness: .9, flatShading: true }));
  hojas.position.set(-2.9, 1.05, -1.9); hojas.scale.set(1, 1.3, 1); hojas.castShadow = true; scene.add(hojas);

  // Luces
  const hemi = new THREE.HemisphereLight(0xdfe8f0, 0x8a7560, .5); scene.add(hemi);
  const amb = new THREE.AmbientLight(0xfff4e6, .5); scene.add(amb);
  const rebote = new THREE.PointLight(0xfff1e0, 2.2, 12, 1.4); rebote.position.set(2.6, 1.6, .8); scene.add(rebote);
  const sol = new THREE.DirectionalLight(0xffffff, 3);
  sol.castShadow = true; sol.shadow.mapSize.set(2048, 2048);
  Object.assign(sol.shadow.camera, { left: -6, right: 6, top: 6, bottom: -6, near: .5, far: 30 });
  sol.shadow.bias = -.0004; sol.shadow.normalBias = .02;
  sol.target.position.set(-1, 0, -.6); scene.add(sol, sol.target);
  const lampara = new THREE.PointLight(0xffc98a, 0, 9, 1.6); lampara.position.set(-.6, 2.55, -.4); lampara.castShadow = true; scene.add(lampara);
  const foco = new THREE.Mesh(new THREE.CylinderGeometry(.16, .22, .12, 24), new THREE.MeshStandardMaterial({ color: 0x2e382f, emissive: 0x000000 }));
  foco.position.set(-.6, H - .2, -.4); scene.add(foco);

  // Texturas
  const loader = new THREE.TextureLoader(); loader.setCrossOrigin('anonymous');
  const cache = {};
  const textura = (url, rx, ry) => new Promise(res => {
    const k = url + rx + ry;
    if (cache[k]) return res(cache[k]);
    loader.load(url, t => {
      t.colorSpace = THREE.SRGBColorSpace; t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.set(rx, ry);
      t.anisotropy = renderer.capabilities.getMaxAnisotropy(); cache[k] = t; res(t);
    }, undefined, () => res(null));
  });
  const aplicar = async () => {
    const p = prod(estado.piso), w = prod(estado.pared);
    const [tp, tw] = await Promise.all([p ? textura(p.g, 4.5, 3.5) : null, w ? textura(w.g, 2.2, 1) : null]);
    if (tp) { piso.material.map = tp; piso.material.color.set(0xffffff); piso.material.needsUpdate = true; }
    if (tw) { fondo.material.map = tw; fondo.material.color.set(0xffffff); fondo.material.needsUpdate = true; }
    $('#amb-carga').hidden = true;
    dibujar();
  };

  // Hora del día
  const hora = $('#hora');
  const lerp = (a, b, t) => a + (b - a) * t;
  const mezcla = (a, b, t) => new THREE.Color(a).lerp(new THREE.Color(b), t);
  const luz = h => {
    const dia = Math.max(0, Math.sin(Math.PI * (h - 6.5) / 13));
    const ang = Math.PI * (h - 6.5) / 13;
    sol.position.set(4 + Math.cos(ang) * 3, .6 + dia * 6, -.4 + Math.cos(ang) * -4);
    const tibia = 1 - dia;
    sol.color.copy(mezcla(0xfff6e8, 0xff9a52, Math.pow(tibia, 1.6)));
    sol.intensity = h > 20 ? 0 : lerp(.4, 3.4, Math.pow(dia, .7)) * (h > 19 ? (20 - h) : 1);
    const noche = h >= 19.5 ? Math.min(1, (h - 19.5) / 1.2) : h <= 7.6 ? (7.6 - h) / .6 : 0;
    hemi.intensity = lerp(.55, .12, noche) * lerp(.7, 1, dia);
    hemi.color.copy(mezcla(0xdfe8f0, 0x31405e, noche));
    lampara.intensity = noche * 14;
    amb.intensity = lerp(.55, .18, noche);
    rebote.intensity = lerp(.6, 2.4, dia) * (1 - noche);
    techo.material.emissiveIntensity = lerp(.35, .12, noche);
    foco.material.emissive.set(noche > .05 ? 0x6b5330 : 0x000000);
    cielo.material.color.copy(mezcla(mezcla(0xcfe3f2, 0xf2b68a, Math.pow(tibia, 2.2)), 0x1a2238, noche));
    scene.background = cielo.material.color.clone().multiplyScalar(.4);
    renderer.toneMappingExposure = lerp(1.05, .85, noche);
    const hh = Math.floor(h), mm = Math.round((h - hh) * 60);
    $('#hora-t').textContent = String(hh).padStart(2, '0') + ':' + String(mm).padStart(2, '0');
    $('#hora-n').textContent = h < 12 ? 'Mañana' : h < 19 ? 'Tarde' : 'Noche';
  };

  // Cámara con arrastre suave
  let giro = 0, objetivo = 0;
  const camara = () => {
    const r = 6.3, a = -.42 + giro;
    cam.position.set(Math.sin(a) * r * .55 + .6, 1.55, Math.cos(a) * r * .5 + .9);
    cam.lookAt(-.4, 1.0, -1.1);
  };
  let arrastre = null;
  cv.addEventListener('pointerdown', e => { arrastre = { x: e.clientX, g: objetivo }; cv.setPointerCapture(e.pointerId); });
  cv.addEventListener('pointermove', e => { if (arrastre) { objetivo = Math.max(-.5, Math.min(.5, arrastre.g - (e.clientX - arrastre.x) / 400)); animar(); } });
  addEventListener('pointerup', () => { arrastre = null; });

  const tam = () => {
    const w = cv.clientWidth, h = cv.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false); cam.aspect = w / h;
    cam.fov = w < 640 ? 58 : 42; cam.updateProjectionMatrix(); dibujar();
  };
  const dibujar = () => { camara(); renderer.render(scene, cam); };
  let raf = 0;
  const animar = () => {
    cancelAnimationFrame(raf);
    const paso = () => { giro += (objetivo - giro) * .14; dibujar(); if (Math.abs(objetivo - giro) > .001) raf = requestAnimationFrame(paso); };
    paso();
  };
  new ResizeObserver(tam).observe(cv);

  // Mesa de opciones
  const tira = $('#tira'), sp = $('#linea-piso'), sw = $('#linea-pared');
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const pintarTira = () => {
    const lid = estado.sup === 'piso' ? sp.value : sw.value;
    const sel = estado[estado.sup];
    tira.innerHTML = cat[lid].items.map(it => `<button type="button" class="op${it.id === sel ? ' on' : ''}" data-op="${esc(it.id)}" aria-pressed="${it.id === sel}"><img src="${esc(it.t)}" alt=""><span>${esc(it.n)}</span></button>`).join('');
    const on = tira.querySelector('.on');
    if (on) tira.scrollLeft = on.offsetLeft - tira.clientWidth / 2 + on.clientWidth / 2;
  };
  const resumen = () => {
    const p = prod(estado.piso), w = prod(estado.pared);
    $('#amb-sel').innerHTML = `<b>Piso:</b> ${esc(p.linea)} · ${esc(p.n)}<br><b>Pared:</b> ${esc(w.linea)} · ${esc(w.n)}`;
    $('#amb-wa').href = 'https://wa.me/' + PP.wa + '?text=' + encodeURIComponent('Hola! Probé en la web esta combinación y quiero asesorarme: piso ' + p.linea + ' · ' + p.n + ', pared ' + w.linea + ' · ' + w.n + '.');
    const g = $('#amb-guardar span');
    const ya = PP.muestras && PP.muestras.tiene(estado.piso) && PP.muestras.tiene(estado.pared);
    g.textContent = ya ? 'Guardadas en tus muestras' : 'Guardar muestras';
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
  tira.addEventListener('click', e => { const b = e.target.closest('[data-op]'); if (b) { estado[estado.sup] = b.dataset.op; actualizar(); } });
  $('#amb-guardar').addEventListener('click', () => { PP.muestras?.agregar([estado.piso, estado.pared]); resumen(); });
  hora.addEventListener('input', () => { luz(+hora.value); dibujar(); });

  const poner = id => {
    const p = prod(id); if (!p) return;
    const esPiso = A.pisos.includes(p.lid);
    estado.sup = esPiso ? 'piso' : 'pared';
    estado[estado.sup] = id;
    (esPiso ? sp : sw).value = p.lid;
    document.querySelector(`[data-sup="${estado.sup}"]`)?.click();
    actualizar();
  };
  window.PPambiente = { poner };

  luz(+hora.value);
  tam();
  let pedido = null;
  try { pedido = sessionStorage.getItem('pp_ver'); sessionStorage.removeItem('pp_ver'); } catch (_) {}
  if (pedido && prod(pedido)) poner(pedido); else actualizar();
}
