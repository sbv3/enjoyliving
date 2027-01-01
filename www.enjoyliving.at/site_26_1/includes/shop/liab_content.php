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
	<?php if ($path === '/newsletter') { ?>
		<?php if (isset($_GET['status']) && $_GET['status'] === 'angemeldet') { ?>
			<p class="shop-notice">Ihre Newsletter-Anmeldung ist gespeichert.</p>
		<?php } elseif (isset($_GET['status']) && $_GET['status'] === 'abgemeldet') { ?>
			<p class="shop-notice">Ihre Newsletter-Abmeldung ist gespeichert.</p>
		<?php } ?>
		<form method="post" action="<?php echo shop_h(shop_href('/newsletter.html')); ?>" class="shop-form liab-newsletter">
			<input type="hidden" name="shop_action" value="newsletter_subscribe" />
			<label>Name <input type="text" name="name" /></label>
			<label>E-Mail <input type="email" name="email" required /></label>
			<button type="submit" class="shop-btn">Newsletter abonnieren</button>
		</form>
		<form method="post" action="<?php echo shop_h(shop_href('/newsletter.html')); ?>" class="shop-form liab-newsletter">
			<input type="hidden" name="shop_action" value="newsletter_unsubscribe" />
			<label>E-Mail abmelden <input type="email" name="email" required /></label>
			<button type="submit" class="shop-btn">Abmelden</button>
		</form>
	<?php } ?>
</article>
