<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
if (is_post()) {
    csrf_check();
    $id = (int)input('id');
    if (input('action') === 'delete') q('DELETE FROM inquiries WHERE id = ?', [$id]);
    elseif (in_array(input('status'), ['new', 'replied', 'booked', 'closed'], true)) q('UPDATE inquiries SET status = ? WHERE id = ?', [input('status'), $id]);
    flash('Saved.');
    redirect(url('admin/inquiries.php'));
}
$list = rows('SELECT * FROM inquiries ORDER BY id DESC LIMIT 200');
$labels = ['new' => 'New', 'replied' => 'Replied', 'booked' => 'Booked', 'closed' => 'Closed'];
admin_head('Catering & messages', 'inquiries.php');
?>
<?php if (!$list): ?><div class="card empty"><p>No requests yet. Catering requests from the website appear here and in your email.</p></div><?php endif; ?>
<div class="inq-list">
<?php foreach ($list as $q): ?>
  <article class="card inq <?= $q['status'] === 'new' ? 'is-new' : '' ?>">
    <div class="card-head">
      <div><strong><?= e($q['name']) ?></strong> <span class="badge"><?= e(ucfirst($q['type'])) ?></span> <small class="muted"><?= e(date('M j, g:i A', strtotime($q['created_at']))) ?></small></div>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
        <select name="status" onchange="this.form.submit()"><?php foreach ($labels as $k => $l): ?><option value="<?= $k ?>" <?= $q['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></form>
    </div>
    <dl class="dl">
      <?php if ($q['phone']): ?><dt>Phone</dt><dd><a href="<?= e(phone_href($q['phone'])) ?>"><?= e($q['phone']) ?></a></dd><?php endif; ?>
      <?php if ($q['email']): ?><dt>Email</dt><dd><a href="mailto:<?= e($q['email']) ?>?subject=<?= rawurlencode('Your catering request · ' . setting('site_name')) ?>"><?= e($q['email']) ?></a></dd><?php endif; ?>
      <?php if ($q['event_date']): ?><dt>Event date</dt><dd><?= e($q['event_date']) ?></dd><?php endif; ?>
      <?php if (!empty($q['event_time'])): ?><dt>Start time</dt><dd><?= e(date('g:i A', strtotime($q['event_time']))) ?></dd><?php endif; ?>
      <?php if (!empty($q['duration'])): ?><dt>Duration</dt><dd><?= e($q['duration']) ?></dd><?php endif; ?>
      <?php if ($q['guests']): ?><dt>Guests</dt><dd><?= e($q['guests']) ?></dd><?php endif; ?>
      <?php if (!empty($q['service_style'])): ?><dt>Service</dt><dd><?= e($q['service_style']) ?></dd><?php endif; ?>
      <?php if (!empty($q['venue'])): ?><dt>Venue</dt><dd><?= nl2br(e($q['venue'])) ?></dd><?php endif; ?>
    </dl>
    <?php if ($q['message']): ?><p class="msg"><?= nl2br(e($q['message'])) ?></p><?php endif; ?>
    <form method="post" class="inline right" data-confirm="Delete this request?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>"><button class="btn btn-ghost btn-sm danger">Delete</button></form>
  </article>
<?php endforeach; ?>
</div>
<?php admin_foot(); ?>
