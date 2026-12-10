<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
$admin = require_admin();

$order = row('SELECT * FROM orders WHERE id = ?', [(int)get('id')]);
if (!$order) { flash('Order not found.', 'error'); redirect(url('admin/orders.php')); }

if (is_post()) {
    csrf_check();
    $st = input('status'); $ps = input('payment_status'); $note = mb_substr(input('note'), 0, 1000);
    $changes = []; $data = ['updated_at' => now()];
    if (isset(order_statuses()[$st]) && $st !== $order['status']) { $data['status'] = $st; $changes[] = 'Status: ' . status_label($st); }
    if (isset(payment_statuses()[$ps]) && $ps !== $order['payment_status']) { $data['payment_status'] = $ps; $changes[] = 'Payment: ' . pay_status_label($ps); }
    if (input('admin_note') !== (string)$order['admin_note']) $data['admin_note'] = mb_substr(input('admin_note'), 0, 2000);
    update('orders', $data, 'id = :id', ['id' => $order['id']]);
    if ($changes || $note !== '') {
        insert('order_events', ['order_id' => $order['id'], 'status' => $data['status'] ?? $order['status'], 'note' => trim(implode(' · ', $changes) . ($note ? ($changes ? ' — ' : '') . $note : '')), 'by_user' => $admin['id'], 'created_at' => now()]);
        if (input('notify') === '1' && $order['email']) {
            $abs = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
            notify_mail($order['email'], "Update on your order {$order['order_no']}", "Hi {$order['customer_name']},\n\n" . ($changes ? implode("\n", $changes) . "\n" : '') . ($note ? "\n$note\n" : '')
                . "\nTrack your order: {$abs}" . url('track.php?no=' . rawurlencode($order['order_no']) . '&t=' . $order['token']) . "\n\n" . setting('site_name') . "\n" . setting('phone'));
        }
    }
    flash('Order updated.');
    redirect(url('admin/order.php?id=' . $order['id']));
}

