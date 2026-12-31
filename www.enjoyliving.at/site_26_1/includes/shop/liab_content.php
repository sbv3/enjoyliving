<?php
require_once __DIR__ . '/shop_helpers.php';
$store = shop_store();
$path = isset($GLOBALS['el_liab_path']) ? (string)$GLOBALS['el_liab_path'] : '/';
$page = null;
if (!empty($store['pages']) && is_array($store['pages'])) {
	if (isset($store['pages'][$path])) {
		$page = $store['pages'][$path];
	}
}
if (!$page) {
	echo '<p class="shop-empty">Diese Seite wurde nicht gefunden.</p>';
	return;
}
$heading = !empty($page['heading']) ? $page['heading'] : $page['title'];
$text = isset($page['text']) ? (string)$page['text'] : '';
$img = '/site_26_1/shop_media/liabgmocht/';
?>
<article class="liab-content">
	<h1><?php echo shop_h($heading); ?></h1>
	<?php if (!empty($page['images']) && is_array($page['images'])) { ?>
		<div class="liab-content-images">
			<?php foreach (array_slice($page['images'], 0, 6) as $image) {
				if (empty($image['file'])) {
					continue;
				}
				?>
				<img src="<?php echo shop_h($img . $image['file']); ?>" alt="" />
			<?php } ?>
		</div>
	<?php } ?>
	<div class="liab-content-text">
		<?php
		foreach (preg_split("/\n{2,}/", $text) as $para) {
			$para = trim($para);
			if ($para === '' || $para === $heading) {
				continue;
			}
			echo '<p>' . shop_h($para) . '</p>';
		}
		?>
	</div>
</article>
