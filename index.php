<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$cats  = rows('SELECT * FROM categories WHERE active = 1 ORDER BY sort, id');
$items = rows('SELECT * FROM menu_items WHERE is_available = 1 ORDER BY sort, id');
// Menu order: by section, and inside each section dishes with a photo come first,
// so text-only cards (no photo uploaded yet) sit together in tidy rows.
$catOrder = array_flip(array_column($cats, 'id'));
$pos = array_flip(array_column($items, 'id'));
$noPhoto = fn($i) => trim((string)$i['image']) === '';
usort($items, fn($a, $b) => [$catOrder[$a['category_id']] ?? 999, $noPhoto($a), $pos[$a['id']]]
                          <=> [$catOrder[$b['category_id']] ?? 999, $noPhoto($b), $pos[$b['id']]]);
$featured = array_values(array_filter($items, fn($i) => $i['is_featured']));
$zones = rows('SELECT * FROM delivery_zones WHERE active = 1 ORDER BY sort, id');
$pays  = rows('SELECT * FROM payment_methods WHERE active = 1 ORDER BY sort, id');
$tests = rows('SELECT * FROM testimonials WHERE active = 1 ORDER BY sort, id');
$packs = rows('SELECT * FROM catering_packages WHERE active = 1 ORDER BY sort, id');
$gal   = rows('SELECT * FROM gallery ORDER BY sort, id LIMIT 12');
$user  = current_user();
$quote = quote_mode();
$showPrices = show_prices();          // dish and size prices
$showFees   = !$quote;                // delivery fees are confirmed in the quote
$catNames = array_column($cats, 'name', 'id');

$menuJson = array_map(function ($i) use ($showPrices, $catNames) {
    $groups = item_groups($i);
    if (!$showPrices) $groups = array_map(fn($g) => ['choices' => array_map(fn($c) => ['label' => $c['label'], 'price' => 0], $g['choices'])] + $g, $groups);
    return [
        'id' => (int)$i['id'], 'cat' => (int)$i['category_id'], 'name' => $i['name'], 'desc' => $i['description'],
        'price' => $showPrices ? (float)$i['price'] : 0, 'img' => trim((string)$i['image']) !== '' ? img($i['image']) : '',
        'catName' => $catNames[$i['category_id']] ?? '', 'opts' => $groups,
        'tags' => $i['tags'], 'spice' => (int)$i['spice'],
    ];
}, $items);

$lines = fn(string $key) => array_values(array_filter(array_map(function ($l) {
    $p = array_map('trim', explode('|', $l, 2)); return $p[0] === '' ? null : ['t' => $p[0], 'd' => $p[1] ?? ''];
}, preg_split('/\r?\n/', setting($key)))));

$values = $lines('values');
$steps  = $lines('order_steps');
$valueIcons = ['leaf', 'star', 'heart', 'chat', 'check', 'users'];

$hasDelivery = (bool)$zones;
$hasPickup   = (bool)array_filter($pays, fn($p) => $p['type'] === 'store') || (bool)array_filter($pays, fn($p) => $p['type'] === 'transfer');

page_head('', 'home');
?>
<div class="intro" data-intro aria-hidden="true"><?= logo_mark(120, true, 'intro-mark') ?><p><?= e(setting('tagline')) ?></p></div>
<script>try{if(sessionStorage.getItem('wdk_intro')||matchMedia('(prefers-reduced-motion: reduce)').matches)document.querySelector('[data-intro]').remove();else{sessionStorage.setItem('wdk_intro','1');setTimeout(function(){var i=document.querySelector('[data-intro]');if(i){i.classList.add('done');setTimeout(function(){i.remove()},600)}},1500)}}catch(e){}</script>
<a class="skip" href="#menu">Skip to menu</a>

<?php if (setting('announcement')): ?>
<div class="announce"><div class="wrap"><?= e(setting('announcement')) ?> <a href="#catering">Learn more →</a></div></div>
<?php endif; ?>

<header class="nav" id="top">
  <div class="wrap nav-in">
    <a href="#top" class="brand" aria-label="<?= e(setting('site_name')) ?> home"><?= site_logo(true) ?></a>
    <nav class="nav-links" aria-label="Main">
      <a href="#menu">Menu</a><a href="#plate">Our Plate</a><a href="#story">Story</a><a href="#catering">Catering</a><a href="#contact">Contact</a>
    </nav>
    <div class="nav-actions">
      <a class="icon-btn" href="<?= e(url($user ? (is_admin() ? 'admin/' : 'account/') : 'account/login.php')) ?>" aria-label="<?= $user ? 'My account' : 'Sign in' ?>"><?= icon('user') ?></a>
      <button class="cart-btn" data-open-cart aria-label="Open basket"><?= icon('bag') ?><span>Basket</span><b class="cart-count" data-cart-count>0</b></button>
      <button class="icon-btn burger" data-burger aria-label="Open menu" aria-expanded="false"><?= icon('menu') ?></button>
    </div>
  </div>
  <div class="mobile-nav" data-mobile-nav hidden>
    <a href="#menu">Menu</a><a href="#plate">Our Plate</a><a href="#story">Story</a><a href="#catering">Catering</a><a href="#contact">Contact</a>
    <a href="<?= e(url($user ? 'account/' : 'account/login.php')) ?>"><?= $user ? 'My account' : 'Sign in / Track order' ?></a>
  </div>
