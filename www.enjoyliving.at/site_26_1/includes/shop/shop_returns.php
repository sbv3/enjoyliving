<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$orders = shop_orders();
$returns = (shop_is_liab() && shop_backend_ready()) ? shop_backend_returns() : $_SESSION['el_shop_returns'];
$preselect = isset($_GET['bestellung']) ? (string)$_GET['bestellung'] : '';
$current = $preselect !== '' ? shop_order($preselect) : ($orders ? $orders[0] : null);
?>
<section class="shop-returns">
	<h1>Retouren</h1>
	<p>Verbraucherinnen und Verbraucher können den Vertrag binnen 14 Tagen ohne Angabe von Gründen widerrufen. Melden Sie die Rücksendung hier an.</p>

	<?php if (isset($_GET['fehler']) && $_GET['fehler'] === 'artikel') { ?>
		<p class="shop-notice">Bitte mindestens einen Artikel für die Retoure auswählen.</p>
	<?php } ?>
	<?php if ($returns) { ?>
		<div class="shop-panel">
			<h2>Ihre Retouren</h2>
			<?php foreach ($returns as $entry) { ?>
				<article class="shop-return-row">
					<strong><?php echo shop_h($entry['id']); ?></strong>
					<span>Bestellung <?php echo shop_h($entry['order_id']); ?></span>
					<span><?php echo shop_h($entry['status']); ?></span>
					<span><?php echo shop_h($entry['date']); ?></span>
				</article>
				<p class="shop-hint">
					<?php
					$names = array();
					foreach ($entry['items'] as $item) {
						$names[] = $item['product']['name'];
					}
					echo shop_h(implode(', ', $names));
					if ($entry['reason'] !== '') {
						echo ' · ' . shop_h($entry['reason']);
					}
					?>
				</p>
			<?php } ?>
		</div>
	<?php } ?>

	<?php if (!$orders) { ?>
		<p class="shop-empty">Für eine Retoure brauchen Sie eine Bestellung.</p>
	<?php } else { ?>
		<form method="post" action="<?php echo shop_h(shop_href('/shop/retouren.html')); ?>" class="shop-form shop-panel">
			<input type="hidden" name="shop_action" value="return_request" />
			<h2>Retoure anmelden</h2>
			<label>Bestellung
				<select name="order_id" onchange="window.location='<?php echo shop_h(shop_href('/shop/retouren.html')); ?>?bestellung=' + encodeURIComponent(this.value)">
					<?php foreach ($orders as $order) { ?>
						<option value="<?php echo shop_h($order['id']); ?>"<?php echo $current && $current['id'] === $order['id'] ? ' selected' : ''; ?>><?php echo shop_h($order['id'] . ' · ' . $order['date']); ?></option>
					<?php } ?>
				</select>
			</label>
			<?php if ($current) { ?>
				<fieldset>
					<legend>Artikel</legend>
					<?php foreach ($current['items'] as $item) { ?>
						<label class="shop-check">
							<input type="checkbox" name="items[]" value="<?php echo shop_h($item['product']['slug']); ?>" />
							<?php echo shop_h($item['product']['name'] . ' · ' . $item['qty'] . ' Stück'); ?>
						</label>
					<?php } ?>
				</fieldset>
			<?php } ?>
			<label>Grund
				<textarea name="reason" rows="4" placeholder="Optional, zum Beispiel Widerruf oder beschädigte Ware"></textarea>
			</label>
			<p class="shop-hint">Die Ware bitte unbenutzt und vollständig zurücksenden.<?php echo shop_is_liab() ? '' : ' Die Rücksendung wird in dieser Vorschau nur im Browser gespeichert.'; ?></p>
			<p class="shop-form-actions"><button type="submit" class="shop-btn shop-btn-dark">Retoure absenden</button></p>
		</form>
	<?php } ?>
</section>
