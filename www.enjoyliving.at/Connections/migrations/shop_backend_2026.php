<?php
/**
 * Create shop tables, seed the Vorschau3 shop, import the Liabgmocht catalog,
 * assign staff to site 7, and add delivery/return workflow templates.
 * CLI only. Does not print secrets.
 */
if (PHP_SAPI !== 'cli') {
	fwrite(STDERR, "CLI only\n");
	exit(1);
}

$host = getenv('enjoyliving_domain');
$db = getenv('enjoyliving_db');
$user = getenv('enjoyliving_db_user');
$pwd = getenv('enjoyliving_db_pwd');
if (!$host || !$db || !$user || $pwd === false || $pwd === null) {
	fwrite(STDERR, "Missing database environment\n");
	exit(1);
}

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli($host, $user, $pwd, $db, 3307);
if ($mysqli->connect_error) {
	fwrite(STDERR, "Database connection failed\n");
	exit(1);
}
$mysqli->set_charset('utf8mb4');

$sql_file = __DIR__ . '/shop_backend_2026.sql';
$sql = file_get_contents($sql_file);
if ($sql === false) {
	fwrite(STDERR, "Schema file missing\n");
	exit(1);
}
$clean = '';
foreach (preg_split("/\n/", $sql) as $line) {
	if (preg_match('/^\s*--/', $line)) {
		continue;
	}
	$clean .= $line . "\n";
}
foreach (array_filter(array_map('trim', explode(';', $clean))) as $statement) {
	if ($statement === '') {
		continue;
	}
	if (!$mysqli->query($statement)) {
		fwrite(STDERR, "Schema statement failed\n");
		exit(1);
	}
}

$site = $mysqli->query("SELECT id FROM sites WHERE id=7 OR host_string='vorschau3.enjoyliving.preview' ORDER BY id=7 DESC LIMIT 1")->fetch_assoc();
$site_id = $site ? (int)$site['id'] : null;
$site_sql = $site_id ? (string)$site_id : 'NULL';

$shop = $mysqli->query("SELECT id FROM shops WHERE code='vorschau3' LIMIT 1")->fetch_assoc();
if (!$shop) {
	$mysqli->query("INSERT INTO shops (code, name, site_id, currency, stripe_mode, shipping_at, shipping_de, free_shipping_at, free_shipping_de, created) VALUES ('vorschau3', 'Liabgmocht Vorschau3', $site_sql, 'EUR', 'test', 4.30, 11.30, 50.00, 100.00, NOW())");
	$shop_id = (int)$mysqli->insert_id;
} else {
	$shop_id = (int)$shop['id'];
	$mysqli->query("UPDATE shops SET site_id=$site_sql, stripe_mode='test' WHERE id=$shop_id LIMIT 1");
}

$rights = array('shop_admin', 'shop_products', 'shop_orders');
foreach ($rights as $right) {
	$exists = $mysqli->query("SELECT id FROM user_rights WHERE description='" . $mysqli->real_escape_string($right) . "' LIMIT 1")->fetch_assoc();
	if (!$exists) {
		$mysqli->query("INSERT INTO user_rights (description) VALUES ('" . $mysqli->real_escape_string($right) . "')");
		$right_id = (int)$mysqli->insert_id;
	} else {
		$right_id = (int)$exists['id'];
	}
	$link = $mysqli->query("SELECT * FROM user_groups_x_rights WHERE groups_ID=1 AND rights_ID=$right_id LIMIT 1")->fetch_assoc();
	if (!$link) {
		$mysqli->query("INSERT INTO user_groups_x_rights (groups_ID, rights_ID) VALUES (1, $right_id)");
	}
}

if ($site_id) {
	foreach (array(1, 8) as $group_id) {
		$row = $mysqli->query("SELECT id FROM user_sites_x_groups WHERE sites_ID=$site_id AND groups_ID=$group_id LIMIT 1")->fetch_assoc();
		if (!$row) {
			$mysqli->query("INSERT INTO user_sites_x_groups (sites_ID, groups_ID) VALUES ($site_id, $group_id)");
		}
	}
}

