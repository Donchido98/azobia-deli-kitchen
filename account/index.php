<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
require dirname(__DIR__) . '/inc/order_view.php';
$user = require_customer();

$orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$user['id']]);
$quotes = rows('SELECT * FROM quotes WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$user['id']]);
$active = array_values(array_filter($orders, fn($o) => !in_array($o['status'], ['completed', 'cancelled'], true)));
$spent = array_sum(array_map(fn($o) => $o['status'] !== 'cancelled' ? (float)$o['total'] : 0, $orders));
$favs = rows('SELECT oi.item_id, oi.name, SUM(oi.qty) n, m.image, m.price FROM order_items oi JOIN orders o ON o.id = oi.order_id LEFT JOIN menu_items m ON m.id = oi.item_id
              WHERE o.user_id = ? AND o.status <> ? GROUP BY oi.item_id, oi.name, m.image, m.price ORDER BY n DESC LIMIT 4', [$user['id'], 'cancelled']);

page_head('My account', 'dash-page', ['dashboard' => true]);
customer_header($user);
?>
<main class="wrap page">
  <?= flashes() ?>
  <div class="welcome">
    <div>
      <span class="eyebrow dark">My account</span>
      <h1 class="h2">Hello, <?= e(strtok($user['name'], ' ')) ?> 👋</h1>
      <p class="muted">Here's everything you've ordered from us.</p>
    </div>
    <a class="btn btn-gold btn-lg" href="<?= e(url('/#menu')) ?>">Order again <?= icon('arrow', 18) ?></a>
  </div>

  <div class="kpis">
    <div class="kpi"><span>Orders</span><strong><?= count($orders) ?></strong></div>
    <div class="kpi"><span>In progress</span><strong><?= count($active) ?></strong></div>
    <?php if (quote_mode()): ?><div class="kpi"><span>Quote requests</span><strong><?= count($quotes) ?></strong></div><?php else: ?><div class="kpi"><span>Total spent</span><strong><?= money($spent) ?></strong></div><?php endif; ?>
  </div>

  <?php foreach ($active as $o): ?>
    <a class="live-order" href="order.php?no=<?= e(rawurlencode($o['order_no'])) ?>">
      <div><strong><?= e($o['order_no']) ?></strong><span class="muted"> · <?= money($o['total']) ?></span></div>
      <ol class="timeline mini"><?php foreach (order_timeline($o) as $s): ?><li class="<?= $s['done'] ? 'done' : '' ?> <?= $s['current'] ? 'current' : '' ?>"><span class="tl-dot"></span><span><?= e($s['label']) ?></span></li><?php endforeach; ?></ol>
      <?php if ($o['payment_type'] === 'transfer' && $o['payment_status'] === 'unpaid'): ?><span class="badge ps-unpaid">Payment needed</span><?php endif; ?>
    </a>
  <?php endforeach; ?>

  <?php if ($favs): ?>
  <section class="card">
    <h3>Your favourites</h3>
    <div class="favs">
      <?php foreach ($favs as $f): ?>
        <a class="fav" href="<?= e(url('/#menu')) ?>"><img src="<?= e(img($f['image'])) ?>" alt=""><span><strong><?= e($f['name']) ?></strong><small>Ordered <?= (int)$f['n'] ?>×</small></span></a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($quotes || quote_mode()): ?>
  <section class="card">
    <h3>My quote requests</h3>
    <?php if (!$quotes): ?><div class="empty"><p>Add dishes to your basket and tap “Request a quote”. We reply on WhatsApp.</p><a class="btn btn-green" href="<?= e(url('/#menu')) ?>">Browse the menu</a></div><?php else: ?>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Request</th><th>Date</th><th>Items</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($quotes as $qt): $its = rows('SELECT qty, name FROM quote_items WHERE quote_id = ? ORDER BY id', [$qt['id']]); ?>
      <tr><td><strong><?= e($qt['quote_no']) ?></strong></td><td><?= e(date('M j, Y', strtotime($qt['created_at']))) ?></td><td><?= e(implode(', ', array_map(fn($i) => $i['qty'] . '× ' . $i['name'], $its))) ?></td><td><span class="badge qs-<?= e($qt['status']) ?>"><?= e(quote_statuses()[$qt['status']] ?? $qt['status']) ?></span></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($orders || !quote_mode()): ?>
  <section class="card">
    <h3>Order history</h3>
    <?php if (!$orders): ?>
      <div class="empty"><p>No orders yet. Your first plate of jollof is waiting!</p><a class="btn btn-green" href="<?= e(url('/#menu')) ?>">Browse the menu</a></div>
    <?php else: ?>
      <div class="tbl-wrap"><table class="tbl list">
        <thead><tr><th>Order</th><th>Date</th><th>Type</th><th>Status</th><th>Payment</th><th class="r">Total</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr onclick="location.href='order.php?no=<?= e(rawurlencode($o['order_no'])) ?>'">
            <td><a href="order.php?no=<?= e(rawurlencode($o['order_no'])) ?>"><strong><?= e($o['order_no']) ?></strong></a></td>
            <td><?= e(date('M j, Y', strtotime($o['created_at']))) ?></td>
            <td><?= $o['fulfillment'] === 'delivery' ? 'Delivery' : 'Pickup' ?></td>
            <td><span class="badge st-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
            <td><span class="badge ps-<?= e($o['payment_status']) ?>"><?= e(pay_status_label($o['payment_status'])) ?></span></td>
            <td class="r"><strong><?= money($o['total']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</main>
<?php customer_footer(); ?>
