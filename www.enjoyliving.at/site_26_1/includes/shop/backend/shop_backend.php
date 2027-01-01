<?php
/**
 * Durable Vorschau3 shop backend. Loaded only for the Liabgmocht preview.
 */

require_once __DIR__ . '/db.php';

if (!function_exists('shop_backend_ready')) {
	function shop_backend_ready() {
		return shop_is_liab() && shop_db_ready() && shop_current();
	}
}

if (!function_exists('shop_current')) {
	function shop_current() {
		static $shop = null;
		static $loaded = false;
		if ($loaded) {
			return $shop;
		}
		$loaded = true;
		if (!shop_db_ready()) {
			return null;
		}
		$shop = shop_one("SELECT * FROM shops WHERE code='vorschau3' LIMIT 1");
		return $shop;
	}
}

if (!function_exists('shop_id')) {
	function shop_id() {
		$shop = shop_current();
		return $shop ? (int)$shop['id'] : 0;
	}
}

if (!function_exists('shop_session_key')) {
	function shop_session_key() {
		return 'el_shop_v3_basket_' . shop_id();
	}
}

if (!function_exists('shop_now')) {
	function shop_now() {
		return date('Y-m-d H:i:s');
	}
}

if (!function_exists('shop_backend_boot')) {
	function shop_backend_boot() {
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		if (!isset($_SESSION['el_shop_checkout']) || !is_array($_SESSION['el_shop_checkout'])) {
			$_SESSION['el_shop_checkout'] = array('step' => 2);
		}
		if (!shop_backend_ready()) {
			$key = 'el_shop_cart_v3_offline';
			if (!isset($_SESSION[$key]) || !is_array($_SESSION[$key])) {
				$_SESSION[$key] = array();
			}
			return;
		}
		shop_basket_row();
	}
}

if (!function_exists('shop_basket_row')) {
	function shop_basket_row() {
		$shop_id = shop_id();
		$key_name = shop_session_key();
		if (!empty($_SESSION[$key_name])) {
			$basket = shop_one('SELECT * FROM shop_baskets WHERE id=' . (int)$_SESSION[$key_name] . ' AND shop_id=' . $shop_id . " AND status='open' LIMIT 1");
			if ($basket) {
				return $basket;
			}
		}
		if (empty($_SESSION['el_shop_v3_sid'])) {
			$_SESSION['el_shop_v3_sid'] = bin2hex(random_bytes(16));
		}
		$sid = shop_esc($_SESSION['el_shop_v3_sid']);
		$basket = shop_one("SELECT * FROM shop_baskets WHERE shop_id=$shop_id AND session_key='$sid' AND status='open' ORDER BY id DESC LIMIT 1");
		if (!$basket) {
			shop_q("INSERT INTO shop_baskets (shop_id, customer_id, session_key, voucher_code, status, updated) VALUES ($shop_id, NULL, '$sid', '', 'open', '" . shop_esc(shop_now()) . "')");
			$basket = shop_one('SELECT * FROM shop_baskets WHERE id=' . shop_insert_id() . ' LIMIT 1');
		}
		$_SESSION[$key_name] = (int)$basket['id'];
		return $basket;
	}
}

if (!function_exists('shop_backend_catalog')) {
	function shop_backend_catalog() {
		static $loaded = null;
		if ($loaded !== null) {
			return $loaded;
		}
		$loaded = array();
		$shop_id = shop_id();
		$img_base = '/site_26_1/shop_media/liabgmocht/';
		$products = shop_all("SELECT * FROM shop_products WHERE shop_id=$shop_id AND active=1 ORDER BY id");
		$images = shop_all("SELECT * FROM shop_product_images WHERE shop_id=$shop_id ORDER BY product_id, sort, id");
		$by_product = array();
		foreach ($images as $image) {
			$by_product[(int)$image['product_id']][] = $image['path'];
		}
		foreach ($products as $product) {
			$paths = isset($by_product[(int)$product['id']]) ? $by_product[(int)$product['id']] : array();
			$urls = array();
			foreach ($paths as $path) {
				if (strpos($path, '/') === 0) {
					$urls[] = $path;
				} else {
					$urls[] = $img_base . basename($path);
				}
			}
			if (!$urls) {
				$urls[] = $img_base . 'placeholder.jpg';
			}
			$details = json_decode((string)$product['details_json'], true);
			$categories = json_decode((string)$product['categories_json'], true);
			$item = array(
				'id' => (int)$product['id'],
				'slug' => $product['slug'],
				'sku' => $product['sku'],
				'name' => $product['name'],
				'category' => $product['category_slug'] !== '' ? $product['category_slug'] : 'schmuck',
				'subcategory' => $product['subcategory'],
				'categories' => is_array($categories) ? $categories : array(),
				'price' => (float)$product['price'],
				'old_price' => (float)$product['old_price'],
				'base_price' => (float)$product['price'],
				'stock' => $product['stock_text'],
				'image' => $urls[0],
				'images' => $urls,
				'short' => (string)$product['short_text'],
				'description' => (string)$product['description'],
				'details' => is_array($details) ? $details : array(),
				'promo' => !empty($product['promo']),
				'featured' => !empty($product['featured']),
				'category_id' => (int)$product['category_id'],
			);
			$item = shop_apply_price_campaign($item);
			$loaded[$item['slug']] = $item;
		}
		return $loaded;
	}
}

