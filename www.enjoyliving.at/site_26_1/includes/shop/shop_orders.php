<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$orders = shop_orders();
$selected_id = isset($_GET['bestellung']) ? (string)$_GET['bestellung'] : '';
$selected = $selected_id !== '' ? shop_order($selected_id) : null;
if (!$selected && $orders) {
	$selected = $orders[0];
}
?>
<section class="shop-orders">
	<h1>Bestellungen</h1>
	<p>Hier sehen Sie Bestellungen, Versandstand und die zugehörige Rechnung.</p>
	<?php if (!$orders) { ?>
		<p class="shop-empty">Es liegen noch keine Bestellungen vor.</p>
	<?php } else { ?>
		<div class="shop-order-list">
			<?php foreach ($orders as $order) { ?>
				<a class="shop-order-row<?php echo $selected && $selected['id'] === $order['id'] ? ' is-active' : ''; ?>" href="<?php echo shop_h(shop_href('/shop/bestellungen.html?bestellung=' . rawurlencode($order['id']))); ?>">
					<strong><?php echo shop_h($order['id']); ?></strong>
					<span><?php echo shop_h($order['date']); ?></span>
					<span><?php echo shop_h($order['status']); ?></span>
					<span><?php echo shop_h(shop_money($order['total'])); ?></span>
				</a>
			<?php } ?>
		</div>
	<?php } ?>

	<?php if ($selected) { list($net, $vat) = shop_vat_parts($selected['total']); ?>
		<article class="shop-order-detail">
			<h2>Bestellung <?php echo shop_h($selected['id']); ?></h2>
			<p>Aufgegeben am <?php echo shop_h($selected['date']); ?> · Status: <?php echo shop_h($selected['status']); ?></p>
			<table class="shop-table">
				<thead><tr><th>Artikel</th><th>Anzahl</th><th>Summe</th></tr></thead>
				<tbody>
					<?php foreach ($selected['items'] as $item) { ?>
						<tr>
							<td data-label="Artikel"><?php echo shop_h($item['product']['name']); ?></td>
							<td data-label="Anzahl"><?php echo (int)$item['qty']; ?></td>
							<td data-label="Summe"><?php echo shop_h(shop_money($item['line'])); ?></td>
						</tr>
					<?php } ?>
				</tbody>
			</table>

			<div class="shop-review-grid">
				<section class="shop-panel">
					<h3>Versand</h3>
					<p><?php echo shop_h($selected['shipping_method']); ?></p>
					<p><?php echo shop_h($selected['shipping_status']); ?></p>
					<?php if ($selected['tracking'] !== '') { ?>
						<p>Sendungsnummer: <?php echo shop_h($selected['tracking']); ?></p>
					<?php } ?>
					<p>
						<?php echo shop_h($selected['address']['name']); ?><br />
						<?php echo shop_h($selected['address']['street']); ?><br />
						<?php echo shop_h($selected['address']['zip'] . ' ' . $selected['address']['city']); ?><br />
						<?php echo shop_h($selected['address']['country']); ?>
					</p>
				</section>
				<section class="shop-panel">
					<h3>Rechnung</h3>
					<p>Rechnungsnummer: <?php echo shop_h($selected['invoice_no']); ?></p>
					<p>Rechnungsdatum: <?php echo shop_h($selected['invoice_date']); ?></p>
					<p>Zahlungsart: <?php echo shop_h($selected['payment']); ?></p>
					<dl class="shop-invoice">
						<div><dt>Warenwert</dt><dd><?php echo shop_h(shop_money($selected['subtotal'])); ?></dd></div>
						<?php if (!empty($selected['voucher_discount'])) { ?>
							<div><dt>Gutschein</dt><dd>-<?php echo shop_h(shop_money($selected['voucher_discount'])); ?></dd></div>
						<?php } ?>
						<div><dt>Versand</dt><dd><?php echo shop_h(shop_money($selected['shipping'])); ?></dd></div>
						<div><dt>Netto</dt><dd><?php echo shop_h(shop_money($net)); ?></dd></div>
						<div><dt>MwSt. 20 %</dt><dd><?php echo shop_h(shop_money($vat)); ?></dd></div>
						<div class="shop-sum-total"><dt>Gesamt</dt><dd><?php echo shop_h(shop_money($selected['total'])); ?></dd></div>
					</dl>
				</section>
			</div>
			<p><a class="shop-btn" href="<?php echo shop_h(shop_href('/shop/retouren.html?bestellung=' . rawurlencode($selected['id']))); ?>">Retoure anmelden</a></p>
		</article>
	<?php } ?>
</section>
