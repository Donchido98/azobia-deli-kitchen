<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/order_view.php';

$no = strtoupper(get('no', input('no')));
$token = get('t');
$phone = input('phone');
$order = null; $error = '';

if ($no !== '') {
    $o = row('SELECT * FROM orders WHERE order_no = ?', [$no]);
    $digits = fn($s) => substr(preg_replace('/\D+/', '', (string)$s), -7);
    $ok = $o && (
        ($token !== '' && hash_equals($o['token'], $token)) ||
        (isset($_SESSION['my_orders'][$no]) && hash_equals($o['token'], $_SESSION['my_orders'][$no])) ||
        ($phone !== '' && strlen($digits($phone)) >= 7 && $digits($phone) === $digits($o['phone'])) ||
        (current_user() && (int)$o['user_id'] === (int)current_user()['id'])
    );
    if ($ok) {
        $order = $o;
        $_SESSION['my_orders'][$no] = $o['token'];
        if (handle_payment_report($order)) redirect(url('track.php?no=' . rawurlencode($no) . '&t=' . $o['token']));
    } elseif (is_post() || $token !== '') {
        $error = 'We could not find an order with those details. Check the order number and phone number.';
    }
}

page_head($order ? 'Order ' . $order['order_no'] : 'Track your order', 'dash-page', ['dashboard' => true]);
customer_header(current_user());
?>
<main class="wrap page">
  <?= flashes() ?>
  <?php if ($order): ?>
    <?php render_order($order); ?>
  <?php else: ?>
    <div class="auth-card">
      <span class="eyebrow dark">Track your order</span>
      <h1 class="h2">Where's my food?</h1>
      <p class="muted">Enter your order number and the phone number you used at checkout.</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="stack-form">
        <label>Order number<input name="no" value="<?= e($no) ?>" placeholder="WDK-261209-AB12" required></label>
        <label>Phone number<input name="phone" type="tel" value="<?= e($phone) ?>" required></label>
        <button class="btn btn-green btn-lg btn-block">Track order</button>
      </form>
      <p class="tiny muted center">Have an account? <a href="<?= e(url('account/login.php')) ?>">Sign in</a> to see all your orders.</p>
    </div>
  <?php endif; ?>
</main>
<?php customer_footer(); ?>
