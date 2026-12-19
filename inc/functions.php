<?php
/** Shared helpers: escaping, urls, settings, money, csrf, flash, uploads, orders. */

function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Base URL path of the install, e.g. "" or "/wdk". */
function base_path(): string { return rtrim(WDK_CONFIG['base_path'] ?? '', '/'); }
function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }
function asset(string $path): string
{
    $file = WDK_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : WDK_VERSION;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}
/** Image url: uploaded file, bundled asset or remote url. */
function img(?string $path, string $fallback = 'assets/img/placeholder.svg'): string
{
    $path = trim((string)$path);
    if ($path === '') return url($fallback);
    if (preg_match('~^https?://~', $path)) return $path;
    return url($path);
}

function redirect(string $to): never { header('Location: ' . $to); exit; }

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function input(string $key, $default = '') { return isset($_POST[$key]) ? (is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key]) : $default; }
function get(string $key, $default = '') { return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default; }

/* ---------- Settings (CMS key/value) ---------- */
function settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = [];
        foreach (rows('SELECT skey, svalue FROM settings') as $r) $cache[$r['skey']] = $r['svalue'];
    }
    return $cache;
}
function setting(string $key, string $default = ''): string
{
    $s = settings();
    return (isset($s[$key]) && $s[$key] !== '') ? $s[$key] : $default;
}
function save_setting(string $key, string $value): void
{
    if (val('SELECT COUNT(*) FROM settings WHERE skey = ?', [$key])) {
        q('UPDATE settings SET svalue = ? WHERE skey = ?', [$value, $key]);
    } else {
        q('INSERT INTO settings (skey, svalue) VALUES (?, ?)', [$key, $value]);
    }
}

/** Quote mode: prices are hidden and the basket becomes a WhatsApp quote request. */
/** Catering form choices. */
function catering_styles(): array
{
    return [
        'buffet'  => ['Buffet service', 'We set up, serve and clear', 'users'],
        'dropoff' => ['Food drop-off', 'Delivered hot in trays', 'truck'],
    ];
}
function catering_durations(): array
{
    return ['Up to 2 hours', '2 – 3 hours', '3 – 4 hours', '4 – 6 hours', 'More than 6 hours', 'Not sure yet'];
}

function quote_mode(): bool { return setting('ordering_mode', 'quote') !== 'checkout'; }
function show_prices(): bool { return !quote_mode() || setting('show_prices', '1') === '1'; }

/** Sizes, one per line: "12\" tray = 150". The price is the full price for that size. */
function parse_sizes(?string $text): array
{
    $out = [];
    foreach (preg_split('/\r?\n/', (string)$text) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $price = 0.0;
        if (preg_match('/^(.*?)\s*[=|]\s*\$?\s*([0-9]+(?:\.[0-9]+)?)\s*$/', $line, $m)) { $line = trim($m[1]); $price = (float)$m[2]; }
        if ($line !== '') $out[] = ['label' => $line, 'price' => $price];
    }
    return $out;
}

/** All choice groups for a dish: its sizes first (as a required "Size" group with full prices), then its extras. */
function item_groups(array $item): array
{
    $groups = [];
    $sizes = parse_sizes($item['sizes'] ?? '');
    if ($sizes) $groups[] = ['name' => 'Size', 'required' => true, 'multi' => false, 'size' => true, 'choices' => $sizes];
    foreach (parse_options($item['options'] ?? '') as $g) $groups[] = $g + ['size' => false];
    return $groups;
}

/** Lowest price a customer can pay for a dish (the smallest size, or the base price). */
function item_from_price(array $item): float
{
    $sizes = parse_sizes($item['sizes'] ?? '');
    return $sizes ? min(array_column($sizes, 'price')) : (float)$item['price'];
}