$catalog_path = dirname(__DIR__, 2) . '/site_26_1/data/liabgmocht_catalog.json';
$catalog = json_decode((string)file_get_contents($catalog_path), true);
if (!is_array($catalog) || empty($catalog['products'])) {
	fwrite(STDERR, "Catalog missing\n");
	exit(1);
}

$category_names = array(
	'schmuck' => 'Schmuck',
	'kleine-nettigkeiten' => 'Kleine Nettigkeiten',
	'geschenkeboxen' => 'Geschenkeboxen',
	'genussvolles' => 'Genussvolles',
);
$sort = 1;
foreach ($category_names as $slug => $name) {
	$slug_sql = $mysqli->real_escape_string($slug);
	$row = $mysqli->query("SELECT id FROM shop_categories WHERE shop_id=$shop_id AND slug='$slug_sql' LIMIT 1")->fetch_assoc();
	if (!$row) {
		$mysqli->query("INSERT INTO shop_categories (shop_id, slug, name, parent_id, sort) VALUES ($shop_id, '$slug_sql', '" . $mysqli->real_escape_string($name) . "', NULL, $sort)");
	}
	$sort++;
}

$imported = 0;
foreach ($catalog['products'] as $product) {
	if (empty($product['slug'])) {
		continue;
	}
	$slug = $mysqli->real_escape_string((string)$product['slug']);
	$sku = $mysqli->real_escape_string(isset($product['sku']) ? (string)$product['sku'] : '');
	$name = $mysqli->real_escape_string(isset($product['name']) ? (string)$product['name'] : $product['slug']);
	$category_slug = isset($product['category']) ? (string)$product['category'] : 'schmuck';
	$cat = $mysqli->query("SELECT id FROM shop_categories WHERE shop_id=$shop_id AND slug='" . $mysqli->real_escape_string($category_slug) . "' LIMIT 1")->fetch_assoc();
	$category_id = $cat ? (int)$cat['id'] : 'NULL';
	$sub = $mysqli->real_escape_string(isset($product['subcategory']) ? (string)$product['subcategory'] : '');
	$categories_json = $mysqli->real_escape_string(json_encode(isset($product['categories']) ? $product['categories'] : array()));
	$price = isset($product['price']) ? (float)$product['price'] : 0;
	$old = isset($product['old_price']) ? (float)$product['old_price'] : 0;
	$stock_text = $mysqli->real_escape_string(isset($product['stock']) ? (string)$product['stock'] : '');
	$short = $mysqli->real_escape_string(isset($product['short']) ? (string)$product['short'] : '');
	$description = $mysqli->real_escape_string(isset($product['description']) ? (string)$product['description'] : '');
	$details = $mysqli->real_escape_string(json_encode(isset($product['details']) ? $product['details'] : array()));
	$promo = !empty($product['promo']) ? 1 : 0;
	$featured = !empty($product['featured']) ? 1 : 0;
	$existing = $mysqli->query("SELECT id FROM shop_products WHERE shop_id=$shop_id AND slug='$slug' LIMIT 1")->fetch_assoc();
	if ($existing) {
		$product_id = (int)$existing['id'];
		$mysqli->query("UPDATE shop_products SET sku='$sku', name='$name', category_id=$category_id, category_slug='" . $mysqli->real_escape_string($category_slug) . "', subcategory='$sub', categories_json='$categories_json', price=$price, old_price=$old, stock_text='$stock_text', short_text='$short', description='$description', details_json='$details', promo=$promo, featured=$featured, active=1 WHERE id=$product_id LIMIT 1");
	} else {
		$mysqli->query("INSERT INTO shop_products (shop_id, slug, sku, name, category_id, category_slug, subcategory, categories_json, price, old_price, stock_text, short_text, description, details_json, promo, featured, active) VALUES ($shop_id, '$slug', '$sku', '$name', $category_id, '" . $mysqli->real_escape_string($category_slug) . "', '$sub', '$categories_json', $price, $old, '$stock_text', '$short', '$description', '$details', $promo, $featured, 1)");
		$product_id = (int)$mysqli->insert_id;
	}
	$mysqli->query("DELETE FROM shop_product_images WHERE shop_id=$shop_id AND product_id=$product_id");
	$img_sort = 0;
	if (!empty($product['images']) && is_array($product['images'])) {
		foreach ($product['images'] as $file) {
			$file = $mysqli->real_escape_string(basename((string)$file));
			if ($file === '') {
				continue;
			}
			$mysqli->query("INSERT INTO shop_product_images (shop_id, product_id, path, sort) VALUES ($shop_id, $product_id, '$file', $img_sort)");
			$img_sort++;
		}
	}
	$stock = $mysqli->query("SELECT id FROM shop_stock WHERE shop_id=$shop_id AND product_id=$product_id LIMIT 1")->fetch_assoc();
	if (!$stock) {
		$mysqli->query("INSERT INTO shop_stock (shop_id, product_id, quantity, reserved) VALUES ($shop_id, $product_id, 25, 0)");
	}
	$imported++;
}