$items = rows('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$order['id']]);
$events = rows('SELECT e.*, u.name by_name FROM order_events e LEFT JOIN users u ON u.id = e.by_user WHERE order_id = ? ORDER BY e.id DESC', [$order['id']]);
$wa = preg_replace('/\D+/', '', $order['phone']);
$waLink = $wa ? 'https://wa.me/' . (strlen($wa) === 10 ? '1' . $wa : $wa) . '?text=' . rawurlencode("Hello {$order['customer_name']}, this is " . setting('site_name') . " about your order {$order['order_no']}.") : '';

admin_head('Order ' . $order['order_no'], 'orders.php');
?>
<p class="no-print"><a class="back" href="orders.php">← All orders</a></p>
<div class="order-head">
  <div>
    <h2 class="h2" style="margin:0"><?= e($order['order_no']) ?></h2>
    <p class="muted">Placed <?= e(date('l, M j, Y · g:i A', strtotime($order['created_at']))) ?> · <?= $order['user_id'] ? 'Customer account' : 'Guest checkout' ?></p>
  </div>
  <div class="badges"><span class="badge st-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span><span class="badge ps-<?= e($order['payment_status']) ?>"><?= e(pay_status_label($order['payment_status'])) ?></span>
    <button class="btn btn-outline btn-sm no-print" onclick="print()">Print ticket</button></div>
</div>

<div class="order-grid">
  <div>
    <section class="card">
      <h3>Items</h3>
      <table class="tbl">
        <?php foreach ($items as $it): ?><tr><td><strong><?= (int)$it['qty'] ?> × <?= e($it['name']) ?></strong><?php if ($it['options_text']): ?><small><?= e($it['options_text']) ?></small><?php endif; ?></td><td class="r"><?= money($it['line_total']) ?></td></tr><?php endforeach; ?>
        <tr class="sub"><td>Subtotal</td><td class="r"><?= money($order['subtotal']) ?></td></tr>
        <tr class="sub"><td><?= $order['fulfillment'] === 'delivery' ? 'Delivery · ' . e($order['zone_name']) : 'Pickup' ?></td><td class="r"><?= money($order['delivery_fee']) ?></td></tr>
        <tr class="total"><td>Total</td><td class="r"><?= money($order['total']) ?></td></tr>
      </table>
    </section>
    <section class="card">
      <h3>Customer</h3>
      <dl class="dl">
        <dt>Name</dt><dd><?= e($order['customer_name']) ?></dd>
        <dt>Phone</dt><dd><a href="<?= e(phone_href($order['phone'])) ?>"><?= e($order['phone']) ?></a><?php if ($waLink): ?> · <a href="<?= e($waLink) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?></dd>
        <?php if ($order['email']): ?><dt>Email</dt><dd><a href="mailto:<?= e($order['email']) ?>"><?= e($order['email']) ?></a></dd><?php endif; ?>
        <dt><?= $order['fulfillment'] === 'delivery' ? 'Deliver to' : 'Pickup' ?></dt><dd><?= $order['address'] ? nl2br(e($order['address'])) : 'Customer collects from kitchen' ?></dd>
        <?php if ($order['scheduled_for']): ?><dt>Wanted for</dt><dd><strong><?= e($order['scheduled_for']) ?></strong></dd><?php endif; ?>
        <?php if ($order['notes']): ?><dt>Notes</dt><dd><?= nl2br(e($order['notes'])) ?></dd><?php endif; ?>
      </dl>
    </section>
  </div>
  <div>
    <form method="post" class="card no-print">
      <?= csrf_field() ?>
      <h3>Update order</h3>
      <div class="stack-form" style="margin:0">
        <label>Order status<select name="status"><?php foreach (order_statuses() as $k => $l): ?><option value="<?= e($k) ?>" <?= $order['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
        <label>Payment<select name="payment_status"><?php foreach (payment_statuses() as $k => $l): ?><option value="<?= e($k) ?>" <?= $order['payment_status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
        <div class="quick">
          <?php if ($order['status'] === 'pending'): ?><button class="btn btn-gold btn-sm" name="status" value="confirmed" data-quick>Confirm order</button><?php endif; ?>
          <?php if ($order['payment_status'] !== 'paid'): ?><button class="btn btn-green btn-sm" name="payment_status" value="paid" data-quick>Mark as paid</button><?php endif; ?>
        </div>
        <label>Message to customer <small>(added to their order updates)</small><textarea name="note" rows="2" placeholder="e.g. Your rider is 10 minutes away"></textarea></label>
        <?php if ($order['email']): ?><label class="check"><input type="checkbox" name="notify" value="1" checked> Email this update to the customer</label><?php endif; ?>
        <label>Private kitchen note<textarea name="admin_note" rows="2"><?= e($order['admin_note']) ?></textarea></label>
        <button class="btn btn-green">Save changes</button>
      </div>
    </form>
    <section class="card">
      <h3>Payment · <?= e($order['payment_label']) ?></h3>
      <dl class="dl">
        <dt>Method</dt><dd><?= e(payment_method_label((string)$order['payment_type'])) ?></dd>
        <?php if ($order['payment_ref']): ?><dt>Reference</dt><dd><strong><?= e($order['payment_ref']) ?></strong></dd><?php endif; ?>
      </dl>
      <?php if ($order['payment_proof']): ?><a href="<?= e(img($order['payment_proof'])) ?>" target="_blank"><img class="proof" src="<?= e(img($order['payment_proof'])) ?>" alt="Payment screenshot"></a><?php endif; ?>
    </section>
    <section class="card">
      <h3>History</h3>
      <ul class="events">
        <?php foreach ($events as $ev): ?><li><time><?= e(date('M j, g:i A', strtotime($ev['created_at']))) ?></time><span><?= e($ev['note'] ?: status_label((string)$ev['status'])) ?><?= $ev['by_name'] ? ' <small class="muted">· ' . e($ev['by_name']) . '</small>' : '' ?></span></li><?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>
<?php admin_foot(); ?>