function new_quote_number(): string
{
    do {
        $n = 'Q-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    } while (val('SELECT COUNT(*) FROM quotes WHERE quote_no = ?', [$n]));
    return $n;
}

function quote_statuses(): array
{
    return ['new' => 'New', 'quoted' => 'Price sent', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'closed' => 'Closed / no sale'];
}

function money($amount): string
{
    $sym = setting('currency_symbol', '$');
    return $sym . number_format((float)$amount, 2);
}

/* ---------- CSRF + flash ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('Your session expired. Please go back, refresh the page and try again.');
    }
}

function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) {
        $out .= '<div class="alert alert-' . e($type) . '" role="status">' . e($msg) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s ?: 'item-' . bin2hex(random_bytes(3));
}

/* ---------- Uploads ---------- */
/**
 * Validate and store an uploaded image. Returns relative path ("uploads/2026/12/abc.jpg") or null.
 * Throws RuntimeException with a friendly message on a bad file.
 */
function upload_image(string $field, string $sub = ''): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed (code ' . $f['error'] . '). The file may be too large.');
    if ($f['size'] > 8 * 1024 * 1024) throw new RuntimeException('Images must be under 8 MB.');
    $info = @getimagesize($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/svg+xml' => 'svg'];
    $mime = $info['mime'] ?? '';
    if (!$info || !isset($map[$mime])) {
        throw new RuntimeException('Please upload a JPG, PNG, WebP or GIF image.');
    }
    $dir = 'uploads/' . ($sub ? trim($sub, '/') . '/' : '') . date('Y/m');
    if (!is_dir(WDK_ROOT . '/' . $dir)) mkdir(WDK_ROOT . '/' . $dir, 0755, true);
    $name = bin2hex(random_bytes(8)) . '.' . $map[$mime];
    if (!move_uploaded_file($f['tmp_name'], WDK_ROOT . '/' . $dir . '/' . $name)) {
        throw new RuntimeException('Could not save the file. Check that the uploads folder is writable.');
    }
    return $dir . '/' . $name;
}

function delete_upload(?string $path): void
{
    if ($path && str_starts_with($path, 'uploads/')) {
        $full = realpath(WDK_ROOT . '/' . $path);
        if ($full && str_starts_with($full, realpath(WDK_ROOT . '/uploads'))) @unlink($full);
    }
}

/* ---------- Menu item options ----------
 * Admin writes one group per line:  "Protein: Chicken, Beef +2, Goat meat +3.50"
 * A group name ending in * is required to choose. */
function parse_options(?string $text): array
{
    $groups = [];
    foreach (preg_split('/\r?\n/', (string)$text) as $line) {
        if (!str_contains($line, ':')) continue;
        [$name, $list] = array_map('trim', explode(':', $line, 2));
        if ($name === '' || $list === '') continue;
        $tail = strspn(strrev($name), '*+ ');
        $flags = substr($name, strlen($name) - $tail);
        $required = str_contains($flags, '*');
        $multi = str_contains($flags, '+');
        $name = rtrim($name, '*+ ');
        $choices = [];
        foreach (explode(',', $list) as $c) {
            $c = trim($c);
            if ($c === '') continue;
            $price = 0.0;
            if (preg_match('/^(.*?)\s*\+\s*\$?([0-9]+(?:\.[0-9]+)?)$/', $c, $m)) { $c = trim($m[1]); $price = (float)$m[2]; }
            $choices[] = ['label' => $c, 'price' => $price];
        }
        if ($choices) $groups[] = ['name' => $name, 'required' => $required, 'multi' => $multi, 'choices' => $choices];
    }
    return $groups;
}

/* ---------- Orders ---------- */
function order_statuses(): array
{
    return [
        'pending'          => 'Received',
        'confirmed'        => 'Confirmed',
        'preparing'        => 'Preparing',
        'ready'            => 'Ready for pickup',
        'out_for_delivery' => 'Out for delivery',
        'completed'        => 'Completed',
        'cancelled'        => 'Cancelled',
    ];
}
function payment_statuses(): array
{
    return ['unpaid' => 'Unpaid', 'reported' => 'Payment sent, awaiting check', 'paid' => 'Paid', 'refunded' => 'Refunded'];
}
function status_label(string $s): string { return order_statuses()[$s] ?? ucfirst($s); }
function pay_status_label(string $s): string { return payment_statuses()[$s] ?? ucfirst($s); }

function payment_method_label(string $type): string
{
    return ['transfer' => 'Bank / mobile transfer', 'cod' => 'Pay on delivery', 'store' => 'Pay at pickup'][$type] ?? $type;
}

/** The progress steps shown to customers for a given fulfillment type. */
function order_timeline(array $order): array
{
    $steps = $order['fulfillment'] === 'delivery'
        ? ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'completed']
        : ['pending', 'confirmed', 'preparing', 'ready', 'completed'];
    $idx = array_search($order['status'], $steps, true);
    $out = [];
    foreach ($steps as $i => $s) {
        $out[] = ['key' => $s, 'label' => status_label($s), 'done' => $idx !== false && $i <= $idx, 'current' => $idx === $i];
    }
    return $out;
}

