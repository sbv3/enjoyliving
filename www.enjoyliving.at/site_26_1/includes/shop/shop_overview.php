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
$query = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$products = shop_products($category === 'alle' && shop_is_liab() && $query === '' ? 'schmuck' : $category);
if ($query !== '') {
	$products = array_values(array_filter(shop_products('alle'), function ($product) use ($query) {
		$hay = strtolower($product['name'] . ' ' . $product['sku'] . ' ' . $product['description']);
		return strpos($hay, strtolower($query)) !== false;
	}));
}
if (shop_is_liab() && $sort === 'standard' && $query === '') {
	$products = shop_liab_listing_order($products, $category === 'alle' ? 'schmuck' : $category);
} else {
	$products = shop_sort_products($products, $sort);
}
$page_size = shop_is_liab() ? 12 : count($products);
$page_no = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$page_count = max(1, (int)ceil(count($products) / max(1, $page_size)));
if ($page_no > $page_count) {
	$page_no = $page_count;
}
$page_products = shop_is_liab() ? array_slice($products, ($page_no - 1) * $page_size, $page_size) : $products;
$action = isset($_SERVER['REQUEST_URI']) ? strtok((string)$_SERVER['REQUEST_URI'], '?') : shop_href('/shop.html');
?>
<section class="shop-overview" id="shop-overview">
	<div class="shop-toolbar">
		<div>
			<p class="el-kicker">Shop</p>
			<h1><?php echo shop_h($heading !== 'Produktübersicht' ? $heading : shop_category_label($category)); ?></h1>
		</div>
		<form class="shop-sort" method="get" action="<?php echo shop_h($action); ?>">
			<?php if ($query !== '') { ?>
				<input type="hidden" name="q" value="<?php echo shop_h($query); ?>" />
			<?php } ?>
			<?php if (!shop_is_liab() && $category !== 'alle') { ?>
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
	<?php if (!shop_is_liab()) { ?>
		<nav class="shop-cats" aria-label="Produktgruppen">
			<?php foreach (shop_overview_categories() as $cat) { ?>
				<a class="<?php echo $category === $cat ? 'is-active' : ''; ?>" href="<?php echo shop_h(shop_href('/shop.html' . ($cat === 'alle' ? '' : '?kategorie=' . $cat))); ?>"><?php echo shop_h(shop_category_label($cat)); ?></a>
			<?php } ?>
		</nav>
	<?php } ?>
	<?php if (!$page_products) { ?>
		<p class="shop-empty">Für diese Auswahl wurden keine Produkte gefunden.</p>
	<?php } else { ?>
		<div class="shop-grid">
			<?php foreach ($page_products as $product) { shop_product_card($product, false); } ?>
		</div>
		<?php if (shop_is_liab() && $page_count > 1) { ?>
			<nav class="liab-pager" aria-label="Seiten">
				<?php for ($i = 1; $i <= $page_count; $i++) {
					$href = $action . '?p=' . $i . ($sort !== 'standard' ? '&sortierung=' . rawurlencode($sort) : '') . ($query !== '' ? '&q=' . rawurlencode($query) : '');
					if ($i === $page_no) {
						echo '<span class="is-active">' . $i . '</span>';
					} else {
						echo '<a href="' . shop_h($href) . '">' . $i . '</a>';
					}
				} ?>
			</nav>
		<?php } ?>
	<?php } ?>
</section>
