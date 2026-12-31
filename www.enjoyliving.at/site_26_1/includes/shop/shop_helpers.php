<?php
/**
 * Shared shop helpers for CMS snippets.
 * Catalog and cart stay in the preview session until the shop backend exists.
 */

if (!defined('EL_SHOP_HELPERS')) {
	define('EL_SHOP_HELPERS', true);
}

if (!function_exists('shop_boot')) {
	function shop_boot() {
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		if (shop_is_liab()) {
			shop_backend_boot();
			return;
		}
		if (!isset($_SESSION['el_shop_cart']) || !is_array($_SESSION['el_shop_cart'])) {
			$_SESSION['el_shop_cart'] = array();
		}
		if (!isset($_SESSION['el_shop_orders']) || !is_array($_SESSION['el_shop_orders'])) {
			$_SESSION['el_shop_orders'] = shop_demo_orders();
		}
		if (!isset($_SESSION['el_shop_returns']) || !is_array($_SESSION['el_shop_returns'])) {
			$_SESSION['el_shop_returns'] = array();
		}
		if (!isset($_SESSION['el_shop_checkout']) || !is_array($_SESSION['el_shop_checkout'])) {
			$_SESSION['el_shop_checkout'] = array('step' => 2);
		}
	}
}

if (!function_exists('shop_base')) {
	function shop_base() {
		return defined('EL_SHOP_BASE') ? EL_SHOP_BASE : '/vorschau2';
	}
}

if (!function_exists('shop_is_liab')) {
	function shop_is_liab() {
		return defined('EL_SHOP_BASE') && EL_SHOP_BASE === '/vorschau3';
	}
}

if (shop_is_liab()) {
	require_once __DIR__ . '/backend/shop_backend.php';
}

if (!function_exists('shop_href')) {
	function shop_href($path) {
		$path = '/' . ltrim((string)$path, '/');
		return shop_base() . $path;
	}
}

if (!function_exists('shop_h')) {
	function shop_h($value) {
		return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	}
}

if (!function_exists('shop_money')) {
	function shop_money($amount) {
		return '€ ' . number_format((float)$amount, 2, ',', '.');
	}
}

if (!function_exists('shop_text')) {
	function shop_text($texts, $index, $fallback = '') {
		if (isset($texts[$index]) && trim((string)$texts[$index]) !== '') {
			return (string)$texts[$index];
		}
		return $fallback;
	}
}

if (!function_exists('shop_catalog_from_file')) {
	function shop_catalog_from_file($path) {
		static $loaded = null;
		if ($loaded !== null) {
			return $loaded;
		}
		$loaded = array();
		if (!is_file($path)) {
			return $loaded;
		}
		$raw = json_decode((string)file_get_contents($path), true);
		if (!is_array($raw) || empty($raw['products']) || !is_array($raw['products'])) {
			return $loaded;
		}
		$img_base = '/site_26_1/shop_media/liabgmocht/';
		foreach ($raw['products'] as $product) {
			if (empty($product['slug'])) {
				continue;
			}
			$images = array();
			if (!empty($product['images']) && is_array($product['images'])) {
				foreach ($product['images'] as $file) {
					$file = basename((string)$file);
					if ($file !== '') {
						$images[] = $img_base . $file;
					}
				}
			}
			if (!$images) {
				$images[] = $img_base . 'placeholder.jpg';
			}
			$slug = (string)$product['slug'];
			$loaded[$slug] = array(
				'slug' => $slug,
				'sku' => isset($product['sku']) ? (string)$product['sku'] : '',
				'name' => isset($product['name']) ? (string)$product['name'] : $slug,
				'category' => isset($product['category']) ? (string)$product['category'] : 'schmuck',
				'subcategory' => isset($product['subcategory']) ? (string)$product['subcategory'] : '',
				'categories' => isset($product['categories']) && is_array($product['categories']) ? $product['categories'] : array(),
				'price' => isset($product['price']) ? (float)$product['price'] : 0,
				'old_price' => isset($product['old_price']) ? (float)$product['old_price'] : 0,
				'stock' => isset($product['stock']) ? (string)$product['stock'] : 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $images[0],
				'images' => $images,
				'short' => isset($product['short']) ? (string)$product['short'] : '',
				'description' => isset($product['description']) ? (string)$product['description'] : '',
				'details' => isset($product['details']) && is_array($product['details']) ? $product['details'] : array(),
				'promo' => !empty($product['promo']),
				'featured' => !empty($product['featured']),
			);
		}
		return $loaded;
	}
}

