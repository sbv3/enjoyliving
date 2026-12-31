<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$slug = shop_text(isset($texts) ? $texts : array(), 1, '');
if ($slug === '' && isset($_GET['produkt'])) {
	$slug = (string)$_GET['produkt'];
}
if ($slug === '' && !empty($GLOBALS['el_shop_product_slug'])) {
	$slug = (string)$GLOBALS['el_shop_product_slug'];
}
$product = shop_product($slug);
if (!$product) {
	echo '<p class="shop-empty">Dieses Produkt wurde nicht gefunden.</p>';
	return;
}
$related = array();
if (shop_is_liab() && $product['slug'] === 'audrey-70') {
	foreach (array('ava-65', 'la-luna-71', 'amelie-103', 'chantal-104') as $related_slug) {
		$candidate = shop_product($related_slug);
		if ($candidate) {
			$related[] = $candidate;
		}
	}
}
if (!$related) {
	$pool = shop_products($product['category']);
	if (shop_is_liab()) {
		$pool = shop_liab_listing_order($pool, $product['category']);
	}
	foreach ($pool as $candidate) {
		if ($candidate['slug'] !== $product['slug']) {
			$related[] = $candidate;
		}
	}
}
$liab = shop_is_liab();
?>
<section class="shop-detail">
	<div class="shop-detail-top">
		<div class="shop-gallery">
			<div class="shop-gallery-main">
				<img id="shop-gallery-main" src="<?php echo shop_h($product['images'][0]); ?>" alt="<?php echo shop_h($product['name']); ?>" />
			</div>
			<?php if (count($product['images']) > 1) { ?>
				<div class="shop-gallery-thumbs">
					<?php foreach ($product['images'] as $index => $image) { ?>
						<button type="button" class="shop-thumb<?php echo $index === 0 ? ' is-active' : ''; ?>" data-shop-thumb="<?php echo shop_h($image); ?>">
							<img src="<?php echo shop_h($image); ?>" alt="" />
						</button>
					<?php } ?>
				</div>
			<?php } ?>
		</div>
		<div class="shop-buybox">
			<h1><?php echo shop_h($product['name']); ?></h1>
			<p class="shop-price shop-price-lg">
			<?php if (!empty($product['old_price']) && (float)$product['old_price'] > (float)$product['price']) { ?>
				<span class="shop-price-old"><?php echo shop_h(shop_money($product['old_price'])); ?> *</span>
			<?php } ?>
				<span><?php echo shop_h(shop_money($product['price'])); ?> *</span>
			</p>
			<p class="shop-vat">inkl. MwSt. zzgl. Versandkosten</p>
			<p class="shop-delivery"><?php echo shop_h($product['stock']); ?></p>
			<form class="shop-buyform" method="post" action="<?php echo shop_h(shop_href('/shop/' . $product['slug'] . '.html')); ?>">
				<input type="hidden" name="shop_action" value="add" />
				<input type="hidden" name="slug" value="<?php echo shop_h($product['slug']); ?>" />
				<label class="shop-qty-label" for="shop-qty"><?php echo $liab ? '' : 'Menge'; ?></label>
				<select id="shop-qty" name="qty">
					<?php for ($i = 1; $i <= 4; $i++) { ?>
						<option value="<?php echo $i; ?>"><?php echo $i; ?></option>
					<?php } ?>
				</select>
				<button type="submit" class="shop-btn<?php echo $liab ? '' : ' shop-btn-dark'; ?>">In den Warenkorb ›</button>
			</form>
			<p class="shop-detail-links">
				<?php if ($liab) { ?>
					<a href="<?php echo shop_h(shop_href('/shop/' . $product['slug'] . '.html')); ?>">⇄ Vergleichen</a>
					<a href="<?php echo shop_h(shop_href('/shop/konto.html')); ?>">♡ Merken</a>
					<a href="<?php echo shop_h(shop_href('/kontaktformular.html')); ?>">Fragen zum Artikel?</a>
					<a href="<?php echo shop_h(shop_href('/shop/' . $product['slug'] . '.html')); ?>">Bewerten</a>
				<?php } else { ?>
					<a href="<?php echo shop_h(shop_href('/shop/konto.html')); ?>">Fragen zum Artikel?</a>
				<?php } ?>
			</p>
			<?php if ($liab) { ?>
				<p class="liab-share"><span class="fb">f</span><span class="gp">G+</span><span class="tw">t</span><span class="mail">✉</span><span class="pi">p</span></p>
			<?php } ?>
			<p class="shop-sku">Artikel-Nr.: <?php echo shop_h($product['sku']); ?></p>
		</div>
	</div>

	<div class="shop-tabs">
		<div class="shop-tab-nav">
			<span class="is-active">Beschreibung</span>
			<?php if ($liab) { ?><span>Bewertungen 0</span><?php } ?>
		</div>
		<div class="shop-tab-body">
			<p><?php echo shop_h($product['description']); ?></p>
			<ul>
				<?php foreach ($product['details'] as $line) { ?>
					<li><?php echo shop_h($line); ?></li>
				<?php } ?>
			</ul>
		</div>
	</div>

	<?php if ($related) { ?>
		<div class="shop-tabs">
			<div class="shop-tab-nav">
				<span class="is-active">Ähnliche Artikel</span>
			</div>
			<div class="shop-related">
				<?php foreach (array_slice($related, 0, 4) as $item) { shop_product_card($item, true); } ?>
			</div>
		</div>
	<?php } ?>
</section>