</header>

<main>
<!-- ============ HERO ============ -->
<section class="hero">
  <div class="hero-bg" aria-hidden="true"><div class="pattern"></div></div>
  <div class="wrap hero-grid">
    <div class="hero-copy reveal">
      <span class="eyebrow"><span class="dot"></span><?= e(setting('hero_eyebrow')) ?></span>
      <h1 class="display"><?= e(setting('hero_title')) ?></h1>
      <p class="lead"><?= e(setting('hero_text')) ?></p>
      <div class="hero-cta">
        <a href="#menu" class="btn btn-gold btn-lg"><?= $quote ? 'See the menu' : 'Order now' ?> <?= icon('arrow', 18) ?></a>
        <a href="#catering" class="btn btn-ghost-light btn-lg">Book catering</a>
      </div>
      <dl class="hero-stats">
        <?php for ($i = 1; $i <= 3; $i++): ?>
          <div><dt><?= e(setting("hero_stat{$i}_num")) ?></dt><dd><?= e(setting("hero_stat{$i}_label")) ?></dd></div>
        <?php endfor; ?>
      </dl>
    </div>
    <div class="hero-visual" data-parallax-group>
      <div class="hero-plate" data-depth="0.04"><img src="<?= e(img(setting('hero_image'))) ?>" alt="A spread of Nigerian dishes: jollof rice, fried rice, soups, small chops and grilled fish" fetchpriority="high"></div>
      <?php foreach (array_slice($featured, 0, 2) as $k => $f): ?>
        <button class="float-card fc-<?= $k ?>" data-depth="<?= $k ? '0.12' : '0.08' ?>" data-add-item="<?= (int)$f['id'] ?>">
          <img src="<?= e(img($f['image'])) ?>" alt="">
          <span><strong><?= e($f['name']) ?></strong><em><?= $showPrices ? (parse_sizes($f['sizes'] ?? '') ? 'from ' : '') . money(item_from_price($f)) : 'Add to basket' ?></em></span>
          <i class="plus"><?= icon('plus', 16) ?></i>
        </button>
      <?php endforeach; ?>
      <div class="stamp" data-depth="0.16"><svg viewBox="0 0 120 120"><defs><path id="circ" d="M60 60m-46 0a46 46 0 1 1 92 0a46 46 0 1 1-92 0"/></defs><text><textPath href="#circ"><?= e(strtoupper(setting('hero_badge'))) ?> • </textPath></text></svg><?= logo_mark(46, false) ?></div>
    </div>
  </div>
  <div class="ankara-band" aria-hidden="true"></div>
</section>

<!-- ============ MARQUEE ============ -->
<div class="marquee" aria-hidden="true"><div class="marquee-track">
  <?php $mq = array_filter(array_map('trim', explode(',', setting('marquee')))); for ($r = 0; $r < 2; $r++): foreach ($mq as $m): ?><span><?= e($m) ?></span><i>✦</i><?php endforeach; endfor; ?>
</div></div>

<!-- ============ EXPLODED VIEW ============ -->
<section class="explode" id="plate" data-explode>
  <div class="explode-sticky">
    <div class="wrap explode-grid">
      <div class="explode-copy">
        <span class="eyebrow dark"><span class="dot"></span><?= e(setting('explode_eyebrow')) ?></span>
        <h2 class="h2"><?= e(setting('explode_title')) ?></h2>
        <p class="muted"><?= e(setting('explode_text')) ?></p>
        <ol class="layer-list">
          <?php for ($i = 1; $i <= 6; $i++): ?>
            <li data-layer-label="<?= $i ?>"><b><?= str_pad((string)$i, 2, '0', STR_PAD_LEFT) ?></b><div><strong><?= e(setting("explode_l{$i}_title")) ?></strong><span><?= e(setting("explode_l{$i}_text")) ?></span></div></li>
          <?php endfor; ?>
        </ol>
      </div>
      <div class="explode-stage" aria-hidden="true">
        <div class="explode-progress"><span data-explode-bar></span></div>
        <div class="stack">
          <?php for ($i = 6; $i >= 1; $i--): ?>
            <div class="layer" data-layer="<?= $i ?>" style="--i:<?= 6 - $i ?>">
              <?= plate_layer($i) ?>
              <span class="layer-tag"><?= str_pad((string)$i, 2, '0', STR_PAD_LEFT) ?></span>
            </div>
          <?php endfor; ?>
          <div class="stack-shadow"></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ MENU ============ -->