if (!function_exists('shop_store')) {
	function shop_store() {
		static $store = null;
		if ($store !== null) {
			return $store;
		}
		$store = array('products' => array(), 'articles' => array(), 'pages' => array(), 'logo' => '');
		if (!defined('EL_SHOP_CATALOG') || !is_file(EL_SHOP_CATALOG)) {
			return $store;
		}
		$raw = json_decode((string)file_get_contents(EL_SHOP_CATALOG), true);
		if (is_array($raw)) {
			$store = $raw;
		}
		return $store;
	}
}

if (!function_exists('shop_catalog')) {
	function shop_catalog() {
		if (shop_is_liab() && function_exists('shop_backend_ready') && shop_backend_ready()) {
			return shop_backend_catalog();
		}
		if (defined('EL_SHOP_CATALOG')) {
			return shop_catalog_from_file(EL_SHOP_CATALOG);
		}
		$img = '/site_26_1/shop_media/';
		return array(
			'honig' => array(
				'slug' => 'honig', 'sku' => 'EL-1001', 'name' => 'Waldhonig', 'category' => 'genuss',
				'price' => 8.90, 'old_price' => 0, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'honig.jpg', 'images' => array($img . 'honig.jpg', $img . 'nelke.jpg'),
				'short' => 'Milder Waldhonig im Glas, 250 g.',
				'description' => 'Dieser Waldhonig kommt aus kleinen Imkereien und schmeckt kräftig nach Wald und Blüte. Das Glas ist wiederverschließbar und eignet sich für Tee, Brot und Joghurt.',
				'details' => array('Inhalt: 250 g', 'Lagerung: kühl und trocken', 'Herkunft: Österreich'),
				'promo' => true, 'featured' => true,
			),
			'tee' => array(
				'slug' => 'tee', 'sku' => 'EL-1002', 'name' => 'Früchtetee Garten', 'category' => 'genuss',
				'price' => 6.50, 'old_price' => 0, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'tee.jpg', 'images' => array($img . 'tee.jpg', $img . 'zimt.jpg'),
				'short' => 'Lose Früchteteemischung mit Beeren und Hibiskus.',
				'description' => 'Die Mischung verbindet Beeren, Hibiskus und milde Fruchtstücke. Sie lässt sich heiß oder kalt aufgießen und ist koffeinfrei.',
				'details' => array('Inhalt: 80 g', 'Zubereitung: 8 Minuten bei 95 °C', 'Koffeinfrei'),
				'promo' => true, 'featured' => true,
			),
			'zimt' => array(
				'slug' => 'zimt', 'sku' => 'EL-1003', 'name' => 'Zimtsterne Gewürzset', 'category' => 'genuss',
				'price' => 7.20, 'old_price' => 9.40, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'zimt.jpg', 'images' => array($img . 'zimt.jpg', $img . 'nelke.jpg'),
				'short' => 'Zimt, Sternanis und Nelken für Küche und Tee.',
				'description' => 'Das Gewürzset enthält Zimtstangen, Sternanis und Nelken. Es passt zu Wintertee, Kompott und Gebäck.',
				'details' => array('Inhalt: 60 g', 'Ganz, nicht gemahlen', 'Aromaschutzbeutel'),
				'promo' => true, 'featured' => false,
			),
			'mandeln' => array(
				'slug' => 'mandeln', 'sku' => 'EL-1004', 'name' => 'Mandeln natur', 'category' => 'genuss',
				'price' => 5.90, 'old_price' => 0, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'mandeln.jpg', 'images' => array($img . 'mandeln.jpg'),
				'short' => 'Ungeröstete Mandeln, 200 g.',
				'description' => 'Naturbelassene Mandeln ohne Salzzusatz. Geeignet zum Knabbern, für Müsli und zum Backen.',
				'details' => array('Inhalt: 200 g', 'Ohne Zusatzstoffe', 'Kühl lagern'),
				'promo' => false, 'featured' => true,
			),
			'nussoel' => array(
				'slug' => 'nussoel', 'sku' => 'EL-1005', 'name' => 'Nussöl', 'category' => 'genuss',
				'price' => 11.40, 'old_price' => 0, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'nussoel.jpg', 'images' => array($img . 'nussoel.jpg'),
				'short' => 'Kaltgepresstes Nussöl, 100 ml.',
				'description' => 'Das Nussöl ist kaltgepresst und eignet sich für Salate und zum Verfeinern warmer Speisen.',
				'details' => array('Inhalt: 100 ml', 'Kaltgepresst', 'Nach dem Öffnen kühl lagern'),
				'promo' => false, 'featured' => false,
			),
			'meersalz' => array(
				'slug' => 'meersalz', 'sku' => 'EL-1006', 'name' => 'Meersalz mit Kräutern', 'category' => 'genuss',
				'price' => 4.80, 'old_price' => 0, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'meersalz.jpg', 'images' => array($img . 'meersalz.jpg'),
				'short' => 'Grobes Meersalz mit mediterranen Kräutern.',
				'description' => 'Grobes Meersalz, gemischt mit Kräutern. Zum Würzen am Tisch und in der Küche.',
				'details' => array('Inhalt: 120 g', 'Mit Kräutern', 'Trocken lagern'),
				'promo' => false, 'featured' => false,
			),
			'chutney' => array(
				'slug' => 'chutney', 'sku' => 'EL-1007', 'name' => 'Apfelchutney', 'category' => 'genuss',
				'price' => 6.90, 'old_price' => 0, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'chutney.jpg', 'images' => array($img . 'chutney.jpg'),
				'short' => 'Würziges Apfelchutney im Glas.',
				'description' => 'Apfelchutney mit milder Schärfe. Passt zu Käse, Brot und Ofengemüse.',
				'details' => array('Inhalt: 180 g', 'Nach dem Öffnen kühlen', 'Mindestens haltbar siehe Glas'),
				'promo' => false, 'featured' => true,
			),
			'yoga' => array(
				'slug' => 'yoga', 'sku' => 'EL-2001', 'name' => 'Yoga-Kurskarte', 'category' => 'bewegung',
				'price' => 29.00, 'old_price' => 0, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'yoga.jpg', 'images' => array($img . 'yoga.jpg', $img . 'bad.jpg'),
				'short' => 'Zehn Einheiten für ruhige Yoga-Praxis zu Hause.',
				'description' => 'Die Kurskarte enthält zehn geführte Einheiten für Einsteigerinnen und Einsteiger. Die Karte kommt per Post, der Zugangscode liegt bei.',
				'details' => array('10 Einheiten', 'Für zu Hause', 'Zugang 12 Monate gültig'),
				'promo' => true, 'featured' => true,
			),
			'bad' => array(
				'slug' => 'bad', 'sku' => 'EL-2002', 'name' => 'Badesalz Lavendel', 'category' => 'pflege',
				'price' => 9.50, 'old_price' => 0, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'bad.jpg', 'images' => array($img . 'bad.jpg', $img . 'kerze.jpg'),
				'short' => 'Badesalz mit Lavendel, 300 g.',
				'description' => 'Das Badesalz löst sich im warmen Wasser und duftet nach Lavendel. Für ein ruhiges Bad am Abend.',
				'details' => array('Inhalt: 300 g', 'Mit Lavendel', 'Dose wiederverschließbar'),
				'promo' => false, 'featured' => true,
			),
			'kerze' => array(
				'slug' => 'kerze', 'sku' => 'EL-2003', 'name' => 'Duftkerze Winter', 'category' => 'pflege',
				'price' => 14.90, 'old_price' => 18.00, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'kerze.jpg', 'images' => array($img . 'kerze.jpg', $img . 'zimt.jpg'),
				'short' => 'Duftkerze mit Zimt und Orange.',
				'description' => 'Die Kerze brennt gleichmäßig und duftet nach Zimt und Orange. Im Glas, Brenndauer etwa 35 Stunden.',
				'details' => array('Brenndauer ca. 35 Stunden', 'Im Glas', 'Nicht unbeaufsichtigt brennen lassen'),
				'promo' => true, 'featured' => false,
			),
			'einkochen' => array(
				'slug' => 'einkochen', 'sku' => 'EL-3001', 'name' => 'Einkochgläser Set', 'category' => 'geschenke',
				'price' => 18.50, 'old_price' => 0, 'stock' => 'Lieferzeit ca. 3-5 Werktage',
				'image' => $img . 'einkochen.jpg', 'images' => array($img . 'einkochen.jpg', $img . 'chutney.jpg'),
				'short' => 'Sechs Gläser zum Einkochen und Verschenken.',
				'description' => 'Das Set enthält sechs Gläser mit Deckel. Geeignet für Marmelade, Chutney und kleine Geschenke aus der Küche.',
				'details' => array('6 Gläser', 'Mit Deckel', 'Spülmaschinengeeignet'),
				'promo' => false, 'featured' => true,
			),
			'nelke' => array(
				'slug' => 'nelke', 'sku' => 'EL-3002', 'name' => 'Gewürznelken', 'category' => 'geschenke',
				'price' => 4.20, 'old_price' => 0, 'stock' => 'Sofort versandfertig, Lieferzeit ca. 1-3 Werktage',
				'image' => $img . 'nelke.jpg', 'images' => array($img . 'nelke.jpg'),
				'short' => 'Ganze Gewürznelken, 40 g.',
				'description' => 'Ganze Nelken für Tee, Punsch und Gebäck. Im Aromabeutel verpackt.',
				'details' => array('Inhalt: 40 g', 'Ganz', 'Trocken lagern'),
				'promo' => false, 'featured' => false,
			),
		);
	}
}

