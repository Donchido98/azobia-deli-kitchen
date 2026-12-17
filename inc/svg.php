<?php
/** Brand marks, icons and the illustrated plate layers for the exploded-view section. */

/** Brand icon: calabash bowl + gold rim + three steam wisps (Wa · Zo · Bia). From the WDK brand kit. */
function logo_mark(int $size = 44, bool $onDark = false, string $class = 'logo-mark'): string
{
    $g = $onDark ? '#F7EEDA' : '#0E3B26';
    return <<<SVG
<svg class="$class" width="$size" height="$size" viewBox="0 0 200 200" aria-hidden="true"><g transform="translate(0 2)">
<path class="lm-wisp lm-w1" d="M68 92 C56 78 76 66 68 52 C63 43 62 38 66 30" fill="none" stroke="$g" stroke-width="9.5" stroke-linecap="round" stroke-linejoin="round"/>
<path class="lm-wisp lm-w2" d="M100 92 C86 74 114 60 100 40 C93 30 94 22 100 12" fill="none" stroke="#E0632B" stroke-width="9.5" stroke-linecap="round" stroke-linejoin="round"/>
<path class="lm-wisp lm-w3" d="M132 92 C144 78 124 66 132 52 C137 43 138 38 134 30" fill="none" stroke="$g" stroke-width="9.5" stroke-linecap="round" stroke-linejoin="round"/>
<rect class="lm-rim" x="18" y="102" width="164" height="12" rx="6" fill="#D4A238"/>
<path class="lm-bowl" d="M28 116 H172 C172 154 140 182 100 182 C60 182 28 154 28 116 Z M44 127 H156 V129.5 H44 Z M47 133 H59 L53 143 Z M62.5 133 H74.5 L68.5 143 Z M78.0 133 H90.0 L84.0 143 Z M93.5 133 H105.5 L99.5 143 Z M109.0 133 H121.0 L115.0 143 Z M124.5 133 H136.5 L130.5 143 Z M140.0 133 H152.0 L146.0 143 Z" fill="$g" fill-rule="evenodd"/>
</g></svg>
SVG;
}

function site_logo(bool $onDark = false): string
{
    $custom = $onDark ? (setting('logo_light') ?: setting('logo')) : setting('logo');
    $name = setting('site_name', 'Wazobia Deli Kitchen');
    $src = $custom ? img($custom) : url('assets/img/brand/' . ($onDark ? 'logo-reversed.svg' : 'logo.svg'));
    return '<img class="logo-img" src="' . e($src) . '" alt="' . e($name) . '" width="160" height="52">';
}