if (!function_exists('shop_apply_price_campaign')) {
	function shop_apply_price_campaign($product) {
		$shop_id = shop_id();
		$now = shop_esc(shop_now());
		$product_id = (int)$product['id'];
		$category_id = (int)$product['category_id'];
		$campaign = shop_one("SELECT * FROM shop_price_campaigns WHERE shop_id=$shop_id AND active=1 AND starts_at<='$now' AND ends_at>='$now' AND (product_id=$product_id OR (product_id IS NULL AND category_id=$category_id) OR (product_id IS NULL AND category_id IS NULL)) ORDER BY product_id IS NULL, id DESC LIMIT 1");
		if (!$campaign) {
			return $product;
		}
		$base = (float)$product['base_price'];
		$sale = $base;
		if ($campaign['sale_price'] !== null && $campaign['sale_price'] !== '') {
			$sale = (float)$campaign['sale_price'];
		} elseif ($campaign['percent_off'] !== null && $campaign['percent_off'] !== '') {
			$sale = round($base * (1 - ((float)$campaign['percent_off'] / 100)), 2);
		}
		if ($sale < $base) {
			$product['old_price'] = $base;
			$product['price'] = $sale;
			$product['campaign_id'] = (int)$campaign['id'];
		}
		return $product;
	}
}

if (!function_exists('shop_volume_rule')) {
	function shop_volume_rule($product, $qty) {
		$shop_id = shop_id();
		$product_id = (int)$product['id'];
		$category_id = (int)$product['category_id'];
		$qty = (int)$qty;
		return shop_one("SELECT * FROM shop_volume_discounts WHERE shop_id=$shop_id AND active=1 AND min_qty<=$qty AND (product_id=$product_id OR (product_id IS NULL AND category_id=$category_id) OR (product_id IS NULL AND category_id IS NULL)) ORDER BY min_qty DESC, id DESC LIMIT 1");
	}
}

if (!function_exists('shop_line_price')) {
	function shop_line_price($product, $qty) {
		$unit = (float)$product['price'];
		$line = $unit * (int)$qty;
		$rule = shop_volume_rule($product, $qty);
		$discount = 0;
		if ($rule) {
			if ($rule['amount'] !== null && $rule['amount'] !== '') {
				$discount = (float)$rule['amount'] * (int)$qty;
			} elseif ($rule['percent_off'] !== null && $rule['percent_off'] !== '') {
				$discount = round($line * ((float)$rule['percent_off'] / 100), 2);
			}
		}
		if ($discount > $line) {
			$discount = $line;
		}
		return array($unit, round($line - $discount, 2), $discount);
	}
}

if (!function_exists('shop_backend_cart_add')) {
	function shop_backend_cart_add($slug, $qty) {
		$product = shop_product($slug);
		if (!$product || empty($product['id'])) {
			return;
		}
		$basket = shop_basket_row();
		$qty = max(1, min(10, (int)$qty));
		$existing = shop_one('SELECT * FROM shop_basket_items WHERE basket_id=' . (int)$basket['id'] . ' AND product_id=' . (int)$product['id'] . ' LIMIT 1');
		$next = $qty;
		if ($existing) {
			$next = min(10, (int)$existing['qty'] + $qty);
			shop_q('UPDATE shop_basket_items SET qty=' . $next . ' WHERE id=' . (int)$existing['id'] . ' LIMIT 1');
		} else {
			shop_q('INSERT INTO shop_basket_items (shop_id, basket_id, product_id, qty) VALUES (' . shop_id() . ', ' . (int)$basket['id'] . ', ' . (int)$product['id'] . ', ' . $next . ')');
		}
		shop_q("UPDATE shop_baskets SET updated='" . shop_esc(shop_now()) . "' WHERE id=" . (int)$basket['id'] . ' LIMIT 1');
	}
}

if (!function_exists('shop_backend_cart_set')) {
	function shop_backend_cart_set($slug, $qty) {
		$product = shop_product($slug);
		if (!$product || empty($product['id'])) {
			return;
		}
		$basket = shop_basket_row();
		$qty = (int)$qty;
		if ($qty <= 0) {
			shop_q('DELETE FROM shop_basket_items WHERE basket_id=' . (int)$basket['id'] . ' AND product_id=' . (int)$product['id']);
			return;
		}
		$qty = min(10, $qty);
		$existing = shop_one('SELECT * FROM shop_basket_items WHERE basket_id=' . (int)$basket['id'] . ' AND product_id=' . (int)$product['id'] . ' LIMIT 1');
		if ($existing) {
			shop_q('UPDATE shop_basket_items SET qty=' . $qty . ' WHERE id=' . (int)$existing['id'] . ' LIMIT 1');
		} else {
			shop_q('INSERT INTO shop_basket_items (shop_id, basket_id, product_id, qty) VALUES (' . shop_id() . ', ' . (int)$basket['id'] . ', ' . (int)$product['id'] . ', ' . $qty . ')');
		}
	}
}

if (!function_exists('shop_backend_cart_items')) {
	function shop_backend_cart_items() {
		$basket = shop_basket_row();
		$rows = shop_all('SELECT i.qty, p.slug FROM shop_basket_items i JOIN shop_products p ON p.id=i.product_id WHERE i.basket_id=' . (int)$basket['id']);
		$items = array();
		foreach ($rows as $row) {
			$product = shop_product($row['slug']);
			if (!$product) {
				continue;
			}
			$qty = (int)$row['qty'];
			list($unit, $line, $discount) = shop_line_price($product, $qty);
			$items[] = array(
				'product' => $product,
				'qty' => $qty,
				'unit' => $unit,
				'line' => $line,
				'volume_discount' => $discount,
			);
		}
		return $items;
	}
}

