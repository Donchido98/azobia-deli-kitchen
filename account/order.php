<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
require dirname(__DIR__) . '/inc/order_view.php';
$user = require_customer();

$order = row('SELECT * FROM orders WHERE order_no = ? AND user_id = ?', [get('no'), $user['id']]);
if (!$order) { flash('We could not find that order.', 'error'); redirect(url('account/')); }
if (handle_payment_report($order)) redirect(url('account/order.php?no=' . rawurlencode($order['order_no'])));

page_head('Order ' . $order['order_no'], 'dash-page', ['dashboard' => true]);
customer_header($user);
?>
<main class="wrap page">
  <p><a class="back" href="./">← All orders</a></p>
  <?= flashes() ?>
  <?php render_order($order); ?>
</main>
<?php customer_footer(); ?>
