<?php
/** Place an order (AJAX from the checkout modal). Prices are always recalculated on the server. */
require dirname(__DIR__) . '/inc/bootstrap.php';

if (!is_post()) json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
$t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
if (!is_string($t) || !hash_equals(csrf_token(), $t)) json_out(['ok' => false, 'error' => 'Your session expired. Please refresh the page and try again.'], 419);
if (input('website') !== '') json_out(['ok' => false, 'error' => 'Could not place the order.'], 400);
if (setting('ordering_open', '1') !== '1') json_out(['ok' => false, 'error' => setting('closed_message', 'Online ordering is closed right now.')]);

// Light rate limit: 6 orders per 10 minutes per session.
$_SESSION['order_times'] = array_filter($_SESSION['order_times'] ?? [], fn($x) => $x > time() - 600);
if (count($_SESSION['order_times']) >= 6) json_out(['ok' => false, 'error' => 'Too many orders in a short time. Please call us to complete your order.']);

$user = current_user();
$name = mb_substr(input('name'), 0, 120);
$phone = mb_substr(input('phone'), 0, 40);
$email = mb_substr($user['email'] ?? input('email'), 0, 190);
$fulfillment = input('fulfillment') === 'delivery' ? 'delivery' : 'pickup';
$spiceLevel = max(0, min(5, (int)input('spice_level')));
if (setting('allergy_notice') && input('allergy_ok') !== '1') json_out(['ok' => false, 'error' => 'Please read the allergy notice and tick the box.']);
$address = mb_substr(input('address'), 0, 500);
$notes = mb_substr(input('notes'), 0, 1000);
$sched = trim(input('sched_date') . ' ' . input('sched_time'));

if ($name === '' || $phone === '') json_out(['ok' => false, 'error' => 'Please add your name and phone number.']);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please check your email address.']);

/* ---- Cart: rebuild from the database ---- */
$cart = json_decode((string)($_POST['cart'] ?? '[]'), true);
if (!is_array($cart) || !$cart) json_out(['ok' => false, 'error' => 'Your basket is empty.']);
$lines = []; $subtotal = 0.0;
foreach (array_slice($cart, 0, 60) as $c) {
    $item = row('SELECT * FROM menu_items WHERE id = ? AND is_available = 1', [(int)($c['id'] ?? 0)]);
    if (!$item) json_out(['ok' => false, 'error' => 'One of the dishes in your basket is no longer available. Please remove it and try again.']);
    $qty = max(1, min(50, (int)($c['qty'] ?? 1)));
    $groups = item_groups($item);
    $chosen = is_array($c['opts'] ?? null) ? $c['opts'] : [];
    $unit = (float)$item['price']; $picked = [];
    foreach ($groups as $g) {
        $hit = array_values(array_filter($chosen, fn($o) => ($o['group'] ?? '') === $g['name']));
        $valid = [];
        foreach ($hit as $o) foreach ($g['choices'] as $ch) if ($ch['label'] === ($o['label'] ?? null)) $valid[] = $ch;
        if ($g['required'] && !$valid) json_out(['ok' => false, 'error' => "Please choose a {$g['name']} for {$item['name']}."]);
        if ($g['required'] && empty($g['multi'])) $valid = array_slice($valid, 0, 1);
        foreach ($valid as $v) { if ($g['size']) $unit = $v['price']; else $unit += $v['price']; $picked[] = $g['name'] . ': ' . $v['label']; }
    }
    $note = mb_substr(trim((string)($c['note'] ?? '')), 0, 200);
    if ($note !== '') $picked[] = 'Note: ' . $note;
    $line = round($unit * $qty, 2);
    $subtotal += $line;
    $lines[] = ['item_id' => (int)$item['id'], 'name' => $item['name'], 'unit_price' => $unit, 'qty' => $qty, 'options_text' => implode(' · ', $picked), 'line_total' => $line];
}

/* ---- Fulfilment ---- */
$zone = null; $fee = 0.0;
if ($fulfillment === 'delivery') {
    $zone = row('SELECT * FROM delivery_zones WHERE id = ? AND active = 1', [(int)input('zone_id')]);
    if (!$zone) json_out(['ok' => false, 'error' => 'Please choose your delivery area.']);
    if ($address === '') json_out(['ok' => false, 'error' => 'Please add your delivery address.']);
    if ($subtotal < (float)$zone['min_order']) json_out(['ok' => false, 'error' => 'The minimum order for ' . $zone['name'] . ' is ' . money($zone['min_order']) . '.']);
    $fee = (float)$zone['fee'];
}

/* ---- Payment ---- */
$pm = row('SELECT * FROM payment_methods WHERE id = ? AND active = 1', [(int)input('payment_method_id')]);
if (!$pm) json_out(['ok' => false, 'error' => 'Please choose how you will pay.']);
if ($pm['type'] === 'cod' && $fulfillment !== 'delivery') json_out(['ok' => false, 'error' => 'Pay on delivery is only for delivery orders.']);
if ($pm['type'] === 'store' && $fulfillment !== 'pickup') json_out(['ok' => false, 'error' => 'Pay at pickup is only for pickup orders.']);