if (!function_exists('shop_product')) {
	function shop_product($slug) {
		$catalog = shop_catalog();
		return isset($catalog[$slug]) ? $catalog[$slug] : null;
	}
}

if (!function_exists('shop_products')) {
	function shop_products($category = '', $only = '') {
		$list = array();
		foreach (shop_catalog() as $product) {
			if ($category !== '' && $category !== 'alle' && !shop_product_in_category($product, $category)) {
				continue;
			}
			if ($only === 'promo' && empty($product['promo'])) {
				continue;
			}
			if ($only === 'featured' && empty($product['featured'])) {
				continue;
			}
			$list[] = $product;
		}
		return $list;
	}
}

if (!function_exists('shop_sort_products')) {
	function shop_sort_products($products, $sort) {
		usort($products, function ($a, $b) use ($sort) {
			if ($sort === 'preis-auf') {
				return $a['price'] <=> $b['price'];
			}
			if ($sort === 'preis-ab') {
				return $b['price'] <=> $a['price'];
			}
			if ($sort === 'name') {
				return strcasecmp($a['name'], $b['name']);
			}
			return strcasecmp($a['sku'], $b['sku']);
		});
		return $products;
	}
}

if (!function_exists('shop_product_in_category')) {
	function shop_product_in_category($product, $category) {
		if ($product['category'] === $category || (isset($product['subcategory']) && $product['subcategory'] === $category)) {
			return true;
		}
		if (!empty($product['categories']) && is_array($product['categories'])) {
			foreach ($product['categories'] as $path) {
				$path = trim((string)$path, '/');
				if ($path === $category || strpos($path, $category . '/') === 0 || substr($path, -strlen('/' . $category)) === '/' . $category) {
					return true;
				}
			}
		}
		return false;
	}
}

