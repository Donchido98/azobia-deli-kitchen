<?php
/**
 * Save a quote request (basket + customer details) and return a WhatsApp link
 * pre-filled with the same list. No prices are involved.
 */
require dirname(__DIR__) . '/inc/bootstrap.php';

if (!is_post()) json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
$t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
if (!is_string($t) || !hash_equals(csrf_token(), $t)) json_out(['ok' => false, 'error' => 'Your session expired. Please refresh the page and try again.'], 419);
if (input('website') !== '') json_out(['ok' => false, 'error' => 'Could not send the request.'], 400);

$_SESSION['quote_times'] = array_filter($_SESSION['quote_times'] ?? [], fn($x) => $x > time() - 600);
if (count($_SESSION['quote_times']) >= 8) json_out(['ok' => false, 'error' => 'Too many requests in a short time. Please message us on WhatsApp directly.']);

$user = current_user();
$name  = mb_substr(input('name'), 0, 120);
$phone = mb_substr(input('phone'), 0, 40);
$email = mb_substr($user['email'] ?? input('email'), 0, 190);
$fulfillment = input('fulfillment') === 'delivery' ? 'delivery' : 'pickup';
$address = mb_substr(input('address'), 0, 500);
$notes = mb_substr(input('notes'), 0, 1000);
$guests = mb_substr(input('guests'), 0, 20);
$when = trim(input('sched_date') . ' ' . input('sched_time'));
if ($name === '' || $phone === '') json_out(['ok' => false, 'error' => 'Please add your name and phone number.']);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please check your email address.']);

$zone = null;
if ($fulfillment === 'delivery') {
    $zone = row('SELECT * FROM delivery_zones WHERE id = ? AND active = 1', [(int)input('zone_id')]);
    if ($address === '') json_out(['ok' => false, 'error' => 'Please add your delivery address.']);
}

/* Rebuild the list from the database so names and choices are real. */
$cart = json_decode((string)($_POST['cart'] ?? '[]'), true);
if (!is_array($cart) || !$cart) json_out(['ok' => false, 'error' => 'Your basket is empty.']);
$lines = [];
foreach (array_slice($cart, 0, 60) as $c) {
    $item = row('SELECT * FROM menu_items WHERE id = ? AND is_available = 1', [(int)($c['id'] ?? 0)]);
    if (!$item) continue;
    $qty = max(1, min(200, (int)($c['qty'] ?? 1)));
    $chosen = is_array($c['opts'] ?? null) ? $c['opts'] : [];
    $picked = [];
    foreach (parse_options($item['options']) as $g) {
        $labels = [];
        foreach ($chosen as $o) {
            if (($o['group'] ?? '') !== $g['name']) continue;
            foreach ($g['choices'] as $ch) if ($ch['label'] === ($o['label'] ?? null)) $labels[] = $ch['label'];
        }
        if ($g['required']) $labels = array_slice($labels, 0, 1);
        if ($labels) $picked[] = $g['name'] . ': ' . implode(', ', $labels);
    }
    $note = mb_substr(trim((string)($c['note'] ?? '')), 0, 200);
    if ($note !== '') $picked[] = 'Note: ' . $note;
    $lines[] = ['item_id' => (int)$item['id'], 'name' => $item['name'], 'qty' => $qty, 'options_text' => implode(' · ', $picked)];
}
if (!$lines) json_out(['ok' => false, 'error' => 'The dishes in your basket are no longer available. Please add them again.']);

$pdo = db();
$pdo->beginTransaction();
try {
    $no = new_quote_number();
    $qid = insert('quotes', [
        'quote_no' => $no, 'user_id' => $user['id'] ?? null, 'customer_name' => $name, 'phone' => $phone, 'email' => $email,
        'fulfillment' => $fulfillment, 'zone_name' => $zone['name'] ?? null, 'address' => $fulfillment === 'delivery' ? $address : null,
        'wanted_for' => $when ?: null, 'guests' => $guests ?: null, 'notes' => $notes,
        'item_count' => array_sum(array_column($lines, 'qty')), 'status' => 'new', 'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach ($lines as $l) insert('quote_items', $l + ['quote_id' => $qid]);
    if ($user) update('users', ['phone' => $phone, 'address' => $address ?: ($user['address'] ?? '')], 'id = :id', ['id' => $user['id']]);
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('WDK quote failed: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'We could not save your request. Please message us on WhatsApp directly.'], 500);
}
$_SESSION['quote_times'][] = time();

/* The WhatsApp message (also used in the owner's email). */
$list = implode("\n", array_map(fn($l) => "• {$l['qty']} × {$l['name']}" . ($l['options_text'] ? " ({$l['options_text']})" : ''), $lines));
$msg = "Hello " . setting('site_name', 'Wazobia Deli Kitchen') . "! I'd like a quote, please.\n\n"
     . "Request: $no\nName: $name\nPhone: $phone\n"
     . ($fulfillment === 'delivery' ? 'Delivery' . ($zone ? " ({$zone['name']})" : '') . ": $address\n" : "Pickup\n")
     . ($when ? "Wanted for: $when\n" : '') . ($guests ? "Number of people: $guests\n" : '')
     . "\nMy list:\n$list\n" . ($notes ? "\nNotes: $notes\n" : '');

$abs = (isset($_SERVER['HTTP_HOST']) ? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : '');
notify_mail(setting('order_email', setting('contact_email')), "📝 Quote request $no · $name", $msg . "\nEmail: " . ($email ?: '-') . "\n\nOpen it: {$abs}" . url('admin/quotes.php?id=' . $qid), $email);

json_out(['ok' => true, 'quote_no' => $no, 'name' => strtok($name, ' '), 'whatsapp' => whatsapp_link($msg), 'message' => $msg]);
