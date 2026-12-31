<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$store = shop_store();
$img = '/site_26_1/shop_media/liabgmocht/';
$home = isset($store['pages']['/']) ? $store['pages']['/'] : array();
$hero = !empty($store['hero']) ? $store['hero'] : '';
$featured = shop_products('', 'featured');
if (!$featured) {
	$featured = shop_products('schmuck');
}
$featured = array_slice($featured, 0, 6);
$boxes = array_slice(shop_products('geschenkeboxen'), 0, 4);
$articles = isset($store['articles']) && is_array($store['articles']) ? array_slice($store['articles'], 0, 3) : array();
?>
<section class="liab-home">
	<?php if ($hero) { ?>
		<div class="liab-hero">
			<img src="<?php echo shop_h($img . $hero); ?>" alt="Liabgmocht" />
			<div class="liab-hero-copy">
				<p class="liab-kicker">Schmuckmanufaktur</p>
				<h1>Mehr als nur Schmuck</h1>
				<p>Mit jedem handgefertigten Schmuckstück helfen Sie mit, das Leid der Straßenhunde zu lindern. Für jedes verkaufte Exemplar gehen 3 bis 5 Euro an eine Partnerorganisation.</p>
				<a class="shop-btn" href="<?php echo shop_h(shop_href('/unsere-mission.html')); ?>">Jetzt informieren</a>
			</div>
		</div>
	<?php } ?>

	<div class="liab-cats">
		<a href="<?php echo shop_h(shop_href('/schmuck.html')); ?>"><span>Schmuck</span></a>
		<a href="<?php echo shop_h(shop_href('/kleine-nettigkeiten.html')); ?>"><span>Kleine Nettigkeiten</span></a>
		<a href="<?php echo shop_h(shop_href('/geschenkeboxen.html')); ?>"><span>Geschenkeboxen</span></a>
		<a href="<?php echo shop_h(shop_href('/genussvolles.html')); ?>"><span>Genussvolles</span></a>
	</div>

	<section class="shop-teaser-row">
		<h2 class="shop-section-title">Ausgewählte Schmuckstücke</h2>
		<div class="shop-teaser-grid">
			<?php foreach ($featured as $product) { shop_product_card($product, false); } ?>
		</div>
		<p class="shop-more"><a class="shop-btn" href="<?php echo shop_h(shop_href('/schmuck.html')); ?>">Weitere Schmuckstücke entdecken</a></p>
	</section>

	<?php if ($boxes) { ?>
		<section class="shop-teaser-row">
			<h2 class="shop-section-title">Geschenkeboxen</h2>
			<div class="shop-teaser-grid">
				<?php foreach ($boxes as $product) { shop_product_card($product, false); } ?>
			</div>
			<p class="shop-more"><a class="shop-btn" href="<?php echo shop_h(shop_href('/geschenkeboxen.html')); ?>">Alle Geschenkeboxen</a></p>
		</section>
	<?php } ?>

	<?php if ($articles) { ?>
		<section class="liab-mag-teaser">
			<h2 class="shop-section-title">Neu im Magazin</h2>
			<div class="liab-mag-grid">
				<?php foreach ($articles as $article) {
					$cover = '';
					if (!empty($article['images'][0]['file'])) {
						$cover = $img . $article['images'][0]['file'];
					}
					?>
					<article>
						<?php if ($cover) { ?>
							<a href="<?php echo shop_h(shop_href('/magazin/' . $article['slug'] . '.html')); ?>">
								<img src="<?php echo shop_h($cover); ?>" alt="" />
							</a>
						<?php } ?>
						<h3><a href="<?php echo shop_h(shop_href('/magazin/' . $article['slug'] . '.html')); ?>"><?php echo shop_h($article['title']); ?></a></h3>
						<p><?php echo shop_h(isset($article['teaser']) ? $article['teaser'] : ''); ?></p>
					</article>
				<?php } ?>
			</div>
		</section>
	<?php } ?>
</section>
