<?php
/**
 * The full Wazobia Deli Kitchen menu with sizes (owner's list, Dec 2026).
 * Added next to the starter dishes: a dish that already exists (same name, or a known
 * alias) only gets its sizes filled in; nothing the owner wrote is overwritten.
 * Prices and sizes stay editable in Admin → Dishes.
 */

const SZ3 = ['2 L', '12" tray', '24" tray'];
const SZ2 = ['12" tray', '24" tray'];
const PCS = ['10 pcs', '20 pcs'];

function wdk_menu_categories(): array
{
    // name => description. Existing categories are reused by name.
    return [
        'Rice Dishes' => 'Party favourites. Every rice except jollof is cooked with basmati.',
        'Soups & Swallow' => 'Rich, hearty soups made with assorted meat: goat meat, shaki, cow leg, stockfish and dried catfish.',
        'Stews' => 'Slow-cooked stews made with fully blended fresh peppers.',
        'Sauces & Curries' => 'Sauces made with seafood and assorted meat.',
        'Pasta' => 'Nigerian-style pasta for parties and family meals.',
        'Pottage' => 'Soft, rich one-pot pottages.',
        'Pepper Soups' => 'Light, fiery broths. Ask us to add yam, plantain or potatoes.',
        'Grills & Peppered' => 'Smoky, spicy, finger-licking proteins.',
        'Delicacies' => 'Traditional favourites from the East and beyond.',
        'Small Chops & Sides' => 'Sides to complete the table.',
        'Appetizers & Pastries' => 'Freshly made small chops and pastries, by the tray.',
    ];
}