if (!function_exists('shop_backend_cart_count')) {
	function shop_backend_cart_count() {
		$count = 0;
		foreach (shop_backend_cart_items() as $item) {
			$count += (int)$item['qty'];
		}
		return $count;
	}
}

if (!function_exists('shop_backend_cart_subtotal')) {
	function shop_backend_cart_subtotal() {
		$sum = 0;
		foreach (shop_backend_cart_items() as $item) {
			$sum += $item['line'];
		}
		return $sum;
	}
}

if (!function_exists('shop_voucher_row')) {
	function shop_voucher_row($code) {
		$code = strtoupper(trim((string)$code));
		if ($code === '') {
			return null;
		}
		$shop_id = shop_id();
		$now = shop_esc(shop_now());
		$row = shop_one("SELECT * FROM shop_vouchers WHERE shop_id=$shop_id AND code='" . shop_esc($code) . "' AND active=1 LIMIT 1");
		if (!$row) {
			return null;
		}
		if (!empty($row['starts_at']) && $row['starts_at'] > shop_now()) {
			return null;
		}
		if (!empty($row['ends_at']) && $row['ends_at'] < shop_now()) {
			return null;
		}
		if ($row['usage_limit'] !== null && $row['usage_limit'] !== '' && (int)$row['used_count'] >= (int)$row['usage_limit']) {
			return null;
		}
		return $row;
	}
}

if (!function_exists('shop_set_voucher')) {
	function shop_set_voucher($code) {
		$basket = shop_basket_row();
		$code = strtoupper(trim((string)$code));
		$ok = $code === '' || shop_voucher_row($code);
		if ($ok) {
			shop_q("UPDATE shop_baskets SET voucher_code='" . shop_esc($code) . "', updated='" . shop_esc(shop_now()) . "' WHERE id=" . (int)$basket['id'] . ' LIMIT 1');
		}
		return $ok;
	}
}

if (!function_exists('shop_current_voucher_code')) {
	function shop_current_voucher_code() {
		if (!shop_backend_ready()) {
			return '';
		}
		$basket = shop_basket_row();
		return isset($basket['voucher_code']) ? (string)$basket['voucher_code'] : '';
	}
}

if (!function_exists('shop_voucher_discount')) {
	function shop_voucher_discount($subtotal) {
		$code = shop_current_voucher_code();
		$row = shop_voucher_row($code);
		if (!$row) {
			return 0;
		}
		if ((float)$subtotal < (float)$row['min_basket']) {
			return 0;
		}
		$discount = 0;
		if ($row['amount'] !== null && $row['amount'] !== '') {
			$discount = (float)$row['amount'];
		} elseif ($row['percent_off'] !== null && $row['percent_off'] !== '') {
			$discount = round($subtotal * ((float)$row['percent_off'] / 100), 2);
		}
		if ($discount > $subtotal) {
			$discount = $subtotal;
		}
		return $discount;
	}
}

if (!function_exists('shop_cart_totals')) {
	function shop_cart_totals($country = 'AT') {
		$subtotal = shop_cart_subtotal();
		$voucher = shop_is_liab() ? shop_voucher_discount($subtotal) : 0;
		$after = max(0, $subtotal - $voucher);
		$shipping = shop_shipping_cost($after > 0 ? $after : $subtotal, $country);
		if ($subtotal <= 0) {
			$shipping = 0;
		}
		return array(
			'subtotal' => $subtotal,
			'voucher' => $voucher,
			'shipping' => $shipping,
			'total' => $after + $shipping,
		);
	}
}

if (!function_exists('shop_active_ad')) {
	function shop_active_ad($placement) {
		if (!shop_backend_ready()) {
			return null;
		}
		$shop_id = shop_id();
		$now = shop_esc(shop_now());
		$placement = shop_esc($placement);
		return shop_one("SELECT * FROM shop_ads WHERE shop_id=$shop_id AND placement='$placement' AND active=1 AND starts_at<='$now' AND ends_at>='$now' ORDER BY id DESC LIMIT 1");
	}
}

if (!function_exists('shop_status_label')) {
	function shop_status_label($status) {
		$labels = array(
			'pending_payment' => 'Zahlung ausstehend',
			'pending' => 'Versand in Vorbereitung',
			'paid' => 'Bezahlt',
			'packing' => 'In Vorbereitung',
			'shipped' => 'Versendet',
			'delivered' => 'Zugestellt',
			'return_requested' => 'Retoure angemeldet',
			'returned' => 'Retourniert',
			'refunded' => 'Erstattet',
			'cancelled' => 'Storniert',
			'test_pending' => 'Testzahlung ausstehend',
			'requested' => 'Eingegangen',
			'received' => 'Empfangen',
			'rejected' => 'Abgelehnt',
		);
		return isset($labels[$status]) ? $labels[$status] : $status;
	}
}

