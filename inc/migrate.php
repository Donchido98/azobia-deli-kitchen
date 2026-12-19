<?php
/**
 * Automatic database upgrades for sites that are already installed.
 * Runs once per version, on the first page load after new files are uploaded. Safe to re-run.
 */
const WDK_DB_VERSION = 6;

function run_migrations(): void
{
    $current = (int)(settings()['db_version'] ?? 1);
    if ($current >= WDK_DB_VERSION) return;

    require_once __DIR__ . '/schema.php';
    $driver = WDK_CONFIG['db']['driver'] ?? 'mysql';

    if ($current < 2) {
        // v2: quote requests (prices hidden, customers send their basket on WhatsApp).
        foreach (schema_sql($driver) as $sql) {
            if (!preg_match('/\b(quotes|quote_items)\b/', $sql)) continue;
            try { db()->exec($sql); } catch (PDOException $e) {
                if (!str_starts_with($sql, 'CREATE INDEX')) throw $e; // index already there
            }
        }
        $defaults = default_settings();
        $s = settings(true);
        foreach (['ordering_mode', 'quote_intro'] as $k) if (!isset($s[$k])) save_setting($k, $defaults[$k]);
        // Details supplied by the owner (Dec 2026).
        save_setting('whatsapp', '+17578288386');
        save_setting('facebook', 'https://facebook.com/Wazobiadelikitchen');
        save_setting('instagram', 'https://www.instagram.com/wazobiadelikitchen');
        save_setting('tiktok', 'https://tiktok.com/@wazobiadelikitchen');
        $oldSteps = "Pick your favourites|Browse the menu and add dishes to your basket. Choose your protein and swallow.\nChoose how to get it|Delivery to your door, or pick up from our kitchen at a time that suits you.\nPay your way|Transfer to our account, pay the rider on delivery, or pay when you pick up.";
        if (str_replace("\r", '', $s['order_steps'] ?? '') === $oldSteps) save_setting('order_steps', $defaults['order_steps']);
    }

    if ($current < 3) {
        // v3 (owner, Dec 12 2026): kitchen in Chesapeake, new hours, one Hampton Roads delivery area.
        save_setting('address', 'Chesapeake, Virginia');
        save_setting('hours', "Monday – Friday: 8:00 AM – 7:00 PM\nSaturday: 10:00 AM – 6:00 PM\nSunday: Closed");
        // Switch off the three starter areas (kept, not deleted, so old orders still read well).
        q("UPDATE delivery_zones SET active = 0 WHERE name IN ('Norfolk & Portsmouth', 'Virginia Beach & Chesapeake', 'Hampton & Newport News')");
        if (!val("SELECT COUNT(*) FROM delivery_zones WHERE name = 'Hampton Roads, VA'")) insert('delivery_zones', hampton_roads_zone());
        q("UPDATE delivery_zones SET sort = 1 WHERE name = 'Nationwide shipping (USA)'");
    }

    if ($current < 4) {
        // v4 (owner, Dec 16 2026): sizes with their own prices (2 L / 12" tray / 24" tray, 10 / 20 pcs),
        // and prices shown to customers while ordering stays a WhatsApp quote.
        $cols = fn(string $t) => $driver === 'sqlite'
            ? array_column(rows("PRAGMA table_info($t)"), 'name')
            : array_column(rows("SHOW COLUMNS FROM $t"), 'Field');
        if (!in_array('sizes', $cols('menu_items'), true)) db()->exec('ALTER TABLE menu_items ADD COLUMN sizes TEXT');
        // Catering form: venue address, service style (buffet / drop-off), start time and event length.
        $have = $cols('inquiries');
        foreach (['venue' => 'TEXT', 'service_style' => 'VARCHAR(40)', 'event_time' => 'VARCHAR(20)', 'duration' => 'VARCHAR(40)'] as $c => $type) {
            if (!in_array($c, $have, true)) db()->exec("ALTER TABLE inquiries ADD COLUMN $c $type");
        }
        $s = settings(true);
        if (!isset($s['show_prices'])) save_setting('show_prices', '1');
        if (!isset($s['allergy_notice'])) save_setting('allergy_notice', default_settings()['allergy_notice']);
    }

    if ($current < 5) {
        // v5 (owner, Dec 17 2026): the full menu with sizes, added next to the dishes already
        // there (no duplicates), plus "How to order" details the owner fills in from the admin.
        require_once __DIR__ . '/menu_data.php';
        wdk_apply_menu();
        $s = settings(true); $d = default_settings();
        foreach (['notice_time', 'pickup_days', 'shipping_cost'] as $k) if (!isset($s[$k])) save_setting($k, '');
        $v2Steps = "Pick your favourites|Browse the menu and add dishes to your basket. Choose your protein and swallow.\nRequest a quote|Send your list to us on WhatsApp in one tap. Tell us if it's for delivery or pickup.\nConfirm and pay your way|We reply with your price. Pay by transfer, on delivery, or when you pick up.";
        if (str_replace("\r", '', $s['order_steps'] ?? '') === $v2Steps) save_setting('order_steps', $d['order_steps']);
    }

    if ($current < 6) {
        // v6 (owner, Dec 19 2026): customers may pick more than one protein.
        foreach (rows("SELECT id, options FROM menu_items WHERE options LIKE '%rotein%'") as $m) {
            $new = preg_replace('/^(\s*protein)\s*\*\s*:/mi', '$1*+:', (string)$m['options']);
            if ($new !== $m['options']) update('menu_items', ['options' => $new], 'id = :id', ['id' => $m['id']]);
        }
    }

    save_setting('db_version', (string)WDK_DB_VERSION);
    settings(true);
}

try {
    run_migrations();
} catch (Throwable $e) {
    error_log('WDK migration failed: ' . $e->getMessage());
}