<section class="menu-sec" id="menu">
  <div class="wrap">
    <div class="sec-head reveal">
      <span class="eyebrow dark"><span class="dot"></span>Our menu</span>
      <h2 class="h2">Cooked fresh. Served with love.</h2>
      <p class="muted"><?= $quote ? e(setting('quote_intro')) : 'Choose your favourites, pick your protein and swallow, and we\'ll take care of the rest.' ?></p>
    </div>
    <?php if (setting('ordering_open', '1') !== '1'): ?><div class="alert alert-warn"><?= e(setting('closed_message')) ?></div><?php endif; ?>
    <div class="menu-tools">
      <div class="chips" role="tablist" aria-label="Menu categories">
        <button class="chip active" data-cat="all" role="tab" aria-selected="true">All</button>
        <?php foreach ($cats as $c): ?><button class="chip" data-cat="<?= (int)$c['id'] ?>" role="tab" aria-selected="false"><?= e($c['name']) ?></button><?php endforeach; ?>
      </div>
      <label class="search"><?= icon('search', 18) ?><input type="search" placeholder="Search jollof, egusi, suya…" data-menu-search aria-label="Search the menu"></label>
    </div>
    <?php
      // One block per category (Rice, then Soups, ...). Inside each block, dishes with photos come first,
      // then dishes without photos in their own grid, so every row lines up.
      $blocks = [];
      foreach ($cats as $c) $blocks[(int)$c['id']] = ['name' => $c['name'], 'desc' => $c['description'] ?? '', 'items' => []];
      $blocks[0] = ['name' => 'More dishes', 'desc' => '', 'items' => []];
      foreach ($items as $it) $blocks[isset($blocks[(int)$it['category_id']]) ? (int)$it['category_id'] : 0]['items'][] = $it;
    ?>
    <?php foreach ($blocks as $bid => $blk): if (!$blk['items']) continue; ?>
    <section class="menu-cat" data-cat-block="<?= $bid ?>" id="menu-<?= e(slugify($blk['name'])) ?>" aria-labelledby="mc-<?= $bid ?>">
      <header class="menu-cat-head">
        <h3 id="mc-<?= $bid ?>"><?= e($blk['name']) ?></h3>
        <span class="menu-cat-count"><?= count($blk['items']) ?> <?= count($blk['items']) === 1 ? 'dish' : 'dishes' ?></span>
        <?php if (trim((string)$blk['desc']) !== ''): ?><p><?= e($blk['desc']) ?></p><?php endif; ?>
      </header>
    <?php $groups = [array_values(array_filter($blk['items'], fn($i) => !$noPhoto($i))), array_values(array_filter($blk['items'], $noPhoto))]; ?>
    <?php foreach ($groups as $gi => $group): if (!$group) continue; ?>
    <div class="menu-grid<?= $gi ? ' menu-grid-text' : '' ?>" data-menu-grid>
      <?php foreach ($group as $it): ?>
        <?php $sizes = parse_sizes($it['sizes'] ?? ''); $catName = $catNames[$it['category_id']] ?? ''; ?>
        <article class="dish reveal<?= trim((string)$it['image']) === '' ? ' no-img' : '' ?>" data-dish="<?= (int)$it['id'] ?>" data-cat="<?= (int)$it['category_id'] ?>" data-name="<?= e(strtolower($it['name'] . ' ' . $it['description'] . ' ' . $it['tags'] . ' ' . $catName)) ?>">
          <?php $hasImg = trim((string)$it['image']) !== ''; ?>
          <?php if ($hasImg): ?>
          <button class="dish-img" data-add-item="<?= (int)$it['id'] ?>" aria-label="View <?= e($it['name']) ?>">
            <?= dish_visual($it, $catName) ?>
            <?php if ($it['tags']): ?><span class="tag"><?= e(explode(',', $it['tags'])[0]) ?></span><?php endif; ?>
          </button>
          <?php endif; ?>
          <div class="dish-body">
            <?php if (!$hasImg && $it['tags']): ?><span class="tag tag-inline"><?= e(explode(',', $it['tags'])[0]) ?></span><?php endif; ?>
            <div class="dish-top"><h3><?= e($it['name']) ?></h3><?php if ($showPrices): ?><span class="price" data-card-price><?= ($sizes ? $sizes[0]['price'] : (float)$it['price']) > 0 ? money($sizes ? $sizes[0]['price'] : $it['price']) : 'Ask us' ?></span><?php endif; ?></div>
            <?php if (trim((string)$it['description']) !== ''): ?><p><?= e($it['description']) ?></p><?php else: ?><span class="dish-gap"></span><?php endif; ?>
            <?php if ($sizes): ?>
              <div class="sizes" role="radiogroup" aria-label="Size for <?= e($it['name']) ?>">
                <?php foreach ($sizes as $k => $z): ?><button type="button" class="size<?= $k ? '' : ' on' ?>" role="radio" aria-checked="<?= $k ? 'false' : 'true' ?>" data-size="<?= e($z['label']) ?>" data-price="<?= $showPrices ? $z['price'] : 0 ?>"><b><?= e($z['label']) ?></b><?php if ($showPrices): ?><small><?= money($z['price']) ?></small><?php endif; ?></button><?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="sizes single" aria-hidden="true"><span class="size on"><b>Per order</b><?php if ($showPrices): ?><small><?= (float)$it['price'] > 0 ? money($it['price']) : 'Ask us' ?></small><?php endif; ?></span></div>
            <?php endif; ?>
            <div class="dish-foot">
              <span class="spice" title="Spice level <?= (int)$it['spice'] ?> of 3"><?php for ($s = 1; $s <= 3; $s++) echo '<i class="' . ($s <= $it['spice'] ? 'on' : '') . '">' . icon('chili', 14) . '</i>'; ?></span>
              <button class="btn btn-green btn-sm" data-quick-add="<?= (int)$it['id'] ?>"><?= icon('plus', 16) ?> Add</button>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    </section>
    <?php endforeach; ?>
    <p class="empty-state" data-menu-empty hidden>No dishes match that search. Try "rice" or "soup".</p>
    <?php if (setting('allergy_notice')): ?><p class="allergy-line"><?= icon('info', 16) ?><span><strong>Food allergy notice.</strong> <?= e(setting('allergy_notice')) ?></span></p><?php endif; ?>
  </div>
