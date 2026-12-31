<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$store = shop_store();
$img = '/site_26_1/shop_media/liabgmocht/';
$hero = !empty($store['hero']) ? $store['hero'] : '';

function liab_home_products($slugs) {
	$list = array();
	foreach ($slugs as $slug) {
		$product = shop_product($slug);
		if ($product) {
			$list[] = $product;
		}
	}
	return $list;
}

$neuheiten = liab_home_products(array('mein-name-ist-hase-140', 'oh-frida-142', 'meister-lampe-141'));
$topseller = liab_home_products(array('it-s-gin-o-clock-26', 'this-is-me-79', 'audrey-70'));
$GLOBALS['el_liab_plain_cards'] = true;
$home_ad = function_exists('shop_active_ad') ? shop_active_ad('home') : null;
?>
<section class="liab-home">
	<?php if ($home_ad) { ?>
		<aside class="liab-ad">
			<?php if (!empty($home_ad['image_path'])) { ?>
				<img src="<?php echo shop_h($home_ad['image_path']); ?>" alt="" />
			<?php } ?>
			<strong><?php echo shop_h($home_ad['title']); ?></strong>
			<p><?php echo shop_h($home_ad['body_text']); ?></p>
			<?php if (!empty($home_ad['link_url'])) { ?>
				<a class="shop-btn" href="<?php echo shop_h($home_ad['link_url']); ?>">mehr erfahren</a>
			<?php } ?>
		</aside>
	<?php } ?>
	<?php if ($hero) { ?>
		<div class="liab-hero">
			<img src="<?php echo shop_h($img . $hero); ?>" alt="Liabgmocht Osterkollektion" />
			<div class="liab-hero-copy">
				<img class="liab-easter-script" src="/site_26_1/liab_media/happyeaster.jpg" alt="Unsere Oster-Kollektion Logo" />
				<p>Ostern steht vor der Tür!</p>
				<h1>Unsere Oster-Kollektion</h1>
				<p>Entdecken Sie jetzt unsere diesjährige Osterkollektion</p>
				<a class="shop-btn" href="<?php echo shop_h(shop_href('/schmuck/ostern.html')); ?>">jetzt entdecken</a>
			</div>
		</div>
	<?php } ?>

	<section class="liab-home-row">
		<h2>Entdecke unsere Produktneuheiten</h2>
		<div class="liab-home-grid">
			<?php foreach ($neuheiten as $product) { shop_product_card($product, false); } ?>
		</div>
		<p class="shop-more"><a class="shop-btn" href="<?php echo shop_h(shop_href('/schmuck.html')); ?>">Weitere Schmuckstücke entdecken</a></p>
	</section>

	<section class="liab-home-row">
		<h2>Unsere Topseller</h2>
		<div class="liab-home-grid">
			<?php foreach ($topseller as $product) { shop_product_card($product, false); } ?>
		</div>
		<p class="shop-more"><a class="shop-btn" href="<?php echo shop_h(shop_href('/schmuck.html')); ?>">Weitere Schmuckstücke entdecken</a></p>
	</section>
</section>
