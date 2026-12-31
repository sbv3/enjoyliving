<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
define('EL_PREVIEW', true);
define('EL_SHOP_BASE', '/vorschau3');
define('EL_SHOP_CATALOG', __DIR__ . '/data/liabgmocht_catalog.json');
session_start();
$_SERVER['DOCUMENT_ROOT'] = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/';

require_once __DIR__ . '/includes/shop/shop_helpers.php';
shop_boot();
shop_handle_request();

$googleurl = '/home.html';
if (isset($_GET['googleurl']) && $_GET['googleurl'] !== '') {
	$googleurl = $_GET['googleurl'];
} elseif (isset($_SERVER['REQUEST_URI'])) {
	$googleurl = $_SERVER['REQUEST_URI'];
	if (($q = strpos($googleurl, '?')) !== false) {
		$googleurl = substr($googleurl, 0, $q);
	}
}
if (strpos($googleurl, '/vorschau3/') === 0) {
	$googleurl = substr($googleurl, strlen('/vorschau3'));
}
if ($googleurl === '' || $googleurl === '/' || $googleurl === '/vorschau3' || $googleurl === '/vorschau3/') {
	$googleurl = '/home.html';
}
$googleurl = '/' . ltrim($googleurl, '/');
if (substr($googleurl, -1) === '/' && $googleurl !== '/') {
	$googleurl = rtrim($googleurl, '/') . '.html';
}

$store = shop_store();
$page = 'home';
$title = 'Liabgmocht | EnjoyLiving Vorschau3';
$product_slug = '';
$category = 'alle';
$content_path = '';
$article_slug = '';

$content_map = array(
	'/ueber-uns.html' => '/ueber-uns',
	'/unsere-mission.html' => '/unsere-mission',
	'/unsere-gemeinnuetzigen-partner.html' => '/unsere-gemeinnuetzigen-partner',
	'/faq.html' => '/faq',
	'/impressum.html' => '/impressum',
	'/agb.html' => '/agb',
	'/datenschutz.html' => '/datenschutz',
	'/widerrufsrecht.html' => '/widerrufsrecht',
	'/widerrufserklaerung.html' => '/widerrufserklaerung',
	'/kontaktformular.html' => '/kontaktformular',
	'/newsletter.html' => '/newsletter',
);

$category_map = array(
	'/shop.html' => 'alle',
	'/schmuck.html' => 'schmuck',
	'/schmuck/ostern.html' => 'ostern',
	'/schmuck/halsketten.html' => 'halsketten',
	'/schmuck/weihnachten.html' => 'weihnachten',
	'/schmuck/alle-anzeigen.html' => 'schmuck',
	'/schmuck/standard.html' => 'standard',
	'/schmuck/statement.html' => 'statement',
	'/schmuck/vintage.html' => 'vintage',
	'/schmuck/herzklopfen.html' => 'herzklopfen',
	'/schmuck/farbenfroh.html' => 'farbenfroh',
	'/schmuck/1001-nacht.html' => '1001-nacht',
	'/schmuck/bestseller.html' => 'bestseller',
	'/kleine-nettigkeiten.html' => 'kleine-nettigkeiten',
	'/geschenkeboxen.html' => 'geschenkeboxen',
	'/genussvolles.html' => 'genussvolles',
);

