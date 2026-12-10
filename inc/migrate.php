<?php
/**
 * Automatic database upgrades for sites that are already installed.
 * Runs once per version, on the first page load after new files are uploaded. Safe to re-run.
 */
const WDK_DB_VERSION = 2;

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

    save_setting('db_version', (string)WDK_DB_VERSION);
    settings(true);
}

try {
    run_migrations();
} catch (Throwable $e) {
    error_log('WDK migration failed: ' . $e->getMessage());
}
