/* Primer Piso — interacción del sitio */
(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const PP = window.PP || { cat: {}, wa: '', consulta: '' };
  window.dataLayer = window.dataLayer || [];
  const track = (event, extra = {}) => {
    window.dataLayer.push({ event, ...extra });
    if (window.fbq && event === 'generate_lead') window.fbq('track', 'Lead');
    if (window.fbq && event === 'whatsapp_click') window.fbq('track', 'Contact');
  };
  const wa = txt => 'https://wa.me/' + PP.wa + '?text=' + encodeURIComponent(txt);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // Catálogo indexado por opción
  const prods = {};
  Object.entries(PP.cat || {}).forEach(([lid, l]) => l.items.forEach((it, i) => { prods[it.id] = { ...it, lid, linea: l.n, catn: l.catn, d: l.d, url: l.url, i }; }));
  PP.prods = prods;

  // Header
  const hd = $('#hd');
  const onScroll = () => hd && hd.classList.toggle('scrolled', scrollY > 8);
  addEventListener('scroll', onScroll, { passive: true }); onScroll();

  // Capas
  document.addEventListener('click', e => {
    const o = e.target.closest('[data-open]');
    if (o) { e.preventDefault(); const d = document.getElementById(o.dataset.open); if (d && !d.open) d.showModal(); return; }
    const c = e.target.closest('[data-close]');
    if (c) c.closest('dialog')?.close();
  });
  $$('dialog').forEach(d => d.addEventListener('click', e => {
    if (e.target === d) d.close();
    else if (e.target.closest('a[href]:not([target])')) d.close();
  }));

  // Medición
  document.addEventListener('click', e => {
    const a = e.target.closest('[data-ev]');
    if (a) track(a.dataset.ev, { link_url: a.href || '', page: location.pathname });
  });
  $$('[data-ev-submit]').forEach(f => f.addEventListener('submit', () => track(f.dataset.evSubmit)));
  $$('[data-ev-load]').forEach(el => track(el.dataset.evLoad));

  // Registro en el CRM, sin frenar la salida a WhatsApp
  const formData = data => {
    const fd = new FormData();
    Object.entries(data).forEach(([k, v]) => Array.isArray(v) ? v.forEach(x => fd.append(k + '[]', x)) : fd.append(k, v ?? ''));
    return fd;
  };
  const registrar = data => {
    if (!PP.consulta) return;
    const fd = formData(data);
    try { navigator.sendBeacon ? navigator.sendBeacon(PP.consulta, fd) : fetch(PP.consulta, { method: 'POST', body: fd, keepalive: true }); } catch (_) {}
  };

  // Página de gracias: se abre WhatsApp y esta pestaña pasa a /gracias
  const GR = 'pp_gracias';
  const agradecer = (canal, href, nombre) => {
    if (!PP.gracias) return;
    try { sessionStorage.setItem(GR, JSON.stringify({ canal, href, nombre: nombre.split(/\s+/)[0].slice(0, 40) })); } catch (_) {}
    // La espera deja salir primero la apertura del canal y la medición
    setTimeout(() => { location.href = PP.gracias + '?via=' + canal; }, 900);
  };
  const gr = $('[data-gracias]');
  if (gr && gr.dataset.gracias !== 'web') {
    try {
      const g = JSON.parse(sessionStorage.getItem(GR) || 'null');
      if (g && g.canal === gr.dataset.gracias) {
        if (g.nombre) $('#gr-n').textContent = ', ' + g.nombre;
        if (/^https:\/\/wa\.me\//.test(g.href)) $('#gr-a').href = g.href;
      }
    } catch (_) {}
  }
  // En páginas sin cotizador, los botones "Cotizar" llevan al del inicio
  document.addEventListener('click', e => {
    if (e.target.closest('a[href="#cotizar"]') && !$('#cotizar')) { e.preventDefault(); location.href = PP.inicio + '#cotizar'; }
  });

  // Portada en paneles
  const tablas = $$('.tabla');
  const abrirTabla = t => tablas.forEach(x => {
    const on = x === t;
    x.classList.toggle('on', on);
    $('.canto', x).setAttribute('aria-expanded', on);
    const v = $('video', x); if (v) on ? v.play().catch(() => {}) : v.pause();
  });
  tablas.forEach(t => $('.canto', t)?.addEventListener('click', () => abrirTabla(t)));

  // Carruseles
  $$('[data-mueve]').forEach(b => b.addEventListener('click', () => {
    const sc = $('.corre, .scroller', b.closest('section'));
    if (!sc) return;
    sc.scrollBy({ left: ((sc.firstElementChild?.offsetWidth || 320) + 20) * +b.dataset.mueve, behavior: 'smooth' });
  }));

  // Muestras guardadas
  const KEY = 'pp_muestras';
  const leer = () => { try { return JSON.parse(localStorage.getItem(KEY) || '[]').filter(id => prods[id]); } catch (_) { return []; } };
  const nombres = l => l.map(id => prods[id].linea + ' · ' + prods[id].n);
  const pintar = () => {
    const l = leer();
    $$('.mu-n').forEach(n => { n.textContent = l.length; n.classList.toggle('on', l.length > 0); });
    const box = $('#mu-l');
    if (box) {
      box.innerHTML = !l.length
        ? '<p class="mu-vacio">Tocá una opción del catálogo o del simulador y la guardás acá, para pedirla o verla en el showroom.</p>'
        : '<ul class="mu-ul">' + l.map(id => { const p = prods[id]; return `<li><img src="${esc(p.t)}" alt=""><span><small>${esc(p.linea)}</small>${esc(p.n)}</span><button type="button" class="mu-x" data-quitar="${esc(id)}" aria-label="Quitar ${esc(p.n)}">×</button></li>`; }).join('') + '</ul>'
          + '<label class="fld"><span>Tu nombre</span><input id="mu-nombre" autocomplete="name"></label>'
          + `<a class="btn btn-wa btn-block" id="mu-wa" target="_blank" rel="noopener" data-ev="generate_lead" href="${esc(wa('Hola! Me gustaría ver estas muestras en el showroom: ' + nombres(l).join(', ') + '.'))}">Pedir estas muestras por WhatsApp</a>`
          + '<a class="btn btn-line btn-block" href="#cotizar" data-close>Sumarlas a mi consulta</a>';
    }
    PP.cotizar && PP.cotizar();
  };
  const escribir = l => { try { localStorage.setItem(KEY, JSON.stringify([...new Set(l)])); } catch (_) {} pintar(); };
  const tiene = id => leer().includes(id);
  const alternar = id => escribir(tiene(id) ? leer().filter(x => x !== id) : [...leer(), id]);
  PP.muestras = { leer, tiene, alternar, agregar: ids => escribir([...leer(), ...ids]) };
  document.addEventListener('click', e => {
    const q = e.target.closest('[data-quitar]');
    if (q) { alternar(q.dataset.quitar); return; }
    const m = e.target.closest('#mu-wa');
    if (m) {
      const l = leer(), nom = $('#mu-nombre')?.value.trim() || '';
      m.href = wa('Hola!' + (nom ? ' Soy ' + nom + '.' : '') + ' Me gustaría ver estas muestras en el showroom: ' + nombres(l).join(', ') + '.');
      if (nom) registrar({ nombre: nom, muestras: nombres(l), canal: 'whatsapp' });
      agradecer('whatsapp', m.href, nom);
    }
  });
  addEventListener('storage', pintar);

  // Ficha de producto
  const dp = $('#d-prod');
  let actual = null;
  const verProd = id => {
    const p = prods[id]; if (!p || !dp) return;
    actual = id;
    $('#pr-i').src = p.g; $('#pr-i').alt = p.n + ', ' + p.linea;
    $('#pr-l').textContent = p.catn + ' · ' + p.linea;
    $('#pr-n').textContent = p.n;
    $('#pr-d').textContent = p.d;
    $('#pr-g span').textContent = tiene(id) ? 'Guardada en tus muestras' : 'Guardar muestra';
    $('#pr-g').classList.toggle('on', tiene(id));
    $('#pr-w').href = wa('Hola! Quiero consultar stock y precio de ' + p.linea + ' · ' + p.n + '.');
    const pv = $('#pr-v');
    pv.hidden = !(PP.amb && (PP.amb.pisos.includes(p.lid) || PP.amb.paredes.includes(p.lid)));
    pv.dataset.prod = id;
    $('#pr-c').textContent = (p.i + 1) + ' de ' + PP.cat[p.lid].items.length;
    if (!dp.open) dp.showModal();
  };
  const moverProd = d => { const p = prods[actual], l = PP.cat[p.lid].items; verProd(l[(p.i + d + l.length) % l.length].id); };
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-p]');
    if (b) { verProd(b.dataset.p); return; }
    const n = e.target.closest('[data-pr]');
    if (n && actual) moverProd(+n.dataset.pr);
  });
  $('#pr-g')?.addEventListener('click', () => { if (actual) { alternar(actual); verProd(actual); } });
  $('#pr-v')?.addEventListener('click', e => {
    const id = e.currentTarget.dataset.prod;
    try { sessionStorage.setItem('pp_ver', id); } catch (_) {}
    if (window.PPambiente) { e.preventDefault(); dp.close(); window.PPambiente.poner(id); $('#ambiente').scrollIntoView({ behavior: 'smooth' }); }
  });

  // Fotos de obras
  const df = $('#d-foto');
  let fotos = [], fi = 0;
  const verFoto = i => {
    fi = (i + fotos.length) % fotos.length;
    const b = fotos[fi];
    $('#fo-i').src = b.dataset.full; $('#fo-i').alt = b.dataset.cap || '';
    $('#fo-t').textContent = b.dataset.cap || '';
  };
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-fotos] .ob');
    if (b && df) { fotos = $$('.ob', b.closest('[data-fotos]')).filter(x => !x.hidden); verFoto(fotos.indexOf(b)); df.showModal(); return; }
    const n = e.target.closest('[data-fo]');
    if (n) verFoto(fi + +n.dataset.fo);
  });
  addEventListener('keydown', e => {
    const d = e.key === 'ArrowLeft' ? -1 : e.key === 'ArrowRight' ? 1 : 0;
    if (!d) return;
    if (df?.open) verFoto(fi + d);
    else if (dp?.open && actual) moverProd(d);
  });

  // Videos: se cargan al tocarlos y suena uno solo a la vez
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-video]');
    if (!b) return;
    const v = document.createElement('video');
    v.className = b.className; v.controls = true; v.playsInline = true;
    v.poster = $('img', b).src; v.src = b.dataset.video;
    v.setAttribute('aria-label', b.getAttribute('aria-label').replace('Ver video: ', ''));
    b.replaceWith(v); v.focus();
    v.play().catch(() => {});
    track('video_play', { video: b.dataset.video.split('/').pop() });
  });
  document.addEventListener('play', e => $$('video[controls]').forEach(v => { if (v !== e.target && e.target.controls) v.pause(); }), true);

  // Filtro de obras
  $$('[data-fil]').forEach(b => b.addEventListener('click', () => {
    $$('[data-fil]').forEach(x => x.setAttribute('aria-pressed', x === b));
    $$('#galeria .ob').forEach(o => { o.hidden = !!b.dataset.fil && o.dataset.tipo !== b.dataset.fil; });
  }));

  // Cotizador
  const f = $('#cot-f');
  if (f) {
    const m2 = $('#m2'), m2t = $('#m2-t'), no = $('#m2-no'), plano = $('#plano');
    const val = n => f.querySelector(`input[name="${n}"]:checked`)?.value || '';
    const texto = () => {
      const que = val('que'), donde = val('donde'), nom = $('#c-nombre').value.trim(), msg = $('#c-msg').value.trim(), pro = $('#c-pro').checked;
      const mu = nombres(leer());
      let t = 'Hola!' + (nom ? ' Soy ' + nom + '.' : '') + (pro ? ' Soy profesional.' : '');
      t += ' Quiero cotizar ' + (que ? que.toLowerCase() : 'un proyecto') + (donde ? ' en ' + donde.toLowerCase() : '') + ', ' + (no.checked ? 'todavía no sé cuántos metros' : 'unos ' + m2.value + ' m²') + '.';
      if (mu.length) t += ' Me interesan: ' + mu.join(', ') + '.';
      if (msg) t += ' ' + msg;
      $('#resumen').textContent = (que || 'Tu proyecto') + (donde ? ' · ' + donde : '') + ' · ' + (no.checked ? 'superficie a definir' : m2.value + ' m²') + (mu.length ? ' · ' + mu.length + (mu.length === 1 ? ' muestra' : ' muestras') : '');
      $('#cot-wa').href = wa(t);
    };
    const upd = () => {
      m2t.textContent = no.checked ? 'A definir' : m2.value + ' m²';
      m2.disabled = no.checked;
      const lado = Math.sqrt(+m2.value);
      plano.style.setProperty('--w', Math.min(100, 22 + lado * 4.4) + '%');
      plano.style.setProperty('--h', Math.min(100, 18 + lado * 3.6) + '%');
      plano.dataset.m = no.checked ? '?' : m2.value + ' m²';
      plano.classList.toggle('no', no.checked);
      texto();
    };
    f.addEventListener('input', upd); f.addEventListener('change', upd);
    const datos = canal => ({ que: val('que'), donde: val('donde'), m2: m2.value, m2_no: no.checked ? '1' : '', nombre: $('#c-nombre').value.trim(), contacto: $('#c-contacto').value.trim(), mensaje: $('#c-msg').value.trim(), pro: $('#c-pro').checked ? '1' : '', muestras: nombres(leer()), sitio_web: f.sitio_web.value, canal });
    $('#cot-wa').addEventListener('click', () => {
      texto();
      registrar(datos('whatsapp'));
      agradecer('whatsapp', $('#cot-wa').href, $('#c-nombre').value.trim());
    });
    // Envío directo desde la web, sin depender de que haya un programa de correo
    const err = $('#cot-err'), bot = $('#cot-mail'), contacto = $('#c-contacto');
    const avisar = txt => { err.textContent = txt; err.hidden = !txt; contacto.removeAttribute('aria-invalid'); };
    contacto.addEventListener('input', () => avisar(''));
    f.addEventListener('submit', async e => {
      e.preventDefault();
      if (bot.disabled) return;
      const v = contacto.value.trim();
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) && v.replace(/\D/g, '').length < 6) {
        avisar('Dejanos tu WhatsApp o email para poder responderte.');
        contacto.setAttribute('aria-invalid', 'true');
        contacto.focus();
        return;
      }
      avisar('');
      const lbl = $('span', bot), antes = lbl.textContent;
      bot.disabled = true; lbl.textContent = 'Enviando…';
      try {
        const r = await fetch(PP.consulta, { method: 'POST', body: formData(datos('email')) });
        if (!r.ok || !(await r.json()).ok) throw new Error('consulta');
        location.href = PP.gracias;
      } catch (_) {
        avisar('No pudimos enviar la consulta. Probá de nuevo o escribinos por WhatsApp.');
      }
      setTimeout(() => { bot.disabled = false; lbl.textContent = antes; }, err.hidden ? 4000 : 0);
    });
    PP.cotizar = upd;
  }
  pintar();

  // Línea activa en el índice de categorías
  const links = $$('.lines-nav a');
  if (links.length && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver(es => es.forEach(en => {
      if (!en.isIntersecting) return;
      links.forEach(l => l.classList.toggle('on', l.hash === '#' + en.target.id));
      const on = links.find(l => l.classList.contains('on')), bar = on?.parentElement;
      if (on && bar) bar.scrollTo({ left: on.offsetLeft - bar.clientWidth / 2 + on.clientWidth / 2, behavior: 'smooth' });
    }), { rootMargin: '-40% 0px -55% 0px' });
    $$('.line').forEach(s => io.observe(s));
  }

  // Aparición suave
  if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const els = $$('.sec-h, .steps li, .tq, .sw, .mos .ob, .masonry .ob, .puntos li, .acc details, .cifras div, .cartas li');
    els.forEach(el => el.classList.add('rv'));
    const io2 = new IntersectionObserver(es => es.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('in'); io2.unobserve(en.target); }
    }), { rootMargin: '0px 0px -8% 0px' });
    els.forEach(el => io2.observe(el));
  }
})();