/** [category, name, description, sizes (labels), prices, spice 0-3, also matches] */
function wdk_menu_dishes(): array
{
    return [
        ['Rice Dishes', 'Party Jollof Rice', 'Smoky, slow-cooked party jollof.', SZ2, [60, 120], 2, ['Jollof Rice']],
        ['Rice Dishes', 'Nigerian Fried Rice', 'Golden fried rice with mixed vegetables.', SZ2, [70, 140], 1, ['Fried Rice']],
        ['Rice Dishes', 'Asun Rice', 'Basmati rice tossed with spicy smoked goat meat (asun).', SZ2, [120, 240], 3, []],
        ['Rice Dishes', 'Asun Jollof', 'Our party jollof loaded with spicy smoked goat meat.', SZ2, [120, 240], 3, ['Asun Jollof Rice']],
        ['Rice Dishes', 'Coconut Rice', 'Fragrant basmati cooked in coconut milk.', SZ2, [110, 220], 1, []],
        ['Rice Dishes', 'Asun Fried Rice', 'Fried rice with spicy smoked goat meat.', SZ2, [130, 260], 2, []],
        ['Rice Dishes', 'Special Fried Rice', 'Loaded fried rice with extra proteins and vegetables.', SZ2, [100, 200], 1, []],
        ['Rice Dishes', 'Steamed White Rice', 'Fluffy steamed basmati. Perfect with any stew.', SZ2, [40, 80], 0, []],

        ['Soups & Swallow', 'Egusi Soup', 'Melon seed soup with leafy greens and assorted meat.', SZ3, [120, 150, 300], 2, ['Egusi']],
        ['Soups & Swallow', 'Efo Riro', 'Yoruba-style spinach stew with peppers and assorted meat.', SZ3, [125, 155, 310], 2, []],
        ['Soups & Swallow', 'Okra Soup', 'Fresh chopped okra soup with assorted meat.', SZ3, [120, 150, 300], 2, ['Okra', 'Okro Soup']],
        ['Soups & Swallow', 'Nsala Soup', 'White soup, thickened with yam, with native spices.', SZ3, [120, 150, 300], 2, ['Nsala']],
        ['Soups & Swallow', 'Banga Soup', 'Delta-style palm fruit soup with aromatic spices.', SZ3, [120, 150, 300], 2, ['Banga']],
        ['Soups & Swallow', 'Afang Soup', 'Afang and waterleaf soup, rich with assorted meat.', SZ3, [130, 160, 320], 2, ['Afang']],
        ['Soups & Swallow', 'Ogbono Soup', 'Draw soup made with ground wild mango seeds.', SZ3, [120, 150, 300], 2, ['Ogbono']],
        ['Soups & Swallow', 'Ofe Owerri', 'Owerri-style soup with okazi and ugu leaves.', SZ3, [130, 160, 320], 2, []],
        ['Soups & Swallow', 'Edikaikong', 'Calabar vegetable soup with ugu and waterleaf.', SZ3, [125, 155, 310], 2, ['Edikang Ikong']],
        ['Soups & Swallow', 'Bitterleaf Soup (Ofe Onugbu)', 'Classic Igbo soup with washed bitterleaf and cocoyam.', SZ3, [145, 175, 350], 2, ['Bitter Leaf Soup', 'Bitterleaf Soup', 'Ofe Onugbu', 'Bitter Leaf', 'Bitterleaf']],
        ['Soups & Swallow', 'Seafood Okra', 'Okra soup loaded with prawns, fish and seafood.', SZ3, [155, 185, 370], 2, ['Seafood Okro']],
        ['Soups & Swallow', 'Fisherman Soup', 'Riverine seafood soup, fresh and peppery.', SZ3, [160, 190, 380], 3, []],

        ['Stews', 'Mackerel Stew', 'Fried mackerel in rich pepper stew.', SZ3, [100, 130, 260], 2, []],
        ['Stews', 'Croaker Fish Stew', 'Whole croaker fish in pepper stew.', SZ3, [120, 150, 300], 2, []],
        ['Stews', 'Beef Stew', 'Tender beef in tomato and pepper stew.', SZ3, [130, 160, 320], 2, []],
        ['Stews', 'Turkey Stew', 'Fried turkey in tomato and pepper stew.', SZ3, [110, 140, 280], 2, []],
        ['Stews', 'Chicken Stew', 'Fried chicken in tomato and pepper stew.', SZ3, [100, 130, 260], 2, []],
        ['Stews', 'Goat Meat Stew', 'Goat meat in rich pepper stew.', SZ3, [140, 170, 340], 2, []],
        ['Stews', 'Assorted Buka Stew', 'Street-style stew with assorted meats, fried in palm oil.', SZ3, [120, 150, 300], 3, []],
        ['Stews', 'Assorted Ofe Akwu', 'Palm nut stew with assorted meat.', SZ3, [120, 150, 300], 2, []],

        ['Sauces & Curries', 'Chicken Curry', 'Chicken in a mild Nigerian-style curry sauce.', SZ3, [100, 130, 260], 1, []],
        ['Sauces & Curries', 'Goat Curry', 'Goat meat in a rich curry sauce.', SZ3, [150, 180, 360], 2, []],

        ['Pasta', 'Jollof Spaghetti', 'Spaghetti cooked the jollof way.', SZ2, [80, 160], 2, ['Jollof Pasta', 'Jollof Spaghetti Pasta']],
        ['Pasta', 'Suya Pasta', 'Pasta tossed with spicy suya beef.', SZ2, [120, 240], 3, []],
        ['Pasta', 'Stir-fry Pasta', 'Pasta stir-fried with vegetables and protein.', SZ2, [100, 200], 1, ['Stirfry Pasta']],

        ['Pottage', 'Yam Pottage', 'Yam porridge (asaro) in palm oil and pepper.', SZ2, [125, 250], 2, ['Yam Porridge', 'Asaro']],
        ['Pottage', 'Beans Pottage', 'Soft honey beans in palm oil and pepper.', SZ2, [90, 180], 1, ['Beans Porridge']],
        ['Pottage', 'Unripe Plantain Pottage', 'Unripe plantain cooked soft with palm oil and greens.', SZ2, [150, 300], 2, ['Unripe Plantain Porridge']],

        ['Pepper Soups', 'Fish Pepper Soup', 'Catfish in a light, spicy pepper-soup broth.', SZ2, [150, 300], 3, ['Catfish Pepper Soup']],
        ['Pepper Soups', 'Goat Meat Pepper Soup', 'Goat meat in a fiery pepper-soup broth.', SZ2, [180, 360], 3, []],
        ['Pepper Soups', 'Assorted Meat Pepper Soup', 'Assorted meat in a fiery pepper-soup broth.', SZ2, [150, 300], 3, []],

        ['Grills & Peppered', 'Peppered Fish', 'Fried fish tossed in hot pepper sauce.', SZ3, [100, 140, 280], 3, []],
        ['Grills & Peppered', 'Peppered Beef', 'Fried beef tossed in hot pepper and onion sauce.', SZ3, [140, 180, 360], 3, []],
        ['Grills & Peppered', 'Peppered Turkey', 'Fried turkey tossed in hot pepper sauce.', SZ3, [100, 140, 280], 3, []],
        ['Grills & Peppered', 'Peppered Hard Chicken', 'Hard (old layer) chicken in hot pepper sauce.', SZ3, [90, 130, 260], 3, []],
        ['Grills & Peppered', 'Peppered Goat Meat', 'Goat meat tossed in hot pepper sauce.', SZ3, [150, 190, 380], 3, []],
        ['Grills & Peppered', 'Asun (Boneless)', 'Spicy smoked goat meat, boneless.', SZ3, [170, 210, 420], 3, ['Asun']],
        ['Grills & Peppered', 'Grilled Soft Chicken', 'Tender chicken, seasoned and grilled.', SZ3, [90, 130, 260], 1, []],

        ['Delicacies', 'Nkwobi', 'Cow foot in a spicy palm-oil and utazi sauce.', SZ3, [120, 150, 300], 3, ['Cow Leg Nkwobi', 'Cowleg Nkwobi']],
        ['Delicacies', 'Ukwa', 'African breadfruit, cooked soft and rich.', SZ3, [120, 150, 300], 1, ['African Breadfruit']],

        ['Small Chops & Sides', 'Gizdodo', 'Gizzard and fried plantain in pepper sauce.', SZ2, [120, 240], 2, ['Gizzdodo']],
        ['Small Chops & Sides', 'Nigerian Salad', 'Creamy salad with vegetables, egg and baked beans.', SZ2, [60, 120], 0, []],
        ['Small Chops & Sides', 'Fried Plantain (Dodo)', 'Sweet ripe plantain, fried golden.', SZ2, [80, 160], 0, ['Fried Plantain', 'Fried Plantains', 'Dodo']],
        ['Small Chops & Sides', 'Moi Moi (Eggs)', 'Steamed bean pudding with egg.', ['10 pcs', '12 pcs'], [50, 60], 1, ['Moi-moi (eggs)', 'Moi Moi']],
        ['Small Chops & Sides', 'Moi Moi (Fish & Eggs)', 'Steamed bean pudding with fish and egg.', ['10 pcs', '12 pcs'], [58, 70], 1, ['Moi-moi (fish & eggs)']],
        ['Small Chops & Sides', 'Okpa', 'Steamed Bambara nut pudding, an Enugu favourite.', PCS, [80, 160], 1, []],

        ['Appetizers & Pastries', 'Meat Pie', 'Buttery pastry filled with minced meat and potato.', ['12 pcs'], [70], 0, ['Meat Pies', 'Meatpie']],
        ['Appetizers & Pastries', 'Chin Chin', 'Crunchy, lightly sweet fried dough bites.', SZ2, [100, 200], 0, ['Chin Chin Tray']],
        ['Appetizers & Pastries', 'Samosa', 'Crisp pastry triangles with spiced filling.', SZ2, [100, 200], 1, ['Samosa Tray']],
        ['Appetizers & Pastries', 'Spring Rolls', 'Crisp rolls with seasoned vegetables.', SZ2, [90, 180], 0, []],
        ['Appetizers & Pastries', 'Puff-Puff', 'Soft, golden, lightly sweet fried dough balls.', SZ2, [60, 120], 0, ['Puff-Puff (12 pcs)', 'Puff Puff']],
        ['Appetizers & Pastries', 'Egg Roll', 'Whole egg wrapped in soft dough and fried.', SZ2, [80, 160], 0, ['Egg Rolls']],
        ['Appetizers & Pastries', 'Fish Roll', 'Pastry roll filled with spiced fish.', SZ2, [80, 160], 0, ['Fish Rolls']],
    ];
}

