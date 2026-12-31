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

if ($googleurl === '/home.html' || $googleurl === '/shop.html' && empty($_GET['kategorie'])) {
	if ($googleurl === '/home.html') {
		$page = 'home';
		$title = 'Liabgmocht Schmuckmanufaktur | Vorschau3';
	}
}
if ($googleurl === '/home.html') {
	$page = 'home';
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
	$title = shop_category_label('alle');
	if (!empty($store['pages'][$content_path]['heading'])) {
		$title = $store['pages'][$content_path]['heading'] . ' | Liabgmocht';
	}
} elseif (isset($category_map[$googleurl]) || $googleurl === '/shop.html') {
	$page = 'category';
	$category = isset($category_map[$googleurl]) ? $category_map[$googleurl] : 'alle';
	if (isset($_GET['kategorie']) && $_GET['kategorie'] !== '') {
		$category = (string)$_GET['kategorie'];
	}
	$title = shop_category_label($category) . ' | Liabgmocht';
} elseif (preg_match('#^/shop/([a-z0-9-]+)\\.html$#', $googleurl, $match)) {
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
<link rel="stylesheet" href="/site_26_1/css/liabgmocht.css" />
<script src="/site_26_1/css/shop.js" defer></script>
</head>
<body class="basislayout_body el-preview el-shop el-liab">
<div class="el-preview-banner">Vorschau3 der Liabgmocht-Schmuckmanufaktur. Die Live-Shops und die Magazin-Vorschau bleiben unverändert.</div>
<div class="el-page">
	<header class="el-header">
		<a class="el-wordmark" href="<?php echo shop_h($home_href); ?>">
			<?php if ($logo) { ?>
				<img src="<?php echo shop_h($logo); ?>" alt="Liabgmocht" />
			<?php } else { ?>
				Liabgmocht
			<?php } ?>
		</a>
		<nav class="el-nav" id="menu" aria-label="Shop">
			<button type="button" class="el-menu-toggle" id="el-menu-toggle" aria-controls="el-channel-list" aria-expanded="false">Menü</button>
			<ul class="el-channel-list" id="el-channel-list">
				<?php foreach ($nav as $item) { ?>
					<li class="el-channel<?php echo $item[2] ? ' is-active' : ''; ?>"><a href="<?php echo shop_h(shop_href($item[0])); ?>"><?php echo shop_h($item[1]); ?></a></li>
				<?php } ?>
			</ul>
		</nav>
		<div class="el-header-actions">
			<a class="el-icon-link" href="<?php echo shop_h(shop_href('/shop/konto.html')); ?>">Konto</a>
			<a class="el-icon-link" href="<?php echo shop_h(shop_href('/shop/warenkorb.html')); ?>">Warenkorb<?php if ($cart_count > 0) { ?><span class="shop-header-count"><?php echo (int)$cart_count; ?></span><?php } ?></a>
		</div>
	</header>

	<div class="basislayout_whereami_container el-breadcrumbs">
		<a href="<?php echo shop_h($home_href); ?>">Liabgmocht</a>
		<?php
		$crumb = '';
		if ($page === 'details' && shop_product($product_slug)) {
			$crumb = shop_product($product_slug)['name'];
		} elseif ($page === 'category') {
			$crumb = shop_category_label($category);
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
		} elseif ($page === 'magazin') {
			$crumb = 'Magazin';
		} elseif ($page === 'article' || $page === 'content') {
			$crumb = $title;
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
			if (!$elements) {
				echo '<p class="shop-empty">Diese Seite wurde nicht gefunden.</p>';
			}
			?>
		</main>
	</div>

	<footer class="basislayout_footer el-footer" id="footer1">
		<a class="kopf_fusszeile" href="<?php echo shop_h(shop_href('/ueber-uns.html')); ?>">Über uns</a>
		<span>·</span>
		<a class="kopf_fusszeile" href="<?php echo shop_h(shop_href('/unsere-mission.html')); ?>">Unsere Mission</a>
		<span>·</span>
		<a class="kopf_fusszeile" href="<?php echo shop_h(shop_href('/faq.html')); ?>">FAQ</a>
		<span>·</span>
		<a class="kopf_fusszeile" href="<?php echo shop_h(shop_href('/impressum.html')); ?>">Impressum</a>
		<span>·</span>
		<a class="kopf_fusszeile" href="<?php echo shop_h(shop_href('/agb.html')); ?>">AGB</a>
		<span>·</span>
		<a class="kopf_fusszeile" href="<?php echo shop_h(shop_href('/datenschutz.html')); ?>">Datenschutz</a>
		<span>·</span>
		<a class="kopf_fusszeile" href="<?php echo shop_h(shop_href('/widerrufsrecht.html')); ?>">Widerruf</a>
		<span>·</span>
		<a class="kopf_fusszeile" href="<?php echo shop_h(shop_href('/shop/bestellungen.html')); ?>">Bestellungen</a>
		<span>·</span>
		<span>Preise inkl. MwSt. zzgl. Versandkosten</span>
	</footer>
</div>
</body>
</html>