if (!function_exists('shop_order_from_row')) {
	function shop_order_from_row($row) {
		$items = array();
		foreach (shop_all('SELECT * FROM shop_order_items WHERE order_id=' . (int)$row['id'] . ' ORDER BY id') as $item) {
			$product = array(
				'slug' => $item['slug'],
				'sku' => $item['sku'],
				'name' => $item['name'],
				'price' => (float)$item['unit_price'],
				'image' => $item['image_path'],
				'stock' => '',
			);
			$items[] = array(
				'product' => $product,
				'qty' => (int)$item['qty'],
				'line' => (float)$item['line_total'],
			);
		}
		$address = shop_one("SELECT * FROM shop_order_addresses WHERE order_id=" . (int)$row['id'] . " AND kind='shipping' LIMIT 1");
		$shipment = shop_one('SELECT * FROM shop_shipments WHERE order_id=' . (int)$row['id'] . ' ORDER BY id DESC LIMIT 1');
		$payment = shop_one('SELECT * FROM shop_payments WHERE order_id=' . (int)$row['id'] . ' ORDER BY id DESC LIMIT 1');
		$tracking = $shipment ? $shipment['tracking_number'] : '';
		$shipping_status = shop_status_label($row['status']);
		if ($shipment && $shipment['status'] !== '') {
			$shipping_status = shop_status_label($shipment['status']);
		}
		return array(
			'db_id' => (int)$row['id'],
			'id' => $row['public_number'],
			'date' => substr($row['created'], 0, 10),
			'status' => shop_status_label($row['status']),
			'status_code' => $row['status'],
			'payment' => $row['payment_method'],
			'payment_status' => $payment ? $payment['status'] : '',
			'shipping_method' => $row['shipping_method'],
			'tracking' => $tracking,
			'shipping_status' => $shipping_status,
			'invoice_no' => $row['invoice_no'],
			'invoice_date' => $row['invoice_date'],
			'address' => array(
				'name' => $address ? $address['name'] : '',
				'street' => $address ? $address['street'] : '',
				'zip' => $address ? $address['zip'] : '',
				'city' => $address ? $address['city'] : '',
				'country' => $address ? $address['country'] : '',
			),
			'items' => $items,
			'subtotal' => (float)$row['subtotal'],
			'shipping' => (float)$row['shipping'],
			'voucher_discount' => (float)$row['voucher_discount'],
			'total' => (float)$row['total'],
		);
	}
}

if (!function_exists('shop_backend_orders')) {
	function shop_backend_orders() {
		$shop_id = shop_id();
		$ids = isset($_SESSION['el_shop_v3_order_ids']) && is_array($_SESSION['el_shop_v3_order_ids']) ? $_SESSION['el_shop_v3_order_ids'] : array();
		$orders = array();
		if ($ids) {
			$in = implode(',', array_map('intval', $ids));
			foreach (shop_all("SELECT * FROM shop_orders WHERE shop_id=$shop_id AND id IN ($in) ORDER BY id DESC") as $row) {
				$orders[] = shop_order_from_row($row);
			}
		}
		return $orders;
	}
}

if (!function_exists('shop_backend_order')) {
	function shop_backend_order($id) {
		$shop_id = shop_id();
		$row = shop_one("SELECT * FROM shop_orders WHERE shop_id=$shop_id AND public_number='" . shop_esc($id) . "' LIMIT 1");
		if (!$row && ctype_digit((string)$id)) {
			$row = shop_one('SELECT * FROM shop_orders WHERE shop_id=' . $shop_id . ' AND id=' . (int)$id . ' LIMIT 1');
		}
		return $row ? shop_order_from_row($row) : null;
	}
}

if (!function_exists('shop_stripe_secret')) {
	function shop_stripe_secret() {
		foreach (array('STRIPE_SECRET_KEY', 'stripe_secret_key', 'STRIPE_TEST_SECRET_KEY', 'enjoyliving_stripe_secret') as $name) {
			$value = getenv($name);
			if (is_string($value) && $value !== '') {
				return $value;
			}
		}
		return '';
	}
}

if (!function_exists('shop_stripe_publishable')) {
	function shop_stripe_publishable() {
		foreach (array('STRIPE_PUBLISHABLE_KEY', 'stripe_publishable_key', 'STRIPE_TEST_PUBLISHABLE_KEY') as $name) {
			$value = getenv($name);
			if (is_string($value) && $value !== '') {
				return $value;
			}
		}
		$shop = shop_current();
		return $shop && !empty($shop['stripe_publishable_key']) ? $shop['stripe_publishable_key'] : '';
	}
}

if (!function_exists('shop_stripe_keys_available')) {
	function shop_stripe_keys_available() {
		return shop_stripe_secret() !== '';
	}
}

if (!function_exists('shop_stripe_request')) {
	function shop_stripe_request($method, $path, $fields = array()) {
		$secret = shop_stripe_secret();
		if ($secret === '' || !function_exists('curl_init')) {
			return null;
		}
		$ch = curl_init('https://api.stripe.com/v1/' . ltrim($path, '/'));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_USERPWD, $secret . ':');
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
		if ($fields) {
			curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
		}
		$raw = curl_exec($ch);
		curl_close($ch);
		$data = json_decode((string)$raw, true);
		return is_array($data) ? $data : null;
	}
}

if (!function_exists('shop_create_payment_intent')) {
	function shop_create_payment_intent($order_id, $amount, $currency) {
		$shop = shop_current();
		$cents = (int)round(((float)$amount) * 100);
		return shop_stripe_request('POST', 'payment_intents', array(
			'amount' => $cents,
			'currency' => strtolower($currency ? $currency : 'eur'),
			'metadata[shop_id]' => (int)$shop['id'],
			'metadata[order_id]' => (int)$order_id,
			'automatic_payment_methods[enabled]' => 'true',
		));
	}
}

