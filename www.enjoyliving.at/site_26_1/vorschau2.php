<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
define('EL_PREVIEW', true);
define('EL_SHOP_BASE', '/vorschau2');
session_start();
$_SERVER['DOCUMENT_ROOT'] = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/';

require_once __DIR__ . '/includes/shop/shop_helpers.php';
shop_boot();
shop_handle_request();

$googleurl = '/shop.html';
if (isset($_GET['googleurl']) && $_GET['googleurl'] !== '') {
	$googleurl = $_GET['googleurl'];
} elseif (isset($_SERVER['REQUEST_URI'])) {
	$googleurl = $_SERVER['REQUEST_URI'];
	if (($q = strpos($googleurl, '?')) !== false) {
		$googleurl = substr($googleurl, 0, $q);
	}
}
if (strpos($googleurl, '/vorschau2/') === 0) {
	$googleurl = substr($googleurl, strlen('/vorschau2'));
}
if ($googleurl === '' || $googleurl === '/' || $googleurl === '/vorschau2' || $googleurl === '/vorschau2/') {
	$googleurl = '/shop.html';
}

$page = 'home';
$title = 'Shop | EnjoyLiving Vorschau2';
$product_slug = '';
if ($googleurl === '/shop.html' || $googleurl === '/shop/' || $googleurl === '/shop') {
	$page = 'home';
	$title = 'Shop | EnjoyLiving';
} elseif ($googleurl === '/shop/warenkorb.html') {
	$page = 'basket';
	$title = 'Warenkorb | EnjoyLiving';
} elseif ($googleurl === '/shop/kasse.html') {
	$page = 'checkout';
	$title = 'Kasse | EnjoyLiving';
} elseif ($googleurl === '/shop/bestellungen.html') {
	$page = 'orders';
	$title = 'Bestellungen | EnjoyLiving';
} elseif ($googleurl === '/shop/retouren.html') {
	$page = 'returns';
	$title = 'Retouren | EnjoyLiving';
} elseif ($googleurl === '/shop/konto.html') {
	$page = 'account';
	$title = 'Konto | EnjoyLiving';
} elseif (preg_match('#^/shop/([a-z0-9-]+)\\.html$#', $googleurl, $match)) {
	$page = 'details';
	$product_slug = $match[1];
	$product = shop_product($product_slug);
	$title = ($product ? $product['name'] : 'Produkt') . ' | EnjoyLiving';
}

$elements = array();
if ($page === 'home') {
	$elements[] = array('snippet' => 'includes/shop/shop_carousel.php', 'texts' => array('', 'Aktionen'));
	$elements[] = array('snippet' => 'includes/shop/shop_overview.php', 'texts' => array('', 'Produktübersicht', isset($_GET['kategorie']) ? (string)$_GET['kategorie'] : 'alle'));
} elseif ($page === 'details') {
	$GLOBALS['el_shop_product_slug'] = $product_slug;
	$elements[] = array('snippet' => 'includes/shop/shop_details.php', 'texts' => array('', $product_slug));
} elseif ($page === 'basket') {
	$elements[] = array('snippet' => 'includes/shop/shop_basket.php', 'texts' => array(''));
} elseif ($page === 'checkout') {
	$elements[] = array('snippet' => 'includes/shop/shop_checkout.php', 'texts' => array(''));
} elseif ($page === 'orders') {
	$elements[] = array('snippet' => 'includes/shop/shop_orders.php', 'texts' => array(''));
} elseif ($page === 'returns') {
	$elements[] = array('snippet' => 'includes/shop/shop_returns.php', 'texts' => array(''));
} elseif ($page === 'account') {
	$elements[] = array('snippet' => 'includes/shop/shop_account.php', 'texts' => array(''));
}

