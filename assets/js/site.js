/* Wazobia Deli Kitchen — public site interactions (vanilla JS, no libraries). */
(() => {
  'use strict';
  const W = window.WDK || { menu: [] };
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const money = n => W.currency + (Math.round(n * 100) / 100).toFixed(2);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const byId = Object.fromEntries(W.menu.map(m => [m.id, m]));
  const csrf = $('meta[name=csrf]')?.content || '';
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Toast ---------- */
  const toastEl = $('[data-toast]');
  let tt;
  const toast = msg => {
    if (!toastEl) return;
    toastEl.innerHTML = '<svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m5 12 5 5 9-10"/></svg>' + esc(msg);
    toastEl.classList.add('show');
    clearTimeout(tt); tt = setTimeout(() => toastEl.classList.remove('show'), 2400);
  };

  /* ---------- Nav ---------- */
  const nav = $('.nav');
  const onScrollNav = () => nav?.classList.toggle('scrolled', scrollY > 10);
  addEventListener('scroll', onScrollNav, { passive: true }); onScrollNav();
  const burger = $('[data-burger]'), mnav = $('[data-mobile-nav]');
  burger?.addEventListener('click', () => { const open = mnav.hidden; mnav.hidden = !open; burger.setAttribute('aria-expanded', open); });
  $$('a', mnav || document.createElement('div')).forEach(a => a.addEventListener('click', () => { mnav.hidden = true; burger.setAttribute('aria-expanded', false); }));

  // Highlight the section in view.
  const links = $$('.nav-links a');
  const secObs = new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting) links.forEach(l => l.classList.toggle('active', l.getAttribute('href') === '#' + e.target.id));
  }), { rootMargin: '-45% 0px -50% 0px' });
  links.forEach(l => { const t = $(l.getAttribute('href')); t && secObs.observe(t); });

  /* ---------- Reveal on scroll ---------- */
  const rev = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); rev.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' });
  $$('.reveal').forEach(el => rev.observe(el));

  /* ---------- Hero parallax (pointer) ---------- */
  const pg = $('[data-parallax-group]');
  if (pg && !reduce && matchMedia('(pointer:fine)').matches) {
    const layers = $$('[data-depth]', pg);
    pg.closest('.hero').addEventListener('pointermove', ev => {
      const r = pg.getBoundingClientRect();
      const x = (ev.clientX - r.left - r.width / 2), y = (ev.clientY - r.top - r.height / 2);
      layers.forEach(l => { const d = +l.dataset.depth; l.style.translate = `${-x * d}px ${-y * d}px`; });
    });
  }

  /* ---------- Exploded view (scroll-driven) ---------- */
  const ex = $('[data-explode]');
  if (ex) {
    const stack = $('.stack', ex), bar = $('[data-explode-bar]', ex);
    const labels = $$('[data-layer-label]', ex), layers = $$('[data-layer]', ex);
    let ticking = false;
    const ease = t => t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
    const update = () => {
      ticking = false;
      const r = ex.getBoundingClientRect();
      const total = r.height - innerHeight;
      const raw = Math.min(1, Math.max(0, -r.top / Math.max(1, total)));
      // 0–0.15 assembled, 0.15–0.55 explode, 0.55–0.92 walk through layers, then settle
      const p = reduce ? 1 : ease(Math.min(1, Math.max(0, (raw - .08) / .42)));
      stack.style.setProperty('--p', p.toFixed(4));
      layers.forEach(l => l.style.setProperty('--p', p.toFixed(4)));
      bar.style.width = (raw * 100) + '%';
      // Which label is active: top layer (1) first, down to plate (6).
      let active = 0;
      if (raw > .5) active = Math.min(6, 1 + Math.floor((raw - .5) / (.45 / 6)));
      else if (raw > .2) active = 1;
      labels.forEach(li => { const n = +li.dataset.layerLabel; li.classList.toggle('on', n === active); li.classList.toggle('seen', active && n < active); });
      layers.forEach(l => l.classList.toggle('on', +l.dataset.layer === active && p > .6));
    };
    addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    addEventListener('resize', update); update();
  }

  /* ---------- Menu filter + search ---------- */
  let cat = 'all', term = '';
  const dishes = $$('[data-dish]'), empty = $('[data-menu-empty]');
  const filter = () => {
    let shown = 0;
    dishes.forEach(d => {
      const ok = (cat === 'all' || d.dataset.cat === cat) && (!term || d.dataset.name.includes(term));
      d.hidden = !ok; if (ok) { shown++; d.classList.add('in'); }
    });
    if (empty) empty.hidden = shown > 0;
  };
  $$('.chip[data-cat]').forEach(b => b.addEventListener('click', () => {
    $$('.chip[data-cat]').forEach(x => { x.classList.toggle('active', x === b); x.setAttribute('aria-selected', x === b); });
    cat = b.dataset.cat; filter();
  }));
  $('[data-menu-search]')?.addEventListener('input', e => { term = e.target.value.trim().toLowerCase(); filter(); });

  /* ---------- Cart (localStorage) ---------- */
  const KEY = 'wdk_cart_v1';
  let cart = [];
  try { cart = JSON.parse(localStorage.getItem(KEY) || '[]').filter(l => byId[l.id]); } catch { cart = []; }
  const save = () => { localStorage.setItem(KEY, JSON.stringify(cart)); renderCart(); };
  const linePrice = l => { const m = byId[l.id]; return m.price + (l.opts || []).reduce((s, o) => s + (o.price || 0), 0); };
  const subtotal = () => cart.reduce((s, l) => s + linePrice(l) * l.qty, 0);
  const count = () => cart.reduce((s, l) => s + l.qty, 0);

  const cartEl = $('[data-cart]'), itemsEl = $('[data-cart-items]');
  function renderCart() {
    $$('[data-cart-count]').forEach(c => c.textContent = count());
    $$('[data-cart-subtotal]').forEach(c => c.textContent = money(subtotal()));
    if (!itemsEl) return;
    if (!cart.length) {
      itemsEl.innerHTML = '<div class="cart-empty"><img src="' + esc(W.brandIcon) + '" alt=""><p><strong>Your basket is empty.</strong><br>Add a few favourites from the menu.</p></div>';
      $('[data-checkout]') && ($('[data-checkout]').disabled = true);
      $('[data-quote]') && ($('[data-quote]').disabled = true);
      return;
    }
    $('[data-checkout]') && ($('[data-checkout]').disabled = !W.open);
    $('[data-quote]') && ($('[data-quote]').disabled = false);
    itemsEl.innerHTML = cart.map((l, i) => {
      const m = byId[l.id];
      const opts = (l.opts || []).map(o => o.label).join(', ');
      return `<div class="ci"><img src="${esc(m.img)}" alt=""><div><strong>${esc(m.name)}</strong>${opts ? `<small>${esc(opts)}</small>` : ''}${l.note ? `<small>“${esc(l.note)}”</small>` : ''}
        <div class="qty sm" style="margin-top:6px"><button data-dec="${i}" aria-label="Less">−</button><output>${l.qty}</output><button data-inc="${i}" aria-label="More">+</button></div></div>
        <div class="ci-r">${W.quote ? '' : `<span class="ci-price">${money(linePrice(l) * l.qty)}</span>`}<button class="btn btn-ghost btn-sm" data-rm="${i}">Remove</button></div></div>`;
    }).join('');
  }
  itemsEl?.addEventListener('click', e => {
    const t = e.target.closest('button'); if (!t) return;
    if (t.dataset.inc) cart[+t.dataset.inc].qty++;
    if (t.dataset.dec) { const l = cart[+t.dataset.dec]; l.qty--; if (l.qty < 1) cart.splice(+t.dataset.dec, 1); }
    if (t.dataset.rm) cart.splice(+t.dataset.rm, 1);
    save();
  });
  const addToCart = line => {
    const key = JSON.stringify([line.id, line.opts.map(o => o.label), line.note]);
    const ex = cart.find(l => JSON.stringify([l.id, (l.opts || []).map(o => o.label), l.note]) === key);
    ex ? ex.qty += line.qty : cart.push(line);
    save();
    const cb = $('.cart-btn'); cb?.classList.remove('bump'); void cb?.offsetWidth; cb?.classList.add('bump');
    toast(`${byId[line.id].name} added to basket`);
  };

  /* ---------- Modals ---------- */
  let lastFocus = null;
  const openModal = el => { toastEl?.classList.remove('show'); lastFocus = document.activeElement; el.hidden = false; document.body.style.overflow = 'hidden'; setTimeout(() => el.querySelector('input:not([type=hidden]):not([readonly]),button:not(.modal-x),select')?.focus(), 60); };
  const closeModal = el => { el.hidden = true; if (!$$('.modal:not([hidden]),.drawer:not([hidden])').length) document.body.style.overflow = ''; lastFocus?.focus?.(); };
  $$('.modal').forEach(m => m.addEventListener('click', e => { if (e.target.closest('[data-close]')) closeModal(m); }));
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    const open = $$('.modal:not([hidden]),.drawer:not([hidden])').pop(); open && closeModal(open);
  });
  $$('[data-open-cart]').forEach(b => b.addEventListener('click', () => openModal(cartEl)));
  cartEl?.addEventListener('click', e => { if (e.target.closest('[data-close-cart]')) closeModal(cartEl); });

  /* ---------- Item modal ---------- */
  const im = $('[data-item-modal]');
  let cur = null, qty = 1;
  const imTotal = () => {
    if (!cur || !$('[data-im-total]')) return;
    const extra = $$('input:checked', $('[data-im-opts]')).reduce((s, i) => s + (+i.dataset.price || 0), 0);
    $('[data-im-total]').textContent = money((cur.price + extra) * qty);
  };
  const openItem = id => {
    cur = byId[id]; if (!cur) return; qty = 1;
    $('[data-im-img]').src = cur.img; $('[data-im-img]').alt = cur.name;
    $('[data-im-name]').textContent = cur.name; $('[data-im-desc]').textContent = cur.desc;
    $('[data-im-qty]').textContent = 1; $('[data-im-note]').value = '';
    $('[data-im-opts]').innerHTML = cur.opts.map((g, gi) => `<fieldset class="opt-group"><legend>${esc(g.name)} <small class="${g.required ? '' : 'opt'}">${g.required ? 'Required' : 'Optional'}</small></legend><div class="opt-list">${
      g.choices.map((c, ci) => `<label class="opt"><input type="${g.required ? 'radio' : 'checkbox'}" name="g${gi}" data-group="${esc(g.name)}" data-label="${esc(c.label)}" data-price="${c.price}" ${g.required && ci === 0 ? 'checked' : ''}><span>${esc(c.label)}${c.price ? ` <em>+${money(c.price)}</em>` : ''}</span></label>`).join('')}</div></fieldset>`).join('');
    imTotal(); openModal(im);
  };
  im?.addEventListener('change', imTotal);
  im?.addEventListener('click', e => {
    const q = e.target.closest('[data-qty]'); if (q) { qty = Math.max(1, Math.min(50, qty + +q.dataset.qty)); $('[data-im-qty]').textContent = qty; imTotal(); }
    if (e.target.closest('[data-im-add]')) {
      const opts = $$('input:checked', $('[data-im-opts]')).map(i => ({ group: i.dataset.group, label: i.dataset.label, price: +i.dataset.price || 0 }));
      addToCart({ id: cur.id, qty, opts, note: $('[data-im-note]').value.trim().slice(0, 200) });
      closeModal(im);
    }
  });
  document.addEventListener('click', e => { const a = e.target.closest('[data-add-item]'); if (a) { e.preventDefault(); openItem(+a.dataset.addItem); } });

  /* ---------- Checkout ---------- */
  const co = $('[data-checkout-modal]'), form = $('[data-checkout-form]');
  let step = 1;
  const msg = $('[data-co-msg]');
  const fulfil = () => form.querySelector('[name=fulfillment]:checked')?.value || 'pickup';
  const zoneOpt = () => form.zone_id?.selectedOptions?.[0];
  const fee = () => fulfil() === 'delivery' && zoneOpt() ? +zoneOpt().dataset.fee : 0;
  const showStep = n => {
    step = n; msg.textContent = '';
    $$('[data-pane]', form).forEach(p => p.hidden = +p.dataset.pane !== n);
    $$('.co-steps span', form).forEach((s, i) => s.classList.toggle('on', i < n));
    $('[data-co-back]').hidden = n === 1; $('[data-co-next]').hidden = n === 3; $('[data-co-submit]').hidden = n !== 3;
    if (n === 3) renderSummary();
  };
  const syncFulfil = () => {
    const f = fulfil();
    $$('[data-when]', form).forEach(el => el.hidden = el.dataset.when !== f);
    // Pay on delivery only for delivery; pay at pickup only for pickup.
    $$('.pay-opt', form).forEach(p => {
      const t = p.dataset.ptype, off = (t === 'cod' && f !== 'delivery') || (t === 'store' && f !== 'pickup');
      p.classList.toggle('off', off); if (off) p.querySelector('input').checked = false;
    });
    if (!form.querySelector('[name=payment_method_id]:checked')) form.querySelector('.pay-opt:not(.off) input')?.click();
  };
  const renderSummary = () => {
    const sub = subtotal(), f = fee();
    $('[data-summary]').innerHTML = cart.map(l => `<div class="row-between"><span>${l.qty} × ${esc(byId[l.id].name)}</span><span>${money(linePrice(l) * l.qty)}</span></div>`).join('')
      + `<div class="row-between muted"><span>${fulfil() === 'delivery' ? 'Delivery' : 'Pickup'}</span><span>${f ? money(f) : 'Free'}</span></div>`
      + `<div class="row-between total"><span>Total</span><strong>${money(sub + f)}</strong></div>`;
  };
  const validate = n => {
    const need = n === 1 ? ['name', 'phone'] : (n === 2 && fulfil() === 'delivery' ? ['address'] : []);
    for (const k of need) if (!form[k].value.trim()) { form[k].focus(); msg.textContent = 'Please fill in your ' + k + '.'; return false; }
    if (n === 1 && form.email.value && !form.email.checkValidity()) { form.email.focus(); msg.textContent = 'That email address does not look right.'; return false; }
    if (n === 2 && fulfil() === 'delivery' && zoneOpt()) {
      const min = +zoneOpt().dataset.min;
      if (min && subtotal() < min) { msg.textContent = `The minimum order for this area is ${money(min)}. Add a little more to your basket.`; return false; }
    }
    return true;
  };
  $('[data-checkout]')?.addEventListener('click', () => {
    if (!cart.length) return;
    closeModal(cartEl); $('[data-co-done]').hidden = true; form.hidden = false; showStep(1); syncFulfil(); openModal(co);
  });
  form?.addEventListener('change', e => { if (e.target.name === 'fulfillment') syncFulfil(); if (step === 3) renderSummary(); if (e.target.name === 'zone_id') renderSummary(); });
  $('[data-co-next]')?.addEventListener('click', () => { if (validate(step)) showStep(step + 1); });
  $('[data-co-back]')?.addEventListener('click', () => showStep(step - 1));
  $('[data-save-acct]')?.addEventListener('change', e => { $('[data-pass-wrap]').hidden = !e.target.checked; });

  form?.addEventListener('submit', async e => {
    e.preventDefault();
    if (!form.querySelector('[name=payment_method_id]:checked')) { msg.textContent = 'Please choose how you will pay.'; return; }
    if (form.save_account?.checked && (form.password.value.length < 8 || !form.email.value)) { msg.textContent = 'To save your details, add your email and a password of 8+ characters.'; return; }
    const btn = $('[data-co-submit]'); btn.disabled = true; btn.textContent = 'Placing order…';
    const fd = new FormData(form);
    fd.append('cart', JSON.stringify(cart.map(l => ({ id: l.id, qty: l.qty, opts: (l.opts || []).map(o => ({ group: o.group, label: o.label })), note: l.note || '' }))));
    try {
      const res = await fetch(W.api + 'order.php', { method: 'POST', body: fd, headers: { 'X-CSRF-Token': csrf }, credentials: 'same-origin' });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || 'Something went wrong.');
      cart = []; save();
      form.hidden = true;
      const d = $('[data-co-done]'); d.hidden = false;
      d.innerHTML = `<div class="tick"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m5 12 5 5 9-10"/></svg></div>
        <h3 class="h3">Thank you, ${esc(data.name)}! Your order is in.</h3>
        <div>Your order number<div class="order-no">${esc(data.order_no)}</div></div>
        <p class="muted">Total <strong>${esc(data.total)}</strong> · ${esc(data.payment_label)}</p>
        ${data.payment_type === 'transfer' ? `<div class="pay-box"><strong>Please send ${esc(data.total)} to:</strong><pre>${esc(data.payment_details)}</pre><small>${esc(data.instructions || '')} Use <b>${esc(data.order_no)}</b> as the reference.</small></div>` : `<p>${esc(data.instructions || '')}</p>`}
        ${data.account_created ? '<p class="tiny">Your account is ready. You can track this order from your dashboard.</p>' : ''}
        <div class="btns"><a class="btn btn-gold" href="${esc(data.track_url)}">Track my order</a>${data.whatsapp ? `<a class="btn btn-wa" target="_blank" rel="noopener" href="${esc(data.whatsapp)}">Send on WhatsApp</a>` : ''}</div>`;
    } catch (err) {
      msg.textContent = err.message || 'Could not place the order. Please try again.';
    } finally { btn.disabled = false; btn.textContent = 'Place order'; }
  });


  /* ---------- Quote request (prices hidden; basket goes to WhatsApp) ---------- */
  const qm = $('[data-quote-modal]'), qf = $('[data-quote-form]');
  if (qm && qf) {
    const qmsg = $('[data-qt-msg]');
    const lineText = l => `${l.qty} × ${byId[l.id].name}${(l.opts || []).length ? ' (' + l.opts.map(o => o.label).join(', ') + ')' : ''}${l.note ? ' “' + l.note + '”' : ''}`;
    const syncQ = () => { const f = qf.querySelector('[name=fulfillment]:checked')?.value; $$('[data-when]', qf).forEach(el => el.hidden = el.dataset.when !== f); };
    $('[data-quote]')?.addEventListener('click', () => {
      if (!cart.length) return;
      closeModal(cartEl); qf.hidden = false; $('[data-qt-done]').hidden = true; qmsg.textContent = '';
      $('[data-qt-list]').innerHTML = '<strong>Your list</strong><ul>' + cart.map(l => `<li>${esc(lineText(l))}</li>`).join('') + '</ul>';
      syncQ(); openModal(qm);
    });
    qf.addEventListener('change', e => { if (e.target.name === 'fulfillment') syncQ(); });
    qf.addEventListener('submit', async e => {
      e.preventDefault(); qmsg.textContent = '';
      for (const k of ['name', 'phone']) if (!qf[k].value.trim()) { qf[k].focus(); qmsg.textContent = 'Please add your ' + k + '.'; return; }
      if (qf.querySelector('[name=fulfillment]:checked')?.value === 'delivery' && !qf.address.value.trim()) { qf.address.focus(); qmsg.textContent = 'Please add your delivery address.'; return; }
      if (qf.email.value && !qf.email.checkValidity()) { qf.email.focus(); qmsg.textContent = 'That email address does not look right.'; return; }
      // Open the WhatsApp tab now (inside the click) so browsers don't block it; we point it at the chat once saved.
      let win = null; try { win = window.open('', '_blank'); } catch { win = null; }
      const btn = $('[data-qt-submit]'); btn.disabled = true;
      const fd = new FormData(qf);
      fd.append('cart', JSON.stringify(cart.map(l => ({ id: l.id, qty: l.qty, opts: (l.opts || []).map(o => ({ group: o.group, label: o.label })), note: l.note || '' }))));
      try {
        const res = await fetch(W.api + 'quote.php', { method: 'POST', body: fd, headers: { 'X-CSRF-Token': csrf }, credentials: 'same-origin' });
        const data = await res.json();
        if (!data.ok) throw new Error(data.error || 'Something went wrong.');
        if (win && data.whatsapp) { try { win.location.href = data.whatsapp; } catch { win = null; } } else if (win) { win.close(); win = null; }
        cart = []; save();
        qf.hidden = true;
        const d = $('[data-qt-done]'); d.hidden = false;
        d.innerHTML = `<div class="tick"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m5 12 5 5 9-10"/></svg></div>
          <h3 class="h3">Thank you, ${esc(data.name)}! Your request is saved.</h3>
          <div>Your request number<div class="order-no">${esc(data.quote_no)}</div></div>
          <p class="muted">${win ? 'WhatsApp opened in a new tab. Press <strong>send</strong> there and we\'ll reply with your price.' : 'Tap the button below to send your list on WhatsApp, and we\'ll reply with your price.'}</p>
          ${data.whatsapp ? `<a class="btn btn-wa btn-lg" target="_blank" rel="noopener" href="${esc(data.whatsapp)}">Open WhatsApp</a>` : ''}`;
      } catch (err) {
        if (win) win.close();
        qmsg.textContent = err.message || 'Could not send your request. Please try again.';
      } finally { btn.disabled = false; }
    });
  }

  /* ---------- Catering / contact form ---------- */
  $$('[data-pick-package]').forEach(a => a.addEventListener('click', () => {
    const t = $('[data-inquiry-msg]'); if (t && !t.value) t.value = `I'm interested in: ${a.dataset.pickPackage}. `;
  }));
  $$('[data-inquiry]').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault();
    const out = $('[data-form-msg]', f), btn = f.querySelector('button');
    btn.disabled = true; out.textContent = 'Sending…';
    try {
      const res = await fetch(W.api + 'inquiry.php', { method: 'POST', body: new FormData(f), headers: { 'X-CSRF-Token': csrf }, credentials: 'same-origin' });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error);
      f.reset(); out.textContent = 'Thank you! We will be in touch within 24 hours.';
    } catch (err) { out.textContent = err.message || 'Could not send. Please call or WhatsApp us.'; }
    btn.disabled = false;
  }));

  /* ---------- Gallery drag-to-scroll ---------- */
  $$('[data-drag-scroll]').forEach(el => {
    let down = false, sx = 0, sl = 0;
    el.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse') return; down = true; sx = e.clientX; sl = el.scrollLeft; el.style.scrollSnapType = 'none'; });
    addEventListener('pointerup', () => { down = false; el.style.scrollSnapType = ''; });
    el.addEventListener('pointermove', e => { if (down) el.scrollLeft = sl - (e.clientX - sx); });
  });

  renderCart();
})();