if ($googleurl === '/home.html') {
	$page = 'home';
	$title = 'Liabgmocht Schmuckmanufaktur | Vorschau3';
} elseif ($googleurl === '/shop/warenkorb.html') {
	$page = 'basket';
	$title = 'Warenkorb | Liabgmocht';
} elseif ($googleurl === '/shop/kasse.html') {
	$page = 'checkout';
	$title = 'Kasse | Liabgmocht';
} elseif ($googleurl === '/shop/bestellungen.html') {
	$page = 'orders';
	$title = 'Bestellungen | Liabgmocht';
} elseif ($googleurl === '/shop/retouren.html') {
	$page = 'returns';
	$title = 'Retouren | Liabgmocht';
} elseif ($googleurl === '/shop/konto.html') {
	$page = 'account';
	$title = 'Konto | Liabgmocht';
} elseif ($googleurl === '/magazin.html') {
	$page = 'magazin';
	$title = 'Magazin | Liabgmocht';
} elseif (preg_match('#^/magazin/([a-z0-9-]+)\\.html$#', $googleurl, $match)) {
	$page = 'article';
	$article_slug = $match[1];
	$title = 'Magazin | Liabgmocht';
	foreach ((isset($store['articles']) ? $store['articles'] : array()) as $article) {
		if ($article['slug'] === $article_slug) {
			$title = $article['title'] . ' | Liabgmocht';
			break;
		}
	}
} elseif (isset($content_map[$googleurl])) {
	$page = 'content';
	$content_path = $content_map[$googleurl];
	$title = 'Liabgmocht';
	if (!empty($store['pages'][$content_path]['heading'])) {
		$title = $store['pages'][$content_path]['heading'] . ' | Liabgmocht';
	}
} elseif (isset($category_map[$googleurl]) || $googleurl === '/shop.html' || (isset($_GET['q']) && $_GET['q'] !== '')) {
	$page = 'category';
	$category = isset($category_map[$googleurl]) ? $category_map[$googleurl] : 'alle';
	if (isset($_GET['kategorie']) && $_GET['kategorie'] !== '') {
		$category = (string)$_GET['kategorie'];
	}
	if (isset($_GET['q']) && trim((string)$_GET['q']) !== '') {
		$category = 'alle';
		$title = 'Suche | Liabgmocht';
	} else {
		$title = shop_category_label($category) . ' | Liabgmocht';
	}
} elseif (preg_match('#^/shop/([a-z0-9.-]+)\\.html$#', $googleurl, $match)) {
	$page = 'details';
	$product_slug = $match[1];
	$product = shop_product($product_slug);
	$title = ($product ? $product['name'] : 'Produkt') . ' | Liabgmocht';
} elseif (preg_match('#^/unsere-produzenten/([a-z0-9-]+)\\.html$#', $googleurl, $match)) {
	$page = 'content';
	$content_path = '/unsere-produzenten/' . $match[1];
	$title = 'Produzenten | Liabgmocht';
}

$elements = array();
if ($page === 'home') {
	$elements[] = array('snippet' => 'includes/shop/liab_home.php', 'texts' => array(''));
} elseif ($page === 'category') {
	$elements[] = array('snippet' => 'includes/shop/shop_overview.php', 'texts' => array('', shop_category_label($category), $category));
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
} elseif ($page === 'content') {
	$GLOBALS['el_liab_path'] = $content_path;
	$elements[] = array('snippet' => 'includes/shop/liab_content.php', 'texts' => array(''));
} elseif ($page === 'magazin' || $page === 'article') {
	$GLOBALS['el_liab_article'] = $article_slug;
	$elements[] = array('snippet' => 'includes/shop/liab_magazin.php', 'texts' => array(''));
}