if (!function_exists('shop_category_label')) {
	function shop_category_label($category) {
		$labels = array(
			'alle' => 'Alle Produkte',
			'pflege' => 'Pflege',
			'genuss' => 'Tee & Genuss',
			'bewegung' => 'Bewegung',
			'geschenke' => 'Geschenke',
			'schmuck' => 'Schmuck',
			'kleine-nettigkeiten' => 'Kleine Nettigkeiten',
			'geschenkeboxen' => 'Geschenkeboxen',
			'genussvolles' => 'Genussvolles',
			'ostern' => 'Ostern',
			'halsketten' => 'Halsketten',
			'weihnachten' => 'Weihnachten',
			'standard' => 'Standard',
			'statement' => 'Statement',
			'vintage' => 'Vintage',
			'herzklopfen' => 'Herzklopfen',
			'farbenfroh' => 'Farbenfroh',
			'1001-nacht' => '1001 Nacht',
			'bestseller' => 'Bestseller',
		);
		return isset($labels[$category]) ? $labels[$category] : 'Alle Produkte';
	}
}

if (!function_exists('shop_overview_categories')) {
	function shop_overview_categories() {
		if (defined('EL_SHOP_CATALOG')) {
			return array('alle', 'schmuck', 'kleine-nettigkeiten', 'geschenkeboxen', 'genussvolles');
		}
		return array('alle', 'pflege', 'genuss', 'bewegung', 'geschenke');
	}
}

if (!function_exists('shop_cart_add')) {
	function shop_cart_add($slug, $qty) {
		shop_boot();
		if (shop_is_liab() && shop_backend_ready()) {
			shop_backend_cart_add($slug, $qty);
			return;
		}
		$product = shop_product($slug);
		if (!$product) {
			return;
		}
		$qty = max(1, min(10, (int)$qty));
		$current = isset($_SESSION['el_shop_cart'][$slug]) ? (int)$_SESSION['el_shop_cart'][$slug] : 0;
		$_SESSION['el_shop_cart'][$slug] = min(10, $current + $qty);
	}
}

if (!function_exists('shop_cart_set')) {
	function shop_cart_set($slug, $qty) {
		shop_boot();
		if (shop_is_liab() && shop_backend_ready()) {
			shop_backend_cart_set($slug, $qty);
			return;
		}
		$qty = (int)$qty;
		if ($qty <= 0) {
			unset($_SESSION['el_shop_cart'][$slug]);
			return;
		}
		if (shop_product($slug)) {
			$_SESSION['el_shop_cart'][$slug] = min(10, $qty);
		}
	}
}

