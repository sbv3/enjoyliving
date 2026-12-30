<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$heading = shop_text(isset($texts) ? $texts : array(), 1, 'Produktübersicht');
$category = shop_text(isset($texts) ? $texts : array(), 2, '');
if ($category === '' && isset($_GET['kategorie'])) {
	$category = (string)$_GET['kategorie'];
}
if ($category === '') {
	$category = 'alle';
}
$sort = isset($_GET['sortierung']) ? (string)$_GET['sortierung'] : 'standard';
$products = shop_sort_products(shop_products($category), $sort);
?>
<section class="shop-overview" id="shop-overview">
	<div class="shop-toolbar">
		<div>
			<p class="el-kicker">Shop</p>
			<h1><?php echo shop_h($heading !== 'Produktübersicht' ? $heading : shop_category_label($category)); ?></h1>
		</div>
		<form class="shop-sort" method="get" action="<?php echo shop_h(shop_href('/shop.html')); ?>">
			<?php if ($category !== 'alle') { ?>
				<input type="hidden" name="kategorie" value="<?php echo shop_h($category); ?>" />
			<?php } ?>
			<label for="shop-sort">Sortierung:</label>
			<select id="shop-sort" name="sortierung" onchange="this.form.submit()">
				<option value="standard"<?php echo $sort === 'standard' ? ' selected' : ''; ?>>Erscheinungsdatum</option>
				<option value="preis-auf"<?php echo $sort === 'preis-auf' ? ' selected' : ''; ?>>Niedrigster Preis</option>
				<option value="preis-ab"<?php echo $sort === 'preis-ab' ? ' selected' : ''; ?>>Höchster Preis</option>
				<option value="name"<?php echo $sort === 'name' ? ' selected' : ''; ?>>Artikelbezeichnung</option>
			</select>
		</form>
	</div>
	<nav class="shop-cats" aria-label="Produktgruppen">
		<?php foreach (array('alle', 'pflege', 'genuss', 'bewegung', 'geschenke') as $cat) { ?>
			<a class="<?php echo $category === $cat ? 'is-active' : ''; ?>" href="<?php echo shop_h(shop_href('/shop.html' . ($cat === 'alle' ? '' : '?kategorie=' . $cat))); ?>"><?php echo shop_h(shop_category_label($cat)); ?></a>
		<?php } ?>
	</nav>
	<?php if (!$products) { ?>
		<p class="shop-empty">Für diese Auswahl wurden keine Produkte gefunden.</p>
	<?php } else { ?>
		<div class="shop-grid">
			<?php foreach ($products as $product) { shop_product_card($product, false); } ?>
		</div>
	<?php } ?>
</section>