$cart_count = shop_cart_count();
$home_href = shop_href('/home.html');
$logo = !empty($store['logo']) ? '/site_26_1/shop_media/liabgmocht/' . $store['logo'] : '';
$nav = array(
	array('/schmuck.html', 'Schmuck', $category === 'schmuck' || strpos($googleurl, '/schmuck') === 0),
	array('/kleine-nettigkeiten.html', 'Kleine Nettigkeiten', $category === 'kleine-nettigkeiten'),
	array('/geschenkeboxen.html', 'Geschenkeboxen', $category === 'geschenkeboxen'),
	array('/genussvolles.html', 'Genussvolles', $category === 'genussvolles'),
	array('/magazin.html', 'Magazin', $page === 'magazin' || $page === 'article'),
);
$search_q = isset($_GET['q']) ? (string)$_GET['q'] : '';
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
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="/site_26_1/css/liabgmocht.css" />
<script src="/site_26_1/css/liabgmocht.js" defer></script>
</head>
<body class="el-liab el-liab-<?php echo shop_h($page); ?>">
<div class="el-preview-banner">Vorschau3 · noindex</div>
<header class="liab-header">
	<div class="liab-header-tools">
		<form class="liab-search liab-search-phone" method="get" action="<?php echo shop_h(shop_href('/shop.html')); ?>">
			<input type="search" name="q" value="<?php echo shop_h($search_q); ?>" placeholder="Suchbegriff..." aria-label="Suchbegriff" />
			<button type="submit" aria-label="Suchen">⌕</button>
		</form>
		<div class="liab-icons">
			<button type="button" class="liab-menu-toggle" id="el-menu-toggle" aria-controls="menu" aria-expanded="false">
				<span></span><span></span><span></span>
				<em>Menü</em>
			</button>
			<button type="button" class="liab-icon liab-search-toggle" id="liab-search-toggle" aria-label="Suche"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M16 16.5 L21 21.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></button>
			<a class="liab-icon liab-icon-account" href="<?php echo shop_h(shop_href('/shop/konto.html')); ?>" aria-label="Mein Konto"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M5.5 19c1.2-3.2 3.4-4.8 6.5-4.8S17.3 15.8 18.5 19" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><span class="liab-icon-label">Mein Konto</span></a>
			<a class="liab-icon liab-icon-wish" href="<?php echo shop_h(shop_href('/shop/konto.html')); ?>" aria-label="Merkzettel"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-7-9.2C5 8 6.8 6.4 9 6.4c1.3 0 2.4.6 3 1.6.6-1 1.7-1.6 3-1.6 2.2 0 4 1.6 4 4.4C19 15.6 12 20 12 20z" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><span class="liab-icon-label">Merkzettel</span></a>
			<a class="liab-icon liab-cart" href="<?php echo shop_h(shop_href('/shop/warenkorb.html')); ?>" aria-label="Warenkorb"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8h12l-1 11H7L6 8z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9 8V7a3 3 0 0 1 6 0v1" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><span class="liab-icon-label">Warenkorb</span><?php if ($cart_count > 0) { ?><span class="shop-header-count"><?php echo (int)$cart_count; ?></span><?php } ?></a>
		</div>
	</div>
	<a class="liab-logo" href="<?php echo shop_h($home_href); ?>">
		<?php if ($logo) { ?>
			<img src="<?php echo shop_h($logo); ?>" alt="Liabgmocht" />
		<?php } else { ?>
			Liabgmocht
		<?php } ?>
	</a>
	<nav class="liab-nav" id="menu" aria-label="Shop">
		<div class="liab-drawer-head">
			<strong>Kategorien</strong>
			<button type="button" class="liab-drawer-close" id="liab-menu-close" aria-label="Menü schließen">×</button>
		</div>
		<ul>
			<?php foreach ($nav as $item) { ?>
				<li class="<?php echo $item[2] ? 'is-active' : ''; ?>"><a href="<?php echo shop_h(shop_href($item[0])); ?>"><?php echo shop_h($item[1]); ?></a></li>
			<?php } ?>
		</ul>
	</nav>
	<form class="liab-search liab-search-desktop" id="liab-search-desktop" method="get" action="<?php echo shop_h(shop_href('/shop.html')); ?>" hidden>
		<input type="search" name="q" value="<?php echo shop_h($search_q); ?>" placeholder="Suchbegriff..." aria-label="Suchbegriff" />
		<button type="submit">Suchen</button>
	</form>
</header>
<div class="liab-backdrop" id="liab-backdrop" hidden></div>

<main class="liab-main" id="contentcontainer2">
	<?php
	foreach ($elements as $element) {
		$texts = $element['texts'];
		include __DIR__ . '/' . $element['snippet'];
	}
	if (!$elements) {
		echo '<p class="shop-empty">Diese Seite wurde nicht gefunden.</p>';
	}
	?>
</main>