if (!function_exists('shop_backend_place_order')) {
	function shop_backend_place_order($checkout) {
		$items = shop_cart_items();
		if (!$items) {
			return null;
		}
		$shop = shop_current();
		$shop_id = (int)$shop['id'];
		$country = isset($checkout['country']) ? $checkout['country'] : 'AT';
		$totals = shop_cart_totals($country);
		$basket = shop_basket_row();
		$email = isset($checkout['email']) ? trim((string)$checkout['email']) : '';
		$phone = isset($checkout['phone']) ? trim((string)$checkout['phone']) : '';
		$firstname = isset($checkout['firstname']) ? trim((string)$checkout['firstname']) : '';
		$lastname = isset($checkout['lastname']) ? trim((string)$checkout['lastname']) : '';
		shop_q("INSERT INTO shop_customers (shop_id, email, firstname, lastname, phone, created) VALUES ($shop_id, '" . shop_esc($email) . "', '" . shop_esc($firstname) . "', '" . shop_esc($lastname) . "', '" . shop_esc($phone) . "', '" . shop_esc(shop_now()) . "')");
		$customer_id = shop_insert_id();
		$next = shop_one("SELECT COUNT(*) AS c FROM shop_orders WHERE shop_id=$shop_id");
		$seq = 1100 + (int)$next['c'];
		$public = 'LG-2026-' . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
		$payment_method = isset($checkout['payment']) ? $checkout['payment'] : 'Kreditkarte';
		$shipping_method = isset($checkout['shipping_method']) ? $checkout['shipping_method'] : 'DPD';
		$voucher_code = shop_current_voucher_code();
		$volume = 0;
		foreach ($items as $item) {
			$volume += isset($item['volume_discount']) ? (float)$item['volume_discount'] : 0;
		}
		shop_q("INSERT INTO shop_orders (shop_id, customer_id, basket_id, public_number, status, payment_method, shipping_method, voucher_code, subtotal, volume_discount, voucher_discount, shipping, total, currency, invoice_no, invoice_date, email, phone, created) VALUES ($shop_id, $customer_id, " . (int)$basket['id'] . ", '" . shop_esc($public) . "', 'pending_payment', '" . shop_esc($payment_method) . "', '" . shop_esc($shipping_method) . "', '" . shop_esc($voucher_code) . "', " . (float)$totals['subtotal'] . ", $volume, " . (float)$totals['voucher'] . ", " . (float)$totals['shipping'] . ", " . (float)$totals['total'] . ", '" . shop_esc($shop['currency']) . "', 'RE-" . shop_esc(substr($public, 3)) . "', '" . date('Y-m-d') . "', '" . shop_esc($email) . "', '" . shop_esc($phone) . "', '" . shop_esc(shop_now()) . "')");
		$order_id = shop_insert_id();
		foreach ($items as $item) {
			$product = $item['product'];
			shop_q("INSERT INTO shop_order_items (shop_id, order_id, product_id, slug, sku, name, qty, unit_price, line_total, image_path) VALUES ($shop_id, $order_id, " . (int)$product['id'] . ", '" . shop_esc($product['slug']) . "', '" . shop_esc($product['sku']) . "', '" . shop_esc($product['name']) . "', " . (int)$item['qty'] . ", " . (float)$item['unit'] . ", " . (float)$item['line'] . ", '" . shop_esc($product['image']) . "')");
		}
		$name = trim($firstname . ' ' . $lastname);
		$country_label = ($country === 'DE') ? 'Deutschland' : 'Österreich';
		shop_q("INSERT INTO shop_order_addresses (shop_id, order_id, kind, name, street, zip, city, country) VALUES ($shop_id, $order_id, 'shipping', '" . shop_esc($name) . "', '" . shop_esc(isset($checkout['street']) ? $checkout['street'] : '') . "', '" . shop_esc(isset($checkout['zip']) ? $checkout['zip'] : '') . "', '" . shop_esc(isset($checkout['city']) ? $checkout['city'] : '') . "', '" . shop_esc($country_label) . "')");
		shop_q("INSERT INTO shop_shipments (shop_id, order_id, carrier, tracking_number, status, created, updated) VALUES ($shop_id, $order_id, 'DPD', '', 'pending', '" . shop_esc(shop_now()) . "', '" . shop_esc(shop_now()) . "')");

		$intent_id = null;
		$pay_status = 'test_pending';
		if (shop_stripe_keys_available()) {
			$intent = shop_create_payment_intent($order_id, $totals['total'], $shop['currency']);
			if ($intent && !empty($intent['id'])) {
				$intent_id = $intent['id'];
				$pay_status = !empty($intent['status']) ? $intent['status'] : 'requires_payment_method';
			}
		}
		$intent_sql = $intent_id ? "'" . shop_esc($intent_id) . "'" : 'NULL';
		shop_q("INSERT INTO shop_payments (shop_id, order_id, provider, stripe_payment_intent_id, amount, currency, status, created, updated) VALUES ($shop_id, $order_id, 'stripe', $intent_sql, " . (float)$totals['total'] . ", '" . shop_esc($shop['currency']) . "', '" . shop_esc($pay_status) . "', '" . shop_esc(shop_now()) . "', '" . shop_esc(shop_now()) . "')");

		if ($voucher_code !== '' && $totals['voucher'] > 0) {
			shop_q("UPDATE shop_vouchers SET used_count=used_count+1 WHERE shop_id=$shop_id AND code='" . shop_esc($voucher_code) . "' LIMIT 1");
		}
		shop_q("UPDATE shop_baskets SET status='ordered', updated='" . shop_esc(shop_now()) . "' WHERE id=" . (int)$basket['id'] . ' LIMIT 1');
		unset($_SESSION[shop_session_key()]);
		if (!isset($_SESSION['el_shop_v3_order_ids']) || !is_array($_SESSION['el_shop_v3_order_ids'])) {
			$_SESSION['el_shop_v3_order_ids'] = array();
		}
		array_unshift($_SESSION['el_shop_v3_order_ids'], $order_id);
		$_SESSION['el_shop_checkout'] = array('step' => 2);
		$_SESSION['el_shop_last_order'] = $public;
		return shop_backend_order($public);
	}
}