function icon(string $name, int $size = 20): string
{
    $p = [
        'play'    => '<path d="M8 5.5v13l11-6.5z"/>',
        'info'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.5"/>',
        'cart'    => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/>',
        'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'phone'   => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
        'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'pin'     => '<path d="M12 22s7-6.5 7-12a7 7 0 0 0-14 0c0 5.5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'truck'   => '<path d="M2 6h11v10H2zM13 10h4l4 4v2h-8"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'bag'     => '<path d="M5 8h14l-1 12H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
        'bank'    => '<path d="M3 10 12 4l9 6M5 10v8M9 10v8M15 10v8M19 10v8M3 20h18"/>',
        'cash'    => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 9v.01M18 15v.01"/>',
        'store'   => '<path d="M3 9 5 4h14l2 5M4 9v11h16V9M3 9h18M9 20v-6h6v6"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'minus'   => '<path d="M5 12h14"/>',
        'x'       => '<path d="M6 6l12 12M18 6 6 18"/>',
        'check'   => '<path d="m5 12 5 5 9-10"/>',
        'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'star'    => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z" fill="currentColor"/>',
        'chili'   => '<path d="M14 6c4 1 6 4 5 8-1.5 5-8 8-14 7 5-2 7-5 7-9 0-3 1-5 2-6z" fill="currentColor" stroke="none"/><path d="M14 6c0-2 1-3 3-3"/>',
        'heart'   => '<path d="M12 20s-7-4.5-9-9a4.5 4.5 0 0 1 9-3 4.5 4.5 0 0 1 9 3c-2 4.5-9 9-9 9z"/>',
        'leaf'    => '<path d="M5 19C5 9 11 4 20 4c0 9-5 15-15 15zM5 19l8-8"/>',
        'whatsapp'=> '<path d="M20.5 3.5A11 11 0 0 0 3.2 17.3L2 22l4.8-1.3A11 11 0 0 0 20.5 3.5zM12 20a8.9 8.9 0 0 1-4.6-1.3l-.3-.2-2.9.8.8-2.8-.2-.3A9 9 0 1 1 12 20zm4.9-6.7c-.3-.1-1.6-.8-1.8-.9-.3-.1-.4-.1-.6.1l-.8 1c-.2.2-.3.2-.6.1a7.3 7.3 0 0 1-3.6-3.2c-.3-.5.3-.4.8-1.4.1-.2 0-.3 0-.5l-.8-2c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 12 12 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.6-.7 1.8-1.3.2-.6.2-1.2.2-1.3-.1-.1-.3-.2-.5-.3z" fill="currentColor" stroke="none"/>',
        'facebook'=> '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v8h4v-8h3l1-4h-4V8a0 0 0 0 1 0 0z" fill="currentColor" stroke="none"/>',
        'instagram'=> '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/>',
        'tiktok'  => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.5 3 2.5 5 5.5 5" />',
        'youtube' => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3z" fill="currentColor"/>',
        'logout'  => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
        'grid'    => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'list'    => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'image'   => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
        'edit'    => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
        'trash'   => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'settings'=> '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 0 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 0 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 0 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 0 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'chat'    => '<path d="M21 12a8 8 0 0 1-11.7 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
        'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5 6.5-5s5.5 1.5 6.5 5M16 4.5a3.5 3.5 0 0 1 0 7M18 15c2 .5 3.2 2 3.5 5"/>',
        'home'    => '<path d="M3 11 12 4l9 7M5 10v10h14V10"/>',
        'eye'     => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'calendar'=> '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    ][$name] ?? '';
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/* ---------------- Exploded-view plate layers (top-down, 400×400) ---------------- */

function plate_layer(int $n): string
{
    mt_srand(1000 + $n);
    $r = fn($a, $b) => $a + mt_rand() / mt_getrandmax() * ($b - $a);
    $open = '<svg viewBox="0 0 400 400" class="layer-svg" aria-hidden="true">';
    switch ($n) {
        case 6: // ceramic plate with gold rim and a subtle Ankara ring
            $d = '';
            for ($i = 0; $i < 36; $i++) {
                $a = deg2rad($i * 10);
                $x = 200 + cos($a) * 172; $y = 200 + sin($a) * 172;
                $d .= sprintf('<rect x="%.1f" y="%.1f" width="7" height="7" transform="rotate(%d %.1f %.1f)" fill="%s"/>', $x - 3.5, $y - 3.5, $i * 10 + 45, $x, $y, $i % 2 ? '#D4A238' : '#E0632B');
            }
            return $open . '<defs><radialGradient id="pl" cx=".45" cy=".4"><stop offset="0" stop-color="#FFFBF2"/><stop offset=".75" stop-color="#F3E6CB"/><stop offset="1" stop-color="#E4D2AC"/></radialGradient></defs>'
                . '<circle cx="200" cy="200" r="196" fill="#D4A238"/><circle cx="200" cy="200" r="190" fill="url(#pl)"/>'
                . '<circle cx="200" cy="200" r="158" fill="none" stroke="#E2CFA6" stroke-width="2"/>' . $d
                . '<circle cx="200" cy="200" r="150" fill="#F7EEDA" opacity=".6"/></svg>';
        case 5: // banana leaf
            $veins = '';
            for ($i = -6; $i <= 6; $i++) {
                $y = 200 + $i * 22;
                $veins .= sprintf('<path d="M200 %d Q %d %d %d %d" stroke="#1F5A36" stroke-width="1.4" fill="none" opacity=".55"/>', $y, 120, $y - 14, 60, $y - 26);
                $veins .= sprintf('<path d="M200 %d Q %d %d %d %d" stroke="#1F5A36" stroke-width="1.4" fill="none" opacity=".55"/>', $y, 280, $y - 14, 340, $y - 26);
            }
            return $open . '<defs><linearGradient id="lf" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3F8A55"/><stop offset=".55" stop-color="#2F6B45"/><stop offset="1" stop-color="#1D4C31"/></linearGradient><clipPath id="lc"><path d="M200 22 C 330 60 360 170 330 260 C 300 340 250 378 200 382 C 150 378 100 340 70 260 C 40 170 70 60 200 22z"/></clipPath></defs>'
                . '<path d="M200 22 C 330 60 360 170 330 260 C 300 340 250 378 200 382 C 150 378 100 340 70 260 C 40 170 70 60 200 22z" fill="url(#lf)"/>'
                . '<g clip-path="url(#lc)">' . $veins . '</g><path d="M200 30 L200 376" stroke="#BFD9A4" stroke-width="3" opacity=".7"/></svg>';
        case 4: // jollof rice mound
            $g = '';
            for ($i = 0; $i < 520; $i++) {
                $a = $r(0, 2 * M_PI); $rad = sqrt($r(0, 1)) * 122;
                $x = 200 + cos($a) * $rad; $y = 200 + sin($a) * $rad * .96;
                $c = ['#F08A3E', '#E46A2A', '#F6A55B', '#D2541F', '#FBC077'][mt_rand(0, 4)];
                $g .= sprintf('<ellipse cx="%.1f" cy="%.1f" rx="5.2" ry="1.9" transform="rotate(%d %.1f %.1f)" fill="%s"/>', $x, $y, mt_rand(0, 179), $x, $y, $c);
            }
            for ($i = 0; $i < 14; $i++) { // bits of red pepper and onion
                $a = $r(0, 2 * M_PI); $rad = $r(10, 110);
                $g .= sprintf('<rect x="%.1f" y="%.1f" width="7" height="5" rx="1.5" fill="%s" opacity=".9"/>', 200 + cos($a) * $rad, 200 + sin($a) * $rad, mt_rand(0, 1) ? '#B3261E' : '#F3E3C0');
            }
            return $open . '<defs><radialGradient id="jr" cx=".45" cy=".42"><stop offset="0" stop-color="#F28B3C"/><stop offset=".8" stop-color="#D9561F"/><stop offset="1" stop-color="#A93E14"/></radialGradient><filter id="js"><feDropShadow dx="0" dy="6" stdDeviation="6" flood-opacity=".25"/></filter></defs>'
                . '<path filter="url(#js)" d="M200 70 C 280 66 336 120 332 196 C 336 280 276 334 198 330 C 118 334 66 276 70 198 C 66 122 120 72 200 70z" fill="url(#jr)"/>' . $g . '</svg>';
        case 3: // fried plantain (dodo)
            $s = '';
            $spots = [[140, 112], [178, 98], [218, 96], [258, 104], [292, 124], [124, 148], [304, 160]];
            foreach ($spots as $i => [$x, $y]) {
                $rot = mt_rand(-40, 40);
                $s .= sprintf('<g transform="translate(%d %d) rotate(%d)"><ellipse rx="27" ry="17" fill="url(#dd)"/><ellipse rx="27" ry="17" fill="none" stroke="#9C4F12" stroke-width="2.5" opacity=".6"/><ellipse cx="-4" cy="-3" rx="12" ry="6" fill="#FFE08A" opacity=".55"/></g>', $x, $y + 6, $rot);
            }
            return $open . '<defs><radialGradient id="dd" cx=".4" cy=".4"><stop offset="0" stop-color="#FFC64A"/><stop offset=".6" stop-color="#EE9A26"/><stop offset="1" stop-color="#B8611A"/></radialGradient><filter id="ds"><feDropShadow dx="0" dy="4" stdDeviation="3" flood-opacity=".3"/></filter></defs><g filter="url(#ds)">' . $s . '</g></svg>';
        case 2: // peppered chicken quarter
            $char = '';
            for ($i = 0; $i < 26; $i++) $char .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" fill="#4A1E0A" opacity="%.2f"/>', $r(170, 290), $r(200, 300), $r(2, 7), $r(.25, .6));
            for ($i = 0; $i < 30; $i++) $char .= sprintf('<circle cx="%.1f" cy="%.1f" r="1.6" fill="#C0281C"/>', $r(170, 290), $r(200, 300));
            return $open . '<defs><radialGradient id="ck" cx=".4" cy=".35"><stop offset="0" stop-color="#D9822E"/><stop offset=".6" stop-color="#A9501B"/><stop offset="1" stop-color="#6A2C0E"/></radialGradient><filter id="cs"><feDropShadow dx="0" dy="8" stdDeviation="7" flood-opacity=".35"/></filter></defs>'
                . '<g filter="url(#cs)"><path d="M150 236 C 150 180 210 170 260 186 C 312 204 318 266 286 300 C 254 334 186 330 160 300 C 148 284 150 254 150 236z" fill="url(#ck)"/>'
                . '<path d="M160 230 C 140 216 118 214 104 222" stroke="#F3E3C0" stroke-width="13" stroke-linecap="round"/><circle cx="100" cy="216" r="9" fill="#F7EEDA"/><circle cx="96" cy="228" r="8" fill="#F7EEDA"/></g>'
                . $char . '<path d="M190 210 C 230 200 270 214 290 240" stroke="#F2B266" stroke-width="5" fill="none" opacity=".5" stroke-linecap="round"/></svg>';
        case 1: // garnish: tomato, onion rings, parsley
            $p = '';
            foreach ([[96, 270], [118, 300], [306, 110]] as [$x, $y]) {
                $p .= sprintf('<g transform="translate(%d %d)"><circle r="20" fill="#D7261E"/><circle r="15" fill="#F04A3A"/><path d="M0-12V12M-11-6 11 6M-11 6 11-6" stroke="#FFB4A8" stroke-width="2.5"/><circle r="4" fill="#FFD3CB"/></g>', $x, $y);
            }
            foreach ([[312, 300, 22], [282, 318, 16], [86, 136, 18]] as [$x, $y, $rr]) {
                $p .= sprintf('<circle cx="%d" cy="%d" r="%d" fill="none" stroke="#F6EEF8" stroke-width="5"/><circle cx="%d" cy="%d" r="%d" fill="none" stroke="#B57AB8" stroke-width="1.5" opacity=".6"/>', $x, $y, $rr, $x, $y, $rr + 2.5);
            }
            foreach ([[236, 150], [250, 140], [242, 164], [160, 300], [172, 312]] as [$x, $y]) {
                for ($k = 0; $k < 5; $k++) $p .= sprintf('<circle cx="%.1f" cy="%.1f" r="5" fill="%s"/>', $x + $r(-8, 8), $y + $r(-8, 8), mt_rand(0, 1) ? '#2F8A3E' : '#3FA04C');
            }
            return $open . '<defs><filter id="gs"><feDropShadow dx="0" dy="3" stdDeviation="2.5" flood-opacity=".3"/></filter></defs><g filter="url(#gs)">' . $p . '</g></svg>';
    }
    return '';
}