function shop_mig_template($mysqli, $site_id, $title, $description, $steps) {
	$site_id = (int)$site_id;
	$title_sql = $mysqli->real_escape_string($title);
	$existing = $mysqli->query("SELECT id FROM wfl_workflows_templates WHERE site_id=$site_id AND title='$title_sql' LIMIT 1")->fetch_assoc();
	if ($existing) {
		return (int)$existing['id'];
	}
	$mysqli->query("INSERT INTO wfl_workflows_templates (title, description, site_id, customer_start) VALUES ('$title_sql', '" . $mysqli->real_escape_string($description) . "', $site_id, 0)");
	$template_id = (int)$mysqli->insert_id;
	$ids = array();
	foreach ($steps as $index => $step) {
		$mysqli->query("INSERT INTO wfl_tasks_templates (wfl_id, title, description, user_group_id, due_date_distance, task_type, decision_a_task, decision_b_task, is_menu_id, money_value, next_task_id, comment_type, ja_label, nein_label) VALUES ($template_id, '" . $mysqli->real_escape_string($step['title']) . "', '" . $mysqli->real_escape_string($step['description']) . "', 1, 3, '" . $mysqli->real_escape_string($step['type']) . "', 0, 0, 0, 0, 0, " . (int)$step['comment'] . ", 'Annehmen', 'Ablehnen')");
		$ids[$index] = (int)$mysqli->insert_id;
	}
	foreach ($steps as $index => $step) {
		$from = $ids[$index];
		if ($step['type'] === 'Entscheidung') {
			$ja = $ids[$step['ja']];
			$nein = $ids[$step['nein']];
			$mysqli->query("UPDATE wfl_tasks_templates SET decision_a_task=$ja, decision_b_task=$nein WHERE id=$from LIMIT 1");
			$mysqli->query("INSERT INTO wfl_transitions (wfl_id, from_task_id, outcome, to_task_id) VALUES ($template_id, $from, 'ja', $ja)");
			$mysqli->query("INSERT INTO wfl_transitions (wfl_id, from_task_id, outcome, to_task_id) VALUES ($template_id, $from, 'nein', $nein)");
		} elseif (isset($step['next'])) {
			$next = $ids[$step['next']];
			$mysqli->query("UPDATE wfl_tasks_templates SET next_task_id=$next WHERE id=$from LIMIT 1");
			$mysqli->query("INSERT INTO wfl_transitions (wfl_id, from_task_id, outcome, to_task_id) VALUES ($template_id, $from, 'weiter', $next)");
		}
	}
	return $template_id;
}

