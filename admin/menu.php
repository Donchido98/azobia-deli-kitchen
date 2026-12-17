<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

if (is_post()) {
    csrf_check();
    $id = (int)input('id');
    if (input('action') === 'toggle') {
        q('UPDATE menu_items SET is_available = 1 - is_available WHERE id = ?', [$id]);
        flash('Availability updated.');
    } elseif (input('action') === 'delete') {
        $it = row('SELECT image FROM menu_items WHERE id = ?', [$id]);
        if ($it) { delete_upload($it['image']); q('DELETE FROM menu_items WHERE id = ?', [$id]); flash('Dish deleted.'); }
    }
    redirect(url('admin/menu.php' . (get('cat') ? '?cat=' . (int)get('cat') : '')));
}
$cats = rows('SELECT * FROM categories ORDER BY sort, id');
$cat = (int)get('cat');
$items = rows('SELECT m.*, c.name cat_name FROM menu_items m LEFT JOIN categories c ON c.id = m.category_id' . ($cat ? ' WHERE m.category_id = ' . $cat : '') . ' ORDER BY c.sort, m.sort, m.id');
admin_head('Dishes', 'menu.php');
?>
<div class="page-actions">
  <div class="tabs" style="margin:0">
    <a href="menu.php" class="<?= !$cat ? 'on' : '' ?>">All (<?= (int)val('SELECT COUNT(*) FROM menu_items') ?>)</a>
    <?php foreach ($cats as $c): ?><a href="?cat=<?= (int)$c['id'] ?>" class="<?= $cat === (int)$c['id'] ? 'on' : '' ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
  </div>
  <a class="btn btn-gold" href="menu_edit.php<?= $cat ? '?cat=' . $cat : '' ?>"><?= icon('plus', 16) ?> Add dish</a>
</div>
<div class="dish-admin-grid">
  <?php foreach ($items as $it): ?>
    <article class="dish-admin <?= $it['is_available'] ? '' : 'off' ?>">
      <a href="menu_edit.php?id=<?= (int)$it['id'] ?>" class="da-img"><?= dish_visual($it, (string)$it['cat_name']) ?><?php if ($it['is_featured']): ?><span class="tag">Featured</span><?php endif; ?></a>
      <div class="da-body">
        <small class="muted"><?= e($it['cat_name']) ?></small>
        <div class="dish-top"><strong><?= e($it['name']) ?></strong><span class="price"><?= ($sz = parse_sizes($it['sizes'] ?? '')) ? 'from ' . money(item_from_price($it)) : money($it['price']) ?></span></div>
        <?php if ($sz): ?><p class="da-sizes"><?php foreach ($sz as $z): ?><span><?= e($z['label']) ?> · <?= money($z['price']) ?></span><?php endforeach; ?></p><?php endif; ?>
        <div class="da-actions">
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
            <button class="switch <?= $it['is_available'] ? 'on' : '' ?>" title="Available to order"><i></i><span><?= $it['is_available'] ? 'Available' : 'Sold out' ?></span></button></form>
          <a class="btn btn-outline btn-sm" href="menu_edit.php?id=<?= (int)$it['id'] ?>">Edit</a>
          <form method="post" class="inline" data-confirm="Delete <?= e($it['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>"><button class="btn btn-ghost btn-sm danger" aria-label="Delete"><?= icon('trash', 16) ?></button></form>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php if (!$items): ?><div class="card empty"><p>No dishes yet.</p><a class="btn btn-gold" href="menu_edit.php">Add your first dish</a></div><?php endif; ?>
<?php admin_foot(); ?>