</section>

<!-- ============ HOW IT WORKS / PAYMENT ============ -->
<section class="how">
  <div class="wrap">
    <div class="sec-head light reveal">
      <span class="eyebrow"><span class="dot"></span>How ordering works</span>
      <h2 class="h2">Simple ordering. Pay your way.</h2>
    </div>
    <?php $facts = array_filter(['clock' => ['Order notice', setting('notice_time')], 'store' => ['Pickup days', setting('pickup_days')], 'truck' => ['Shipping', setting('shipping_cost')]], fn($f) => trim($f[1]) !== ''); ?>
    <?php if ($facts): ?><div class="how-facts reveal"><?php foreach ($facts as $ic => [$t, $v]): ?><div class="how-fact"><?= icon($ic, 22) ?><span><small><?= e($t) ?></small><b><?= e($v) ?></b></span></div><?php endforeach; ?></div><?php endif; ?>
    <div class="steps">
      <?php foreach ($steps as $i => $s): ?>
        <div class="step reveal" style="--d:<?= $i ?>"><span class="step-n"><?= $i + 1 ?></span><h3><?= e($s['t']) ?></h3><p><?= e($s['d']) ?></p></div>
      <?php endforeach; ?>
    </div>
    <div class="how-tour reveal"><button type="button" class="btn btn-gold btn-lg" data-tour-start><?= icon('play', 18) ?> Show me how to order</button><span>A 30-second guided walkthrough on this page.</span></div>
    <div class="pay-cards">
      <div class="pay-card reveal"><?= icon('bank', 28) ?><div><h4>Bank or Zelle transfer</h4><p>Send to our account using your order number, then tap “I have paid”. We confirm it fast.</p></div></div>
      <div class="pay-card reveal"><?= icon('truck', 28) ?><div><h4>Pay on delivery</h4><p>Pay the rider when your food arrives at your door.</p></div></div>
      <div class="pay-card reveal"><?= icon('store', 28) ?><div><h4>Pick up &amp; pay in store</h4><p>Collect from our kitchen at your chosen time and pay there.</p></div></div>
    </div>
  </div>
</section>

<!-- ============ STORY ============ -->
<section class="story" id="story">
  <div class="wrap story-grid">
    <div class="story-media reveal">
      <img src="<?= e(img(setting('about_image'))) ?>" alt="Freshly made Nigerian soup" loading="lazy">
      <div class="story-badge"><span class="script"><?= e(setting('hero_badge')) ?></span></div>
    </div>
    <div class="story-copy reveal">
      <span class="eyebrow dark"><span class="dot"></span><?= e(setting('about_eyebrow')) ?></span>
      <h2 class="h2"><?= e(setting('about_title')) ?></h2>
      <?php foreach (preg_split('/\n\s*\n/', setting('about_text')) as $para): ?><p><?= nl2br(e(trim($para))) ?></p><?php endforeach; ?>
      <p class="script sign">— <?= e(setting('about_sign')) ?></p>
      <div class="values">
        <?php foreach ($values as $i => $v): ?>
          <div class="value"><span><?= icon($valueIcons[$i % count($valueIcons)], 22) ?></span><div><strong><?= e($v['t']) ?></strong><p><?= e($v['d']) ?></p></div></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ============ CATERING ============ -->