if (!function_exists('shop_cart_items')) {
	function shop_cart_items() {
		shop_boot();
		if (shop_is_liab() && shop_backend_ready()) {
			return shop_backend_cart_items();
		}
		$items = array();
		foreach ($_SESSION['el_shop_cart'] as $slug => $qty) {
			$product = shop_product($slug);
			if (!$product) {
				continue;
			}
			$qty = (int)$qty;
			$items[] = array(
				'product' => $product,
				'qty' => $qty,
				'line' => $product['price'] * $qty,
			);
		}
		return $items;
	}
}

if (!function_exists('shop_cart_count')) {
	function shop_cart_count() {
		shop_boot();
		if (shop_is_liab() && shop_backend_ready()) {
			return shop_backend_cart_count();
		}
		$count = 0;
		foreach ($_SESSION['el_shop_cart'] as $qty) {
			$count += (int)$qty;
		}
		return $count;
	}
}

if (!function_exists('shop_cart_subtotal')) {
	function shop_cart_subtotal() {
		$sum = 0;
		foreach (shop_cart_items() as $item) {
			$sum += $item['line'];
		}
		return $sum;
	}
}

if (!function_exists('shop_shipping_cost')) {
	function shop_shipping_cost($subtotal = null, $country = 'AT') {
		if ($subtotal === null) {
			$subtotal = shop_cart_subtotal();
		}
		if ($subtotal <= 0) {
			return 0;
		}
		$free_from = ($country === 'DE') ? 100 : 70;
		if (shop_is_liab() && $country !== 'DE') {
			$free_from = 50;
		}
		if ($subtotal >= $free_from) {
			return 0;
		}
		$de = (defined('EL_SHOP_BASE') && EL_SHOP_BASE === '/vorschau3') ? 11.30 : 6.90;
		return ($country === 'DE') ? $de : 4.30;
	}
}

if (!function_exists('shop_vat_parts')) {
	function shop_vat_parts($gross) {
		$net = round($gross / 1.2, 2);
		$vat = round($gross - $net, 2);
		return array($net, $vat);
	}
}

if (!function_exists('shop_demo_orders')) {
	function shop_demo_orders() {
		$honig = shop_product('honig');
		$kerze = shop_product('kerze');
		$tee = shop_product('tee');
		if (!$honig || !$kerze || !$tee) {
			$fallback = array_values(shop_catalog());
			$honig = isset($fallback[0]) ? $fallback[0] : null;
			$kerze = isset($fallback[1]) ? $fallback[1] : $honig;
			$tee = isset($fallback[2]) ? $fallback[2] : $honig;
		}
		if (!$honig) {
			return array();
		}
		return array(
			array(
				'id' => 'EL-2026-1042',
				'date' => '2026-12-12',
				'status' => 'Zugestellt',
				'payment' => 'Kreditkarte',
				'shipping_method' => 'DPD',
				'tracking' => '06215123456789',
				'shipping_status' => 'Zugestellt am 16.12.2026',
				'invoice_no' => 'RE-2026-1042',
				'invoice_date' => '2026-12-12',
				'address' => array(
					'name' => 'Anna Steiner',
					'street' => 'Hauptplatz 4',
					'zip' => '5020',
					'city' => 'Salzburg',
					'country' => 'Österreich',
				),
				'items' => array(
					array('product' => $honig, 'qty' => 2, 'line' => $honig['price'] * 2),
					array('product' => $kerze, 'qty' => 1, 'line' => $kerze['price']),
				),
				'subtotal' => ($honig['price'] * 2) + $kerze['price'],
				'shipping' => 4.30,
				'total' => ($honig['price'] * 2) + $kerze['price'] + 4.30,
			),
			array(
				'id' => 'EL-2026-0988',
				'date' => '2026-11-28',
				'status' => 'Versendet',
				'payment' => 'Vorauskasse',
				'shipping_method' => 'DPD',
				'tracking' => '06215123001122',
				'shipping_status' => 'Unterwegs, voraussichtlich 31.12.2026',
				'invoice_no' => 'RE-2026-0988',
				'invoice_date' => '2026-11-29',
				'address' => array(
					'name' => 'Anna Steiner',
					'street' => 'Hauptplatz 4',
					'zip' => '5020',
					'city' => 'Salzburg',
					'country' => 'Österreich',
				),
				'items' => array(
					array('product' => $tee, 'qty' => 3, 'line' => $tee['price'] * 3),
				),
				'subtotal' => $tee['price'] * 3,
				'shipping' => 4.30,
				'total' => ($tee['price'] * 3) + 4.30,
			),
		);
	}
}

if (!function_exists('shop_orders')) {
	function shop_orders() {
		shop_boot();
		if (shop_is_liab() && shop_backend_ready()) {
			return shop_backend_orders();
		}
		return $_SESSION['el_shop_orders'];
	}
}