if (!function_exists('shop_backend_returns')) {
	function shop_backend_returns() {
		$orders = shop_backend_orders();
		if (!$orders) {
			return array();
		}
		$ids = array();
		foreach ($orders as $order) {
			$ids[] = (int)$order['db_id'];
		}
		$in = implode(',', $ids);
		$list = array();
		foreach (shop_all('SELECT * FROM shop_returns WHERE shop_id=' . shop_id() . " AND order_id IN ($in) ORDER BY id DESC") as $row) {
			$order = shop_one('SELECT public_number FROM shop_orders WHERE id=' . (int)$row['order_id'] . ' LIMIT 1');
			$items = array();
			foreach (shop_all('SELECT * FROM shop_return_items WHERE return_id=' . (int)$row['id']) as $item) {
				$items[] = array(
					'product' => array('slug' => $item['slug'], 'name' => $item['name']),
					'qty' => (int)$item['qty'],
				);
			}
			$list[] = array(
				'id' => $row['public_number'],
				'order_id' => $order ? $order['public_number'] : '',
				'date' => substr($row['created'], 0, 10),
				'status' => shop_status_label($row['status']),
				'reason' => (string)$row['reason'],
				'items' => $items,
			);
		}
		return $list;
	}
}

if (!function_exists('shop_backend_add_return')) {
	function shop_backend_add_return($order_id, $slugs, $reason) {
		$order = shop_backend_order($order_id);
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
		$shop_id = shop_id();
		$count = shop_one("SELECT COUNT(*) AS c FROM shop_returns WHERE shop_id=$shop_id");
		$public = 'RET-' . date('ymd') . '-' . ((int)$count['c'] + 1);
		shop_q("INSERT INTO shop_returns (shop_id, order_id, public_number, status, reason, created) VALUES ($shop_id, " . (int)$order['db_id'] . ", '" . shop_esc($public) . "', 'requested', '" . shop_esc($reason) . "', '" . shop_esc(shop_now()) . "')");
		$return_id = shop_insert_id();
		foreach ($items as $item) {
			shop_q("INSERT INTO shop_return_items (shop_id, return_id, order_item_id, slug, name, qty) VALUES ($shop_id, $return_id, NULL, '" . shop_esc($item['product']['slug']) . "', '" . shop_esc($item['product']['name']) . "', " . (int)$item['qty'] . ")");
		}
		shop_q("UPDATE shop_orders SET status='return_requested' WHERE id=" . (int)$order['db_id'] . ' LIMIT 1');
		shop_start_return_workflow($return_id, $order);
		return array(
			'id' => $public,
			'order_id' => $order['id'],
			'date' => date('Y-m-d'),
			'status' => 'Eingegangen',
			'reason' => $reason,
			'items' => $items,
		);
	}
}

if (!function_exists('shop_workflow_bootstrap')) {
	function shop_workflow_bootstrap() {
		$root = dirname(__DIR__, 4);
		if (!function_exists('mysql_query')) {
			require_once $root . '/Connections/mysql_shim.php';
		}
		$db = shop_db();
		if ($db) {
			$GLOBALS['__mysqli_default_link'] = $db;
		}
		if (!function_exists('GetSQLValueString')) {
			function GetSQLValueString($theValue, $theType, $theDefinedValue = '', $theNotDefinedValue = '') {
				$theValue = function_exists('mysql_real_escape_string') ? mysql_real_escape_string($theValue) : addslashes($theValue);
				switch ($theType) {
					case 'text':
						$theValue = ($theValue != '') ? "'" . $theValue . "'" : 'NULL';
						break;
					case 'int':
						$theValue = ($theValue != '') ? intval($theValue) : 'NULL';
						break;
				}
				return $theValue;
			}
		}
		require_once $root . '/Connections/workflow.php';
	}
}

if (!function_exists('shop_template_id')) {
	function shop_template_id($title) {
		$shop = shop_current();
		$site_id = $shop && $shop['site_id'] ? (int)$shop['site_id'] : 7;
		$row = shop_one("SELECT id FROM wfl_workflows_templates WHERE site_id=$site_id AND title='" . shop_esc($title) . "' LIMIT 1");
		return $row ? (int)$row['id'] : 0;
	}
}

if (!function_exists('shop_start_delivery_workflow')) {
	function shop_start_delivery_workflow($order_id) {
		$order_id = (int)$order_id;
		$order = shop_one('SELECT * FROM shop_orders WHERE id=' . $order_id . ' LIMIT 1');
		if (!$order) {
			return false;
		}
		if (!empty($order['delivery_workflow_id'])) {
			return (int)$order['delivery_workflow_id'];
		}
		shop_workflow_bootstrap();
		$shop = shop_current();
		$site_id = $shop && $shop['site_id'] ? (int)$shop['site_id'] : 7;
		$template_id = shop_template_id('Lieferung');
		if ($template_id <= 0) {
			return false;
		}
		$input = 'Bestellung ' . $order['public_number'] . ', Summe ' . $order['total'];
		$started = wfl_start($template_id, $site_id, null, null, null, 'shop_order', $order_id, $input);
		if (empty($started['ok'])) {
			return false;
		}
		$workflow_id = (int)$started['workflow_id'];
		shop_q('UPDATE shop_orders SET delivery_workflow_id=' . $workflow_id . ' WHERE id=' . $order_id . ' AND delivery_workflow_id IS NULL LIMIT 1');
		return $workflow_id;
	}
}