<section class="catering" id="catering">
  <div class="wrap">
    <div class="sec-head reveal">
      <span class="eyebrow dark"><span class="dot"></span><?= e(setting('catering_eyebrow')) ?></span>
      <h2 class="h2"><?= e(setting('catering_title')) ?></h2>
      <p class="muted"><?= e(setting('catering_text')) ?></p>
    </div>
    <div class="packages">
      <?php foreach ($packs as $p): ?>
        <article class="package reveal">
          <div class="package-img"><img src="<?= e(img($p['image'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy"></div>
          <div class="package-body">
            <h3><?= e($p['title']) ?></h3>
            <?php if ($showPrices && (float)$p['price_from'] > 0): ?><p class="from">From <strong><?= money($p['price_from']) ?></strong></p><?php endif; ?>
            <p><?= e($p['description']) ?></p>
            <ul><?php foreach (array_filter(array_map('trim', explode("\n", (string)$p['features']))) as $ft): ?><li><?= icon('check', 16) ?><?= e($ft) ?></li><?php endforeach; ?></ul>
            <a href="#catering-form" class="btn btn-outline btn-sm" data-pick-package="<?= e($p['title']) ?>">Request a quote</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <form class="inquiry reveal" id="catering-form" data-inquiry>
      <div class="inquiry-intro">
        <h3 class="h3">Plan your event with us</h3>
        <p>Tell us about your event and we'll reply within 24 hours with a menu and quote.</p>
        <?php if ($wa = whatsapp_link('Hi! I would like a catering quote.')): ?><a class="btn btn-wa btn-sm" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 18) ?> Or chat on WhatsApp</a><?php endif; ?>
      </div>
      <div class="form-grid">
        <input type="hidden" name="type" value="catering">
        <label>Your name<input name="name" required autocomplete="name"></label>
        <label>Phone<input name="phone" type="tel" required autocomplete="tel"></label>
        <label>Email<input name="email" type="email" autocomplete="email"></label>
        <label>Event date<input name="event_date" type="date" min="<?= date('Y-m-d') ?>"></label>
        <label>Start time<input name="event_time" type="time"></label>
        <label>Number of guests<input name="guests" type="number" min="1" inputmode="numeric" placeholder="e.g. 80"></label>
        <label>Event duration<select name="duration">
          <option value="">Choose…</option>
          <?php foreach (catering_durations() as $dur): ?><option><?= e($dur) ?></option><?php endforeach; ?>
        </select></label>
        <label class="full">Event venue address<input name="venue" autocomplete="street-address" placeholder="Venue name, street, city"></label>
        <fieldset class="full svc">
          <legend>Service style</legend>
          <div class="svc-opts">
            <?php foreach (catering_styles() as $k => [$t, $d, $ic]): ?>
              <label class="seg-opt"><input type="radio" name="service_style" value="<?= e($k) ?>"<?= $k === 'buffet' ? ' checked' : '' ?>><span><?= icon($ic, 22) ?><b><?= e($t) ?></b><small><?= e($d) ?></small></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <label class="full">Tell us about your event<textarea name="message" rows="3" placeholder="Type of event, dishes you'd love, anything we should know…" data-inquiry-msg></textarea></label>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="full form-end"><button class="btn btn-gold">Send request</button><span class="form-msg" data-form-msg role="status"></span></div>
      </div>
    </form>
  </div>
</section>

<!-- ============ GALLERY ============ -->
<?php if ($gal): ?>
<section class="gallery-sec">
  <div class="wrap">
    <div class="sec-head reveal"><span class="eyebrow dark"><span class="dot"></span>Gallery</span><h2 class="h2"><?= e(setting('gallery_title')) ?></h2></div>
  </div>
  <div class="gallery" data-drag-scroll>
    <?php foreach ($gal as $g): ?><figure><img src="<?= e(img($g['image'])) ?>" alt="<?= e($g['caption']) ?>" loading="lazy"><?php if ($g['caption']): ?><figcaption><?= e($g['caption']) ?></figcaption><?php endif; ?></figure><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ============ TESTIMONIALS ============ -->
<?php if ($tests): ?>
<section class="testis">
  <div class="wrap">
    <div class="sec-head light reveal"><span class="eyebrow"><span class="dot"></span>Reviews</span><h2 class="h2"><?= e(setting('testimonials_title')) ?></h2></div>
    <div class="testi-grid">
      <?php foreach ($tests as $t): ?>
        <blockquote class="testi reveal">
          <div class="stars" aria-label="<?= (int)$t['rating'] ?> out of 5 stars"><?= str_repeat(icon('star', 16), (int)$t['rating']) ?></div>
          <p>“<?= e($t['quote']) ?>”</p>
          <footer><strong><?= e($t['name']) ?></strong><?php if ($t['location']): ?> · <?= e($t['location']) ?><?php endif; ?></footer>
        </blockquote>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ CONTACT / DELIVERY ============ -->
