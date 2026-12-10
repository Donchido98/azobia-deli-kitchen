<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

$today = date('Y-m-d');
$todayOrders = rows("SELECT * FROM orders WHERE created_at >= ? AND status <> 'cancelled'", [$today . ' 00:00:00']);
$todayRev = array_sum(array_column($todayOrders, 'total'));
$pending = (int)val("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
$reported = (int)val("SELECT COUNT(*) FROM orders WHERE payment_status = 'reported'");
$unpaidTotal = (float)val("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status IN ('unpaid','reported') AND status NOT IN ('cancelled')");
$inq = (int)val("SELECT COUNT(*) FROM inquiries WHERE status = 'new'");
$newQuotes = (int)val("SELECT COUNT(*) FROM quotes WHERE status = 'new'");
$weekQuotes = (int)val('SELECT COUNT(*) FROM quotes WHERE created_at >= ?', [date('Y-m-d', strtotime('-6 days')) . ' 00:00:00']);
$recentQuotes = rows('SELECT * FROM quotes ORDER BY id DESC LIMIT 6');

// Last 14 days revenue
$from = date('Y-m-d', strtotime('-13 days'));
$days = [];
for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i days"))] = 0.0;
foreach (rows("SELECT created_at, total FROM orders WHERE created_at >= ? AND status <> 'cancelled'", [$from . ' 00:00:00']) as $r) {
    $d = substr($r['created_at'], 0, 10); if (isset($days[$d])) $days[$d] += (float)$r['total'];
}
$max = max(1, max($days));
$weekRev = array_sum(array_slice($days, -7));

$top = rows("SELECT oi.name, SUM(oi.qty) n, SUM(oi.line_total) rev FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.status <> 'cancelled' AND o.created_at >= ? GROUP BY oi.name ORDER BY n DESC LIMIT 5", [date('Y-m-d', strtotime('-30 days'))]);
$recent = rows('SELECT * FROM orders ORDER BY id DESC LIMIT 8');

admin_head('Dashboard', 'index.php');
?>
<?php if (quote_mode()): ?>
<div class="kpis">
  <a class="kpi <?= $newQuotes ? 'warn' : 'alt' ?>" href="quotes.php?status=new"><span>New quote requests</span><strong><?= $newQuotes ?></strong><small>Reply with a price on WhatsApp</small></a>
  <a class="kpi" href="quotes.php"><span>Requests this week</span><strong><?= $weekQuotes ?></strong><small><?= $inq ?> new catering / messages</small></a>
</div>
<section class="card">
  <div class="card-head"><h3>Latest quote requests</h3><a class="btn btn-outline btn-sm" href="quotes.php">All requests</a></div>
  <?php if (!$recentQuotes): ?><div class="empty"><p>No quote requests yet.</p></div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl list"><thead><tr><th>Request</th><th>Customer</th><th>Type</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($recentQuotes as $qt): ?><tr onclick="location.href='quotes.php?id=<?= (int)$qt['id'] ?>'"><td><a href="quotes.php?id=<?= (int)$qt['id'] ?>"><strong><?= e($qt['quote_no']) ?></strong></a><small><?= e(date('M j, g:i A', strtotime($qt['created_at']))) ?> · <?= (int)$qt['item_count'] ?> items</small></td><td><?= e($qt['customer_name']) ?><small><?= e($qt['phone']) ?></small></td><td><?= $qt['fulfillment'] === 'delivery' ? 'Delivery' : 'Pickup' ?></td><td><span class="badge qs-<?= e($qt['status']) ?>"><?= e(quote_statuses()[$qt['status']] ?? $qt['status']) ?></span></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
<div class="kpis">
  <div class="kpi"><span>Today's orders</span><strong><?= count($todayOrders) ?></strong><small><?= money($todayRev) ?> in sales</small></div>
  <a class="kpi <?= $pending ? 'warn' : 'alt' ?>" href="orders.php?status=pending"><span>New, not confirmed</span><strong><?= $pending ?></strong><small>Tap to review</small></a>
  <a class="kpi alt" href="orders.php?pay=reported"><span>Payments to check</span><strong><?= $reported ?></strong><small><?= money($unpaidTotal) ?> still unpaid</small></a>
  <div class="kpi"><span>Last 7 days</span><strong><?= money($weekRev) ?></strong><small><?= $inq ?> new catering / messages</small></div>
</div>

<div class="grid-2">
  <section class="card">
    <h3>Sales · last 14 days</h3>
    <div class="bars" role="img" aria-label="Daily sales chart">
      <?php foreach ($days as $d => $v): ?>
        <div class="bar" title="<?= e(date('D M j', strtotime($d))) ?>: <?= money($v) ?>"><span style="height:<?= max(2, round($v / $max * 100)) ?>%"><?php if ($v): ?><em><?= e(setting('currency_symbol', '$')) . number_format($v) ?></em><?php endif; ?></span><small><?= e(date('j', strtotime($d))) ?></small></div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="card">
    <h3>Top dishes · 30 days</h3>
    <?php if (!$top): ?><p class="muted">Your best sellers will show here once orders come in.</p><?php endif; ?>
    <ol class="top-list">
      <?php foreach ($top as $t): ?><li><span><?= e($t['name']) ?></span><b><?= (int)$t['n'] ?> sold</b></li><?php endforeach; ?>
    </ol>
  </section>
</div>

<section class="card">
  <div class="card-head"><h3>Latest orders</h3><a class="btn btn-outline btn-sm" href="orders.php">All orders</a></div>
  <?php if (!$recent): ?><div class="empty"><p>No orders yet. Share your website link to get the first one!</p></div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl list">
    <thead><tr><th>Order</th><th>Customer</th><th>Type</th><th>Status</th><th>Payment</th><th class="r">Total</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $o): ?>
      <tr onclick="location.href='order.php?id=<?= (int)$o['id'] ?>'">
        <td><a href="order.php?id=<?= (int)$o['id'] ?>"><strong><?= e($o['order_no']) ?></strong></a><small><?= e(date('M j, g:i A', strtotime($o['created_at']))) ?></small></td>
        <td><?= e($o['customer_name']) ?><small><?= e($o['phone']) ?></small></td>
        <td><?= $o['fulfillment'] === 'delivery' ? 'Delivery' : 'Pickup' ?></td>
        <td><span class="badge st-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
        <td><span class="badge ps-<?= e($o['payment_status']) ?>"><?= e(pay_status_label($o['payment_status'])) ?></span><small><?= e($o['payment_label']) ?></small></td>
        <td class="r"><strong><?= money($o['total']) ?></strong></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php admin_foot(); ?>
