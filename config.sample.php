<?php
// Example only. install.php writes the real config.php for you.
return [
    'db' => [
        'driver' => 'mysql',          // 'mysql' or 'sqlite'
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'cpaneluser_wazobia',
        'user' => 'cpaneluser_wdk',
        'pass' => 'your-database-password',
        // 'path' => 'data/wazobia.sqlite', // for sqlite
    ],
    'base_path' => '',                // '' at the domain root, or '/subfolder'
    'timezone' => 'America/New_York',
    'debug' => false,                 // true shows PHP errors (never on a live site)
    'app_key' => 'change-me-to-a-long-random-string',
];