<section class="contact" id="contact">
  <div class="wrap contact-grid">
    <div class="reveal">
      <span class="eyebrow dark"><span class="dot"></span>Visit · Call · Order</span>
      <h2 class="h2"><?= e(setting('contact_title')) ?></h2>
      <ul class="contact-list">
        <li><?= icon('phone') ?><a href="<?= e(phone_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></li>
        <li><?= icon('mail') ?><a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></li>
        <li><?= icon('pin') ?><span><?= e(setting('address')) ?></span></li>
        <li><?= icon('clock') ?><span><?= nl2br(e(setting('hours'))) ?></span></li>
      </ul>
      <div class="socials"><?= social_links() ?></div>
    </div>
    <div class="zones reveal">
      <h3 class="h3">Where we deliver</h3>
      <?php if ($zones): ?>
        <div class="zone-list">
          <?php foreach ($zones as $z): ?>
            <div class="zone"><div><strong><?= e($z['name']) ?></strong><span><?= e($z['areas']) ?></span></div><div class="zone-meta"><?php if ($showFees): ?><b><?= (float)$z['fee'] > 0 ? money($z['fee']) : 'Free' ?></b><?php endif; ?><span><?= e($z['eta']) ?><?= $showFees && (float)$z['min_order'] > 0 ? ' · min ' . money($z['min_order']) : '' ?></span></div></div>
          <?php endforeach; ?>
        </div>
      <?php else: ?><p class="muted">Pickup only at the moment.</p><?php endif; ?>
      <?php if (setting('map_embed_url')): ?><iframe class="map" src="<?= e(setting('map_embed_url')) ?>" loading="lazy" title="Map"></iframe><?php endif; ?>
    </div>
  </div>
</section>
</main>

<footer class="footer">
  <div class="ankara-band" aria-hidden="true"></div>
  <div class="wrap footer-grid">
    <div><?= site_logo(true) ?><p><?= e(setting('footer_text')) ?></p><div class="socials light"><?= social_links() ?></div></div>
    <div><h4>Explore</h4><a href="#menu">Menu</a><a href="#plate">Our plate</a><a href="#story">Our story</a><a href="#catering">Catering</a></div>
    <div><h4>Your orders</h4><a href="<?= e(url('account/')) ?>">My account</a><a href="<?= e(url('track.php')) ?>">Track an order</a><a href="<?= e(url('account/register.php')) ?>">Create account</a></div>
    <div><h4>Contact</h4><a href="<?= e(phone_href(setting('phone'))) ?>"><?= e(setting('phone')) ?></a><a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></div>
  </div>
  <div class="wrap footer-base"><span>© <?= date('Y') ?> <?= e(setting('site_name')) ?>. All rights reserved.</span><span class="script"><?= e(setting('tagline')) ?></span></div>
</footer>

<?php whatsapp_fab(); ?>

<!-- ============ ITEM MODAL ============ -->
<div class="modal" data-item-modal hidden role="dialog" aria-modal="true" aria-labelledby="im-title">
  <div class="modal-bg" data-close></div>
  <div class="modal-card item-card">
    <button class="modal-x" data-close aria-label="Close"><?= icon('x') ?></button>
    <div class="im-img" data-im-visual><img data-im-img alt=""></div>
    <div class="im-body">
      <h3 id="im-title" data-im-name></h3>
      <p class="muted" data-im-desc></p>
      <div data-im-opts></div>
      <label class="note-l">Special request <input data-im-note maxlength="200" placeholder="e.g. less pepper, extra stew"></label>
      <div class="im-foot">
        <div class="qty"><button data-qty="-1" aria-label="Less"><?= icon('minus', 16) ?></button><output data-im-qty>1</output><button data-qty="1" aria-label="More"><?= icon('plus', 16) ?></button></div>
        <button class="btn btn-gold btn-lg" data-im-add>Add to basket<?php if ($showPrices): ?> · <span data-im-total></span><?php endif; ?></button>
      </div>
    </div>
  </div>
</div>

<!-- ============ CART DRAWER ============ -->
<aside class="drawer" data-cart hidden aria-label="Your basket">
  <div class="modal-bg" data-close-cart></div>
  <div class="drawer-panel">
    <header><h3>Your basket</h3><button class="modal-x" data-close-cart aria-label="Close basket"><?= icon('x') ?></button></header>
    <div class="drawer-items" data-cart-items></div>
    <footer class="drawer-foot">
      <?php if ($quote): ?>
        <?php if ($showPrices): ?><div class="row-between"><span>Estimated total</span><strong data-cart-subtotal>$0.00</strong></div>
        <p class="tiny muted">No payment now. Send us your list on WhatsApp and we'll confirm the total, including any delivery or shipping.</p>
        <?php else: ?><p class="tiny muted">No payment now. Send us your list and we'll reply on WhatsApp with your price.</p><?php endif; ?>
        <button class="btn btn-wa btn-lg btn-block" data-quote><?= icon('whatsapp', 20) ?> Request a quote</button>
      <?php else: ?>
        <div class="row-between"><span>Subtotal</span><strong data-cart-subtotal>$0.00</strong></div>
        <p class="tiny muted">Delivery fee and payment method are chosen at checkout.</p>
        <button class="btn btn-gold btn-lg btn-block" data-checkout <?= setting('ordering_open', '1') !== '1' ? 'disabled' : '' ?>>Checkout <?= icon('arrow', 18) ?></button>
      <?php endif; ?>
    </footer>
  </div>
