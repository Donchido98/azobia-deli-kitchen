<?php
/** Customer-facing order view (used by track.php and account/order.php). */

/** Handle "I have paid" form. Returns true if handled. */
function handle_payment_report(array $order): bool
{
    if (!is_post() || input('action') !== 'report_payment') return false;
    csrf_check();
    if ($order['payment_type'] !== 'transfer' || $order['payment_status'] === 'paid') return true;
    $ref = mb_substr(input('payment_ref'), 0, 190);
    try {
        $proof = upload_image('proof', 'proofs');
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'error');
        return true;
    }
    $data = ['payment_status' => 'reported', 'payment_ref' => $ref ?: $order['payment_ref'], 'updated_at' => now()];
    if ($proof) $data['payment_proof'] = $proof;
    update('orders', $data, 'id = :id', ['id' => $order['id']]);
    insert('order_events', ['order_id' => $order['id'], 'status' => $order['status'], 'note' => 'Customer reported payment' . ($ref ? " (ref: $ref)" : ''), 'created_at' => now()]);
    notify_mail(setting('order_email', setting('contact_email')), "💳 Payment reported for {$order['order_no']}",
        "{$order['customer_name']} says they have paid " . money($order['total']) . " for order {$order['order_no']}.\nReference: " . ($ref ?: '-') . "\nPlease check your account and mark it as paid in the admin.");
    flash('Thank you! We will confirm your payment shortly.');
    return true;
}

