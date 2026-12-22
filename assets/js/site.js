/* Primer Piso — interacción del sitio */
(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  window.dataLayer = window.dataLayer || [];
  const track = (event, extra = {}) => {
    window.dataLayer.push({ event, ...extra });
    if (window.fbq && event === 'generate_lead') window.fbq('track', 'Lead');
    if (window.fbq && event === 'whatsapp_click') window.fbq('track', 'Contact');
  };

  // Header
  const hd = $('#hd');
  const onScroll = () => hd && hd.classList.toggle('scrolled', scrollY > 8);
  addEventListener('scroll', onScroll, { passive: true }); onScroll();

  // Menú móvil
  const burger = $('#burger'), nav = $('#nav');
  burger?.addEventListener('click', () => {
    const open = nav.classList.toggle('open');
    burger.setAttribute('aria-expanded', open);
  });

  // Eventos de medición
  document.addEventListener('click', e => {
    const a = e.target.closest('[data-ev]');
    if (a) track(a.dataset.ev, { link_url: a.href, page: location.pathname });
  });
  $$('[data-ev-submit]').forEach(f => f.addEventListener('submit', () => track(f.dataset.evSubmit)));
  $$('[data-ev-load]').forEach(el => track(el.dataset.evLoad));

  // Testimonios
  $$('.testi').forEach(s => {
    const sc = $('.scroller', s);
    const step = () => (sc.firstElementChild?.offsetWidth || 400) + 20;
    $('.sc-prev', s)?.addEventListener('click', () => sc.scrollBy({ left: -step(), behavior: 'smooth' }));
    $('.sc-next', s)?.addEventListener('click', () => sc.scrollBy({ left: step(), behavior: 'smooth' }));
  });

  // Lightbox
  const lb = $('#lb');
  if (lb) {
    const img = $('img', lb), cap = $('figcaption', lb);
    let list = [], idx = 0;
    const show = i => {
      idx = (i + list.length) % list.length;
      const a = list[idx];
      img.src = a.href; img.alt = a.dataset.cap || '';
      cap.textContent = a.dataset.cap || '';
    };
    const close = () => { lb.hidden = true; document.body.style.overflow = ''; };
    document.addEventListener('click', e => {
      const a = e.target.closest('[data-lb]');
      if (!a) return;
      e.preventDefault();
      list = $$('[data-lb]', a.closest('[data-gallery]') || document);
      show(list.indexOf(a));
      lb.hidden = false; document.body.style.overflow = 'hidden';
    });
    $('.lb-x', lb).addEventListener('click', close);
    $('.lb-prev', lb).addEventListener('click', () => show(idx - 1));
    $('.lb-next', lb).addEventListener('click', () => show(idx + 1));
    lb.addEventListener('click', e => { if (e.target === lb) close(); });
    addEventListener('keydown', e => {
      if (lb.hidden) return;
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowLeft') show(idx - 1);
      if (e.key === 'ArrowRight') show(idx + 1);
    });
  }

  // Línea activa en el índice de categorías
  const links = $$('.lines-nav a');
  if (links.length && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver(es => es.forEach(en => {
      if (!en.isIntersecting) return;
      links.forEach(l => l.classList.toggle('on', l.hash === '#' + en.target.id));
      const on = links.find(l => l.classList.contains('on'));
      on?.scrollIntoView({ block: 'nearest', inline: 'center' });
    }), { rootMargin: '-40% 0px -55% 0px' });
    $$('.line').forEach(s => io.observe(s));
  }

  // Aparición suave
  if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const els = $$('.sec-h, .cat, .pil, .steps li, .tq, .sw, .mosaic a, .masonry a, .puntos li, .acc details, .cifras div');
    els.forEach(el => el.classList.add('rv'));
    const io2 = new IntersectionObserver(es => es.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('in'); io2.unobserve(en.target); }
    }), { rootMargin: '0px 0px -8% 0px' });
    els.forEach(el => io2.observe(el));
  }
})();