</aside>

<!-- ============ QUOTE REQUEST ============ -->
<?php if ($quote): ?>
<div class="modal" data-quote-modal hidden role="dialog" aria-modal="true" aria-labelledby="qt-title">
  <div class="modal-bg" data-close></div>
  <div class="modal-card checkout-card">
    <button class="modal-x" data-close aria-label="Close"><?= icon('x') ?></button>
    <form data-quote-form novalidate>
      <span class="eyebrow dark"><span class="dot"></span>Request a quote</span>
      <h3 id="qt-title" class="h3" style="margin-top:8px">Send us your list</h3>
      <p class="tiny muted">We'll save your request and open WhatsApp with everything filled in. Just press send.</p>
      <div class="qt-list" data-qt-list></div>
      <div class="form-grid">
        <label>Full name<input name="name" required autocomplete="name" value="<?= e($user['name'] ?? '') ?>"></label>
        <label>Phone / WhatsApp<input name="phone" type="tel" required autocomplete="tel" value="<?= e($user['phone'] ?? '') ?>"></label>
        <label class="full">Email <small>(optional)</small><input name="email" type="email" autocomplete="email" value="<?= e($user['email'] ?? '') ?>" <?= $user ? 'readonly' : '' ?>></label>
      </div>
      <div class="seg">
        <label class="seg-opt"><input type="radio" name="fulfillment" value="pickup" checked><span><?= icon('store', 22) ?><b>Pickup</b><small>From our kitchen</small></span></label>
        <?php if ($zones): ?><label class="seg-opt"><input type="radio" name="fulfillment" value="delivery"><span><?= icon('truck', 22) ?><b>Delivery</b><small>To your door</small></span></label><?php endif; ?>
      </div>
      <div data-when="delivery" class="form-grid" hidden>
        <label class="full">Delivery area<select name="zone_id"><?php foreach ($zones as $z): ?><option value="<?= (int)$z['id'] ?>"><?= e($z['name']) ?> · <?= e($z['eta']) ?></option><?php endforeach; ?></select></label>
        <label class="full">Delivery address<textarea name="address" rows="2" autocomplete="street-address" placeholder="Street, apartment, city, ZIP"><?= e($user['address'] ?? '') ?></textarea></label>
      </div>
      <div class="form-grid">
        <label>Date needed <small>(optional)</small><input name="sched_date" type="date" min="<?= date('Y-m-d') ?>"></label>
        <label>Time <small>(optional)</small><input name="sched_time" type="time"></label>
        <label>Number of people <small>(optional)</small><input name="guests" type="number" min="1" inputmode="numeric"></label>
        <fieldset class="full spice-pick">
          <legend>Spice level <small>1 is mild, 5 is very hot</small></legend>
          <div class="spice-opts"><?php for ($sp = 1; $sp <= 5; $sp++): ?><label><input type="radio" name="spice_level" value="<?= $sp ?>"<?= $sp === 3 ? ' checked' : '' ?>><span><b><?= $sp ?></b><i><?= str_repeat(icon('chili', 12), $sp) ?></i></span></label><?php endfor; ?></div>
        </fieldset>
        <label class="full">Anything else?<textarea name="notes" rows="2" placeholder="Allergies, event details, delivery instructions…"></textarea></label>
      </div>
      <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
<?php if (setting('allergy_notice')): ?>
      <div class="allergy-box"><?= icon('info', 18) ?><div><strong>Food allergy notice</strong><p><?= e(setting('allergy_notice')) ?></p>
        <label class="check"><input type="checkbox" name="allergy_ok" value="1" required data-allergy> I have read this and told you about any allergies in my notes.</label></div></div>
      <?php endif; ?>
      <p class="form-msg error" data-qt-msg role="alert"></p>
      <button type="submit" class="btn btn-wa btn-lg btn-block" data-qt-submit><?= icon('whatsapp', 20) ?> Send request on WhatsApp</button>
    </form>
    <div class="co-done" data-qt-done hidden></div>
  </div>
</div>
<?php endif; ?>

