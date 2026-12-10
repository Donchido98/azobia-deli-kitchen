<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
if (is_post()) {
    csrf_check();
    q("UPDATE users SET active = 1 - active WHERE id = ? AND role = 'customer'", [(int)input('id')]);
    flash('Customer updated.');
    redirect(url('admin/customers.php'));
}
$s = get('q');
$p = []; $w = "WHERE u.role = 'customer'";
if ($s !== '') { $w .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; $p = ["%$s%", "%$s%", "%$s%"]; }
$list = rows("SELECT u.*, COUNT(o.id) orders, COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total ELSE 0 END),0) spent, MAX(o.created_at) last_order
              FROM users u LEFT JOIN orders o ON o.user_id = u.id $w GROUP BY u.id, u.name, u.email, u.phone, u.password, u.role, u.address, u.active, u.created_at, u.last_login ORDER BY spent DESC, u.id DESC LIMIT 300", $p);
$guests = rows("SELECT customer_name, phone, email, COUNT(*) orders, SUM(total) spent, MAX(created_at) last_order FROM orders WHERE user_id IS NULL AND status <> 'cancelled' GROUP BY customer_name, phone, email ORDER BY last_order DESC LIMIT 100");
admin_head('Customers', 'customers.php');
?>
<form class="filters card" method="get"><input name="q" value="<?= e($s) ?>" placeholder="Search name, email or phone"><button class="btn btn-green btn-sm">Search</button></form>
<section class="card">
  <h3>Registered customers (<?= count($list) ?>)</h3>
  <?php if (!$list): ?><p class="muted">No registered customers yet.</p><?php else: ?>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Name</th><th>Contact</th><th>Orders</th><th>Spent</th><th>Last order</th><th class="r">Access</th></tr></thead>
    <tbody><?php foreach ($list as $c): ?>
      <tr><td><strong><?= e($c['name']) ?></strong><small>Joined <?= e(date('M Y', strtotime((string)$c['created_at']))) ?></small></td>
        <td><?= e($c['email']) ?><small><?= e($c['phone']) ?></small></td>
        <td><a href="orders.php?q=<?= e(rawurlencode($c['email'])) ?>"><?= (int)$c['orders'] ?></a></td><td><?= money($c['spent']) ?></td>
        <td><?= $c['last_order'] ? e(date('M j, Y', strtotime($c['last_order']))) : '—' ?></td>
        <td class="r"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="switch <?= $c['active'] ? 'on' : '' ?>"><i></i><span><?= $c['active'] ? 'Active' : 'Blocked' ?></span></button></form></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
<section class="card">
  <h3>Guest customers</h3>
  <?php if (!$guests): ?><p class="muted">Guests who order without an account will show here.</p><?php else: ?>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Name</th><th>Contact</th><th>Orders</th><th>Spent</th><th>Last order</th></tr></thead>
    <tbody><?php foreach ($guests as $g): ?><tr><td><strong><?= e($g['customer_name']) ?></strong></td><td><?= e($g['email']) ?><small><?= e($g['phone']) ?></small></td><td><a href="orders.php?q=<?= e(rawurlencode($g['phone'])) ?>"><?= (int)$g['orders'] ?></a></td><td><?= money($g['spent']) ?></td><td><?= e(date('M j, Y', strtotime($g['last_order']))) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php admin_foot(); ?>