if (!function_exists('shop_order')) {
	function shop_order($id) {
		foreach (shop_orders() as $order) {
			if ($order['id'] === $id) {
				return $order;
			}
		}
		return null;
	}
}

if (!function_exists('shop_place_order')) {
	function shop_place_order($checkout) {
		shop_boot();
		if (shop_is_liab() && shop_backend_ready()) {
			return shop_backend_place_order($checkout);
		}
		$items = shop_cart_items();
		if (!$items) {
			return null;
		}
		$country = isset($checkout['country']) ? $checkout['country'] : 'AT';
		$subtotal = shop_cart_subtotal();
		$shipping = shop_shipping_cost($subtotal, $country);
		$id = 'EL-2026-' . str_pad((string)(1100 + count($_SESSION['el_shop_orders'])), 4, '0', STR_PAD_LEFT);
		$order = array(
			'id' => $id,
			'date' => date('Y-m-d'),
			'status' => 'Eingegangen',
			'payment' => isset($checkout['payment']) ? $checkout['payment'] : 'Vorauskasse',
			'shipping_method' => isset($checkout['shipping_method']) ? $checkout['shipping_method'] : 'DPD',
			'tracking' => '',
			'shipping_status' => 'Bestellung eingegangen, Versand in Vorbereitung',
			'invoice_no' => 'RE-' . substr($id, 3),
			'invoice_date' => date('Y-m-d'),
			'address' => array(
				'name' => trim((isset($checkout['firstname']) ? $checkout['firstname'] : '') . ' ' . (isset($checkout['lastname']) ? $checkout['lastname'] : '')),
				'street' => isset($checkout['street']) ? $checkout['street'] : '',
				'zip' => isset($checkout['zip']) ? $checkout['zip'] : '',
				'city' => isset($checkout['city']) ? $checkout['city'] : '',
				'country' => ($country === 'DE') ? 'Deutschland' : 'Österreich',
			),
			'items' => $items,
			'subtotal' => $subtotal,
			'shipping' => $shipping,
			'total' => $subtotal + $shipping,
		);
		array_unshift($_SESSION['el_shop_orders'], $order);
		$_SESSION['el_shop_cart'] = array();
		$_SESSION['el_shop_checkout'] = array('step' => 2);
		$_SESSION['el_shop_last_order'] = $id;
		return $order;
	}
}

if (!function_exists('shop_add_return')) {
	function shop_add_return($order_id, $slugs, $reason) {
		shop_boot();
		if (shop_is_liab() && shop_backend_ready()) {
			return shop_backend_add_return($order_id, $slugs, $reason);
		}
		$order = shop_order($order_id);
		if (!$order) {
			return null;
		}
		$items = array();
		foreach ($order['items'] as $item) {
			if (in_array($item['product']['slug'], $slugs, true)) {
				$items[] = $item;
			}
		}
		if (!$items) {
			return null;
		}
		$entry = array(
			'id' => 'RET-' . date('ymd') . '-' . (count($_SESSION['el_shop_returns']) + 1),
			'order_id' => $order_id,
			'date' => date('Y-m-d'),
			'status' => 'Eingegangen',
			'reason' => $reason,
			'items' => $items,
		);
		array_unshift($_SESSION['el_shop_returns'], $entry);
		return $entry;
	}
}

