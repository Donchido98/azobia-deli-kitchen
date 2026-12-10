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
    const pv = $('[data-pv-img]'); if (pv) pv.src = url;
  }));
  $$('.drop').forEach(d => {
    ['dragenter', 'dragover'].forEach(ev => d.addEventListener(ev, () => d.classList.add('over')));
    ['dragleave', 'drop'].forEach(ev => d.addEventListener(ev, () => d.classList.remove('over')));
  });
  // Live preview on the dish editor
  const form = $('[data-dish-form]');
  if (form) {
    const cur = window.WDK_CUR || '$';
    const sync = () => {
      $('[data-pv-name]').textContent = form.name.value || 'Dish name';
      $('[data-pv-desc]').textContent = form.description.value;
      $('[data-pv-price]').textContent = cur + (parseFloat(form.price.value) || 0).toFixed(2);
    };
    form.addEventListener('input', sync);
  }
})();
