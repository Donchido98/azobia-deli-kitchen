<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

$id = (int)get('id');
$item = $id ? row('SELECT * FROM menu_items WHERE id = ?', [$id]) : null;
if ($id && !$item) redirect(url('admin/menu.php'));
$cats = rows('SELECT * FROM categories ORDER BY sort, id');
if (!$cats) { flash('Create a menu category first.', 'error'); redirect(url('admin/crud.php?t=categories&new=1')); }

$fields = [
    'name' => ['Dish name', 'text', 'required' => true],
    'category_id' => ['Category', 'select', 'options' => array_column($cats, 'name', 'id')],
    'sizes' => ['Sizes & prices', 'textarea', 'rows' => 4, 'full' => true, 'placeholder' => "2 L = 145\n12\" tray = 175\n24\" tray = 350",
                'help' => 'One size per line: name = price, e.g. 12" tray = 150 or 10 pcs = 80. Customers pick a size with buttons on the dish card. Leave empty to use the single price below.'],
    'price' => ['Price (only for dishes without sizes)', 'money'],
    'description' => ['Description', 'textarea', 'rows' => 3],
    'image' => ['Photo', 'image', 'help' => 'Tip: a square or 4:3 photo, shot from above or at 45°, in daylight, looks best.'],
    'options' => ['Choices & extras', 'textarea', 'rows' => 4, 'placeholder' => "Protein*: Chicken, Beef, Goat meat +3\nSwallow*: Pounded yam, Eba, Fufu\nExtras: Dodo +3, Moi moi +4",
                  'help' => 'One group per line: "Group: choice, choice +price". Add * after the group name to make it required (customer picks one). Add *+ to make it required but let customers pick more than one, e.g. "Protein*+: Chicken, Beef, Goat meat +3". Groups without * let customers tick any.'],
    'tags' => ['Badge', 'text', 'placeholder' => 'e.g. Bestseller, Spicy, New'],
    'spice' => ['Spice level', 'select', 'options' => [0 => 'Not spicy', 1 => 'Mild 🌶', 2 => 'Medium 🌶🌶', 3 => 'Hot 🌶🌶🌶']],
    'sort' => ['Order in menu', 'number'],
    'is_featured' => ['Feature in the hero section', 'checkbox'],
    'is_available' => ['Available to order (untick when sold out)', 'checkbox', 'default' => 1],
];

if (is_post()) {
    csrf_check();
    try {
        $d = collect_fields($fields, 'menu');
        if ($d['name'] === '') throw new RuntimeException('Dish name is required.');
        $d['category_id'] = (int)$d['category_id'];
        $d['slug'] = slugify($d['name']);
        if ($item && $item['image'] && $d['image'] !== $item['image']) delete_upload($item['image']);
        if ($id) update('menu_items', $d, 'id = :id', ['id' => $id]);
        else { $d['created_at'] = now(); $id = insert('menu_items', $d); }
        flash('Dish saved.');
        redirect(url('admin/menu.php'));
    } catch (RuntimeException $e) { flash($e->getMessage(), 'error'); }
}
$val = $item ?? ['category_id' => (int)get('cat'), 'is_available' => 1, 'spice' => 0, 'sort' => 0];
admin_head($item ? 'Edit dish' : 'Add dish', 'menu.php');
?>
<p><a class="back" href="menu.php">← All dishes</a></p>
<div class="edit-split">
  <form method="post" enctype="multipart/form-data" class="card form-card" data-dish-form>
    <?= csrf_field() ?>
    <div class="form-grid">
      <?php foreach ($fields as $n => $f) echo field($n, $f, $val[$n] ?? ($f['default'] ?? '')); ?>
    </div>
    <div class="form-actions"><button class="btn btn-green">Save dish</button><a class="btn btn-ghost" href="menu.php">Cancel</a></div>
  </form>
  <aside class="preview-col">
    <p class="side-h dark">Live preview</p>
    <article class="dish preview" data-preview-card>
      <div class="dish-img"><?php if (trim((string)($val['image'] ?? '')) === ''): ?><?= dish_visual($val + ['name' => 'Dish name'], (string)(array_column($cats, 'name', 'id')[$val['category_id'] ?? 0] ?? '')) ?><img src="" alt="" data-pv-img hidden><?php else: ?><img src="<?= e(img($val['image'])) ?>" alt="" data-pv-img><?php endif; ?></div>
      <div class="dish-body">
        <div class="dish-top"><h3 data-pv-name><?= e($val['name'] ?? 'Dish name') ?></h3><span class="price" data-pv-price><?= money(item_from_price($val)) ?></span></div>
        <p data-pv-desc><?= e($val['description'] ?? '') ?></p>
        <div class="sizes" data-pv-sizes hidden></div>
        <div class="dish-foot"><span></span><span class="btn btn-green btn-sm"><?= icon('plus', 16) ?> Add</span></div>
      </div>
    </article>
  </aside>
</div>
<script>window.WDK_CUR = <?= json_encode(setting('currency_symbol', '$')) ?>;</script>
<?php admin_foot(); ?>