if (!function_exists('shop_handle_request')) {
	function shop_handle_request() {
		shop_boot();
		$action = isset($_POST['shop_action']) ? (string)$_POST['shop_action'] : '';
		if ($action === '' && isset($_GET['shop_action'])) {
			$action = (string)$_GET['shop_action'];
		}
		if ($action === 'add') {
			$slug = isset($_POST['slug']) ? (string)$_POST['slug'] : (isset($_GET['slug']) ? (string)$_GET['slug'] : '');
			if ($slug === '' && !empty($_POST['sku'])) {
				$sku = strtoupper(trim((string)$_POST['sku']));
				foreach (shop_catalog() as $candidate) {
					if (strtoupper((string)$candidate['sku']) === $sku) {
						$slug = $candidate['slug'];
						break;
					}
				}
			}
			$qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;
			shop_cart_add($slug, $qty);
			header('Location: ' . shop_href('/shop/warenkorb.html'));
			exit;
		}
		if ($action === 'update_cart') {
			if (!empty($_POST['remove_slug'])) {
				shop_cart_set((string)$_POST['remove_slug'], 0);
			} elseif (isset($_POST['qty']) && is_array($_POST['qty'])) {
				foreach ($_POST['qty'] as $slug => $qty) {
					shop_cart_set((string)$slug, (int)$qty);
				}
			}
			header('Location: ' . shop_href('/shop/warenkorb.html'));
			exit;
		}
		if ($action === 'apply_voucher' && shop_is_liab() && shop_backend_ready()) {
			$code = isset($_POST['voucher_code']) ? (string)$_POST['voucher_code'] : '';
			$ok = shop_set_voucher($code);
			$target = shop_href('/shop/warenkorb.html');
			if (!empty($_SERVER['HTTP_REFERER']) && strpos((string)$_SERVER['HTTP_REFERER'], 'kasse') !== false) {
				$target = shop_href('/shop/kasse.html');
			}
			if (!$ok) {
				$target .= (strpos($target, '?') === false ? '?' : '&') . 'gutschein=ungueltig';
			}
			header('Location: ' . $target);
			exit;
		}
		if ($action === 'newsletter_subscribe' && shop_is_liab() && shop_backend_ready()) {
			shop_newsletter_subscribe(isset($_POST['email']) ? $_POST['email'] : '', isset($_POST['name']) ? $_POST['name'] : '');
			header('Location: ' . shop_href('/newsletter.html?status=angemeldet'));
			exit;
		}
		if ($action === 'newsletter_unsubscribe' && shop_is_liab() && shop_backend_ready()) {
			shop_newsletter_unsubscribe(isset($_POST['email']) ? $_POST['email'] : '');
			header('Location: ' . shop_href('/newsletter.html?status=abgemeldet'));
			exit;
		}
		if ($action === 'checkout_address') {
			$_SESSION['el_shop_checkout'] = array_merge($_SESSION['el_shop_checkout'], array(
				'step' => 3,
				'customer_type' => isset($_POST['customer_type']) ? (string)$_POST['customer_type'] : 'privat',
				'salutation' => isset($_POST['salutation']) ? (string)$_POST['salutation'] : '',
				'firstname' => isset($_POST['firstname']) ? trim((string)$_POST['firstname']) : '',
				'lastname' => isset($_POST['lastname']) ? trim((string)$_POST['lastname']) : '',
				'email' => isset($_POST['email']) ? trim((string)$_POST['email']) : '',
				'phone' => isset($_POST['phone']) ? trim((string)$_POST['phone']) : '',
				'street' => isset($_POST['street']) ? trim((string)$_POST['street']) : '',
				'zip' => isset($_POST['zip']) ? trim((string)$_POST['zip']) : '',
				'city' => isset($_POST['city']) ? trim((string)$_POST['city']) : '',
				'country' => isset($_POST['country']) ? (string)$_POST['country'] : 'AT',
				'guest' => !empty($_POST['guest']) ? 1 : 0,
			));
			header('Location: ' . shop_href('/shop/kasse.html'));
			exit;
		}
		if ($action === 'checkout_payment') {
			$_SESSION['el_shop_checkout']['step'] = 4;
			$_SESSION['el_shop_checkout']['payment'] = isset($_POST['payment']) ? (string)$_POST['payment'] : 'Kreditkarte';
			$_SESSION['el_shop_checkout']['shipping_method'] = isset($_POST['shipping_method']) ? (string)$_POST['shipping_method'] : 'DPD';
			header('Location: ' . shop_href('/shop/kasse.html'));
			exit;
		}
		if ($action === 'checkout_place') {
			if (empty($_POST['agb'])) {
				header('Location: ' . shop_href('/shop/kasse.html'));
				exit;
			}
			$order = shop_place_order($_SESSION['el_shop_checkout']);
			if ($order) {
				header('Location: ' . shop_href('/shop/bestellungen.html?bestellung=' . rawurlencode($order['id'])));
				exit;
			}
			header('Location: ' . shop_href('/shop/warenkorb.html'));
			exit;
		}
		if ($action === 'checkout_back') {
			$step = isset($_SESSION['el_shop_checkout']['step']) ? (int)$_SESSION['el_shop_checkout']['step'] : 2;
			$_SESSION['el_shop_checkout']['step'] = max(2, $step - 1);
			header('Location: ' . shop_href('/shop/kasse.html'));
			exit;
		}
		if ($action === 'return_request') {
			$order_id = isset($_POST['order_id']) ? (string)$_POST['order_id'] : '';
			$slugs = (isset($_POST['items']) && is_array($_POST['items'])) ? $_POST['items'] : array();
			$reason = isset($_POST['reason']) ? trim((string)$_POST['reason']) : '';
			$created = shop_add_return($order_id, $slugs, $reason);
			$target = shop_href('/shop/retouren.html?bestellung=' . rawurlencode($order_id));
			if (!$created) {
				$target .= '&fehler=artikel';
			}
			header('Location: ' . $target);
			exit;
		}
	}
}