if (!function_exists('shop_start_return_workflow')) {
	function shop_start_return_workflow($return_id, $order) {
		$return_id = (int)$return_id;
		$row = shop_one('SELECT * FROM shop_returns WHERE id=' . $return_id . ' LIMIT 1');
		if (!$row || !empty($row['return_workflow_id'])) {
			return $row ? (int)$row['return_workflow_id'] : 0;
		}
		shop_workflow_bootstrap();
		$shop = shop_current();
		$site_id = $shop && $shop['site_id'] ? (int)$shop['site_id'] : 7;
		$template_id = shop_template_id('Retoure');
		if ($template_id <= 0) {
			return 0;
		}
		$input = 'Retoure ' . $row['public_number'] . ' zu Bestellung ' . $order['id'];
		$started = wfl_start($template_id, $site_id, null, null, null, 'shop_return', $return_id, $input);
		if (empty($started['ok'])) {
			return 0;
		}
		$workflow_id = (int)$started['workflow_id'];
		shop_q('UPDATE shop_returns SET return_workflow_id=' . $workflow_id . ' WHERE id=' . $return_id . ' LIMIT 1');
		return $workflow_id;
	}
}

if (!function_exists('shop_mark_paid')) {
	function shop_mark_paid($order_id, $intent_id = '') {
		$order_id = (int)$order_id;
		$order = shop_one('SELECT * FROM shop_orders WHERE id=' . $order_id . ' LIMIT 1');
		if (!$order) {
			return false;
		}
		$now = shop_esc(shop_now());
		if ($intent_id !== '') {
			shop_q("UPDATE shop_payments SET status='paid', stripe_payment_intent_id='" . shop_esc($intent_id) . "', updated='$now' WHERE order_id=$order_id");
		} else {
			shop_q("UPDATE shop_payments SET status='paid', updated='$now' WHERE order_id=$order_id");
		}
		if ($order['status'] === 'pending_payment') {
			shop_q("UPDATE shop_orders SET status='paid' WHERE id=$order_id LIMIT 1");
		}
		shop_start_delivery_workflow($order_id);
		return true;
	}
}

if (!function_exists('shop_workflow_subject_html')) {
	function shop_workflow_subject_html($subject_type, $subject_id) {
		$subject_id = (int)$subject_id;
		if ($subject_type === 'shop_order') {
			$order = shop_one('SELECT * FROM shop_orders WHERE id=' . $subject_id . ' LIMIT 1');
			if (!$order) {
				return '';
			}
			$html = '<h2>Bestellung</h2><p>' . htmlspecialchars($order['public_number'] . ' · ' . shop_status_label($order['status']) . ' · ' . $order['total'] . ' ' . $order['currency'], ENT_QUOTES, 'UTF-8') . '</p><ul>';
			foreach (shop_all('SELECT * FROM shop_order_items WHERE order_id=' . $subject_id) as $item) {
				$html .= '<li>' . htmlspecialchars($item['name'] . ' · ' . $item['qty'] . ' × ' . $item['unit_price'], ENT_QUOTES, 'UTF-8') . '</li>';
			}
			$html .= '</ul>';
			$address = shop_one("SELECT * FROM shop_order_addresses WHERE order_id=$subject_id LIMIT 1");
			if ($address) {
				$html .= '<p>' . htmlspecialchars($address['name'] . ', ' . $address['street'] . ', ' . $address['zip'] . ' ' . $address['city'], ENT_QUOTES, 'UTF-8') . '</p>';
			}
			$shipment = shop_one('SELECT * FROM shop_shipments WHERE order_id=' . $subject_id . ' ORDER BY id DESC LIMIT 1');
			if ($shipment) {
				$html .= '<p>Versand: ' . htmlspecialchars($shipment['carrier'] . ' ' . $shipment['tracking_number'] . ' · ' . $shipment['status'], ENT_QUOTES, 'UTF-8') . '</p>';
			}
			return $html;
		}
		if ($subject_type === 'shop_return') {
			$ret = shop_one('SELECT * FROM shop_returns WHERE id=' . $subject_id . ' LIMIT 1');
			if (!$ret) {
				return '';
			}
			$order = shop_one('SELECT public_number FROM shop_orders WHERE id=' . (int)$ret['order_id'] . ' LIMIT 1');
			$html = '<h2>Retoure</h2><p>' . htmlspecialchars($ret['public_number'] . ' · ' . shop_status_label($ret['status']) . ' · Bestellung ' . ($order ? $order['public_number'] : ''), ENT_QUOTES, 'UTF-8') . '</p>';
			if ($ret['reason']) {
				$html .= '<p>' . htmlspecialchars($ret['reason'], ENT_QUOTES, 'UTF-8') . '</p>';
			}
			$html .= '<ul>';
			foreach (shop_all('SELECT * FROM shop_return_items WHERE return_id=' . $subject_id) as $item) {
				$html .= '<li>' . htmlspecialchars($item['name'] . ' · ' . $item['qty'], ENT_QUOTES, 'UTF-8') . '</li>';
			}
			$html .= '</ul>';
			return $html;
		}
		return '';
	}
}

