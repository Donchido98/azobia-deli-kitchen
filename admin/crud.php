<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

$t = get('t');
$defs = crud_tables();
if (!isset($defs[$t])) redirect(url('admin/'));
$cfg = $defs[$t];
$self = 'crud.php?t=' . $t;
$id = (int)get('id');

if (is_post()) {
    csrf_check();
    if (input('action') === 'delete') {
        $did = (int)input('id');
        $ok = isset($cfg['can_delete']) ? $cfg['can_delete']($did) : true;
        if ($ok === true) {
            $old = row("SELECT * FROM $t WHERE id = ?", [$did]);
            foreach ($cfg['fields'] as $n => $f) if ($f[1] === 'image' && $old) delete_upload($old[$n]);
            q("DELETE FROM $t WHERE id = ?", [$did]);
            flash(ucfirst($cfg['single']) . ' deleted.');
        } else flash($ok, 'error');
        redirect(url('admin/' . $self));
    }
    try {
        $data = collect_fields($cfg['fields']);
        foreach ($cfg['fields'] as $n => $f) if (!empty($f['required']) && $data[$n] === '') throw new RuntimeException($f[0] . ' is required.');
        if (isset($cfg['before_save'])) $data = $cfg['before_save']($data);
        if ($id) { update($t, $data, 'id = :id', ['id' => $id]); flash(ucfirst($cfg['single']) . ' saved.'); }
        else { insert($t, $data); flash(ucfirst($cfg['single']) . ' added.'); }
        redirect(url('admin/' . $self));
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'error');
    }
}

$editing = get('new') === '1' || $id;
$rec = $id ? row("SELECT * FROM $t WHERE id = ?", [$id]) : null;
if ($id && !$rec) redirect(url('admin/' . $self));

admin_head($cfg['title'], $self);
?>
<?php if ($editing): ?>
  <p><a class="back" href="<?= e($self) ?>">← <?= e($cfg['title']) ?></a></p>
  <form method="post" enctype="multipart/form-data" class="card form-card">
    <?= csrf_field() ?>
    <h3><?= $rec ? 'Edit ' . e($cfg['single']) : 'Add ' . e($cfg['single']) ?></h3>
    <div class="form-grid">
      <?php foreach ($cfg['fields'] as $n => $f) echo field($n, $f, $rec[$n] ?? ($_POST[$n] ?? ($f['default'] ?? ''))); ?>
    </div>
    <div class="form-actions"><button class="btn btn-green">Save</button><a class="btn btn-ghost" href="<?= e($self) ?>">Cancel</a></div>
  </form>
<?php else:
  $list = rows("SELECT * FROM $t ORDER BY {$cfg['order']}"); ?>
  <div class="page-actions">
    <?php if (!empty($cfg['intro'])): ?><p class="muted intro"><?= e($cfg['intro']) ?></p><?php endif; ?>
    <a class="btn btn-gold" href="<?= e($self) ?>&new=1"><?= icon('plus', 16) ?> Add <?= e($cfg['single']) ?></a>
  </div>
  <div class="card">
    <?php if (!$list): ?><div class="empty"><p>Nothing here yet.</p></div><?php else: ?>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><?php foreach ($cfg['list'] as $k => $lbl): ?><th><?= e($lbl) ?></th><?php endforeach; ?><th class="r">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($list as $r): ?>
        <tr>
          <?php foreach ($cfg['list'] as $k => $lbl):
            $v = $r[$k];
            $type = $cfg['fields'][$k][1] ?? 'text';
            if ($type === 'image') $out = $v ? '<img class="thumb sm" src="' . e(img($v)) . '" alt="">' : '';
            elseif ($type === 'checkbox') $out = $v ? '<span class="badge ps-paid">Yes</span>' : '<span class="badge">No</span>';
            elseif ($type === 'money') $out = money($v);
            elseif (isset($cfg['labels'][$k])) $out = e($cfg['labels'][$k][$v] ?? $v);
            elseif ($k === 'rating') $out = str_repeat('★', (int)$v);
            else $out = nl2br(e(mb_strimwidth((string)$v, 0, 90, '…')));
          ?><td><?= $out ?></td><?php endforeach; ?>
          <td class="r nowrap">
            <a class="btn btn-outline btn-sm" href="<?= e($self) ?>&id=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" class="inline" data-confirm="Delete this <?= e($cfg['single']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-ghost btn-sm danger" aria-label="Delete"><?= icon('trash', 16) ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php admin_foot(); ?>
