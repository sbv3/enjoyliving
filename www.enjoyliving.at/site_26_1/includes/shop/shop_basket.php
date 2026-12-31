<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$items = shop_cart_items();
$totals = function_exists('shop_cart_totals') ? shop_cart_totals() : array('subtotal' => shop_cart_subtotal(), 'voucher' => 0, 'shipping' => shop_shipping_cost(shop_cart_subtotal()), 'total' => shop_cart_subtotal() + shop_shipping_cost(shop_cart_subtotal()));
$subtotal = $totals['subtotal'];
$shipping = $totals['shipping'];
$voucher = $totals['voucher'];
$total = $totals['total'];
list($net, $vat) = shop_vat_parts($total);
$liab = shop_is_liab();
$free_from = $liab ? 50 : 70;
$shipping_base = $subtotal - (isset($voucher) ? $voucher : 0);
$missing = max(0, $free_from - $shipping_base);
?>
<section class="shop-basket">
	<h1>Warenkorb</h1>
	<?php if (!$items) { ?>
		<p class="shop-empty">Sie haben keine Artikel im Warenkorb.</p>
		<p><a class="shop-btn" href="<?php echo shop_h(shop_href('/shop.html')); ?>">Weiter einkaufen</a></p>
	<?php } else { ?>
		<?php if ($missing > 0) { ?>
			<p class="shop-notice"><?php if ($liab) { ?>VERSANDKOSTENFREI - Bestellen Sie für weitere <?php echo shop_h(shop_money($missing)); ?>, um Ihre Bestellung versandkostenfrei in Österreich zu erhalten!<?php } else { ?>Versandkostenfrei ab € <?php echo shop_h(number_format($free_from, 2, ',', '.')); ?> in Österreich. Bestellen Sie für weitere <?php echo shop_h(shop_money($missing)); ?>, um Ihre Bestellung versandkostenfrei zu erhalten.<?php } ?></p>
		<?php } else { ?>
			<p class="shop-notice">Ihre Bestellung ist in Österreich versandkostenfrei.</p>
		<?php } ?>
		<p class="shop-basket-cta"><a class="shop-btn" href="<?php echo shop_h(shop_href('/shop/kasse.html')); ?>">Zur Kasse ›</a></p>
		<form method="post" action="<?php echo shop_h(shop_href('/shop/warenkorb.html')); ?>">
			<input type="hidden" name="shop_action" value="update_cart" />
			<table class="shop-table">
				<thead>
					<tr>
						<th>Artikel</th>
						<th>Anzahl</th>
						<th>Stückpreis</th>
						<th>Summe</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($items as $item) { $product = $item['product']; ?>
						<tr>
							<td class="shop-table-product">
								<img src="<?php echo shop_h($product['image']); ?>" alt="" />
								<div>
									<a href="<?php echo shop_h(shop_href('/shop/' . $product['slug'] . '.html')); ?>"><strong><?php echo shop_h($product['name']); ?></strong></a>
									<p>Artikel-Nr.: <?php echo shop_h($product['sku']); ?></p>
									<p class="shop-delivery"><?php echo shop_h($product['stock']); ?></p>
								</div>
							</td>
							<td data-label="Anzahl">
								<select name="qty[<?php echo shop_h($product['slug']); ?>]">
									<?php for ($i = 1; $i <= 10; $i++) { ?>
										<option value="<?php echo $i; ?>"<?php echo $item['qty'] === $i ? ' selected' : ''; ?>><?php echo $i; ?></option>
									<?php } ?>
								</select>
							</td>
							<td data-label="Stückpreis"><?php echo shop_h(shop_money(isset($item['unit']) ? $item['unit'] : $product['price'])); ?> *</td>
							<td data-label="Summe"><strong><?php echo shop_h(shop_money($item['line'])); ?> *</strong></td>
							<td>
								<button type="submit" class="shop-remove" name="remove_slug" value="<?php echo shop_h($product['slug']); ?>"><?php echo $liab ? '🗑' : 'Entfernen'; ?></button>
							</td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
			<?php if (!$liab) { ?>
				<p class="shop-basket-update"><button type="submit" class="shop-btn">Warenkorb aktualisieren</button></p>
			<?php } ?>
		</form>
		<?php if ($liab) { ?>
			<form class="liab-sku-add" method="post" action="<?php echo shop_h(shop_href('/shop/warenkorb.html')); ?>">
				<input type="hidden" name="shop_action" value="add" />
				<input type="text" name="sku" placeholder="Artikelnummer eingeben" aria-label="Artikelnummer eingeben" />
				<button type="submit" class="shop-btn">›</button>
			</form>
		<?php } ?>
		<div class="shop-sumbox">
			<div>
				<?php if ($liab) { ?>
					<form method="post" action="<?php echo shop_h(shop_href('/shop/warenkorb.html')); ?>" class="liab-voucher">
						<input type="hidden" name="shop_action" value="apply_voucher" />
						<label>Gutscheincode
							<input type="text" name="voucher_code" value="<?php echo shop_h(function_exists('shop_current_voucher_code') ? shop_current_voucher_code() : ''); ?>" />
						</label>
						<button type="submit" class="shop-btn">Einlösen</button>
					</form>
					<?php if (isset($_GET['gutschein']) && $_GET['gutschein'] === 'ungueltig') { ?>
						<p class="shop-notice">Dieser Gutschein ist ungültig.</p>
					<?php } ?>
					<p>Versandkosten ›</p>
				<?php } else { ?>
					<p>Versandkosten Österreich: <?php echo shop_h(shop_money(4.30)); ?>, ab € 70,00 frei.</p>
					<p>Deutschland: <?php echo shop_h(shop_money(shop_shipping_cost(1, 'DE'))); ?>, ab € 100,00 frei.</p>
				<?php } ?>
			</div>
			<dl>
				<div><dt>Summe:</dt><dd><?php echo shop_h(shop_money($subtotal)); ?> *</dd></div>
				<?php if ($liab && $voucher > 0) { ?>
					<div><dt>Gutschein:</dt><dd>-<?php echo shop_h(shop_money($voucher)); ?></dd></div>
				<?php } ?>
				<div><dt>Versandkosten:</dt><dd><?php echo shop_h(shop_money($shipping)); ?> *</dd></div>
				<div class="shop-sum-total"><dt>Gesamtsumme:</dt><dd><?php echo shop_h(shop_money($total)); ?></dd></div>
				<div><dt>Gesamtsumme ohne MwSt.:</dt><dd><?php echo shop_h(shop_money($net)); ?></dd></div>
				<div><dt>zzgl. 20 % MwSt.:</dt><dd><?php echo shop_h(shop_money($vat)); ?></dd></div>
			</dl>
		</div>
		<p class="shop-basket-cta"><a class="shop-btn" href="<?php echo shop_h(shop_href('/shop/kasse.html')); ?>">Zur Kasse ›</a></p>
	<?php } ?>
</section>
