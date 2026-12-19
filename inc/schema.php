<?php
/** Database schema (MySQL + SQLite) and starter content. Used by install.php. */

function schema_sql(string $driver): array
{
    $my = $driver === 'mysql';
    $id = $my ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk = $my ? 'INT UNSIGNED' : 'INTEGER';
    $txt = 'TEXT';
    $end = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $money = $my ? 'DECIMAL(10,2)' : 'NUMERIC';

    return [
        "CREATE TABLE IF NOT EXISTS settings (skey VARCHAR(100) PRIMARY KEY, svalue $txt)$end",
        "CREATE TABLE IF NOT EXISTS users (
            id $id, name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, phone VARCHAR(40),
            password VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'customer', address $txt,
            active TINYINT NOT NULL DEFAULT 1, created_at DATETIME, last_login DATETIME)$end",
        "CREATE TABLE IF NOT EXISTS categories (
            id $id, name VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL, description $txt,
            sort INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1)$end",
        "CREATE TABLE IF NOT EXISTS menu_items (
            id $id, category_id $fk, name VARCHAR(160) NOT NULL, slug VARCHAR(180), description $txt,
            price $money NOT NULL DEFAULT 0, sizes $txt, image VARCHAR(255), options $txt, tags VARCHAR(255),
            spice TINYINT NOT NULL DEFAULT 0, is_featured TINYINT NOT NULL DEFAULT 0, is_available TINYINT NOT NULL DEFAULT 1,
            sort INT NOT NULL DEFAULT 0, created_at DATETIME)$end",
        "CREATE TABLE IF NOT EXISTS payment_methods (
            id $id, type VARCHAR(20) NOT NULL, label VARCHAR(120) NOT NULL, details $txt, instructions $txt,
            active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0)$end",
        "CREATE TABLE IF NOT EXISTS delivery_zones (
            id $id, name VARCHAR(120) NOT NULL, areas $txt, fee $money NOT NULL DEFAULT 0, min_order $money NOT NULL DEFAULT 0,
            eta VARCHAR(80), active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0)$end",
        "CREATE TABLE IF NOT EXISTS orders (
            id $id, order_no VARCHAR(30) NOT NULL UNIQUE, token VARCHAR(64) NOT NULL, user_id $fk,
            customer_name VARCHAR(120) NOT NULL, phone VARCHAR(40) NOT NULL, email VARCHAR(190),
            fulfillment VARCHAR(20) NOT NULL, zone_id $fk, zone_name VARCHAR(120), address $txt, notes $txt, scheduled_for VARCHAR(60),
            subtotal $money NOT NULL DEFAULT 0, delivery_fee $money NOT NULL DEFAULT 0, total $money NOT NULL DEFAULT 0,
            payment_method_id $fk, payment_type VARCHAR(20), payment_label VARCHAR(120), payment_details $txt,
            payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid', payment_ref VARCHAR(190), payment_proof VARCHAR(255),
            status VARCHAR(30) NOT NULL DEFAULT 'pending', admin_note $txt, created_at DATETIME, updated_at DATETIME)$end",
        "CREATE TABLE IF NOT EXISTS order_items (
            id $id, order_id $fk NOT NULL, item_id $fk, name VARCHAR(160) NOT NULL, unit_price $money NOT NULL,
            qty INT NOT NULL DEFAULT 1, options_text $txt, line_total $money NOT NULL)$end",
        "CREATE TABLE IF NOT EXISTS order_events (
            id $id, order_id $fk NOT NULL, status VARCHAR(30), note $txt, by_user $fk, created_at DATETIME)$end",
        "CREATE TABLE IF NOT EXISTS gallery (id $id, image VARCHAR(255) NOT NULL, caption VARCHAR(200), sort INT NOT NULL DEFAULT 0)$end",
        "CREATE TABLE IF NOT EXISTS testimonials (
            id $id, name VARCHAR(120) NOT NULL, location VARCHAR(120), quote $txt NOT NULL, rating TINYINT NOT NULL DEFAULT 5,
            active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0)$end",
        "CREATE TABLE IF NOT EXISTS catering_packages (
            id $id, title VARCHAR(160) NOT NULL, description $txt, price_from $money, image VARCHAR(255), features $txt,
            active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0)$end",
        "CREATE TABLE IF NOT EXISTS inquiries (
            id $id, type VARCHAR(20) NOT NULL DEFAULT 'contact', name VARCHAR(120) NOT NULL, email VARCHAR(190), phone VARCHAR(40),
            event_date VARCHAR(40), event_time VARCHAR(20), duration VARCHAR(40), guests VARCHAR(20), venue $txt, service_style VARCHAR(40), message $txt, status VARCHAR(20) NOT NULL DEFAULT 'new', created_at DATETIME)$end",
        "CREATE TABLE IF NOT EXISTS quotes (
            id $id, quote_no VARCHAR(30) NOT NULL UNIQUE, user_id $fk, customer_name VARCHAR(120) NOT NULL, phone VARCHAR(40) NOT NULL,
            email VARCHAR(190), fulfillment VARCHAR(20) NOT NULL DEFAULT 'pickup', zone_name VARCHAR(120), address $txt, wanted_for VARCHAR(60),
            guests VARCHAR(20), notes $txt, item_count INT NOT NULL DEFAULT 0, status VARCHAR(20) NOT NULL DEFAULT 'new', quoted_amount $money,
            admin_note $txt, created_at DATETIME, updated_at DATETIME)$end",
        "CREATE TABLE IF NOT EXISTS quote_items (
            id $id, quote_id $fk NOT NULL, item_id $fk, name VARCHAR(160) NOT NULL, qty INT NOT NULL DEFAULT 1, options_text $txt)$end",
        "CREATE INDEX idx_quote_items ON quote_items (quote_id)",
        "CREATE INDEX idx_orders_user ON orders (user_id)",
        "CREATE INDEX idx_orders_status ON orders (status)",
        "CREATE INDEX idx_items_order ON order_items (order_id)",
        "CREATE INDEX idx_menu_cat ON menu_items (category_id)",
    ];
}