function render_order(array $order, bool $canReport = true): void
{
    $items = rows('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$order['id']]);
    $events = rows('SELECT * FROM order_events WHERE order_id = ? ORDER BY id DESC', [$order['id']]);
    $cancelled = $order['status'] === 'cancelled';
    ?>
    <div class="order-head">
      <div>
        <span class="eyebrow dark">Order</span>
        <h1 class="h2"><?= e($order['order_no']) ?></h1>
        <p class="muted">Placed <?= e(date('M j, Y · g:i A', strtotime($order['created_at']))) ?> · <?= $order['fulfillment'] === 'delivery' ? 'Delivery' : 'Pickup' ?></p>
      </div>
      <div class="badges">
        <span class="badge st-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span>
        <span class="badge ps-<?= e($order['payment_status']) ?>"><?= e(pay_status_label($order['payment_status'])) ?></span>
      </div>
    </div>

    <?php if (!$cancelled): ?>
    <ol class="timeline">
      <?php foreach (order_timeline($order) as $s): ?>
        <li class="<?= $s['done'] ? 'done' : '' ?> <?= $s['current'] ? 'current' : '' ?>"><span class="tl-dot"><?= $s['done'] ? icon('check', 14) : '' ?></span><span><?= e($s['label']) ?></span></li>
      <?php endforeach; ?>
    </ol>
    <?php else: ?>
      <div class="alert alert-error">This order was cancelled. <?= $order['admin_note'] ? e($order['admin_note']) : 'Please contact us if you have any questions.' ?></div>
    <?php endif; ?>

    <div class="order-grid">
      <section class="card">
        <h3>Items</h3>
        <table class="tbl">
          <?php foreach ($items as $it): ?>
            <tr><td><strong><?= (int)$it['qty'] ?> × <?= e($it['name']) ?></strong><?php if ($it['options_text']): ?><small><?= e($it['options_text']) ?></small><?php endif; ?></td><td class="r"><?= money($it['line_total']) ?></td></tr>
          <?php endforeach; ?>
          <tr class="sub"><td>Subtotal</td><td class="r"><?= money($order['subtotal']) ?></td></tr>
          <tr class="sub"><td><?= $order['fulfillment'] === 'delivery' ? 'Delivery (' . e($order['zone_name']) . ')' : 'Pickup' ?></td><td class="r"><?= (float)$order['delivery_fee'] ? money($order['delivery_fee']) : 'Free' ?></td></tr>
          <tr class="total"><td>Total</td><td class="r"><?= money($order['total']) ?></td></tr>
        </table>
      </section>

      <div class="stack-col">
        <section class="card">
          <h3>Payment · <?= e($order['payment_label']) ?></h3>
          <?php if ($order['payment_type'] === 'transfer'): ?>
            <?php if ($order['payment_status'] === 'paid'): ?>
              <p class="ok-line"><?= icon('check', 18) ?> Payment received. Thank you!</p>
            <?php else: ?>
              <div class="pay-box"><strong>Send <?= money($order['total']) ?> to:</strong><pre><?= e($order['payment_details']) ?></pre><small>Use <b><?= e($order['order_no']) ?></b> as your reference.</small></div>
              <?php if ($canReport && !$cancelled): ?>
                <?php if ($order['payment_status'] === 'reported'): ?><p class="muted tiny">You told us you've paid<?= $order['payment_ref'] ? ' (ref: ' . e($order['payment_ref']) . ')' : '' ?>. We'll confirm shortly. You can update it below.</p><?php endif; ?>
                <form method="post" enctype="multipart/form-data" class="report">
                  <?= csrf_field() ?><input type="hidden" name="action" value="report_payment">
                  <label>Transfer reference or name on payment<input name="payment_ref" value="<?= e($order['payment_ref']) ?>" placeholder="e.g. Zelle confirmation code"></label>
                  <label>Screenshot of payment <small>(optional)</small><input type="file" name="proof" accept="image/*"></label>
                  <button class="btn btn-gold btn-block">I have paid</button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
          <?php else: ?>
            <p><?= $order['payment_type'] === 'cod' ? 'Pay the rider when your food arrives.' : 'Pay when you collect your order.' ?> <?= $order['payment_status'] === 'paid' ? '<strong>Paid ✓</strong>' : '' ?></p>
          <?php endif; ?>
        </section>

        <section class="card">
          <h3><?= $order['fulfillment'] === 'delivery' ? 'Delivery' : 'Pickup' ?> details</h3>
          <dl class="dl">
            <dt>Name</dt><dd><?= e($order['customer_name']) ?></dd>
            <dt>Phone</dt><dd><?= e($order['phone']) ?></dd>
            <?php if ($order['address']): ?><dt>Address</dt><dd><?= nl2br(e($order['address'])) ?></dd><?php endif; ?>
            <?php if ($order['fulfillment'] === 'pickup'): ?><dt>Pickup at</dt><dd><?= e(setting('pickup_address')) ?></dd><?php endif; ?>
            <?php if ($order['scheduled_for']): ?><dt>Requested</dt><dd><?= e($order['scheduled_for']) ?></dd><?php endif; ?>
            <?php if ($order['notes']): ?><dt>Notes</dt><dd><?= nl2br(e($order['notes'])) ?></dd><?php endif; ?>
          </dl>
        </section>

        <?php if ($events): ?>
        <section class="card">
          <h3>Updates</h3>
          <ul class="events">
            <?php foreach ($events as $ev): ?>
              <li><time><?= e(date('M j, g:i A', strtotime($ev['created_at']))) ?></time><span><?= e($ev['note'] ?: status_label((string)$ev['status'])) ?></span></li>
            <?php endforeach; ?>
          </ul>
        </section>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($wa = whatsapp_link("Hello! I have a question about order {$order['order_no']}.")): ?>
      <p class="help-line">Questions about this order? <a href="<?= e($wa) ?>" target="_blank" rel="noopener">Chat with us on WhatsApp</a> or call <a href="<?= e(phone_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a>.</p>
    <?php endif; ?>
    <?php
}

/** Simple top bar for customer pages. */
function customer_header(?array $user): void
{
    ?>
    <header class="nav solid">
      <div class="wrap nav-in">
        <a href="<?= e(url('/')) ?>" class="brand"><?= site_logo(true) ?></a>
        <nav class="nav-links">
          <a href="<?= e(url('/#menu')) ?>">Menu</a>
          <?php if ($user): ?><a href="<?= e(url('account/')) ?>">My orders</a><a href="<?= e(url('account/profile.php')) ?>">Profile</a><?php endif; ?>
        </nav>
        <div class="nav-actions">
          <?php if ($user): ?>
            <?php if (is_admin()): ?><a class="btn btn-gold btn-sm" href="<?= e(url('admin/')) ?>">Admin</a><?php endif; ?>
            <a class="icon-btn" href="<?= e(url('account/logout.php')) ?>" title="Sign out" aria-label="Sign out"><?= icon('logout') ?></a>
          <?php else: ?>
            <a class="btn btn-gold btn-sm" href="<?= e(url('account/login.php')) ?>">Sign in</a>
          <?php endif; ?>
        </div>
      </div>
    </header>
    <?php
}

function customer_footer(): void
{
    whatsapp_fab();
    echo '<footer class="mini-foot"><div class="wrap">© ' . date('Y') . ' ' . e(setting('site_name')) . ' · <a href="' . e(url('/')) . '">Back to website</a></div></footer></body></html>';
}