$cart_count = shop_cart_count();
$home_href = shop_href('/shop.html');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="robots" content="noindex, nofollow" />
<title><?php echo shop_h($title); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,650&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="/site_26_1/css/magazine.css" />
<link rel="stylesheet" href="/site_26_1/css/shop.css" />
<script src="/site_26_1/css/shop.js" defer></script>
</head>
<body class="basislayout_body el-preview el-shop">
<div class="el-preview-banner">Vorschau2 des Shop-Layouts. Die Live-Seite und die Magazin-Vorschau bleiben unverändert.</div>
<div class="el-page">
	<header class="el-header">
		<a class="el-wordmark" href="<?php echo shop_h($home_href); ?>">EnjoyLiving</a>
		<nav class="el-nav" id="menu" aria-label="Shop">
			<button type="button" class="el-menu-toggle" id="el-menu-toggle" aria-controls="el-channel-list" aria-expanded="false">Menü</button>
			<ul class="el-channel-list" id="el-channel-list">
				<li class="el-channel<?php echo $page === 'home' || $page === 'details' ? ' is-active' : ''; ?>"><a href="<?php echo shop_h(shop_href('/shop.html')); ?>">Shop</a></li>
				<li class="el-channel"><a href="<?php echo shop_h(shop_href('/shop.html?kategorie=pflege')); ?>">Pflege</a></li>
				<li class="el-channel"><a href="<?php echo shop_h(shop_href('/shop.html?kategorie=genuss')); ?>">Tee &amp; Genuss</a></li>
				<li class="el-channel"><a href="<?php echo shop_h(shop_href('/shop.html?kategorie=bewegung')); ?>">Bewegung</a></li>
				<li class="el-channel"><a href="<?php echo shop_h(shop_href('/shop.html?kategorie=geschenke')); ?>">Geschenke</a></li>
				<li class="el-channel<?php echo $page === 'orders' ? ' is-active' : ''; ?>"><a href="<?php echo shop_h(shop_href('/shop/bestellungen.html')); ?>">Bestellungen</a></li>
				<li class="el-channel<?php echo $page === 'returns' ? ' is-active' : ''; ?>"><a href="<?php echo shop_h(shop_href('/shop/retouren.html')); ?>">Retouren</a></li>
			</ul>
		</nav>
		<div class="el-header-actions">
			<a class="el-icon-link" href="<?php echo shop_h(shop_href('/shop/konto.html')); ?>">Konto</a>
			<a class="el-icon-link" href="<?php echo shop_h(shop_href('/shop/warenkorb.html')); ?>">Warenkorb<?php if ($cart_count > 0) { ?><span class="shop-header-count"><?php echo (int)$cart_count; ?></span><?php } ?></a>
		</div>
	</header>

	<div class="basislayout_whereami_container el-breadcrumbs">
		<a href="<?php echo shop_h($home_href); ?>">Shop</a>
		<?php
		$crumb = '';
		if ($page === 'details' && shop_product($product_slug)) {
			$crumb = shop_product($product_slug)['name'];
		} elseif ($page === 'basket') {
			$crumb = 'Warenkorb';
		} elseif ($page === 'checkout') {
			$crumb = 'Kasse';
		} elseif ($page === 'orders') {
			$crumb = 'Bestellungen';
		} elseif ($page === 'returns') {
			$crumb = 'Retouren';
		} elseif ($page === 'account') {
			$crumb = 'Konto';
		}
		if ($crumb !== '') {
			echo '<span class="el-crumb-sep">/</span><span>' . shop_h($crumb) . '</span>';
		}
		?>
	</div>

	<div class="el-layout el-shop-layout">
		<main class="basislayout_contentcontainer1 el-main el-shop-main" id="contentcontainer2">
			<?php
			$counter = 0;
			foreach ($elements as $index => $element) {
				$texts = $element['texts'];
				$texts_style = array('');
				$imgs = array('');
				$menus = array('');
				$elem_id = $index + 1;
				if ($counter === 0) {
					echo "<div id='outsidebox_$elem_id' class='content_v1'>";
					$counter = 1;
				}
				echo '<div class="content_v1_elements">';
				include __DIR__ . '/' . $element['snippet'];
				echo '</div>';
			}
			if ($counter > 0) {
				echo '</div>';
			}
			?>
		</main>
	</div>

	<footer class="basislayout_footer el-footer" id="footer1">
		<a class="kopf_fusszeile" href="<?php echo shop_h(shop_href('/shop.html')); ?>">Shop</a>
		<span>·</span>
		<a class="kopf_fusszeile" href="/vorschau/home.html">Magazin</a>
		<span>·</span>
		<span>Preise inkl. MwSt. zzgl. Versandkosten</span>
	</footer>
</div>
</body>
</html>
