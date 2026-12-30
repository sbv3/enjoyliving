<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$heading = shop_text(isset($texts) ? $texts : array(), 1, 'Aktionen');
$slides = shop_products('', 'promo');
if (!$slides) {
	$slides = shop_products();
}
?>
<section class="shop-carousel" data-shop-carousel>
	<p class="el-kicker"><?php echo shop_h($heading); ?></p>
	<div class="shop-carousel-track">
		<?php foreach ($slides as $index => $product) { ?>
			<article class="shop-carousel-slide<?php echo $index === 0 ? ' is-active' : ''; ?>">
				<a class="shop-carousel-image" href="<?php echo shop_h(shop_href('/shop/' . $product['slug'] . '.html')); ?>">
					<img src="<?php echo shop_h($product['image']); ?>" alt="<?php echo shop_h($product['name']); ?>" />
				</a>
				<div class="shop-carousel-copy">
					<p class="shop-carousel-kicker">Aktion</p>
					<h2><?php echo shop_h($product['name']); ?></h2>
					<p><?php echo shop_h($product['short']); ?></p>
					<p class="shop-price">
						<?php if (!empty($product['old_price'])) { ?>
							<span class="shop-price-old"><?php echo shop_h(shop_money($product['old_price'])); ?> *</span>
						<?php } ?>
						<span><?php echo shop_h(shop_money($product['price'])); ?> *</span>
					</p>
					<a class="shop-btn" href="<?php echo shop_h(shop_href('/shop/' . $product['slug'] . '.html')); ?>">Jetzt entdecken</a>
				</div>
			</article>
		<?php } ?>
	</div>
	<div class="shop-carousel-nav">
		<button type="button" class="shop-carousel-prev" aria-label="Vorherige Aktion">‹</button>
		<button type="button" class="shop-carousel-next" aria-label="Nächste Aktion">›</button>
	</div>
</section>
<?php
$featured = shop_products('', 'featured');
if ($featured) {
	?>
	<section class="shop-teaser-row">
		<h2 class="shop-section-title">Entdecke unsere Produktneuheiten</h2>
		<div class="shop-teaser-grid">
			<?php foreach (array_slice($featured, 0, 3) as $product) { shop_product_card($product, false); } ?>
		</div>
		<p class="shop-more"><a class="shop-btn" href="#shop-overview">Weitere Produkte entdecken</a></p>
	</section>
	<?php
}