/** Default CMS content. Everything here is editable in Admin → Website content. */
function default_settings(): array
{
    return [
        'site_name'        => 'Wazobia Deli Kitchen',
        'short_name'       => 'WDK',
        'tagline'          => "Bringing Nigeria's Flavors to Your Table!",
        'logo'             => '',
        'logo_light'       => '',
        'favicon'          => '',
        'currency_symbol'  => '$',
        'phone'            => '+1 (757) 828-8386',
        'whatsapp'         => '+17578288386',
        'contact_email'    => 'Wazobiadelikitchen@gmail.com',
        'order_email'      => 'Wazobiadelikitchen@gmail.com',
        'notify_email_enabled' => '1',
        'smtp_host'        => '',
        'smtp_port'        => '465',
        'smtp_user'        => '',
        'smtp_pass'        => '',
        'smtp_secure'      => 'ssl',
        'address'          => 'Chesapeake, Virginia',
        'pickup_address'   => 'Our kitchen address is shared when your order is confirmed.',
        'map_embed_url'    => '',
        'hours'            => "Monday – Friday: 8:00 AM – 7:00 PM\nSaturday: 10:00 AM – 6:00 PM\nSunday: Closed",
        'facebook'         => 'https://facebook.com/Wazobiadelikitchen',
        'instagram'        => 'https://www.instagram.com/wazobiadelikitchen',
        'tiktok'           => 'https://tiktok.com/@wazobiadelikitchen',
        'ordering_mode'    => 'quote',
        'show_prices'      => '1',
        'allergy_notice'   => 'Our food may contain or come into contact with peanuts, tree nuts, sesame, soy, eggs, wheat, dairy, fish or shellfish. Please tell us about any allergies or dietary needs before you order.',
        'quote_intro'      => "Add the dishes you'd like, then send us your list. We'll reply on WhatsApp with a price and confirm your order.",
        'db_version'       => '6',
        'youtube'          => '',
        'ordering_open'    => '1',
        'closed_message'   => 'We are not taking online orders right now. Please call or WhatsApp us.',
        'announcement'     => 'Now taking catering bookings for the holiday season 🎉',
        'seo_title'        => "Wazobia Deli Kitchen — Authentic Nigerian Food | Delivery, Pickup & Catering",
        'seo_description'  => 'Authentic Nigerian & African cuisine, freshly prepared with love. Jollof rice, egusi, ogbono, pepper soup, small chops and more. Order for delivery or pickup, or book catering.',

        'hero_eyebrow'     => 'Authentic Nigerian & African cuisine',
        'hero_title'       => "Bringing Nigeria's Flavors to Your Table",
        'hero_text'        => 'Smoky party jollof, rich egusi, peppered meats and small chops, cooked fresh the way mama makes it. Order for delivery, pick up at our kitchen, or let us cater your next celebration.',
        'hero_image'       => 'assets/img/dishes/hero.jpg',
        'hero_badge'       => 'A taste of home in every bite',
        'hero_stat1_num'   => '25+',  'hero_stat1_label' => 'Signature dishes',
        'hero_stat2_num'   => '100%', 'hero_stat2_label' => 'Homemade, fresh daily',
        'hero_stat3_num'   => '3',    'hero_stat3_label' => 'Ways to get your food',

        'marquee'          => 'Jollof Rice, Fried Rice, Egusi Soup, Ogbono Soup, Banga Soup, Bitterleaf Soup, Pepper Soup, Small Chops, Grilled Fish, Abacha, Nkwobi, Assorted Meat, Designer Stew, Peppered Meat',

        'explode_eyebrow'  => 'Anatomy of a perfect plate',
        'explode_title'    => 'Every layer, made from scratch',
        'explode_text'     => 'Scroll to take our signature party jollof plate apart. Nothing comes from a jar: each layer is cooked fresh, in small batches, every single day.',
        'explode_l1_title' => 'Garnish',         'explode_l1_text' => 'Fresh tomato, onion rings and a little parsley for brightness.',
        'explode_l2_title' => 'Peppered chicken','explode_l2_text' => 'Marinated overnight in our house suya-spice blend, then grilled.',
        'explode_l3_title' => 'Dodo (plantain)', 'explode_l3_text' => 'Ripe plantain, fried golden for that sweet, caramel edge.',
        'explode_l4_title' => 'Party jollof',    'explode_l4_text' => 'Long-grain rice slow-cooked in a smoky tomato and pepper base.',
        'explode_l5_title' => 'Banana leaf',     'explode_l5_text' => 'The way it is served back home: a nod to the roadside bukka.',
        'explode_l6_title' => 'The plate',       'explode_l6_text' => 'Portioned generously. Nobody leaves Wazobia hungry.',

        'about_eyebrow'    => 'Our story',
        'about_title'      => 'From our family table to yours',
        'about_text'       => "Wazobia means \"come\" in Yoruba, Hausa and Igbo, the three largest languages of Nigeria. It is an invitation, and it is how we cook: for everyone.\n\nWe started by feeding friends and family who missed the taste of home. Today we cook authentic Nigerian delicacies, homemade meals and full catering spreads for families, food lovers and the African diaspora, using recipes passed down through generations.",
        'about_image'      => 'assets/img/dishes/vegetable-soup.jpg',
        'about_sign'       => 'The Wazobia family',
        'values'           => "Authenticity|Real recipes, real ingredients, no shortcuts.\nQuality|Fresh produce and proteins, cooked in small batches.\nCulture|Every dish carries a story from home.\nWarmth|We cook like we're feeding family, because you are.",

        'order_steps'      => "Pick your dishes|Tap a size on any dish (2 L, 12\" or 24\" tray, or pieces), then tap Add.\nOpen your basket|Check your list and the estimated total. Change quantities if you need to.\nSend your request|Tap Request a quote, add your details, spice level and pickup or delivery, tick the allergy notice and send it on WhatsApp.\nWe confirm, you enjoy|We reply with your final total and payment details, then cook it fresh for you.",
        'notice_time'      => '',
        'pickup_days'      => '',
        'shipping_cost'    => '',

        'catering_eyebrow' => 'Catering & events',
        'catering_title'   => 'Let us feed your celebration',
        'catering_text'    => 'Weddings, birthdays, naming ceremonies, church events, office lunches. From small chops trays to full party spreads, we cook, pack and deliver so you can enjoy your guests.',

        'gallery_title'    => 'Straight from our kitchen',
        'testimonials_title' => 'What our customers say',
        'contact_title'    => 'Come hungry. Leave happy.',
        'footer_text'      => 'Authentic Nigerian & African cuisine, freshly prepared with love. Fresh • Delicious • Made with Love.',
    ];
}

