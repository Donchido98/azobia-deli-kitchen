/* Admin helpers: sidebar, confirm dialogs, image previews, live dish preview. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  $('[data-side-toggle]')?.addEventListener('click', () => $('[data-side]').classList.toggle('open'));
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
  // Image preview inside upload fields
  $$('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
    const f = inp.files?.[0]; if (!f) return;
    const url = URL.createObjectURL(f);
    const row = inp.closest('.img-row');
    let img = row.querySelector('img.thumb');
    if (!img) { img = document.createElement('img'); img.className = 'thumb'; row.prepend(img); }
    img.src = url;
    inp.closest('.drop').querySelector('span').firstChild.textContent = f.name;
    const pv = $('[data-pv-img]'); if (pv) { pv.src = url; pv.hidden = false; pv.parentElement.querySelector('.dish-ph')?.remove(); }
  }));
  $$('.drop').forEach(d => {
    ['dragenter', 'dragover'].forEach(ev => d.addEventListener(ev, () => d.classList.add('over')));
    ['dragleave', 'drop'].forEach(ev => d.addEventListener(ev, () => d.classList.remove('over')));
  });
  // Live preview on the dish editor
  const form = $('[data-dish-form]');
  if (form) {
    const cur = window.WDK_CUR || '$';
    const fmt = n => cur + (parseFloat(n) || 0).toFixed(2);
    const ta = form.querySelector('textarea[name=sizes]');
    const readSizes = () => (ta ? ta.value : '').split(/\r?\n/).map(l => l.trim()).filter(Boolean).map(l => {
      const m = l.match(/^(.*?)\s*[=|]\s*\$?\s*([0-9]+(?:\.[0-9]+)?)\s*$/);
      return m ? { label: m[1].trim(), price: m[2] } : { label: l, price: '' };
    });
    const sync = () => {
      $('[data-pv-name]').textContent = form.name.value || 'Dish name';
      $('[data-pv-desc]').textContent = form.description.value;
      const sz = readSizes().filter(s => s.label);
      $('[data-pv-price]').textContent = sz.length ? fmt(sz[0].price) : fmt(form.price.value);
      const box = $('[data-pv-sizes]');
      if (box) { box.hidden = !sz.length; box.innerHTML = sz.map((s, i) => `<span class="size${i ? '' : ' on'}"><b></b><small></small></span>`).join('');
        $$('.size', box).forEach((el, i) => { el.querySelector('b').textContent = sz[i].label; el.querySelector('small').textContent = fmt(sz[i].price); }); }
    };
    form.addEventListener('input', sync);

    // Sizes: a row per size (name + price) instead of typing lines. The textarea stays the real field.
    if (ta) {
      const lbl = ta.closest('label');
      const ed = document.createElement('div'); ed.className = 'size-editor';
      lbl.after(ed); lbl.hidden = true;
      const presets = [['2 L, 12" tray, 24" tray', ['2 L', '12" tray', '24" tray']], ['12" tray, 24" tray', ['12" tray', '24" tray']], ['10 pcs, 20 pcs', ['10 pcs', '20 pcs']], ['12 pcs, 24 pcs', ['12 pcs', '24 pcs']]];
      const write = () => { ta.value = $$('.size-row', ed).map(r => { const l = r.querySelector('[data-l]').value.trim(), p = r.querySelector('[data-p]').value.trim(); return l ? (p !== '' ? `${l} = ${p}` : l) : ''; }).filter(Boolean).join('\n'); sync(); };
      const row = (l = '', p = '') => {
        const r = document.createElement('div'); r.className = 'size-row';
        r.innerHTML = `<input data-l placeholder='e.g. 12" tray' aria-label="Size name"><span class="money-in"><i>${cur}</i><input data-p type="number" step="0.01" min="0" placeholder="0.00" aria-label="Price"></span><button type="button" class="btn btn-ghost btn-sm danger" data-x aria-label="Remove size">Remove</button>`;
        r.querySelector('[data-l]').value = l; r.querySelector('[data-p]').value = p; return r;
      };
      const render = list => {
        ed.innerHTML = `<span class="lbl">Sizes &amp; prices</span><div data-rows class="size-editor"></div>
          <div class="size-presets"><button type="button" class="btn btn-outline btn-sm" data-add>+ Add size</button><span class="muted">Quick start:</span>${presets.map((p, i) => `<button type="button" class="btn btn-ghost btn-sm" data-preset="${i}">${p[0].replace(/"/g, '&quot;')}</button>`).join('')}</div>
          <small class="muted">Customers choose a size with buttons on the dish card. The first size is selected by default. No sizes means the dish uses the single price below.</small>`;
        const rows = $('[data-rows]', ed); list.forEach(s => rows.append(row(s.label, s.price)));
      };
      render(readSizes());
      ed.addEventListener('input', write);
      ed.addEventListener('click', e => {
        const rows = $('[data-rows]', ed);
        if (e.target.closest('[data-x]')) { e.target.closest('.size-row').remove(); write(); }
        if (e.target.closest('[data-add]')) { const r = row(); rows.append(r); r.querySelector('[data-l]').focus(); }
        const pr = e.target.closest('[data-preset]');
        if (pr) {
          const keep = Object.fromEntries(readSizes().map(s => [s.label, s.price]));
          rows.innerHTML = ''; presets[+pr.dataset.preset][1].forEach(l => rows.append(row(l, keep[l] || ''))); write();
          rows.querySelector('[data-p]')?.focus();
        }
      });
    }
    sync();
  }
})();