function wdk_norm(string $s): string { return preg_replace('/[^a-z0-9]/', '', strtolower($s)); }

/** Add the menu. Safe to run again: dishes already there (by name or alias) are not duplicated. */
function wdk_apply_menu(): array
{
    $added = 0; $sized = 0;
    $cats = [];
    foreach (rows('SELECT id, name FROM categories') as $c) $cats[wdk_norm($c['name'])] = (int)$c['id'];
    $sort = (int)val('SELECT COALESCE(MAX(sort), 0) FROM categories');
    foreach (wdk_menu_categories() as $name => $desc) {
        if (!isset($cats[wdk_norm($name)])) {
            $cats[wdk_norm($name)] = insert('categories', ['name' => $name, 'slug' => slugify($name), 'description' => $desc, 'sort' => ++$sort, 'active' => 1]);
        }
    }
    $existing = [];
    foreach (rows('SELECT id, name, sizes FROM menu_items') as $m) $existing[wdk_norm($m['name'])] = $m;
    $itemSort = (int)val('SELECT COALESCE(MAX(sort), 0) FROM menu_items');
    foreach (wdk_menu_dishes() as [$cat, $name, $desc, $labels, $prices, $spice, $aliases]) {
        $sizes = implode("\n", array_map(fn($l, $p) => "$l = $p", $labels, $prices));
        $hit = null;
        foreach (array_merge([$name], $aliases) as $n) if (isset($existing[wdk_norm($n)])) { $hit = $existing[wdk_norm($n)]; break; }
        if ($hit) {
            // Already on the menu: give it sizes and prices, keep everything else the owner set.
            if (trim((string)$hit['sizes']) === '') {
                $upd = ['sizes' => $sizes, 'price' => min($prices)];
                if ($hit['name'] === 'Puff-Puff (12 pcs)') $upd['name'] = 'Puff-Puff'; // the count now lives in the sizes
                update('menu_items', $upd, 'id = :id', ['id' => $hit['id']]);
                $sized++;
            }
            continue;
        }
        $id = insert('menu_items', [
            'category_id' => $cats[wdk_norm($cat)], 'name' => $name, 'slug' => slugify($name), 'description' => $desc,
            'price' => min($prices), 'sizes' => $sizes, 'image' => '', 'options' => '', 'tags' => '', 'spice' => $spice,
            'is_featured' => 0, 'is_available' => 1, 'sort' => ++$itemSort, 'created_at' => now(),
        ]);
        $existing[wdk_norm($name)] = ['id' => $id, 'name' => $name, 'sizes' => $sizes];
        $added++;
    }
    return ['added' => $added, 'sized' => $sized];
}