if (!function_exists('shop_liab_listing_order')) {
	function shop_liab_listing_order($products, $category) {
		$store = shop_store();
		$path = '/' . $category;
		if ($category === 'alle' || $category === '') {
			$path = '/schmuck';
		}
		$listing = array();
		if (!empty($store['pages'][$path]['listing']) && is_array($store['pages'][$path]['listing'])) {
			$listing = $store['pages'][$path]['listing'];
		}
		$rank = array();
		foreach ($listing as $index => $url) {
			$path = (string)parse_url((string)$url, PHP_URL_PATH);
			if (preg_match('#/([0-9]+)/([^/]+)$#', $path, $match)) {
				$rank[$match[2] . '-' . $match[1]] = $index;
				$rank['id:' . $match[1]] = $index;
			}
		}
		usort($products, function ($a, $b) use ($rank) {
			$left = 1000;
			$right = 1000;
			if (isset($rank[$a['slug']])) {
				$left = $rank[$a['slug']];
			} elseif (preg_match('/-([0-9]+)$/', $a['slug'], $match) && isset($rank['id:' . $match[1]])) {
				$left = $rank['id:' . $match[1]];
			}
			if (isset($rank[$b['slug']])) {
				$right = $rank[$b['slug']];
			} elseif (preg_match('/-([0-9]+)$/', $b['slug'], $match) && isset($rank['id:' . $match[1]])) {
				$right = $rank['id:' . $match[1]];
			}
			if ($left === $right) {
				return strcasecmp($a['name'], $b['name']);
			}
			return $left <=> $right;
		});
		return $products;
	}
}

if (!function_exists('shop_product_card')) {
	function shop_product_card($product, $with_cart = false) {
		$href = shop_href('/shop/' . $product['slug'] . '.html');
		if (shop_is_liab()) {
			?>
			<article class="shop-card liab-card">
				<a class="shop-card-image" href="<?php echo shop_h($href); ?>">
					<img src="<?php echo shop_h($product['image']); ?>" alt="<?php echo shop_h($product['name']); ?>" />
				</a>
				<h3><a href="<?php echo shop_h($href); ?>"><?php echo shop_h($product['name']); ?></a></h3>
				<p class="shop-price">
					<?php if (!empty($product['old_price']) && (float)$product['old_price'] > (float)$product['price']) { ?>
						<span class="shop-price-old"><?php echo shop_h(shop_money($product['old_price'])); ?> *</span>
					<?php } ?>
					<span><?php echo shop_h(shop_money($product['price'])); ?> *</span>
				</p>
				<?php if ($with_cart) { ?>
					<form method="post" action="<?php echo shop_h($href); ?>">
						<input type="hidden" name="shop_action" value="add" />
						<input type="hidden" name="slug" value="<?php echo shop_h($product['slug']); ?>" />
						<input type="hidden" name="qty" value="1" />
						<button type="submit" class="shop-btn shop-btn-dark">In den Warenkorb</button>
					</form>
				<?php } elseif (empty($GLOBALS['el_liab_plain_cards'])) { ?>
					<p class="shop-card-links">
						<a href="<?php echo shop_h($href); ?>">⇄ Vergleichen</a>
						<a href="<?php echo shop_h(shop_href('/shop/konto.html')); ?>">♡ Merken</a>
					</p>
				<?php } ?>
			</article>
			<?php
			return;
		}
		?>
		<article class="shop-card">
			<a class="shop-card-image" href="<?php echo shop_h($href); ?>">
				<img src="<?php echo shop_h($product['image']); ?>" alt="<?php echo shop_h($product['name']); ?>" />
			</a>
			<h3><a href="<?php echo shop_h($href); ?>"><?php echo shop_h($product['name']); ?></a></h3>
			<p class="shop-price">
				<?php if (!empty($product['old_price']) && (float)$product['old_price'] > (float)$product['price']) { ?>
					<span class="shop-price-old"><?php echo shop_h(shop_money($product['old_price'])); ?> *</span>
				<?php } ?>
				<span class="<?php echo !empty($product['old_price']) ? 'shop-price-sale' : ''; ?>"><?php echo shop_h(shop_money($product['price'])); ?> *</span>
			</p>
			<p class="shop-card-links">
				<a href="<?php echo shop_h($href); ?>">Details</a>
			</p>
			<?php if ($with_cart) { ?>
				<form method="post" action="<?php echo shop_h(shop_href('/shop/' . $product['slug'] . '.html')); ?>">
					<input type="hidden" name="shop_action" value="add" />
					<input type="hidden" name="slug" value="<?php echo shop_h($product['slug']); ?>" />
					<input type="hidden" name="qty" value="1" />
					<button type="submit" class="shop-btn shop-btn-dark">In den Warenkorb</button>
				</form>
			<?php } ?>
		</article>
		<?php
	}
}
