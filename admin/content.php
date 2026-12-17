<?php
/** CMS: every text and image on the public page. */
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

$T = fn($l, $o = []) => [$l, 'text'] + $o;
$A = fn($l, $o = []) => [$l, 'textarea'] + $o;
$I = fn($l, $o = []) => [$l, 'image'] + $o;
$sections = [
    'brand' => ['Brand & SEO', [
        'site_name' => $T('Business name', ['required' => true]),
        'tagline' => $T('Tagline'),
        'logo' => $I('Logo (for light backgrounds)', ['help' => 'Leave empty to use the built-in calabash logo. SVG or transparent PNG works best.']),
        'logo_light' => $I('Logo (for dark green backgrounds)'),
        'favicon' => $I('Browser icon (favicon)'),
        'announcement' => $T('Announcement bar (leave empty to hide)', ['full' => true]),
        'allergy_notice' => $A('Allergy notice (shown under the menu, and customers tick it before sending a request or order; leave empty to hide)', ['rows' => 3]),
        'seo_title' => $T('Google title', ['full' => true]),
        'seo_description' => $A('Google description', ['rows' => 2]),
    ]],
    'hero' => ['Hero (top of page)', [
        'hero_eyebrow' => $T('Small heading'),
        'hero_badge' => $T('Round badge text'),
        'hero_title' => $T('Big headline', ['full' => true]),
        'hero_text' => $A('Intro text', ['rows' => 3]),
        'hero_image' => $I('Hero photo', ['help' => 'Shown in a circle. A top-down spread of dishes looks best.']),
        'hero_stat1_num' => $T('Stat 1 number'), 'hero_stat1_label' => $T('Stat 1 label'),
        'hero_stat2_num' => $T('Stat 2 number'), 'hero_stat2_label' => $T('Stat 2 label'),
        'hero_stat3_num' => $T('Stat 3 number'), 'hero_stat3_label' => $T('Stat 3 label'),
        'marquee' => $A('Scrolling dish names (comma separated)', ['rows' => 2]),
    ]],
    'plate' => ['Exploded plate', [
        'explode_eyebrow' => $T('Small heading'),
        'explode_title' => $T('Headline'),
        'explode_text' => $A('Intro', ['rows' => 2]),
        'explode_l1_title' => $T('Layer 1 (top) name'), 'explode_l1_text' => $T('Layer 1 description'),
        'explode_l2_title' => $T('Layer 2 name'), 'explode_l2_text' => $T('Layer 2 description'),
        'explode_l3_title' => $T('Layer 3 name'), 'explode_l3_text' => $T('Layer 3 description'),
        'explode_l4_title' => $T('Layer 4 name'), 'explode_l4_text' => $T('Layer 4 description'),
        'explode_l5_title' => $T('Layer 5 name'), 'explode_l5_text' => $T('Layer 5 description'),
        'explode_l6_title' => $T('Layer 6 (bottom) name'), 'explode_l6_text' => $T('Layer 6 description'),
    ]],
    'story' => ['Our story', [
        'about_eyebrow' => $T('Small heading'),
        'about_title' => $T('Headline'),
        'about_text' => $A('Story (blank line = new paragraph)', ['rows' => 7]),
        'about_sign' => $T('Signed by'),
        'about_image' => $I('Story photo'),
        'values' => $A('Values (one per line: Title|Description)', ['rows' => 5]),
    ]],
    'ordering' => ['How ordering works', [
        'order_steps' => $A('Steps (one per line: Title|Description)', ['rows' => 5]),
        'notice_time' => $T('Order notice time (leave empty to hide)', ['placeholder' => 'e.g. 48 hours before you need it']),
        'pickup_days' => $T('Pickup days (leave empty to hide)', ['placeholder' => 'e.g. Mondays and Tuesdays, order by Friday']),
        'shipping_cost' => $T('Shipping cost (leave empty to hide)', ['placeholder' => 'e.g. $49 per insulated box (up to 4 meals)', 'full' => true]),
        'pickup_address' => $A('Pickup instructions shown at checkout', ['rows' => 2]),
    ]],
    'catering' => ['Catering & sections', [
        'catering_eyebrow' => $T('Catering small heading'),
        'catering_title' => $T('Catering headline'),
        'catering_text' => $A('Catering intro', ['rows' => 3]),
        'gallery_title' => $T('Gallery headline'),
        'testimonials_title' => $T('Reviews headline'),
    ]],
    'contact' => ['Contact & social', [
        'contact_title' => $T('Contact headline', ['full' => true]),
        'phone' => $T('Phone'),
        'whatsapp' => $T('WhatsApp number (with country code)', ['placeholder' => '+17578288386']),
        'contact_email' => ['Public email', 'email'],
        'address' => $T('Address / area'),
        'hours' => $A('Opening hours', ['rows' => 3]),
        'map_embed_url' => $T('Google Maps embed link (optional)', ['full' => true, 'help' => 'Google Maps → Share → Embed a map → copy only the src="…" link.']),
        'facebook' => $T('Facebook URL'), 'instagram' => $T('Instagram URL'),
        'tiktok' => $T('TikTok URL'), 'youtube' => $T('YouTube URL'),
        'footer_text' => $A('Footer text', ['rows' => 2]),
    ]],
];
$tab = isset($sections[get('tab')]) ? get('tab') : 'brand';

if (is_post()) {
    csrf_check();
    try {
        $fields = $sections[$tab][1];
        $cur = settings();
        foreach ($fields as $n => $f) if ($f[1] === 'image') $_POST[$n . '__keep'] = $cur[$n] ?? '';
        $data = collect_fields($fields, 'content');
        foreach ($fields as $n => $f) if ($f[1] === 'image' && !empty($_POST[$n . '__remove'])) $data[$n] = '';
        foreach ($data as $k => $v) save_setting($k, (string)$v);
        flash('Saved. Your website is updated.');
    } catch (RuntimeException $e) { flash($e->getMessage(), 'error'); }
    redirect(url('admin/content.php?tab=' . $tab));
}

$s = settings();
admin_head('Page content', 'content.php');
?>
<div class="tabs">
  <?php foreach ($sections as $k => [$label]): ?><a href="?tab=<?= $k ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
</div>
<form method="post" enctype="multipart/form-data" class="card form-card">
  <?= csrf_field() ?>
  <div class="card-head"><h3><?= e($sections[$tab][0]) ?></h3><a class="btn btn-ghost btn-sm" href="<?= e(url('/')) ?>" target="_blank"><?= icon('eye', 16) ?> View site</a></div>
  <div class="form-grid">
    <?php foreach ($sections[$tab][1] as $n => $f): ?>
      <?= field($n, $f, $s[$n] ?? '') ?>
      <?php if ($f[1] === 'image' && !empty($s[$n])): ?><label class="check full tiny"><input type="checkbox" name="<?= e($n) ?>__remove" value="1"> Remove current <?= e(strtolower($f[0])) ?></label><?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="form-actions"><button class="btn btn-green">Save changes</button></div>
</form>
<?php admin_foot(); ?>