<footer class="liab-footer">
	<div class="liab-footer-grid">
		<section class="liab-foot-col">
			<button type="button" class="liab-foot-toggle">Service <span>+</span></button>
			<h2>Service</h2>
			<ul>
				<li><a href="<?php echo shop_h(shop_href('/newsletter.html')); ?>">Newsletter</a></li>
				<li><a href="<?php echo shop_h(shop_href('/kontaktformular.html')); ?>">Kontakt</a></li>
				<li><a href="<?php echo shop_h(shop_href('/widerrufsrecht.html')); ?>">Widerrufsrecht</a></li>
				<li><a href="<?php echo shop_h(shop_href('/datenschutz.html')); ?>">Datenschutz</a></li>
				<li><a href="<?php echo shop_h(shop_href('/widerrufserklaerung.html')); ?>">Widerrufserklärung</a></li>
				<li><a href="<?php echo shop_h(shop_href('/agb.html')); ?>">AGB</a></li>
				<li><a href="<?php echo shop_h(shop_href('/impressum.html')); ?>">Impressum</a></li>
			</ul>
		</section>
		<section class="liab-foot-col">
			<button type="button" class="liab-foot-toggle">Informationen <span>+</span></button>
			<h2>Informationen</h2>
			<ul>
				<li><a href="<?php echo shop_h(shop_href('/ueber-uns.html')); ?>">Über uns</a></li>
				<li><a href="<?php echo shop_h(shop_href('/unsere-mission.html')); ?>">Unsere Mission</a></li>
				<li><a href="<?php echo shop_h(shop_href('/unsere-gemeinnuetzigen-partner.html')); ?>">Unsere gemeinnützigen Partner</a></li>
				<li><a href="<?php echo shop_h(shop_href('/faq.html')); ?>">FAQ</a></li>
			</ul>
		</section>
		<section class="liab-foot-col liab-foot-contact">
			<button type="button" class="liab-foot-toggle">Wir sind für Sie da <span>+</span></button>
			<h2>Wir sind für Sie da</h2>
			<p>Sie haben eine Frage zu einem Produkt oder Ihrer Bestellung? Rufen Sie uns an!</p>
			<p>Unter <a href="tel:+436766553301">+43 676 655 3301</a> sind wir für Sie von Mo-Fr, 9:00-17:00 erreichbar.</p>
		</section>
		<section class="liab-foot-col">
			<button type="button" class="liab-foot-toggle">Sie finden uns auch bei <span>+</span></button>
			<h2>Sie finden uns auch bei</h2>
			<p class="liab-social">
				<a class="liab-social-fb" href="https://www.facebook.com/liabgmocht" title="Facebook" rel="noopener noreferrer"><span>Facebook</span></a>
				<a class="liab-social-ig" href="https://www.instagram.com/liabgmocht/" title="Instagram" rel="noopener noreferrer"><span>Instagram</span></a>
			</p>
		</section>
		<section class="liab-foot-col">
			<button type="button" class="liab-foot-toggle">Unsere Zahlungsarten <span>+</span></button>
			<h2>Unsere Zahlungsarten</h2>
			<p class="liab-pay">
				<img src="/site_26_1/liab_media/pay-mastercard.svg" alt="Mastercard" />
				<img src="/site_26_1/liab_media/pay-sofort.svg" alt="Sofortüberweisung" />
				<img src="/site_26_1/liab_media/pay-visa.svg" alt="VISA" />
				<img src="/site_26_1/liab_media/pay-vorkasse.svg" alt="Vorkasse" />
			</p>
		</section>
		<section class="liab-foot-col">
			<button type="button" class="liab-foot-toggle">Wir versenden mit: <span>+</span></button>
			<h2>Wir versenden mit:</h2>
			<p class="liab-ship"><img src="/site_26_1/liab_media/ship-dpd.svg" alt="DPD" /></p>
		</section>
	</div>
	<div class="liab-copy">
		<p>* Alle Preise inkl. gesetzl. Mehrwertsteuer zzgl. Versandkosten, wenn nicht anders beschrieben</p>
		<p>© 2026 Liabgmocht | Virag KG · All Rights Reserved. Design by TC-Innovations GmbH</p>
	</div>
</footer>
</body>
</html>
