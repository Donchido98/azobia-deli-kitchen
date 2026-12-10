<?php
/** Admin layout + a small generic CRUD engine for simple tables. */
require_once __DIR__ . '/layout.php';

function admin_nav(): array
{
    $new = (int)val("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
    $pay = (int)val("SELECT COUNT(*) FROM orders WHERE payment_status = 'reported'");
    $inq = (int)val("SELECT COUNT(*) FROM inquiries WHERE status = 'new'");
    $quo = (int)val("SELECT COUNT(*) FROM quotes WHERE status = 'new'");
    return [
        'Overview' => [
            ['index.php', 'Dashboard', 'grid', 0],
            ['quotes.php', 'Quote requests', 'whatsapp', $quo],
            ['orders.php', 'Orders', 'bag', $new + $pay],
            ['inquiries.php', 'Catering & messages', 'chat', $inq],
            ['customers.php', 'Customers', 'users', 0],
        ],
        'Menu' => [
            ['menu.php', 'Dishes', 'list', 0],
            ['crud.php?t=categories', 'Categories', 'leaf', 0],
        ],
        'Website (CMS)' => [
            ['content.php', 'Page content', 'edit', 0],
            ['gallery.php', 'Gallery', 'image', 0],
            ['crud.php?t=testimonials', 'Reviews', 'star', 0],
            ['crud.php?t=catering_packages', 'Catering packages', 'calendar', 0],
        ],
        'Checkout' => [
            ['crud.php?t=payment_methods', 'Payment accounts', 'bank', 0],
            ['crud.php?t=delivery_zones', 'Delivery areas', 'truck', 0],
            ['settings.php', 'Settings & team', 'settings', 0],
        ],
    ];
}

function admin_head(string $title, string $active = ''): void
{
    $u = current_user();
    $fav = setting('favicon') ? img(setting('favicon')) : url('assets/img/brand/favicon.svg');
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · Admin · <?= e(setting('site_name')) ?></title>
<meta name="robots" content="noindex">
<link rel="icon" href="<?= e($fav) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght,SOFT@9..144,400..900,100&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head><body class="admin">
<aside class="side" data-side>
  <a class="side-brand" href="<?= e(url('admin/')) ?>"><?= site_logo(true) ?></a>
  <nav>
    <?php foreach (admin_nav() as $group => $links): ?>
      <p class="side-h"><?= e($group) ?></p>
      <?php foreach ($links as [$href, $label, $ic, $count]): ?>
        <a href="<?= e(url('admin/' . $href)) ?>" class="<?= $active === $href ? 'on' : '' ?>"><?= icon($ic, 18) ?><span><?= e($label) ?></span><?php if ($count): ?><b><?= (int)$count ?></b><?php endif; ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a href="<?= e(url('/')) ?>" target="_blank"><?= icon('eye', 18) ?><span>View website</span></a>
    <a href="<?= e(url('account/logout.php')) ?>"><?= icon('logout', 18) ?><span>Sign out</span></a>
  </div>
</aside>
<div class="main">
  <header class="topbar">
    <button class="icon-btn side-toggle" data-side-toggle aria-label="Menu"><?= icon('menu') ?></button>
    <h1><?= e($title) ?></h1>
    <div class="who"><span><?= e($u['name']) ?></span><i><?= e(strtoupper(mb_substr($u['name'], 0, 1))) ?></i></div>
  </header>
  <div class="content">
  <?= flashes() ?>
<?php
}

function admin_foot(): void
{
    ?>
  </div>
</div>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body></html>
<?php
}

/* ------------------------------------------------------------------
 * Generic CRUD definitions. Field types: text, textarea, number, money,
 * checkbox, select (options => [value => label]), image, email.
 * ------------------------------------------------------------------ */
function crud_tables(): array
{
    return [
        'categories' => [
            'title' => 'Menu categories', 'single' => 'category', 'order' => 'sort, id',
            'list' => ['name' => 'Name', 'description' => 'Description', 'active' => 'Visible'],
            'fields' => [
                'name' => ['Name', 'text', 'required' => true],
                'description' => ['Short description', 'textarea'],
                'sort' => ['Order (lower shows first)', 'number'],
                'active' => ['Show on website', 'checkbox', 'default' => 1],
            ],
            'before_save' => fn(array $d) => $d + ['slug' => slugify($d['name'])],
            'can_delete' => fn(int $id) => val('SELECT COUNT(*) FROM menu_items WHERE category_id = ?', [$id]) ? 'Move or delete the dishes in this category first.' : true,
        ],
        'testimonials' => [
            'title' => 'Customer reviews', 'single' => 'review', 'order' => 'sort, id',
            'list' => ['name' => 'Name', 'quote' => 'Review', 'rating' => 'Stars', 'active' => 'Visible'],
            'fields' => [
                'name' => ['Customer name', 'text', 'required' => true],
                'location' => ['City', 'text'],
                'quote' => ['What they said', 'textarea', 'required' => true],
                'rating' => ['Stars', 'select', 'options' => [5 => '★★★★★', 4 => '★★★★', 3 => '★★★']],
                'sort' => ['Order', 'number'],
                'active' => ['Show on website', 'checkbox', 'default' => 1],
            ],
        ],
        'catering_packages' => [
            'title' => 'Catering packages', 'single' => 'package', 'order' => 'sort, id',
            'list' => ['image' => '', 'title' => 'Package', 'price_from' => 'From', 'active' => 'Visible'],
            'fields' => [
                'title' => ['Package name', 'text', 'required' => true],
                'description' => ['Description', 'textarea'],
                'price_from' => ['Starting price (0 hides it)', 'money'],
                'features' => ['Highlights (one per line)', 'textarea'],
                'image' => ['Photo', 'image'],
                'sort' => ['Order', 'number'],
                'active' => ['Show on website', 'checkbox', 'default' => 1],
            ],
        ],
        'payment_methods' => [
            'title' => 'Payment accounts & options', 'single' => 'payment option', 'order' => 'sort, id',
            'intro' => 'Add each account customers can pay into (Zelle, Cash App, bank transfer…) as a "Transfer". "Pay on delivery" shows only for delivery orders and "Pay at pickup" only for pickup orders.',
            'list' => ['label' => 'Name', 'type' => 'Type', 'details' => 'Account details', 'active' => 'On'],
            'fields' => [
                'type' => ['Type', 'select', 'options' => ['transfer' => 'Transfer to account (Zelle, bank, Cash App…)', 'cod' => 'Pay on delivery', 'store' => 'Pay at pickup / in store']],
                'label' => ['Name shown to customers', 'text', 'required' => true, 'placeholder' => 'e.g. Zelle'],
                'details' => ['Account details (shown after ordering)', 'textarea', 'placeholder' => "Bank: …\nAccount name: …\nAccount no: …"],
                'instructions' => ['Instructions', 'textarea', 'placeholder' => 'Use your order number as the memo.'],
                'sort' => ['Order', 'number'],
                'active' => ['Offer at checkout', 'checkbox', 'default' => 1],
            ],
            'labels' => ['type' => ['transfer' => 'Transfer', 'cod' => 'On delivery', 'store' => 'At pickup']],
        ],
        'delivery_zones' => [
            'title' => 'Delivery areas', 'single' => 'delivery area', 'order' => 'sort, id',
            'intro' => 'Customers pick one of these areas at checkout. Add local areas with a flat fee, and a "Nationwide shipping" area for orders outside your city. Turn all areas off to offer pickup only.',
            'list' => ['name' => 'Area', 'fee' => 'Fee', 'min_order' => 'Minimum', 'eta' => 'Time', 'active' => 'On'],
            'fields' => [
                'name' => ['Area name', 'text', 'required' => true, 'placeholder' => 'e.g. Virginia Beach'],
                'areas' => ['Cities / ZIP codes covered', 'textarea'],
                'fee' => ['Delivery fee', 'money'],
                'min_order' => ['Minimum order', 'money'],
                'eta' => ['Delivery time', 'text', 'placeholder' => '45–60 min'],
                'sort' => ['Order', 'number'],
                'active' => ['Available', 'checkbox', 'default' => 1],
            ],
        ],
    ];
}

/** Render a field for the CRUD form or other admin forms. */
function field(string $name, array $def, $value): string
{
    [$label, $type] = $def;
    $req = !empty($def['required']) ? ' required' : '';
    $ph = isset($def['placeholder']) ? ' placeholder="' . e($def['placeholder']) . '"' : '';
    $help = isset($def['help']) ? '<small class="help">' . e($def['help']) . '</small>' : '';
    switch ($type) {
        case 'textarea':
            return '<label class="full">' . e($label) . '<textarea name="' . e($name) . '" rows="' . ($def['rows'] ?? 4) . '"' . $req . $ph . '>' . e($value) . '</textarea>' . $help . '</label>';
        case 'checkbox':
            return '<label class="check full"><input type="hidden" name="' . e($name) . '" value="0"><input type="checkbox" name="' . e($name) . '" value="1"' . ($value ? ' checked' : '') . '> ' . e($label) . '</label>';
        case 'select':
            $o = '';
            foreach ($def['options'] as $k => $v) $o .= '<option value="' . e($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . e($v) . '</option>';
            return '<label>' . e($label) . '<select name="' . e($name) . '">' . $o . '</select>' . $help . '</label>';
        case 'image':
            $prev = $value ? '<img class="thumb" src="' . e(img($value)) . '" alt="">' : '';
            return '<div class="full img-field"><span class="lbl">' . e($label) . '</span><div class="img-row">' . $prev . '<label class="drop"><input type="file" name="' . e($name) . '" accept="image/*" data-preview>' . icon('image', 22) . '<span>' . ($value ? 'Replace photo' : 'Upload photo') . '<small>JPG, PNG or WebP · up to 8 MB</small></span></label></div>'
                . '<input type="hidden" name="' . e($name) . '__keep" value="' . e($value) . '">' . $help . '</div>';
        case 'money':
            return '<label>' . e($label) . '<span class="money-in"><i>' . e(setting('currency_symbol', '$')) . '</i><input type="number" step="0.01" min="0" name="' . e($name) . '" value="' . e($value === null || $value === '' ? '' : number_format((float)$value, 2, '.', '')) . '"' . $req . '></span>' . $help . '</label>';
        case 'number':
            return '<label>' . e($label) . '<input type="number" name="' . e($name) . '" value="' . e($value ?? 0) . '"' . $req . '>' . $help . '</label>';
        default:
            return '<label' . (!empty($def['full']) ? ' class="full"' : '') . '>' . e($label) . '<input type="' . ($type === 'email' ? 'email' : ($type === 'url' ? 'url' : 'text')) . '" name="' . e($name) . '" value="' . e($value) . '"' . $req . $ph . '>' . $help . '</label>';
    }
}

/** Collect posted values for a field set (handles uploads). */
function collect_fields(array $fields, string $uploadSub = 'content'): array
{
    $d = [];
    foreach ($fields as $name => $def) {
        $type = $def[1];
        if ($type === 'image') {
            $new = upload_image($name, $uploadSub);
            $d[$name] = $new ?: (string)($_POST[$name . '__keep'] ?? '');
            if (!empty($_POST[$name . '__remove'])) $d[$name] = '';
        } elseif ($type === 'checkbox') {
            $d[$name] = !empty($_POST[$name]) ? 1 : 0;
        } elseif ($type === 'money') {
            $d[$name] = round((float)($_POST[$name] ?? 0), 2);
        } elseif ($type === 'number') {
            $d[$name] = (int)($_POST[$name] ?? 0);
        } else {
            $d[$name] = trim((string)($_POST[$name] ?? ''));
        }
    }
    return $d;
}
