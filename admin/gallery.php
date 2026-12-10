<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

if (is_post()) {
    csrf_check();
    $a = input('action');
    try {
        if ($a === 'upload') {
            $n = 0;
            $files = $_FILES['photos'] ?? null;
            if ($files && is_array($files['name'])) {
                foreach ($files['name'] as $i => $nm) {
                    $_FILES['one'] = ['name' => $nm, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
                    if ($p = upload_image('one', 'gallery')) { insert('gallery', ['image' => $p, 'caption' => '', 'sort' => (int)val('SELECT COALESCE(MAX(sort),0)+1 FROM gallery')]); $n++; }
                }
            }
            flash($n ? "$n photo(s) added." : 'Choose at least one photo.', $n ? 'success' : 'error');
        } elseif ($a === 'save') {
            foreach ((array)($_POST['caption'] ?? []) as $gid => $cap) q('UPDATE gallery SET caption = ?, sort = ? WHERE id = ?', [mb_substr((string)$cap, 0, 200), (int)($_POST['sort'][$gid] ?? 0), (int)$gid]);
            flash('Gallery saved.');
        } elseif ($a === 'delete') {
            $g = row('SELECT * FROM gallery WHERE id = ?', [(int)input('id')]);
            if ($g) { delete_upload($g['image']); q('DELETE FROM gallery WHERE id = ?', [$g['id']]); flash('Photo removed.'); }
        }
    } catch (RuntimeException $e) { flash($e->getMessage(), 'error'); }
    redirect(url('admin/gallery.php'));
}
$photos = rows('SELECT * FROM gallery ORDER BY sort, id');
admin_head('Gallery', 'gallery.php');
?>
<form method="post" enctype="multipart/form-data" class="card upload-card">
  <?= csrf_field() ?><input type="hidden" name="action" value="upload">
  <label class="drop big"><input type="file" name="photos[]" accept="image/*" multiple required onchange="this.form.submit()"><?= icon('image', 30) ?><span>Drop photos here or click to upload<small>Add several at once · JPG, PNG or WebP</small></span></label>
</form>
<form method="post" id="gal-save"><?= csrf_field() ?><input type="hidden" name="action" value="save"></form>
<div class="gal-admin">
  <?php foreach ($photos as $g): ?>
    <figure>
      <img src="<?= e(img($g['image'])) ?>" alt="" loading="lazy">
      <input form="gal-save" name="caption[<?= (int)$g['id'] ?>]" value="<?= e($g['caption']) ?>" placeholder="Caption">
      <div class="row-between"><input form="gal-save" type="number" name="sort[<?= (int)$g['id'] ?>]" value="<?= (int)$g['sort'] ?>" class="sort-in" title="Order">
        <form method="post" class="inline" data-confirm="Remove this photo?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn btn-ghost btn-sm danger"><?= icon('trash', 16) ?></button></form></div>
    </figure>
  <?php endforeach; ?>
</div>
<?php if ($photos): ?><p><button class="btn btn-green" form="gal-save">Save captions & order</button></p><?php endif; ?>
<?php admin_foot(); ?>
