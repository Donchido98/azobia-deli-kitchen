<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

$status = get('status'); $pay = get('pay'); $s = get('q'); $type = get('type');
$where = []; $p = [];
if ($status && isset(order_statuses()[$status])) { $where[] = 'status = ?'; $p[] = $status; }
if ($status === 'active') $where[] = "status NOT IN ('completed','cancelled')";
if ($pay && isset(payment_statuses()[$pay])) { $where[] = 'payment_status = ?'; $p[] = $pay; }
if (in_array($type, ['delivery', 'pickup'], true)) { $where[] = 'fulfillment = ?'; $p[] = $type; }
if ($s !== '') { $where[] = '(order_no LIKE ? OR customer_name LIKE ? OR phone LIKE ? OR email LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%"); }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int)val("SELECT COUNT(*) FROM orders $w", $p);
[$page, $pages, $off] = paginate($total, 25, (int)get('page', '1'));
$orders = rows("SELECT * FROM orders $w ORDER BY id DESC LIMIT 25 OFFSET $off", $p);
$qs = fn(array $over) => '?' . http_build_query(array_filter(array_merge(['status' => $status, 'pay' => $pay, 'q' => $s, 'type' => $type], $over), fn($v) => $v !== '' && $v !== null));

admin_head('Orders', 'orders.php');
?>
<div class="tabs">
  <a href="<?= e($qs(['status' => '', 'page' => ''])) ?>" class="<?= !$status ? 'on' : '' ?>">All</a>
  <a href="<?= e($qs(['status' => 'active', 'page' => ''])) ?>" class="<?= $status === 'active' ? 'on' : '' ?>">Active</a>
  <?php foreach (order_statuses() as $k => $l): ?><a href="<?= e($qs(['status' => $k, 'page' => ''])) ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= e($l) ?></a><?php endforeach; ?>
</div>
<form class="filters card" method="get">
  <input type="hidden" name="status" value="<?= e($status) ?>">
  <input name="q" value="<?= e($s) ?>" placeholder="Search order no., name, phone, email">
  <select name="pay"><option value="">Any payment</option><?php foreach (payment_statuses() as $k => $l): ?><option value="<?= e($k) ?>" <?= $pay === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select name="type"><option value="">Delivery & pickup</option><option value="delivery" <?= $type === 'delivery' ? 'selected' : '' ?>>Delivery</option><option value="pickup" <?= $type === 'pickup' ? 'selected' : '' ?>>Pickup</option></select>
  <button class="btn btn-green btn-sm">Filter</button>
</form>
<div class="card">
  <?php if (!$orders): ?><div class="empty"><p>No orders match.</p></div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl list">
    <thead><tr><th>Order</th><th>Customer</th><th>Type</th><th>Status</th><th>Payment</th><th class="r">Total</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr onclick="location.href='order.php?id=<?= (int)$o['id'] ?>'">
        <td><a href="order.php?id=<?= (int)$o['id'] ?>"><strong><?= e($o['order_no']) ?></strong></a><small><?= e(date('M j, g:i A', strtotime($o['created_at']))) ?></small></td>
        <td><?= e($o['customer_name']) ?><small><?= e($o['phone']) ?><?= $o['user_id'] ? ' · account' : ' · guest' ?></small></td>
        <td><?= $o['fulfillment'] === 'delivery' ? 'Delivery<small>' . e($o['zone_name']) . '</small>' : 'Pickup' ?><?= $o['scheduled_for'] ? '<small>For ' . e($o['scheduled_for']) . '</small>' : '' ?></td>
        <td><span class="badge st-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
        <td><span class="badge ps-<?= e($o['payment_status']) ?>"><?= e(pay_status_label($o['payment_status'])) ?></span><small><?= e($o['payment_label']) ?></small></td>
        <td class="r"><strong><?= money($o['total']) ?></strong></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?><nav class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><a href="<?= e($qs(['page' => $i])) ?>" class="<?= $i === $page ? 'on' : '' ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
  <?php endif; ?>
</div>
<?php admin_foot(); ?>
