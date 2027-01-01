<?php
ini_set('display_errors', '0');
session_start();
define('EL_SHOP_BASE', '/vorschau3');
require_once __DIR__ . '/includes/shop/shop_helpers.php';

function shop_admin_h($value) {
	return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function shop_admin_login($username, $password) {
	$db = shop_db();
	if (!$db) {
		return false;
	}
	$username_sql = shop_esc($username);
	$row = shop_one("SELECT ID, password FROM user_users WHERE username='$username_sql' LIMIT 1");
	if (!$row) {
		return false;
	}
	$stored = $row['password'];
	$ok = false;
	if (strpos($stored, '$2y$') === 0 || strpos($stored, '$argon2') === 0) {
		$ok = password_verify($password, $stored);
	} else {
		$ok = strlen((string)$stored) === strlen((string)$password) && hash_equals((string)$stored, (string)$password);
	}
	if (!$ok) {
		return false;
	}
	$site_id = 7;
	$shop = shop_current();
	if ($shop && !empty($shop['site_id'])) {
		$site_id = (int)$shop['site_id'];
	}
	$assign = shop_one('SELECT ID FROM user_sites_x_groups WHERE sites_ID=' . $site_id . ' AND groups_ID IN (SELECT groups_ID FROM user_users_x_groups WHERE users_ID=' . (int)$row['ID'] . ') LIMIT 1');
	if (!$assign) {
		return false;
	}
	$_SESSION['shop_admin_user'] = $username;
	$_SESSION['shop_admin_user_id'] = (int)$row['ID'];
	$_SESSION['shop_admin_site_id'] = $site_id;
	return true;
}

$screen = isset($_GET['screen']) ? preg_replace('/[^a-z_]/', '', (string)$_GET['screen']) : 'products';
if ($screen === '') {
	$screen = 'products';
}

if (isset($_POST['shop_admin_action']) && $_POST['shop_admin_action'] === 'login') {
	shop_admin_login(isset($_POST['username']) ? $_POST['username'] : '', isset($_POST['password']) ? $_POST['password'] : '');
	header('Location: /vorschau3/shop-admin/');
	exit;
}
if (isset($_GET['logout'])) {
	unset($_SESSION['shop_admin_user'], $_SESSION['shop_admin_user_id'], $_SESSION['shop_admin_site_id']);
	header('Location: /vorschau3/shop-admin/');
	exit;
}

$logged_in = !empty($_SESSION['shop_admin_user']);
$shop = shop_db_ready() ? shop_current() : null;
$shop_id = $shop ? (int)$shop['id'] : 0;
$message = '';

if ($logged_in && $shop_id && isset($_POST['shop_admin_action'])) {
	$action = (string)$_POST['shop_admin_action'];
	if ($action === 'save_product') {
		$id = (int)$_POST['id'];
		shop_q("UPDATE shop_products SET name='" . shop_esc($_POST['name']) . "', sku='" . shop_esc($_POST['sku']) . "', price=" . (float)$_POST['price'] . ', old_price=' . (float)$_POST['old_price'] . ", stock_text='" . shop_esc($_POST['stock_text']) . "', active=" . (!empty($_POST['active']) ? 1 : 0) . " WHERE id=$id AND shop_id=$shop_id LIMIT 1");
		$message = 'Produkt gespeichert.';
	}
	if ($action === 'save_category') {
		$id = (int)$_POST['id'];
		if ($id > 0) {
			shop_q("UPDATE shop_categories SET name='" . shop_esc($_POST['name']) . "', slug='" . shop_esc($_POST['slug']) . "', sort=" . (int)$_POST['sort'] . " WHERE id=$id AND shop_id=$shop_id LIMIT 1");
		} else {
			shop_q("INSERT INTO shop_categories (shop_id, slug, name, sort) VALUES ($shop_id, '" . shop_esc($_POST['slug']) . "', '" . shop_esc($_POST['name']) . "', " . (int)$_POST['sort'] . ')');
		}
		$message = 'Kategorie gespeichert.';
	}
	if ($action === 'save_stock') {
		$product_id = (int)$_POST['product_id'];
		shop_q('UPDATE shop_stock SET quantity=' . (int)$_POST['quantity'] . " WHERE shop_id=$shop_id AND product_id=$product_id LIMIT 1");
		$message = 'Bestand gespeichert.';
	}
	if ($action === 'save_image') {
		shop_q("INSERT INTO shop_product_images (shop_id, product_id, path, sort) VALUES ($shop_id, " . (int)$_POST['product_id'] . ", '" . shop_esc($_POST['path']) . "', " . (int)$_POST['sort'] . ')');
		$message = 'Bild gespeichert.';
	}
	if ($action === 'save_campaign') {
		shop_q("INSERT INTO shop_price_campaigns (shop_id, name, product_id, category_id, sale_price, percent_off, starts_at, ends_at, active) VALUES ($shop_id, '" . shop_esc($_POST['name']) . "', " . (!empty($_POST['product_id']) ? (int)$_POST['product_id'] : 'NULL') . ', ' . (!empty($_POST['category_id']) ? (int)$_POST['category_id'] : 'NULL') . ', ' . ($_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : 'NULL') . ', ' . ($_POST['percent_off'] !== '' ? (float)$_POST['percent_off'] : 'NULL') . ", '" . shop_esc($_POST['starts_at']) . "', '" . shop_esc($_POST['ends_at']) . "', " . (!empty($_POST['active']) ? 1 : 0) . ')');
		$message = 'Preiskampagne gespeichert.';
	}
	if ($action === 'save_voucher') {
		shop_q("INSERT INTO shop_vouchers (shop_id, code, amount, percent_off, min_basket, starts_at, ends_at, usage_limit, used_count, active) VALUES ($shop_id, '" . shop_esc(strtoupper($_POST['code'])) . "', " . ($_POST['amount'] !== '' ? (float)$_POST['amount'] : 'NULL') . ', ' . ($_POST['percent_off'] !== '' ? (float)$_POST['percent_off'] : 'NULL') . ', ' . (float)$_POST['min_basket'] . ", '" . shop_esc($_POST['starts_at']) . "', '" . shop_esc($_POST['ends_at']) . "', " . ($_POST['usage_limit'] !== '' ? (int)$_POST['usage_limit'] : 'NULL') . ', 0, ' . (!empty($_POST['active']) ? 1 : 0) . ')');
		$message = 'Gutschein gespeichert.';
	}
	if ($action === 'save_volume') {
		shop_q("INSERT INTO shop_volume_discounts (shop_id, name, product_id, category_id, min_qty, amount, percent_off, active) VALUES ($shop_id, '" . shop_esc($_POST['name']) . "', " . (!empty($_POST['product_id']) ? (int)$_POST['product_id'] : 'NULL') . ', ' . (!empty($_POST['category_id']) ? (int)$_POST['category_id'] : 'NULL') . ', ' . (int)$_POST['min_qty'] . ', ' . ($_POST['amount'] !== '' ? (float)$_POST['amount'] : 'NULL') . ', ' . ($_POST['percent_off'] !== '' ? (float)$_POST['percent_off'] : 'NULL') . ', ' . (!empty($_POST['active']) ? 1 : 0) . ')');
		$message = 'Mengenrabatt gespeichert.';
	}
	if ($action === 'save_ad') {
		shop_q("INSERT INTO shop_ads (shop_id, placement, title, body_text, image_path, link_url, starts_at, ends_at, active) VALUES ($shop_id, '" . shop_esc($_POST['placement']) . "', '" . shop_esc($_POST['title']) . "', '" . shop_esc($_POST['body_text']) . "', '" . shop_esc($_POST['image_path']) . "', '" . shop_esc($_POST['link_url']) . "', '" . shop_esc($_POST['starts_at']) . "', '" . shop_esc($_POST['ends_at']) . "', " . (!empty($_POST['active']) ? 1 : 0) . ')');
		$message = 'Anzeige gespeichert.';
	}
	if ($action === 'save_settings') {
		shop_q("UPDATE shops SET currency='" . shop_esc($_POST['currency']) . "', stripe_mode='test', shipping_at=" . (float)$_POST['shipping_at'] . ', shipping_de=' . (float)$_POST['shipping_de'] . ', free_shipping_at=' . (float)$_POST['free_shipping_at'] . ', free_shipping_de=' . (float)$_POST['free_shipping_de'] . ", stripe_publishable_key='" . shop_esc($_POST['stripe_publishable_key']) . "', stripe_account_id='" . shop_esc($_POST['stripe_account_id']) . "' WHERE id=$shop_id LIMIT 1");
		$message = 'Einstellungen gespeichert.';
	}
	if ($action === 'mark_paid') {
		shop_mark_paid((int)$_POST['order_id']);
		$message = 'Testzahlung bestätigt.';
	}
	if ($action === 'save_tracking') {
		$order_id = (int)$_POST['order_id'];
		$tracking = shop_esc($_POST['tracking_number']);
		shop_q("UPDATE shop_shipments SET tracking_number='$tracking', status='shipped', updated='" . shop_esc(shop_now()) . "' WHERE shop_id=$shop_id AND order_id=$order_id");
		shop_q("UPDATE shop_orders SET status='shipped' WHERE id=$order_id AND shop_id=$shop_id LIMIT 1");
		$message = 'Sendung gespeichert.';
	}
}

$screens = array(
	'products' => 'Produkte',
	'categories' => 'Kategorien',
	'stock' => 'Bestand',
	'images' => 'Bilder',
	'campaigns' => 'Preiskampagnen',
	'vouchers' => 'Gutscheine',
	'volume' => 'Mengenrabatte',
	'ads' => 'Anzeigen',
	'baskets' => 'Warenkörbe',
	'orders' => 'Bestellungen',
	'customers' => 'Kunden',
	'payments' => 'Zahlungen',
	'shipments' => 'Sendungen',
	'returns' => 'Retouren',
	'newsletter' => 'Newsletter',
	'settings' => 'Einstellungen',
);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="robots" content="noindex, nofollow" />
<title>Shop-Admin Vorschau3</title>
<link rel="stylesheet" href="/site_26_1/css/shop_admin.css" />
</head>
<body>
<?php if (!$logged_in) { ?>
	<main class="shop-admin-login">
		<h1>Shop-Admin Vorschau3</h1>
		<p>Anmeldung mit dem CMS-Zugang für die Liabgmocht-Vorschau.</p>
		<form method="post">
			<input type="hidden" name="shop_admin_action" value="login" />
			<label>Benutzer <input type="text" name="username" required /></label>
			<label>Passwort <input type="password" name="password" required /></label>
			<button type="submit">Anmelden</button>
		</form>
	</main>
<?php } else { ?>
	<header class="shop-admin-head">
		<strong>Shop-Admin · <?php echo shop_admin_h($shop ? $shop['name'] : 'Vorschau3'); ?></strong>
		<span><?php echo shop_admin_h($_SESSION['shop_admin_user']); ?></span>
		<a href="/vorschau3/shop-admin/?logout=1">Abmelden</a>
		<a href="/site_12_1/admin/wf_work.php?siteid=7">Workflow-Aufgaben</a>
		<a href="/vorschau3/home.html">Zum Shop</a>
	</header>
	<nav class="shop-admin-nav">
		<?php foreach ($screens as $key => $label) { ?>
			<a class="<?php echo $screen === $key ? 'is-active' : ''; ?>" href="/vorschau3/shop-admin/?screen=<?php echo shop_admin_h($key); ?>"><?php echo shop_admin_h($label); ?></a>
		<?php } ?>
	</nav>
	<main class="shop-admin-main">
		<?php if ($message !== '') { echo '<p class="shop-admin-msg">' . shop_admin_h($message) . '</p>'; } ?>
		<?php if (!$shop) { echo '<p>Shop-Datenbank ist nicht bereit.</p>'; } else { ?>
			<h1><?php echo shop_admin_h($screens[$screen] ?? $screen); ?></h1>
			<?php
			if ($screen === 'products') {
				echo '<table><tr><th>ID</th><th>Name</th><th>SKU</th><th>Preis</th><th>Aktiv</th><th></th></tr>';
				foreach (shop_all("SELECT * FROM shop_products WHERE shop_id=$shop_id ORDER BY name") as $row) {
					echo '<tr><form method="post"><input type="hidden" name="shop_admin_action" value="save_product" /><input type="hidden" name="id" value="' . (int)$row['id'] . '" />';
					echo '<td>' . (int)$row['id'] . '</td>';
					echo '<td><input name="name" value="' . shop_admin_h($row['name']) . '" /></td>';
					echo '<td><input name="sku" value="' . shop_admin_h($row['sku']) . '" /></td>';
					echo '<td><input name="price" value="' . shop_admin_h($row['price']) . '" /><input type="hidden" name="old_price" value="' . shop_admin_h($row['old_price']) . '" /><input type="hidden" name="stock_text" value="' . shop_admin_h($row['stock_text']) . '" /></td>';
					echo '<td><input type="checkbox" name="active" value="1"' . (!empty($row['active']) ? ' checked' : '') . ' /></td>';
					echo '<td><button type="submit">Speichern</button></td></form></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'categories') {
				echo '<form method="post" class="shop-admin-form"><input type="hidden" name="shop_admin_action" value="save_category" /><input type="hidden" name="id" value="0" />';
				echo '<input name="slug" placeholder="slug" /><input name="name" placeholder="Name" /><input name="sort" value="0" /><button>Anlegen</button></form>';
				echo '<table><tr><th>ID</th><th>Slug</th><th>Name</th><th>Sort</th></tr>';
				foreach (shop_all("SELECT * FROM shop_categories WHERE shop_id=$shop_id ORDER BY sort, name") as $row) {
					echo '<tr><td>' . (int)$row['id'] . '</td><td>' . shop_admin_h($row['slug']) . '</td><td>' . shop_admin_h($row['name']) . '</td><td>' . (int)$row['sort'] . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'stock') {
				echo '<table><tr><th>Produkt</th><th>Menge</th><th></th></tr>';
				foreach (shop_all("SELECT s.*, p.name FROM shop_stock s JOIN shop_products p ON p.id=s.product_id WHERE s.shop_id=$shop_id ORDER BY p.name") as $row) {
					echo '<tr><form method="post"><input type="hidden" name="shop_admin_action" value="save_stock" /><input type="hidden" name="product_id" value="' . (int)$row['product_id'] . '" />';
					echo '<td>' . shop_admin_h($row['name']) . '</td><td><input name="quantity" value="' . (int)$row['quantity'] . '" /></td><td><button>Speichern</button></td></form></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'images') {
				echo '<form method="post" class="shop-admin-form"><input type="hidden" name="shop_admin_action" value="save_image" />';
				echo '<input name="product_id" placeholder="Produkt-ID" /><input name="path" placeholder="Dateiname" /><input name="sort" value="0" /><button>Bild hinzufügen</button></form>';
				echo '<table><tr><th>Produkt</th><th>Pfad</th><th>Sort</th></tr>';
				foreach (shop_all("SELECT i.*, p.name FROM shop_product_images i JOIN shop_products p ON p.id=i.product_id WHERE i.shop_id=$shop_id ORDER BY p.name, i.sort") as $row) {
					echo '<tr><td>' . shop_admin_h($row['name']) . '</td><td>' . shop_admin_h($row['path']) . '</td><td>' . (int)$row['sort'] . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'campaigns') {
				echo '<form method="post" class="shop-admin-form"><input type="hidden" name="shop_admin_action" value="save_campaign" />';
				echo '<input name="name" placeholder="Name" /><input name="product_id" placeholder="Produkt-ID" /><input name="category_id" placeholder="Kategorie-ID" /><input name="sale_price" placeholder="Aktionspreis" /><input name="percent_off" placeholder="Prozent" /><input name="starts_at" value="2026-01-01 00:00:00" /><input name="ends_at" value="2027-12-31 23:59:59" /><label><input type="checkbox" name="active" value="1" checked /> aktiv</label><button>Anlegen</button></form>';
				echo '<table><tr><th>Name</th><th>Produkt</th><th>Preis</th><th>%</th><th>Start</th><th>Ende</th><th>Aktiv</th></tr>';
				foreach (shop_all("SELECT * FROM shop_price_campaigns WHERE shop_id=$shop_id ORDER BY id DESC") as $row) {
					echo '<tr><td>' . shop_admin_h($row['name']) . '</td><td>' . shop_admin_h($row['product_id']) . '</td><td>' . shop_admin_h($row['sale_price']) . '</td><td>' . shop_admin_h($row['percent_off']) . '</td><td>' . shop_admin_h($row['starts_at']) . '</td><td>' . shop_admin_h($row['ends_at']) . '</td><td>' . (int)$row['active'] . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'vouchers') {
				echo '<form method="post" class="shop-admin-form"><input type="hidden" name="shop_admin_action" value="save_voucher" />';
				echo '<input name="code" placeholder="Code" /><input name="amount" placeholder="Betrag" /><input name="percent_off" placeholder="Prozent" /><input name="min_basket" value="0" /><input name="starts_at" value="2026-01-01 00:00:00" /><input name="ends_at" value="2027-12-31 23:59:59" /><input name="usage_limit" placeholder="Limit" /><label><input type="checkbox" name="active" value="1" checked /> aktiv</label><button>Anlegen</button></form>';
				echo '<table><tr><th>Code</th><th>Betrag</th><th>%</th><th>Min</th><th>Genutzt</th><th>Aktiv</th></tr>';
				foreach (shop_all("SELECT * FROM shop_vouchers WHERE shop_id=$shop_id ORDER BY id DESC") as $row) {
					echo '<tr><td>' . shop_admin_h($row['code']) . '</td><td>' . shop_admin_h($row['amount']) . '</td><td>' . shop_admin_h($row['percent_off']) . '</td><td>' . shop_admin_h($row['min_basket']) . '</td><td>' . (int)$row['used_count'] . '</td><td>' . (int)$row['active'] . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'volume') {
				echo '<form method="post" class="shop-admin-form"><input type="hidden" name="shop_admin_action" value="save_volume" />';
				echo '<input name="name" placeholder="Name" /><input name="product_id" placeholder="Produkt-ID" /><input name="category_id" placeholder="Kategorie-ID" /><input name="min_qty" value="2" /><input name="amount" placeholder="Betrag" /><input name="percent_off" placeholder="Prozent" /><label><input type="checkbox" name="active" value="1" checked /> aktiv</label><button>Anlegen</button></form>';
				echo '<table><tr><th>Name</th><th>Produkt</th><th>Menge</th><th>%</th><th>Aktiv</th></tr>';
				foreach (shop_all("SELECT * FROM shop_volume_discounts WHERE shop_id=$shop_id ORDER BY id DESC") as $row) {
					echo '<tr><td>' . shop_admin_h($row['name']) . '</td><td>' . shop_admin_h($row['product_id']) . '</td><td>' . (int)$row['min_qty'] . '</td><td>' . shop_admin_h($row['percent_off']) . '</td><td>' . (int)$row['active'] . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'ads') {
				echo '<form method="post" class="shop-admin-form"><input type="hidden" name="shop_admin_action" value="save_ad" />';
				echo '<input name="placement" value="home" /><input name="title" placeholder="Titel" /><input name="body_text" placeholder="Text" /><input name="image_path" placeholder="Bild" /><input name="link_url" placeholder="Link" /><input name="starts_at" value="2026-01-01 00:00:00" /><input name="ends_at" value="2027-12-31 23:59:59" /><label><input type="checkbox" name="active" value="1" checked /> aktiv</label><button>Anlegen</button></form>';
				echo '<table><tr><th>Platz</th><th>Titel</th><th>Start</th><th>Ende</th><th>Aktiv</th></tr>';
				foreach (shop_all("SELECT * FROM shop_ads WHERE shop_id=$shop_id ORDER BY id DESC") as $row) {
					echo '<tr><td>' . shop_admin_h($row['placement']) . '</td><td>' . shop_admin_h($row['title']) . '</td><td>' . shop_admin_h($row['starts_at']) . '</td><td>' . shop_admin_h($row['ends_at']) . '</td><td>' . (int)$row['active'] . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'baskets') {
				echo '<table><tr><th>ID</th><th>Status</th><th>Gutschein</th><th>Aktualisiert</th><th>Artikel</th></tr>';
				foreach (shop_all("SELECT * FROM shop_baskets WHERE shop_id=$shop_id ORDER BY id DESC LIMIT 200") as $row) {
					$items = shop_all('SELECT p.name, i.qty FROM shop_basket_items i JOIN shop_products p ON p.id=i.product_id WHERE i.basket_id=' . (int)$row['id']);
					$bits = array();
					foreach ($items as $item) {
						$bits[] = $item['name'] . ' × ' . $item['qty'];
					}
					echo '<tr><td>' . (int)$row['id'] . '</td><td>' . shop_admin_h($row['status']) . '</td><td>' . shop_admin_h($row['voucher_code']) . '</td><td>' . shop_admin_h($row['updated']) . '</td><td>' . shop_admin_h(implode(', ', $bits)) . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'orders') {
				$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
				if ($order_id > 0) {
					$order = shop_one("SELECT * FROM shop_orders WHERE shop_id=$shop_id AND id=$order_id LIMIT 1");
					if (!$order) {
						echo '<p>Bestellung nicht gefunden.</p>';
					} else {
						$customer = !empty($order['customer_id']) ? shop_one('SELECT * FROM shop_customers WHERE id=' . (int)$order['customer_id'] . ' AND shop_id=' . $shop_id . ' LIMIT 1') : null;
						$address = shop_one("SELECT * FROM shop_order_addresses WHERE order_id=$order_id AND kind='shipping' LIMIT 1");
						$payment = shop_one('SELECT * FROM shop_payments WHERE order_id=' . $order_id . ' ORDER BY id DESC LIMIT 1');
						echo '<p><a href="/vorschau3/shop-admin/?screen=orders">Zurück zur Liste</a></p>';
						echo '<div class="shop-admin-detail">';
						echo '<h2>' . shop_admin_h($order['public_number']) . '</h2>';
						echo '<p>Status: ' . shop_admin_h($order['status']) . '<br />Datum: ' . shop_admin_h($order['created']) . '</p>';
						echo '<h3>Kunde</h3>';
						$customer_name = $customer ? trim($customer['firstname'] . ' ' . $customer['lastname']) : ($address ? $address['name'] : '');
						echo '<p>' . shop_admin_h($customer_name) . '<br />';
						echo 'E-Mail: ' . shop_admin_h($order['email'] !== '' ? $order['email'] : ($customer ? $customer['email'] : '')) . '<br />';
						echo 'Telefon: ' . shop_admin_h($order['phone'] !== '' ? $order['phone'] : ($customer ? $customer['phone'] : '')) . '</p>';
						if ($customer) {
							echo '<p><a href="/vorschau3/shop-admin/?screen=customers&amp;id=' . (int)$customer['id'] . '">Kundenkonto öffnen</a></p>';
						}
						echo '<h3>Lieferadresse</h3>';
						if ($address) {
							echo '<p>' . shop_admin_h($address['name']) . '<br />' . shop_admin_h($address['street']) . '<br />' . shop_admin_h($address['zip'] . ' ' . $address['city']) . '<br />' . shop_admin_h($address['country']) . '</p>';
						} else {
							echo '<p>Keine Adresse gespeichert.</p>';
						}
						echo '<h3>Artikel</h3><table><tr><th>Artikel</th><th>SKU</th><th>Menge</th><th>Preis</th><th>Summe</th></tr>';
						foreach (shop_all('SELECT * FROM shop_order_items WHERE order_id=' . $order_id . ' ORDER BY id') as $item) {
							echo '<tr><td>' . shop_admin_h($item['name']) . '</td><td>' . shop_admin_h($item['sku']) . '</td><td>' . (int)$item['qty'] . '</td><td>' . shop_admin_h($item['unit_price']) . '</td><td>' . shop_admin_h($item['line_total']) . '</td></tr>';
						}
						echo '</table>';
						echo '<h3>Zahlung und Summen</h3>';
						echo '<p>Zahlungsart: ' . shop_admin_h($order['payment_method']) . '<br />';
						echo 'Zahlungsstatus: ' . shop_admin_h($payment ? $payment['status'] : '') . '<br />';
						echo 'Gutschein: ' . shop_admin_h($order['voucher_code'] !== '' ? $order['voucher_code'] : '—') . '<br />';
						echo 'Warenwert: ' . shop_admin_h($order['subtotal']) . '<br />';
						echo 'Gutscheinrabatt: ' . shop_admin_h($order['voucher_discount']) . '<br />';
						echo 'Versand: ' . shop_admin_h($order['shipping']) . '<br />';
						echo 'Gesamt: ' . shop_admin_h($order['total'] . ' ' . $order['currency']) . '</p>';
						if ($order['status'] === 'pending_payment') {
							echo '<form method="post"><input type="hidden" name="shop_admin_action" value="mark_paid" /><input type="hidden" name="order_id" value="' . (int)$order['id'] . '" /><button>Testzahlung bestätigen</button></form>';
						}
						echo '</div>';
					}
				} else {
					echo '<table><tr><th>Nummer</th><th>Status</th><th>Summe</th><th>Datum</th><th></th></tr>';
					foreach (shop_all("SELECT * FROM shop_orders WHERE shop_id=$shop_id ORDER BY id DESC LIMIT 200") as $row) {
						echo '<tr><td><a href="/vorschau3/shop-admin/?screen=orders&amp;id=' . (int)$row['id'] . '">' . shop_admin_h($row['public_number']) . '</a></td><td>' . shop_admin_h($row['status']) . '</td><td>' . shop_admin_h($row['total']) . '</td><td>' . shop_admin_h($row['created']) . '</td><td>';
						echo '<a href="/vorschau3/shop-admin/?screen=orders&amp;id=' . (int)$row['id'] . '">Öffnen</a> ';
						if ($row['status'] === 'pending_payment') {
							echo '<form method="post"><input type="hidden" name="shop_admin_action" value="mark_paid" /><input type="hidden" name="order_id" value="' . (int)$row['id'] . '" /><button>Testzahlung bestätigen</button></form>';
						}
						echo '</td></tr>';
					}
					echo '</table>';
				}
			} elseif ($screen === 'customers') {
				$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
				if ($customer_id > 0) {
					$customer = shop_one("SELECT * FROM shop_customers WHERE shop_id=$shop_id AND id=$customer_id LIMIT 1");
					if (!$customer) {
						echo '<p>Kunde nicht gefunden.</p>';
					} else {
						echo '<p><a href="/vorschau3/shop-admin/?screen=customers">Zurück zur Liste</a></p>';
						echo '<div class="shop-admin-detail">';
						echo '<h2>' . shop_admin_h(trim($customer['firstname'] . ' ' . $customer['lastname'])) . '</h2>';
						echo '<p>E-Mail: ' . shop_admin_h($customer['email']) . '<br />Telefon: ' . shop_admin_h($customer['phone']) . '<br />Angelegt: ' . shop_admin_h($customer['created']) . '</p>';
						echo '<h3>Bestellungen</h3><table><tr><th>Nummer</th><th>Status</th><th>Summe</th><th>Datum</th></tr>';
						foreach (shop_all('SELECT * FROM shop_orders WHERE shop_id=' . $shop_id . ' AND customer_id=' . $customer_id . ' ORDER BY id DESC') as $order) {
							echo '<tr><td><a href="/vorschau3/shop-admin/?screen=orders&amp;id=' . (int)$order['id'] . '">' . shop_admin_h($order['public_number']) . '</a></td><td>' . shop_admin_h($order['status']) . '</td><td>' . shop_admin_h($order['total']) . '</td><td>' . shop_admin_h($order['created']) . '</td></tr>';
						}
						echo '</table></div>';
					}
				} else {
					echo '<table><tr><th>Name</th><th>E-Mail</th><th>Telefon</th><th>Angelegt</th><th>Bestellungen</th></tr>';
					foreach (shop_all("SELECT c.*, (SELECT COUNT(*) FROM shop_orders o WHERE o.customer_id=c.id AND o.shop_id=c.shop_id) AS order_count FROM shop_customers c WHERE c.shop_id=$shop_id ORDER BY c.id DESC LIMIT 500") as $row) {
						echo '<tr><td><a href="/vorschau3/shop-admin/?screen=customers&amp;id=' . (int)$row['id'] . '">' . shop_admin_h(trim($row['firstname'] . ' ' . $row['lastname'])) . '</a></td>';
						echo '<td>' . shop_admin_h($row['email']) . '</td><td>' . shop_admin_h($row['phone']) . '</td><td>' . shop_admin_h($row['created']) . '</td><td>' . (int)$row['order_count'] . '</td></tr>';
					}
					echo '</table>';
				}
			} elseif ($screen === 'payments') {
				echo '<table><tr><th>Bestellung</th><th>Intent</th><th>Betrag</th><th>Status</th></tr>';
				foreach (shop_all("SELECT p.*, o.public_number FROM shop_payments p JOIN shop_orders o ON o.id=p.order_id WHERE p.shop_id=$shop_id ORDER BY p.id DESC LIMIT 200") as $row) {
					echo '<tr><td>' . shop_admin_h($row['public_number']) . '</td><td>' . shop_admin_h($row['stripe_payment_intent_id']) . '</td><td>' . shop_admin_h($row['amount']) . '</td><td>' . shop_admin_h($row['status']) . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'shipments') {
				echo '<table><tr><th>Bestellung</th><th>Status</th><th>Sendung</th><th></th></tr>';
				foreach (shop_all("SELECT s.*, o.public_number FROM shop_shipments s JOIN shop_orders o ON o.id=s.order_id WHERE s.shop_id=$shop_id ORDER BY s.id DESC LIMIT 200") as $row) {
					echo '<tr><form method="post"><input type="hidden" name="shop_admin_action" value="save_tracking" /><input type="hidden" name="order_id" value="' . (int)$row['order_id'] . '" />';
					echo '<td>' . shop_admin_h($row['public_number']) . '</td><td>' . shop_admin_h($row['status']) . '</td><td><input name="tracking_number" value="' . shop_admin_h($row['tracking_number']) . '" /></td><td><button>Speichern</button></td></form></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'returns') {
				echo '<table><tr><th>Nummer</th><th>Bestellung</th><th>Status</th><th>Grund</th></tr>';
				foreach (shop_all("SELECT r.public_number, r.status, r.reason, o.public_number AS order_number FROM shop_returns r JOIN shop_orders o ON o.id=r.order_id WHERE r.shop_id=$shop_id ORDER BY r.id DESC LIMIT 200") as $row) {
					echo '<tr><td>' . shop_admin_h($row['public_number']) . '</td><td>' . shop_admin_h($row['order_number']) . '</td><td>' . shop_admin_h($row['status']) . '</td><td>' . shop_admin_h($row['reason']) . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'newsletter') {
				echo '<table><tr><th>E-Mail</th><th>Name</th><th>Status</th><th>Aktualisiert</th></tr>';
				foreach (shop_all("SELECT * FROM shop_newsletter_registrations WHERE shop_id=$shop_id ORDER BY id DESC LIMIT 500") as $row) {
					echo '<tr><td>' . shop_admin_h($row['email']) . '</td><td>' . shop_admin_h($row['name']) . '</td><td>' . shop_admin_h($row['status']) . '</td><td>' . shop_admin_h($row['updated']) . '</td></tr>';
				}
				echo '</table>';
			} elseif ($screen === 'settings') {
				echo '<form method="post" class="shop-admin-form"><input type="hidden" name="shop_admin_action" value="save_settings" />';
				echo '<label>Währung <input name="currency" value="' . shop_admin_h($shop['currency']) . '" /></label>';
				echo '<label>Versand AT <input name="shipping_at" value="' . shop_admin_h($shop['shipping_at']) . '" /></label>';
				echo '<label>Versand DE <input name="shipping_de" value="' . shop_admin_h($shop['shipping_de']) . '" /></label>';
				echo '<label>Frei AT ab <input name="free_shipping_at" value="' . shop_admin_h($shop['free_shipping_at']) . '" /></label>';
				echo '<label>Frei DE ab <input name="free_shipping_de" value="' . shop_admin_h($shop['free_shipping_de']) . '" /></label>';
				echo '<label>Stripe Publishable Key <input name="stripe_publishable_key" value="' . shop_admin_h($shop['stripe_publishable_key']) . '" /></label>';
				echo '<label>Stripe Account <input name="stripe_account_id" value="' . shop_admin_h($shop['stripe_account_id']) . '" /></label>';
				echo '<p>Stripe bleibt im Testmodus. Secret Keys gehören in die Umgebung, nicht in die Datenbank.</p>';
				echo '<button>Speichern</button></form>';
			}
			?>
		<?php } ?>
	</main>
<?php } ?>
</body>
</html>