function new_order_number(): string
{
    do {
        $n = 'WDK-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    } while (val('SELECT COUNT(*) FROM orders WHERE order_no = ?', [$n]));
    return $n;
}

/**
 * Email notification. Uses SMTP when configured in Admin → Settings (recommended for Gmail:
 * smtp.gmail.com, port 465, ssl, your Gmail address and a Google "App password").
 * Falls back to PHP mail() otherwise. Never throws: a failed email must not break an order.
 */
function notify_mail(string $to, string $subject, string $body, string $replyTo = ''): bool
{
    if (!$to || setting('notify_email_enabled', '1') !== '1') return false;
    $name = setting('site_name', 'Wazobia Deli Kitchen');
    try {
        if (setting('smtp_host') !== '') return smtp_send($to, $subject, $body, $replyTo);
        $from = setting('smtp_user', setting('contact_email', 'no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost')));
        $headers = "From: {$name} <{$from}>\r\nContent-Type: text/plain; charset=utf-8\r\n" . ($replyTo ? "Reply-To: {$replyTo}\r\n" : '');
        return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    } catch (Throwable $e) {
        error_log('WDK mail failed: ' . $e->getMessage());
        return false;
    }
}

/** Minimal SMTP client (AUTH LOGIN over SSL or STARTTLS). */
function smtp_send(string $to, string $subject, string $body, string $replyTo = ''): bool
{
    $host = setting('smtp_host'); $port = (int)setting('smtp_port', '465'); $secure = setting('smtp_secure', 'ssl');
    $user = setting('smtp_user'); $pass = setting('smtp_pass');
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15);
    if (!$fp) throw new RuntimeException("SMTP connect failed: $errstr");
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) { $data = ''; while (($line = fgets($fp, 515)) !== false) { $data .= $line; if (isset($line[3]) && $line[3] === ' ') break; } return $data; };
    $cmd = function (string $c, array $ok) use ($fp, $read) { fwrite($fp, $c . "\r\n"); $r = $read(); if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException('SMTP: ' . trim($r)); return $r; };
    $read();
    $me = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $cmd("EHLO $me", [250]);
    if ($secure === 'tls') {
        $cmd('STARTTLS', [220]);
        stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $cmd("EHLO $me", [250]);
    }
    if ($user !== '') {
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($user), [334]);
        $cmd(base64_encode($pass), [235]);
    }
    $from = $user ?: setting('contact_email');
    $cmd("MAIL FROM:<$from>", [250]);
    $cmd("RCPT TO:<$to>", [250, 251]);
    $cmd('DATA', [354]);
    $name = setting('site_name', 'Wazobia Deli Kitchen');
    $msg = "From: =?UTF-8?B?" . base64_encode($name) . "?= <$from>\r\nTo: <$to>\r\n"
         . ($replyTo ? "Reply-To: <$replyTo>\r\n" : '')
         . "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\nDate: " . date('r') . "\r\nMIME-Version: 1.0\r\n"
         . "Content-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
         . preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], ["\n", "\r\n"], $body));
    $cmd($msg . "\r\n.", [250]);
    $cmd('QUIT', [221]);
    fclose($fp);
    return true;
}

function whatsapp_link(string $text = ''): string
{
    $num = preg_replace('/\D+/', '', setting('whatsapp', setting('phone')));
    return $num ? 'https://wa.me/' . $num . ($text ? '?text=' . rawurlencode($text) : '') : '';
}

function phone_href(string $p): string { return 'tel:' . preg_replace('/[^0-9+]/', '', $p); }

function paginate(int $total, int $per, int $page): array
{
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $per];
}

/**
 * The picture area of a dish card. With no photo uploaded it draws a branded card
 * (brand colour, gold calabash pattern, the emblem and the section name) so the menu still looks finished.
 */
function dish_visual(array $item, string $category = '', bool $lazy = true): string
{
    $name = (string)($item['name'] ?? '');
    if (trim((string)($item['image'] ?? '')) !== '') {
        return '<img src="' . e(img($item['image'])) . '" alt="' . e($name) . '"' . ($lazy ? ' loading="lazy"' : '') . '>';
    }
    $tones = ['green', 'ink', 'kola', 'leaf'];
    $tone = $tones[crc32($category ?: $name) % count($tones)];
    return '<span class="dish-ph ph-' . $tone . '" role="img" aria-label="' . e($name) . '">'
        . '<img class="ph-mark" src="' . e(url('assets/img/brand/emblem-cream.svg')) . '" alt="">'
        . ($category !== '' ? '<small>' . e($category) . '</small>' : '')
        . '</span>';
}
