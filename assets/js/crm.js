/* Primer Piso — CRM */
(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const base = $('meta[name=base]')?.content || '';
  const csrf = $('meta[name=csrf]')?.content || '';

  // Menú móvil
  $('#menu')?.addEventListener('click', () => $('#side').classList.toggle('open'));
  document.addEventListener('click', e => {
    const side = $('#side');
    if (side?.classList.contains('open') && !e.target.closest('#side, #menu')) side.classList.remove('open');
  });

  // Confirmaciones
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  // Modales
  $$('[data-open]').forEach(b => b.addEventListener('click', () => $('#' + b.dataset.open)?.showModal()));
  $$('dialog [data-close]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));
  $$('dialog').forEach(d => d.addEventListener('click', e => { if (e.target === d) d.close(); }));

  // Copiar link
  $$('[data-copy]').forEach(b => b.addEventListener('click', async () => {
    const inp = $(b.dataset.copy);
    try { await navigator.clipboard.writeText(inp.value); } catch { inp.select(); document.execCommand('copy'); }
    const t = b.innerHTML; b.textContent = 'Copiado'; setTimeout(() => (b.innerHTML = t), 1400);
  }));

  // Toast
  const toast = $('.toast');
  if (toast) setTimeout(() => { toast.style.transition = 'opacity .5s'; toast.style.opacity = '0'; setTimeout(() => toast.remove(), 600); }, 4200);

  // Tablero con arrastre
  $$('.board').forEach(board => {
    let dragId = null;
    $$('.bcard', board).forEach(c => {
      c.addEventListener('dragstart', e => { dragId = c.dataset.id; c.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; });
      c.addEventListener('dragend', () => c.classList.remove('drag'));
    });
    $$('.board-col', board).forEach(col => {
      col.addEventListener('dragover', e => { e.preventDefault(); col.classList.add('over'); });
      col.addEventListener('dragleave', () => col.classList.remove('over'));
      col.addEventListener('drop', async e => {
        e.preventDefault(); col.classList.remove('over');
        const card = $(`.bcard[data-id="${dragId}"]`, board);
        if (!card || card.closest('.board-col') === col) return;
        $('.board-list', col).prepend(card);
        const fd = new FormData();
        fd.append('_csrf', csrf); fd.append('status', col.dataset.status); fd.append('back', 'crm/presupuestos');
        await fetch(`${base}/crm/presupuestos/${dragId}/estado`, { method: 'POST', body: fd, credentials: 'same-origin' });
        location.reload();
      });
    });
  });

  // Formulario de presupuesto
  const form = $('#qform');
  if (form) {
    const items = $('#items');
    const tpl = $('#row-tpl');
    const toNum = v => { v = String(v || '').trim(); if (v.includes(',')) v = v.replace(/\./g, '').replace(',', '.'); return parseFloat(v.replace(/[^0-9.\-]/g, '')) || 0; };
    const mainCur = () => ($('#currency')?.value === 'USD' ? 'USD' : 'ARS');
    const money = (n, cur) => (cur === 'USD' ? 'US$\u00a0' : '$\u00a0') + n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let idx = $$('[data-row]', items).length + 100;

    const calc = () => {
      const sub = { ARS: 0, USD: 0 };
      $$('[data-row]', items).forEach(r => {
        const t = toNum($('[data-qty]', r).value) * toNum($('[data-price]', r).value) * (1 - toNum($('[data-disc]', r).value) / 100);
        $('[data-tot]', r).textContent = money(t, $('[data-cur]', r).value);
        sub[$('[data-cur]', r).value] += t;
      });
      // Cada moneda se suma por separado, sin convertir
      const k = (1 - toNum($('[data-gdisc]').value) / 100) * (1 + toNum($('[data-tax]').value) / 100);
      const main = mainCur();
      const used = [main, main === 'USD' ? 'ARS' : 'USD'].filter(c => Math.round(sub[c] * 100));
      if (!used.length) used.push(main);
      $('[data-sub]').textContent = used.map(c => money(sub[c], c)).join(' + ');
      $$('[data-total]').forEach(el => (el.textContent = used.map(c => money(sub[c] * k, c)).join(' + ')));
    };

    const addRow = (d = {}) => {
      const html = tpl.innerHTML.replaceAll('__', String(idx++));
      const wrap = document.createElement('div'); wrap.innerHTML = html.trim();
      const row = wrap.firstElementChild;
      if (d.description) $('[data-ac]', row).value = d.description;
      if (d.detail) $('.it-sub', row).value = d.detail;
      if (d.unit) $('[data-unit]', row).value = d.unit;
      $('[data-cur]', row).value = mainCur();
      items.append(row);
      $('[data-ac]', row).focus();
      calc();
      return row;
    };

    $('#currency')?.addEventListener('change', () => $$('[data-cur]', items).forEach(s => (s.value = mainCur())));
    form.addEventListener('input', calc);
    form.addEventListener('change', calc);
    $('[data-add]')?.addEventListener('click', () => addRow());
    $$('[data-add-preset]').forEach(b => b.addEventListener('click', () => {
      const [description, detail, unit] = b.dataset.addPreset.split('|');
      addRow({ description, detail, unit });
    }));
    items.addEventListener('click', e => {
      const del = e.target.closest('[data-del]');
      if (!del) return;
      if ($$('[data-row]', items).length > 1) del.closest('[data-row]').remove(); else $$('input', del.closest('[data-row]')).forEach(i => (i.value = i.hasAttribute('data-qty') ? '1' : ''));
      calc();
    });

    // Cliente nuevo
    const sel = $('[data-newclient]');
    const nc = $('.newclient');
    const toggleNc = () => { nc.hidden = sel.value !== '0'; if (!nc.hidden) $('input', nc).focus(); };
    sel?.addEventListener('change', toggleNc);

    // Autocompletar del catálogo
    let acBox = null, acTimer = null, acSel = -1;
    const closeAc = () => { acBox?.remove(); acBox = null; acSel = -1; };
    items.addEventListener('input', e => {
      const inp = e.target.closest('[data-ac]');
      if (!inp) return;
      clearTimeout(acTimer);
      const qv = inp.value.trim();
      if (qv.length < 2) { closeAc(); return; }
      acTimer = setTimeout(async () => {
        const res = await fetch(`${base}/crm/api/productos?q=${encodeURIComponent(qv)}`, { credentials: 'same-origin' });
        if (!res.ok) return;
        const list = await res.json();
        closeAc();
        if (!list.length) return;
        acBox = document.createElement('div'); acBox.className = 'ac';
        list.forEach(p => {
          const b = document.createElement('button'); b.type = 'button';
          const l = document.createElement('span'); l.textContent = p.name;
          const s = document.createElement('small'); s.textContent = p.category + ' · ' + p.line; l.append(s);
          const r = document.createElement('span'); r.textContent = +p.price ? (p.currency === 'USD' ? 'US$ ' : '$ ') + (+p.price).toLocaleString('es-AR') + ' / ' + p.unit : p.unit;
          b.append(l, r);
          b.addEventListener('mousedown', ev => {
            ev.preventDefault();
            const row = inp.closest('[data-row]');
            inp.value = p.line + ' · ' + p.name;
            $('[data-pid]', row).value = p.id;
            $('[data-unit]', row).value = p.unit;
            if (+p.price) { $('[data-price]', row).value = (+p.price).toString(); $('[data-cur]', row).value = p.currency === 'USD' ? 'USD' : 'ARS'; }
            closeAc(); calc();
            $('[data-qty]', row).select();
          });
          acBox.append(b);
        });
        inp.closest('.it-d').append(acBox);
      }, 180);
    });
    items.addEventListener('keydown', e => {
      if (!acBox || !e.target.closest('[data-ac]')) return;
      const bs = $$('button', acBox);
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        acSel = (acSel + (e.key === 'ArrowDown' ? 1 : -1) + bs.length) % bs.length;
        bs.forEach((b, i) => b.classList.toggle('on', i === acSel));
      } else if (e.key === 'Enter' && acSel >= 0) {
        e.preventDefault(); bs[acSel].dispatchEvent(new MouseEvent('mousedown'));
      } else if (e.key === 'Escape') closeAc();
    });
    items.addEventListener('focusout', e => { if (e.target.closest('[data-ac]')) setTimeout(closeAc, 150); });
    calc();
  }
})();