if ($site_id) {
	shop_mig_template($mysqli, $site_id, 'Lieferung', 'Versand nach erfolgreicher Zahlung', array(
		array('title' => 'Zahlung eingegangen', 'description' => 'Start der Lieferung', 'type' => 'Start', 'comment' => 0, 'next' => 1),
		array('title' => 'Packen', 'description' => 'Bestellung packen', 'type' => 'Aktion', 'comment' => 0, 'next' => 2),
		array('title' => 'Versand mit DPD', 'description' => 'DPD-Sendungsnummer in der Anmerkung eintragen', 'type' => 'Aktion', 'comment' => 2, 'next' => 3),
		array('title' => 'Zustellung aktualisieren', 'description' => 'Sendungsstand bis zur Zustellung', 'type' => 'Aktion', 'comment' => 1, 'next' => 4),
		array('title' => 'Zugestellt', 'description' => 'Lieferung abgeschlossen', 'type' => 'Ende', 'comment' => 0),
	));
	shop_mig_template($mysqli, $site_id, 'Lieferupdate', 'Sendungsereignis nachtragen', array(
		array('title' => 'Update starten', 'description' => 'Start', 'type' => 'Start', 'comment' => 0, 'next' => 1),
		array('title' => 'Trackingereignis', 'description' => 'Ereignis in der Anmerkung', 'type' => 'Aktion', 'comment' => 2, 'next' => 2),
		array('title' => 'Update erledigt', 'description' => 'Ende', 'type' => 'Ende', 'comment' => 0),
	));
	shop_mig_template($mysqli, $site_id, 'Retoure', 'Kundenretoure prüfen', array(
		array('title' => 'Retoure eingegangen', 'description' => 'Start', 'type' => 'Start', 'comment' => 0, 'next' => 1),
		array('title' => 'Empfang', 'description' => 'Ware empfangen', 'type' => 'Aktion', 'comment' => 0, 'next' => 2),
		array('title' => 'Prüfung', 'description' => 'Retoure annehmen oder ablehnen', 'type' => 'Entscheidung', 'comment' => 1, 'ja' => 3, 'nein' => 4),
		array('title' => 'Erstattung und Bestand', 'description' => 'Erstatten und Bestand zurückbuchen', 'type' => 'Aktion', 'comment' => 0, 'next' => 5),
		array('title' => 'Abgelehnt', 'description' => 'Retoure abgelehnt', 'type' => 'Ende', 'comment' => 0),
		array('title' => 'Retoure abgeschlossen', 'description' => 'Ende', 'type' => 'Ende', 'comment' => 0),
	));
}

$audrey = $mysqli->query("SELECT id, category_id, price FROM shop_products WHERE shop_id=$shop_id AND slug='audrey-70' LIMIT 1")->fetch_assoc();
if ($audrey) {
	$exists = $mysqli->query("SELECT id FROM shop_price_campaigns WHERE shop_id=$shop_id AND name='Vorschau3 Audrey Aktion' LIMIT 1")->fetch_assoc();
	if (!$exists) {
		$sale = round(((float)$audrey['price']) * 0.8, 2);
		$mysqli->query("INSERT INTO shop_price_campaigns (shop_id, name, product_id, category_id, sale_price, percent_off, starts_at, ends_at, active) VALUES ($shop_id, 'Vorschau3 Audrey Aktion', " . (int)$audrey['id'] . ", NULL, $sale, NULL, '2026-01-01 00:00:00', '2027-12-31 23:59:59', 1)");
	}
	$vol = $mysqli->query("SELECT id FROM shop_volume_discounts WHERE shop_id=$shop_id AND name='Audrey Menge' LIMIT 1")->fetch_assoc();
	if (!$vol) {
		$mysqli->query("INSERT INTO shop_volume_discounts (shop_id, name, product_id, category_id, min_qty, amount, percent_off, active) VALUES ($shop_id, 'Audrey Menge', " . (int)$audrey['id'] . ", NULL, 2, NULL, 10.00, 1)");
	}
}

$voucher = $mysqli->query("SELECT id FROM shop_vouchers WHERE shop_id=$shop_id AND code='LIAB10' LIMIT 1")->fetch_assoc();
if (!$voucher) {
	$mysqli->query("INSERT INTO shop_vouchers (shop_id, code, amount, percent_off, min_basket, starts_at, ends_at, usage_limit, used_count, active) VALUES ($shop_id, 'LIAB10', NULL, 10.00, 0, '2026-01-01 00:00:00', '2027-12-31 23:59:59', 1000, 0, 1)");
}

$ad = $mysqli->query("SELECT id FROM shop_ads WHERE shop_id=$shop_id AND placement='home' LIMIT 1")->fetch_assoc();
if (!$ad) {
	$mysqli->query("INSERT INTO shop_ads (shop_id, placement, title, body_text, image_path, link_url, starts_at, ends_at, active) VALUES ($shop_id, 'home', 'Osteraktion', 'Ausgewählte Stücke der Osterkollektion.', '', '/vorschau3/schmuck/ostern.html', '2026-01-01 00:00:00', '2027-12-31 23:59:59', 1)");
}

echo "shop_id=$shop_id site_id=" . ($site_id ? $site_id : 0) . " products=$imported\n";
