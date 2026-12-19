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
    // Hide a category block when none of its dishes match, and keep its dish count honest.
    $$('[data-cat-block]').forEach(b => {
      const n = $$('[data-dish]:not([hidden])', b).length; b.hidden = !n;
      const c = b.querySelector('.menu-cat-count'); if (c) c.textContent = n + (n === 1 ? ' dish' : ' dishes');
    });
  };
  // While scrolling the full menu, outline the chip of the category on screen.
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => {
      if (cat !== 'all') return;
      entries.forEach(en => {
        if (!en.isIntersecting) return;
        $$('.chip.current').forEach(x => x.classList.remove('current'));
        const ch = $(`.chip[data-cat="${en.target.dataset.catBlock}"]`);
        if (ch) { ch.classList.add('current'); const row = ch.parentElement; row.scrollTo({ left: ch.offsetLeft - row.clientWidth / 2 + ch.clientWidth / 2, behavior: 'smooth' }); }
      });
    }, { rootMargin: '-40% 0px -55% 0px' });
    $$('[data-cat-block]').forEach(b => io.observe(b));
  }
  $$('.chip[data-cat]').forEach(b => b.addEventListener('click', () => {
    $$('.chip[data-cat]').forEach(x => { x.classList.toggle('active', x === b); x.setAttribute('aria-selected', x === b); });
    cat = b.dataset.cat; $$('.chip.current').forEach(x => x.classList.remove('current')); filter();
    // If the reader has scrolled into the menu, bring the first matching section up under the bar.
    const first = $('#menu .menu-cat:not([hidden])'); if (first && first.getBoundingClientRect().top < 0) first.scrollIntoView({ block: 'start', behavior: 'smooth' });
  }));
  $('[data-menu-search]')?.addEventListener('input', e => { term = e.target.value.trim().toLowerCase(); filter(); });
  // Fade the right edge of the category row only while more chips are hidden there.
  const chipRow = $('.menu-tools .chips');
  if (chipRow) {
    const edge = () => chipRow.classList.toggle('at-end', chipRow.scrollLeft + chipRow.clientWidth >= chipRow.scrollWidth - 4);
    chipRow.addEventListener('scroll', edge, { passive: true }); window.addEventListener('resize', edge); edge();
    chipRow.addEventListener('click', e => { const c = e.target.closest('.chip'); c && c.scrollIntoView({ inline: 'nearest', block: 'nearest', behavior: 'smooth' }); });
  }

  /* ---------- Cart (localStorage) ---------- */
  const KEY = 'wdk_cart_v1';
  let cart = [];
  try {
    // Drop lines whose dish is gone, or whose size no longer exists after the menu was edited.
    cart = JSON.parse(localStorage.getItem(KEY) || '[]').filter(l => {
      const m = byId[l.id]; if (!m) return false;
      const sz = m.opts.find(g => g.size), picked = (l.opts || []).find(o => o.size);
      if (!sz) return !picked;
      const c = picked && sz.choices.find(c => c.label === picked.label);
      if (!c) return false; picked.price = c.price; return true;
    });
  } catch { cart = []; }
  const save = () => { localStorage.setItem(KEY, JSON.stringify(cart)); renderCart(); };
  const linePrice = l => {
    const m = byId[l.id], o = l.opts || [], size = o.find(x => x.size);
    return (size ? size.price : m.price) + o.filter(x => !x.size).reduce((s, x) => s + (x.price || 0), 0);
  };
  // Picture for a dish: its photo, or a small branded tile when there is no photo.
  const thumb = m => m.img ? `<img src="${esc(m.img)}" alt="">` : `<span class="ci-initial" aria-hidden="true">${esc((m.name || '?').trim().charAt(0).toUpperCase())}</span>`;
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
      return `<div class="ci">${thumb(m)}<div><strong>${esc(m.name)}</strong>${opts ? `<small>${esc(opts)}</small>` : ''}${l.note ? `<small>“${esc(l.note)}”</small>` : ''}
        <div class="qty sm" style="margin-top:6px"><button data-dec="${i}" aria-label="Less">−</button><output>${l.qty}</output><button data-inc="${i}" aria-label="More">+</button></div></div>
        <div class="ci-r">${!W.prices ? '' : `<span class="ci-price">${money(linePrice(l) * l.qty)}</span>`}<button class="btn btn-ghost btn-sm" data-rm="${i}">Remove</button></div></div>`;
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
    const sz = line.opts.find(o => o.size);
    toast(`${byId[line.id].name}${sz ? ' (' + sz.label + ')' : ''} added to basket`);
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
    const picked = $$('input:checked', $('[data-im-opts]'));
    const size = picked.find(i => i.dataset.size);
    const extra = picked.filter(i => !i.dataset.size).reduce((s, i) => s + (+i.dataset.price || 0), 0);
    $('[data-im-total]').textContent = money(((size ? +size.dataset.price : cur.price) + extra) * qty);
  };
  const openItem = (id, size) => {
    cur = byId[id]; if (!cur) return; qty = 1;
    const vis = $('[data-im-visual]');
    // No photo yet: the dialog shows only the text side.
    vis.hidden = !cur.img; im.querySelector('.item-card')?.classList.toggle('no-img', !cur.img);
    vis.innerHTML = cur.img ? `<img data-im-img src="${esc(cur.img)}" alt="${esc(cur.name)}">` : '';
    $('[data-im-name]').textContent = cur.name; $('[data-im-desc]').textContent = cur.desc;
    $('[data-im-qty]').textContent = 1; $('[data-im-note]').value = '';
    $('[data-im-opts]').innerHTML = cur.opts.map((g, gi) => {
      const pre = g.size ? Math.max(0, g.choices.findIndex(c => c.label === size)) : 0;
      return `<fieldset class="opt-group${g.size ? ' is-size' : ''}"><legend>${esc(g.name)} <small class="${g.required ? '' : 'opt'}">${g.required ? 'Required' : 'Optional'}</small>${g.multi ? '<em class="opt-hint">Choose one or more</em>' : ''}</legend><div class="opt-list">${
      g.choices.map((c, ci) => `<label class="opt"><input type="${g.required && !g.multi ? 'radio' : 'checkbox'}" name="g${gi}" data-group="${esc(g.name)}" data-req="${g.required ? 1 : 0}" data-label="${esc(c.label)}" data-price="${c.price}"${g.size ? ' data-size="1"' : ''} ${g.required && ci === pre ? 'checked' : ''}><span>${esc(c.label)}${c.price ? (g.size ? ` <em>${money(c.price)}</em>` : ` <em>+${money(c.price)}</em>`) : ''}</span></label>`).join('')}</div></fieldset>`;
    }).join('');
    imTotal(); openModal(im);
  };
  im?.addEventListener('change', e => { e.target.closest('.opt-group')?.classList.remove('need'); imTotal(); });
  im?.addEventListener('click', e => {
    const q = e.target.closest('[data-qty]'); if (q) { qty = Math.max(1, Math.min(50, qty + +q.dataset.qty)); $('[data-im-qty]').textContent = qty; imTotal(); }
    if (e.target.closest('[data-im-add]')) {
      // A required group where several can be picked still needs at least one.
      const missing = $$('.opt-group', $('[data-im-opts]')).find(fs => fs.querySelector('[data-req="1"]') && !fs.querySelector('input:checked'));
      if (missing) { missing.classList.add('need'); missing.scrollIntoView({ block: 'center', behavior: 'smooth' }); toast('Please choose ' + (missing.querySelector('legend')?.firstChild?.textContent || 'an option').trim().toLowerCase()); return; }
      const opts = $$('input:checked', $('[data-im-opts]')).map(i => ({ group: i.dataset.group, label: i.dataset.label, price: +i.dataset.price || 0, size: !!i.dataset.size }));
      addToCart({ id: cur.id, qty, opts, note: $('[data-im-note]').value.trim().slice(0, 200) });
      closeModal(im);
    }
  });
  const cardSize = id => $(`[data-dish="${id}"] .size.on`)?.dataset.size;
  document.addEventListener('click', e => {
    const a = e.target.closest('[data-add-item]'); if (a) { e.preventDefault(); openItem(+a.dataset.addItem, cardSize(a.dataset.addItem)); return; }
    // Size buttons on a card: pick one, and the card price follows.
    const sb = e.target.closest('.sizes .size');
    if (sb) {
      const card = sb.closest('[data-dish]');
      $$('.size', card).forEach(b => { const on = b === sb; b.classList.toggle('on', on); b.setAttribute('aria-checked', on); });
      const p = $('[data-card-price]', card); if (p && W.prices) p.textContent = money(+sb.dataset.price);
      return;
    }
    // "Add" on a card: straight into the basket with the chosen size, unless the dish has other choices to make.
    const qa = e.target.closest('[data-quick-add]');
    if (qa) {
      const m = byId[+qa.dataset.quickAdd]; if (!m) return;
      if (m.opts.some(g => !g.size)) { openItem(m.id, cardSize(m.id)); return; }
      const sg = m.opts.find(g => g.size), label = cardSize(m.id);
      const c = sg && (sg.choices.find(x => x.label === label) || sg.choices[0]);
      addToCart({ id: m.id, qty: 1, opts: c ? [{ group: sg.name, label: c.label, price: c.price, size: true }] : [], note: '' });
    }
  });
  // Arrow keys move between size buttons, like a radio group.
  document.addEventListener('keydown', e => {
    const sb = e.target.closest && e.target.closest('.sizes .size'); if (!sb || !['ArrowLeft', 'ArrowRight'].includes(e.key)) return;
    const all = $$('.size', sb.parentElement), n = all[(all.indexOf(sb) + (e.key === 'ArrowRight' ? 1 : all.length - 1)) % all.length];
    n.focus(); n.click(); e.preventDefault();
  });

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
    $('[data-co-back]').hidden = n === 1; $('[data-co-next]').hidden = n === 3; $('[data-co-submit]').hidden = n !== 3; $('[data-co-allergy]') && ($('[data-co-allergy]').hidden = n !== 3);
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
    const al = $('[data-co-allergy] [data-allergy]');
    if (al && !al.checked) { al.focus(); $('[data-co-msg]').textContent = 'Please read the allergy notice and tick the box.'; return; }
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


  /* ---------- Quote request (basket goes to WhatsApp) ---------- */
  const qm = $('[data-quote-modal]'), qf = $('[data-quote-form]');
  if (qm && qf) {
    const qmsg = $('[data-qt-msg]');
    const lineText = l => `${l.qty} × ${byId[l.id].name}${(l.opts || []).length ? ' (' + l.opts.map(o => o.label).join(', ') + ')' : ''}${l.note ? ' “' + l.note + '”' : ''}${W.prices ? ' · ' + money(linePrice(l) * l.qty) : ''}`;
    const syncQ = () => { const f = qf.querySelector('[name=fulfillment]:checked')?.value; $$('[data-when]', qf).forEach(el => el.hidden = el.dataset.when !== f); };
    $('[data-quote]')?.addEventListener('click', () => {
      if (!cart.length) return;
      closeModal(cartEl); qf.hidden = false; $('[data-qt-done]').hidden = true; qmsg.textContent = '';
      $('[data-qt-list]').innerHTML = '<strong>Your list</strong><ul>' + cart.map(l => `<li>${esc(lineText(l))}</li>`).join('') + '</ul>' + (W.prices ? `<p class="qt-total">Estimated total <b>${money(subtotal())}</b></p>` : '');
      syncQ(); openModal(qm);
    });
    qf.addEventListener('change', e => { if (e.target.name === 'fulfillment') syncQ(); });
    qf.addEventListener('submit', async e => {
      e.preventDefault(); qmsg.textContent = '';
      for (const k of ['name', 'phone']) if (!qf[k].value.trim()) { qf[k].focus(); qmsg.textContent = 'Please add your ' + k + '.'; return; }
      if (qf.querySelector('[name=fulfillment]:checked')?.value === 'delivery' && !qf.address.value.trim()) { qf.address.focus(); qmsg.textContent = 'Please add your delivery address.'; return; }
      if (qf.email.value && !qf.email.checkValidity()) { qf.email.focus(); qmsg.textContent = 'That email address does not look right.'; return; }
      const al = qf.querySelector('[data-allergy]');
      if (al && !al.checked) { al.focus(); qmsg.textContent = 'Please read the allergy notice and tick the box.'; return; }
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
          <p class="muted">${win ? 'WhatsApp opened in a new tab. Press <strong>send</strong> there and we\'ll confirm your order.' : 'Tap the button below to send your list on WhatsApp, and we\'ll confirm your order.'}</p>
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

  /* ---------- "Show me how to order": a short guided tour that types out each step ---------- */
  (() => {
    const start = $$('[data-tour-start]'); if (!start.length) return;
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const firstSized = () => $$('[data-dish]').find(d => !d.hidden && d.querySelector('.sizes')) || $$('[data-dish]').find(d => !d.hidden);
    const steps = [
      { el: () => $('.menu-tools'), t: 'Find your dishes', d: 'Tap a section like Rice, Soups or Stews, or search for a dish by name.' },
      { el: () => firstSized()?.querySelector('.sizes') || firstSized(), t: 'Choose a size', d: 'Pick 2 L, a 12" tray or a 24" tray (or pieces). The price on the card changes with the size.' },
      { el: () => firstSized()?.querySelector('[data-quick-add]'), t: 'Add it to your basket', d: 'Tap Add. Repeat for every dish you want. Tap the picture to see details and add a special request.' },
      { el: () => $('.cart-btn'), t: 'Open your basket', d: 'Check your list and the estimated total, and change quantities if you need to.' },
      { el: () => $('.cart-btn'), t: 'Send your request', d: 'Tap Request a quote, add your name and phone, choose your spice level (1 to 5) and pickup or delivery, tick the allergy notice, then send it on WhatsApp. We reply with your final total.' },
    ];
    let i = 0, ring, tip, timer;
    const close = () => { clearInterval(timer); ring?.remove(); tip?.remove(); ring = tip = null; document.removeEventListener('keydown', onKey); window.removeEventListener('resize', place); window.removeEventListener('scroll', place, true); };
    const onKey = e => { if (e.key === 'Escape') close(); if (e.key === 'ArrowRight') go(1); if (e.key === 'ArrowLeft') go(-1); };
    const target = () => steps[i].el();
    function place() {
      const el = target(); if (!el || !ring) return;
      const r = el.getBoundingClientRect(), pad = 8;
      Object.assign(ring.style, { top: r.top - pad + 'px', left: r.left - pad + 'px', width: r.width + pad * 2 + 'px', height: r.height + pad * 2 + 'px' });
      const tw = tip.offsetWidth, th = tip.offsetHeight, vw = innerWidth, vh = innerHeight;
      let top = r.bottom + 16; if (top + th > vh - 12) top = Math.max(12, r.top - th - 16);
      let left = Math.min(Math.max(12, r.left + r.width / 2 - tw / 2), vw - tw - 12);
      tip.style.top = top + 'px'; tip.style.left = left + 'px';
    }
    function type(el, text) {
      clearInterval(timer); el.classList.remove('done');
      if (calm) { el.textContent = text; el.classList.add('done'); return; }
      let n = 0; el.textContent = '';
      timer = setInterval(() => { el.textContent = text.slice(0, ++n); if (n >= text.length) { clearInterval(timer); el.classList.add('done'); } }, 16);
    }
    function show() {
      const st = steps[i], el = target();
      if (!el) { close(); return; }
      el.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
      tip.innerHTML = `<div class="tt-step">Step ${i + 1} of ${steps.length}</div><h4></h4><p aria-live="polite"></p>
        <div class="tt-nav"><button type="button" class="btn btn-ghost btn-sm" data-tt="skip">Close</button><span class="tt-dots">${steps.map((_, k) => `<i class="${k === i ? 'on' : ''}"></i>`).join('')}</span>
        <span>${i ? '<button type="button" class="btn btn-ghost btn-sm" data-tt="back">Back</button>' : ''}<button type="button" class="btn btn-green btn-sm" data-tt="next">${i === steps.length - 1 ? 'Got it' : 'Next'}</button></span></div>`;
      tip.querySelector('h4').textContent = st.t;
      type(tip.querySelector('p'), st.d);
      setTimeout(place, calm ? 0 : 380); place();
      tip.querySelector('[data-tt=next]').focus({ preventScroll: true });
    }
    function go(d) { const n = i + d; if (n < 0) return; if (n >= steps.length) { close(); return; } i = n; show(); }
    start.forEach(b => b.addEventListener('click', () => {
      close(); i = 0;
      ring = document.createElement('div'); ring.className = 'tour-ring';
      tip = document.createElement('div'); tip.className = 'tour-tip'; tip.setAttribute('role', 'dialog'); tip.setAttribute('aria-label', 'How to order');
      document.body.append(ring, tip);
      tip.addEventListener('click', e => { const a = e.target.closest('[data-tt]')?.dataset.tt; if (a === 'next') go(1); if (a === 'back') go(-1); if (a === 'skip') close(); });
      document.addEventListener('keydown', onKey); window.addEventListener('resize', place); window.addEventListener('scroll', place, true);
      show();
    }));
  })();

  renderCart();
})();