if (!function_exists('shop_workflow_on_complete')) {
	function shop_workflow_on_complete($workflow_id, $task_title, $outcome, $comment) {
		$workflow_id = (int)$workflow_id;
		$wf = shop_one('SELECT * FROM wfl_workflows WHERE id=' . $workflow_id . ' LIMIT 1');
		if (!$wf) {
			return;
		}
		$title = strtolower((string)$task_title);
		$comment = trim((string)$comment);
		if ($wf['subject_type'] === 'shop_order' && (int)$wf['subject_id'] > 0) {
			$order_id = (int)$wf['subject_id'];
			if (strpos($title, 'pack') !== false) {
				shop_q("UPDATE shop_orders SET status='packing' WHERE id=$order_id LIMIT 1");
			}
			if (strpos($title, 'versand') !== false || strpos($title, 'tracking') !== false || strpos($title, 'dpd') !== false) {
				$tracking = $comment !== '' ? $comment : '';
				shop_q("UPDATE shop_orders SET status='shipped' WHERE id=$order_id LIMIT 1");
				$shipment = shop_one('SELECT * FROM shop_shipments WHERE order_id=' . $order_id . ' ORDER BY id DESC LIMIT 1');
				if ($shipment) {
					shop_q("UPDATE shop_shipments SET status='shipped', tracking_number='" . shop_esc($tracking) . "', updated='" . shop_esc(shop_now()) . "' WHERE id=" . (int)$shipment['id'] . ' LIMIT 1');
					shop_q("INSERT INTO shop_shipment_events (shop_id, shipment_id, status, detail, created) VALUES (" . (int)$shipment['shop_id'] . ', ' . (int)$shipment['id'] . ", 'shipped', '" . shop_esc($tracking) . "', '" . shop_esc(shop_now()) . "')");
				}
			}
			if (strpos($title, 'zustell') !== false || strpos($title, 'geliefert') !== false) {
				shop_q("UPDATE shop_orders SET status='delivered' WHERE id=$order_id LIMIT 1");
				shop_q("UPDATE shop_shipments SET status='delivered', updated='" . shop_esc(shop_now()) . "' WHERE order_id=$order_id");
			}
		}
		if ($wf['subject_type'] === 'shop_return' && (int)$wf['subject_id'] > 0) {
			$return_id = (int)$wf['subject_id'];
			$ret = shop_one('SELECT * FROM shop_returns WHERE id=' . $return_id . ' LIMIT 1');
			if (!$ret) {
				return;
			}
			if (strpos($title, 'empfang') !== false) {
				shop_q("UPDATE shop_returns SET status='received' WHERE id=$return_id LIMIT 1");
			}
			if ($outcome === 'nein' || strpos($title, 'abgelehnt') !== false) {
				shop_q("UPDATE shop_returns SET status='rejected' WHERE id=$return_id LIMIT 1");
			}
			if ($outcome === 'ja' || strpos($title, 'erstatt') !== false) {
				shop_q("UPDATE shop_returns SET status='refunded' WHERE id=$return_id LIMIT 1");
				shop_q("UPDATE shop_orders SET status='refunded' WHERE id=" . (int)$ret['order_id'] . ' LIMIT 1');
				foreach (shop_all('SELECT * FROM shop_return_items WHERE return_id=' . $return_id) as $item) {
					$product = shop_one("SELECT id FROM shop_products WHERE shop_id=" . (int)$ret['shop_id'] . " AND slug='" . shop_esc($item['slug']) . "' LIMIT 1");
					if ($product) {
						shop_q('UPDATE shop_stock SET quantity=quantity+' . (int)$item['qty'] . ' WHERE shop_id=' . (int)$ret['shop_id'] . ' AND product_id=' . (int)$product['id'] . ' LIMIT 1');
					}
				}
			}
		}
	}
}

if (!function_exists('shop_newsletter_subscribe')) {
	function shop_newsletter_subscribe($email, $name) {
		$email = strtolower(trim((string)$email));
		$name = trim((string)$name);
		if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			return false;
		}
		$shop_id = shop_id();
		$existing = shop_one("SELECT * FROM shop_newsletter_registrations WHERE shop_id=$shop_id AND email='" . shop_esc($email) . "' LIMIT 1");
		$token = bin2hex(random_bytes(16));
		$now = shop_esc(shop_now());
		if ($existing) {
			shop_q("UPDATE shop_newsletter_registrations SET name='" . shop_esc($name) . "', status='subscribed', confirmation_token='" . shop_esc($token) . "', updated='$now' WHERE id=" . (int)$existing['id'] . ' LIMIT 1');
			return true;
		}
		shop_q("INSERT INTO shop_newsletter_registrations (shop_id, email, name, status, confirmation_token, created, updated) VALUES ($shop_id, '" . shop_esc($email) . "', '" . shop_esc($name) . "', 'subscribed', '" . shop_esc($token) . "', '$now', '$now')");
		return true;
	}
}

if (!function_exists('shop_newsletter_unsubscribe')) {
	function shop_newsletter_unsubscribe($email) {
		$email = strtolower(trim((string)$email));
		if ($email === '') {
			return false;
		}
		$shop_id = shop_id();
		shop_q("UPDATE shop_newsletter_registrations SET status='unsubscribed', updated='" . shop_esc(shop_now()) . "' WHERE shop_id=$shop_id AND email='" . shop_esc($email) . "' LIMIT 1");
		return true;
	}
}
