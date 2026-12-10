<?php
/** Shared <head> and small layout pieces for public + customer pages. */
require_once __DIR__ . '/svg.php';

function page_head(string $title = '', string $bodyClass = '', array $opts = []): void
{
    $site = setting('site_name', 'Wazobia Deli Kitchen');
    $full = $title ? "$title · $site" : setting('seo_title', $site);
    $desc = $opts['description'] ?? setting('seo_description');
    $ogImg = img(setting('og_image', 'assets/img/brand/og-share.png'));
    $fav = setting('favicon') ? img(setting('favicon')) : url('assets/img/brand/favicon.svg');
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#0E3B26">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:image" content="<?= e($ogImg) ?>">
<meta property="og:type" content="website">
<link rel="icon" href="<?= e($fav) ?>">
<link rel="alternate icon" href="<?= e(url('assets/img/brand/favicon.ico')) ?>">
<link rel="apple-touch-icon" href="<?= e(url('assets/img/brand/icon-180.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat+Brush&family=Fraunces:opsz,wght,SOFT@9..144,400..900,100&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<?php if (!empty($opts['dashboard'])): ?><link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>"><?php endif; ?>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<?php
}

function whatsapp_fab(): void
{
    $wa = whatsapp_link('Hello ' . setting('site_name', 'Wazobia Deli Kitchen') . '! I would like to ');
    if (!$wa) return;
    echo '<a class="wa-fab" href="' . e($wa) . '" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">' . icon('whatsapp', 28) . '<span>Chat with us</span></a>';
}

function social_links(): string
{
    $out = '';
    foreach (['facebook', 'instagram', 'tiktok', 'youtube'] as $s) {
        if ($u = setting($s)) $out .= '<a href="' . e($u) . '" target="_blank" rel="noopener" aria-label="' . ucfirst($s) . '">' . icon($s, 18) . '</a>';
    }
    return $out;
}