<!-- ============ CHECKOUT ============ -->
<?php if (!$quote): ?>
<div class="modal" data-checkout-modal hidden role="dialog" aria-modal="true" aria-labelledby="co-title">
  <div class="modal-bg" data-close></div>
  <div class="modal-card checkout-card">
    <button class="modal-x" data-close aria-label="Close"><?= icon('x') ?></button>
    <form data-checkout-form novalidate>
      <div class="co-steps" aria-hidden="true"><span class="on">Details</span><span>Delivery</span><span>Payment</span></div>
      <h3 id="co-title" class="h3">Checkout</h3>

      <fieldset class="co-pane" data-pane="1">
        <legend>Your details</legend>
        <?php if (!$user): ?><p class="tiny muted">Have an account? <a href="<?= e(url('account/login.php?next=' . rawurlencode(url('/') . '#menu'))) ?>">Sign in</a> to use your saved details. Or check out as a guest.</p><?php endif; ?>
        <div class="form-grid">
          <label>Full name<input name="name" required autocomplete="name" value="<?= e($user['name'] ?? '') ?>"></label>
          <label>Phone<input name="phone" type="tel" required autocomplete="tel" value="<?= e($user['phone'] ?? '') ?>"></label>
          <label class="full">Email <small>(for your receipt and updates)</small><input name="email" type="email" autocomplete="email" value="<?= e($user['email'] ?? '') ?>" <?= $user ? 'readonly' : '' ?>></label>
        </div>
      </fieldset>

      <fieldset class="co-pane" data-pane="2" hidden>
        <legend>How would you like your food?</legend>
        <div class="seg">
          <?php if ($hasDelivery): ?><label class="seg-opt"><input type="radio" name="fulfillment" value="delivery" checked><span><?= icon('truck', 22) ?><b>Delivery</b><small>To your door</small></span></label><?php endif; ?>
          <label class="seg-opt"><input type="radio" name="fulfillment" value="pickup" <?= $hasDelivery ? '' : 'checked' ?>><span><?= icon('store', 22) ?><b>Pickup</b><small>From our kitchen</small></span></label>
        </div>
        <div data-when="delivery" class="form-grid">
          <label class="full">Delivery area
            <select name="zone_id">
              <?php foreach ($zones as $z): ?><option value="<?= (int)$z['id'] ?>" data-fee="<?= (float)$z['fee'] ?>" data-min="<?= (float)$z['min_order'] ?>"><?= e($z['name']) ?><?= $showFees ? ' · ' . ((float)$z['fee'] > 0 ? money($z['fee']) : 'Free') : '' ?> · <?= e($z['eta']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="full">Delivery address<textarea name="address" rows="2" autocomplete="street-address" placeholder="Street, apartment, city, ZIP"><?= e($user['address'] ?? '') ?></textarea></label>
        </div>
        <div data-when="pickup" class="pickup-note" hidden><?= icon('pin', 18) ?><span><?= e(setting('pickup_address')) ?></span></div>
        <div class="form-grid">
          <label>Preferred date<input name="sched_date" type="date" min="<?= date('Y-m-d') ?>"></label>
          <label>Preferred time<input name="sched_time" type="time"></label>
          <label class="full">Order notes<textarea name="notes" rows="2" placeholder="Gate code, allergies, anything we should know"></textarea></label>
        </div>
      </fieldset>

      <fieldset class="co-pane" data-pane="3" hidden>
        <legend>How would you like to pay?</legend>
        <div class="pay-opts">
          <?php foreach ($pays as $p): ?>
            <label class="pay-opt" data-ptype="<?= e($p['type']) ?>">
              <input type="radio" name="payment_method_id" value="<?= (int)$p['id'] ?>">
              <span class="pay-ic"><?= icon(['transfer' => 'bank', 'cod' => 'cash', 'store' => 'store'][$p['type']] ?? 'cash', 22) ?></span>
              <span><b><?= e($p['label']) ?></b><small><?= e($p['instructions']) ?></small></span>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="summary" data-summary></div>
        <?php if (!$user): ?>
          <label class="check"><input type="checkbox" name="save_account" value="1" data-save-acct> Save my details for next time (create an account)</label>
          <label data-pass-wrap hidden>Choose a password <small>(8+ characters)</small><input name="password" type="password" minlength="8" autocomplete="new-password"></label>
        <?php endif; ?>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      </fieldset>

      <div data-co-allergy hidden><?php if (setting('allergy_notice')): ?>
      <div class="allergy-box"><?= icon('info', 18) ?><div><strong>Food allergy notice</strong><p><?= e(setting('allergy_notice')) ?></p>
        <label class="check"><input type="checkbox" name="allergy_ok" value="1" data-allergy> I have read this and told you about any allergies in my notes.</label></div></div>
      <?php endif; ?>
      </div>
      <p class="form-msg error" data-co-msg role="alert"></p>
      <div class="co-nav">
        <button type="button" class="btn btn-ghost" data-co-back hidden>Back</button>
        <button type="button" class="btn btn-green btn-lg" data-co-next>Continue</button>
        <button type="submit" class="btn btn-gold btn-lg" data-co-submit hidden>Place order</button>
      </div>
    </form>
    <div class="co-done" data-co-done hidden></div>
  </div>
</div>
<?php endif; ?>

<div class="toast" data-toast role="status" aria-live="polite"></div>

<script>
window.WDK = <?= json_encode([
    'menu' => $menuJson,
    'currency' => setting('currency_symbol', '$'),
    'api' => url('api/'),
    'trackUrl' => url('track.php'),
    'accountUrl' => url('account/'),
    'brandIcon' => url('assets/img/brand/icon-layers.svg'),
    'emblem' => url('assets/img/brand/emblem-cream.svg'),
    'loggedIn' => (bool)$user,
    'open' => setting('ordering_open', '1') === '1',
    'quote' => $quote,
    'prices' => $showPrices,
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