/* ---- Optional account creation ("save my details") ---- */
$accountCreated = false;
if (!$user && input('save_account') === '1') {
    $pw = (string)($_POST['password'] ?? '');
    if (!$email) json_out(['ok' => false, 'error' => 'Add your email to save your details.']);
    if (strlen($pw) < 8) json_out(['ok' => false, 'error' => 'Your password must be at least 8 characters.']);
    if (val('SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?)', [$email])) {
        json_out(['ok' => false, 'error' => 'That email already has an account. Sign in first, or untick "Save my details".']);
    }
}

$total = round($subtotal + $fee, 2);
$pdo = db();
$pdo->beginTransaction();
try {
    if (!$user && input('save_account') === '1') {
        $uid = insert('users', ['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT), 'role' => 'customer', 'address' => $address, 'active' => 1, 'created_at' => now()]);
        $user = row('SELECT * FROM users WHERE id = ?', [$uid]);
        $accountCreated = true;
    } elseif ($user) {
        // Keep the customer's saved details fresh.
        update('users', ['phone' => $phone, 'address' => $address ?: ($user['address'] ?? '')], 'id = :id', ['id' => $user['id']]);
    }

    $orderNo = new_order_number();
    $token = bin2hex(random_bytes(16));
    $oid = insert('orders', [
        'order_no' => $orderNo, 'token' => $token, 'user_id' => $user['id'] ?? null,
        'customer_name' => $name, 'phone' => $phone, 'email' => $email,
        'fulfillment' => $fulfillment, 'zone_id' => $zone['id'] ?? null, 'zone_name' => $zone['name'] ?? null,
        'address' => $fulfillment === 'delivery' ? $address : null, 'notes' => trim(($spiceLevel ? "Spice level: $spiceLevel of 5\n" : '') . $notes), 'scheduled_for' => $sched ?: null,
        'subtotal' => round($subtotal, 2), 'delivery_fee' => $fee, 'total' => $total,
        'payment_method_id' => $pm['id'], 'payment_type' => $pm['type'], 'payment_label' => $pm['label'], 'payment_details' => $pm['details'],
        'payment_status' => 'unpaid', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach ($lines as $l) insert('order_items', $l + ['order_id' => $oid]);
    insert('order_events', ['order_id' => $oid, 'status' => 'pending', 'note' => 'Order placed online', 'created_at' => now()]);
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('WDK order failed: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'We could not save your order. Please try again or call us.'], 500);
}

if ($accountCreated) login_user($user);
$_SESSION['order_times'][] = time();
$_SESSION['my_orders'][$orderNo] = $token;

/* ---- Notifications ---- */
$trackUrl = url('track.php?no=' . rawurlencode($orderNo) . '&t=' . $token);
$abs = (isset($_SERVER['HTTP_HOST']) ? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : '');
$itemsText = implode("\n", array_map(fn($l) => "  {$l['qty']} × {$l['name']}" . ($l['options_text'] ? " ({$l['options_text']})" : '') . ' — ' . money($l['line_total']), $lines));
$sum = "Order: $orderNo\nCustomer: $name\nPhone: $phone\nEmail: " . ($email ?: '-') . "\n"
     . 'Fulfilment: ' . ($fulfillment === 'delivery' ? "Delivery to {$zone['name']}\nAddress: $address" : 'Pickup') . "\n"
     . ($sched ? "Requested time: $sched\n" : '') . ($notes ? "Notes: $notes\n" : '')
     . "\nItems:\n$itemsText\n\nSubtotal: " . money($subtotal) . "\nDelivery: " . money($fee) . "\nTOTAL: " . money($total)
     . "\nPayment: {$pm['label']}\n";
notify_mail(setting('order_email', setting('contact_email')), "🍲 New order $orderNo · " . money($total) . " · $name", $sum . "\nManage it: {$abs}" . url('admin/order.php?id=' . $oid), $email);
if ($email) {
    $payText = $pm['type'] === 'transfer'
        ? "Please send " . money($total) . " to:\n{$pm['details']}\nUse $orderNo as the reference. {$pm['instructions']}\n"
        : ($pm['instructions'] ?: '') . "\n";
    notify_mail($email, "Your " . setting('site_name') . " order $orderNo", "Hi $name,\n\nThank you for your order! Here are the details.\n\n$sum\n$payText\nTrack your order: {$abs}{$trackUrl}\n\n" . setting('site_name') . "\n" . setting('phone'));
}

json_out([
    'ok' => true, 'order_no' => $orderNo, 'name' => strtok($name, ' '), 'total' => money($total),
    'payment_type' => $pm['type'], 'payment_label' => $pm['label'], 'payment_details' => $pm['details'], 'instructions' => $pm['instructions'],
    'track_url' => $trackUrl, 'account_created' => $accountCreated,
    'whatsapp' => whatsapp_link("Hello! I just placed order $orderNo (" . money($total) . ") on your website."),
]);