/** The local delivery area (owner, Dec 2026): one area covering all of Hampton Roads. */
function hampton_roads_zone(): array
{
    return ['name' => 'Hampton Roads, VA', 'areas' => 'We deliver throughout Hampton Roads, VA.',
            'fee' => 0, 'min_order' => 0, 'eta' => 'Local delivery', 'active' => 1, 'sort' => 0];
}

function seed_content(): void
{
    $now = now();
    foreach (default_settings() as $k => $v) save_setting($k, $v);

    $cats = [
        ['Rice Dishes', 'Party favourites, served with your choice of protein.'],
        ['Soups & Swallow', 'Rich, hearty soups with your choice of swallow.'],
        ['Grills & Peppered', 'Smoky, spicy, finger-licking.'],
        ['Small Chops & Sides', 'Perfect for sharing, parties and snacking.'],
        ['Delicacies', 'Traditional favourites from the East and beyond.'],
    ];
    $catIds = [];
    foreach ($cats as $i => [$n, $d]) $catIds[$n] = insert('categories', ['name' => $n, 'slug' => slugify($n), 'description' => $d, 'sort' => $i, 'active' => 1]);

    $protein = "Protein*+: Chicken, Beef, Turkey +3, Goat meat +3, Fish +4";
    $swallow = "Swallow*: Pounded yam, Eba (garri), Fufu, Amala +1, Semo";
    $items = [
        ['Rice Dishes', 'Party Jollof Rice', 'Smoky, slow-cooked jollof with sweet fried plantain. The one everyone comes back for.', 16.00, 'assets/img/dishes/jollof.jpg', $protein . "\nExtra: Dodo +3, Moi moi +4, Coleslaw +2", 'Bestseller', 2, 1],
        ['Rice Dishes', 'Nigerian Fried Rice', 'Golden fried rice with shrimp, mixed vegetables, liver and a grilled chicken quarter.', 17.00, 'assets/img/dishes/fried-rice.jpg', $protein . "\nExtra: Dodo +3, Moi moi +4", 'Popular', 1, 1],
        ['Rice Dishes', 'Designer Stew & White Rice', 'Rich tomato and pepper stew loaded with assorted meats, over fluffy white rice.', 18.00, 'assets/img/dishes/pepper-soup.jpg', $protein, '', 2, 0],
        ['Soups & Swallow', 'Egusi Soup', 'Melon seed soup with spinach, stockfish and assorted meat.', 20.00, 'assets/img/dishes/vegetable-soup.jpg', $swallow . "\nProtein: Assorted meat, Goat meat +3, Fish +4", 'Chef\'s pick', 2, 1],
        ['Soups & Swallow', 'Ogbono Soup', 'Draw soup made with ground wild mango seeds, palm oil and assorted meat.', 20.00, 'assets/img/dishes/vegetable-soup.jpg', $swallow, '', 2, 0],
        ['Soups & Swallow', 'Banga Soup', 'Delta-style palm fruit soup with fresh catfish and aromatic spices.', 22.00, 'assets/img/dishes/pepper-soup.jpg', $swallow, '', 2, 0],
        ['Soups & Swallow', 'Bitterleaf Soup (Ofe Onugbu)', 'Classic Igbo soup with washed bitterleaf, cocoyam and assorted meat.', 22.00, 'assets/img/dishes/vegetable-soup.jpg', $swallow, '', 2, 0],
        ['Soups & Swallow', 'Goat Meat Pepper Soup', 'Light, fiery broth with goat meat and native pepper-soup spices.', 18.00, 'assets/img/dishes/pepper-soup.jpg', "Protein*+: Goat meat, Catfish +2, Assorted +1", 'Spicy', 3, 1],
        ['Soups & Swallow', 'Pounded Yam (extra)', 'Smooth, stretchy pounded yam. Add an extra wrap to any soup.', 5.00, 'assets/img/dishes/pounded-yam.jpg', '', '', 0, 0],
        ['Grills & Peppered', 'Grilled Fish & Meat Platter', 'Whole grilled tilapia, suya-spiced beef skewers, fried plantain and fresh salad.', 28.00, 'assets/img/dishes/grilled-fish.jpg', "Size*: Regular, Large +10", 'Sharing', 2, 1],
        ['Grills & Peppered', 'Peppered Meat of Choice', 'Fried then tossed in our hot pepper and onion sauce.', 15.00, 'assets/img/dishes/pepper-soup.jpg', "Meat*: Beef, Gizzard, Goat meat +3, Turkey +3, Snail +6", 'Spicy', 3, 0],
        ['Small Chops & Sides', 'Small Chops Platter', 'Samosa, spring rolls, puff-puff and peppered chicken. A party in a tray.', 22.00, 'assets/img/dishes/small-chops.jpg', "Size*: Small (2 people), Medium (4 people) +14, Party tray (10 people) +58", 'Party favourite', 1, 1],
        ['Small Chops & Sides', 'Puff-Puff (12 pcs)', 'Soft, golden, lightly sweet fried dough balls.', 8.00, 'assets/img/dishes/small-chops.jpg', '', '', 0, 0],
        ['Small Chops & Sides', 'Fried Plantain (Dodo)', 'Sweet ripe plantain, fried golden.', 5.00, 'assets/img/dishes/jollof.jpg', '', '', 0, 0],
        ['Delicacies', 'Abacha (African Salad)', 'Shredded cassava with ugba, palm oil dressing, garden egg and fried fish.', 16.00, 'assets/img/dishes/pepper-soup.jpg', '', 'Traditional', 2, 0],
        ['Delicacies', 'Nkwobi', 'Cow foot in a spicy palm-oil and utazi sauce, served in a wooden bowl style.', 20.00, 'assets/img/dishes/pepper-soup.jpg', '', 'Traditional', 3, 1],
        ['Delicacies', 'Assorted Meat Pepper Pot', 'Tripe, cow skin (ponmo) and beef in a rich pepper sauce.', 18.00, 'assets/img/dishes/pepper-soup.jpg', '', '', 3, 0],
    ];
    foreach ($items as $i => [$cat, $name, $desc, $price, $img, $opts, $tags, $spice, $feat]) {
        insert('menu_items', [
            'category_id' => $catIds[$cat], 'name' => $name, 'slug' => slugify($name), 'description' => $desc,
            'price' => $price, 'image' => $img, 'options' => $opts, 'tags' => $tags, 'spice' => $spice,
            'is_featured' => $feat, 'is_available' => 1, 'sort' => $i, 'created_at' => $now,
        ]);
    }

    require_once __DIR__ . '/menu_data.php';
    wdk_apply_menu();

    insert('payment_methods', ['type' => 'transfer', 'label' => 'Zelle', 'details' => "Name: Wazobia Deli Kitchen\nZelle: (757) 828-8386", 'instructions' => 'Use your order number as the memo, then tap "I have paid" so we can confirm it.', 'active' => 1, 'sort' => 0]);
    insert('payment_methods', ['type' => 'transfer', 'label' => 'Bank transfer', 'details' => "Bank: (your bank)\nAccount name: Wazobia Deli Kitchen\nAccount no: 0000000000\nRouting no: 000000000", 'instructions' => 'Add your order number as the reference.', 'active' => 1, 'sort' => 1]);
    insert('payment_methods', ['type' => 'cod', 'label' => 'Pay on delivery', 'details' => '', 'instructions' => 'Pay the rider by card, cash or Zelle when your food arrives.', 'active' => 1, 'sort' => 2]);
    insert('payment_methods', ['type' => 'store', 'label' => 'Pay at pickup', 'details' => '', 'instructions' => 'Pay when you collect your order from our kitchen.', 'active' => 1, 'sort' => 3]);

    insert('delivery_zones', hampton_roads_zone());
    insert('delivery_zones', ['name' => 'Nationwide shipping (USA)', 'areas' => 'Anywhere in the US. Soups and stews ship chilled in insulated packaging.', 'fee' => 35, 'min_order' => 80, 'eta' => '2–3 days', 'active' => 1, 'sort' => 3]);

    $t = [
        ['Adaeze O.', 'Virginia Beach', 'The jollof tasted exactly like my mum\'s. I nearly cried. The egusi was perfect too.', 5],
        ['Marcus T.', 'Norfolk', 'First time trying Nigerian food and now I order every Friday. The grilled fish platter is unreal.', 5],
        ['Tunde & Funmi', 'Chesapeake', 'They catered our daughter\'s naming ceremony for 80 guests. On time, hot, and everyone asked who cooked.', 5],
    ];
    foreach ($t as $i => [$n, $l, $qt, $r]) insert('testimonials', ['name' => $n, 'location' => $l, 'quote' => $qt, 'rating' => $r, 'active' => 1, 'sort' => $i]);

    $p = [
        ['Small Chops Trays', 'Samosa, spring rolls, puff-puff, peppered chicken and gizzard, beautifully packed.', 120, 'assets/img/dishes/small-chops.jpg', "Serves 20+\nDisposable trays & napkins\nDelivered hot"],
        ['Party Spread', 'Jollof, fried rice, moi moi, dodo, salad and peppered proteins for your guests.', 450, 'assets/img/dishes/jollof.jpg', "Serves 30+\nChoice of 3 mains & 2 proteins\nServers available"],
        ['Office & Church Lunches', 'Individually boxed meals with labels, ready to hand out. Great for teams.', 15, 'assets/img/dishes/fried-rice.jpg', "From 15 boxes\nPer-box pricing\nWeekday delivery"],
    ];
    foreach ($p as $i => [$tt, $d, $pr, $im, $f]) insert('catering_packages', ['title' => $tt, 'description' => $d, 'price_from' => $pr, 'image' => $im, 'features' => $f, 'active' => 1, 'sort' => $i]);

    foreach (['jollof', 'grilled-fish', 'small-chops', 'vegetable-soup', 'fried-rice', 'pepper-soup', 'pounded-yam'] as $i => $g) {
        insert('gallery', ['image' => "assets/img/dishes/$g.jpg", 'caption' => ucwords(str_replace('-', ' ', $g)), 'sort' => $i]);
    }
}
