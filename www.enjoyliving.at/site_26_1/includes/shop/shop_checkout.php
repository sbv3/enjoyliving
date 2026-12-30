<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$items = shop_cart_items();
$checkout = $_SESSION['el_shop_checkout'];
$step = isset($checkout['step']) ? (int)$checkout['step'] : 2;
if (!$items) {
	echo '<p class="shop-empty">Sie haben keine Artikel im Warenkorb.</p>';
	echo '<p><a class="shop-btn" href="' . shop_h(shop_href('/shop.html')) . '">Zum Shop</a></p>';
	return;
}
$subtotal = shop_cart_subtotal();
$country = isset($checkout['country']) ? $checkout['country'] : 'AT';
$shipping = shop_shipping_cost($subtotal, $country);
$total = $subtotal + $shipping;
$visitor = null;
if (function_exists('visitor_current')) {
	$visitor = @visitor_current();
}
?>
<section class="shop-checkout">
	<ol class="shop-steps">
		<li class="is-done">1 Einkaufswagen</li>
		<li class="<?php echo $step === 2 ? 'is-active' : ($step > 2 ? 'is-done' : ''); ?>">2 Ihre Adresse</li>
		<li class="<?php echo $step === 3 ? 'is-active' : ($step > 3 ? 'is-done' : ''); ?>">3 Zahlungsart &amp; Versandart</li>
		<li class="<?php echo $step === 4 ? 'is-active' : ''; ?>">4 Prüfen und Bestellen</li>
	</ol>

	<?php if ($step <= 2) { ?>
		<div class="shop-checkout-grid">
			<div class="shop-panel">
				<h2>Ich bin bereits Kunde</h2>
				<?php if ($visitor) { ?>
					<p>Angemeldet als <?php echo shop_h($visitor['username']); ?>.</p>
					<p>Die Bestellung wird diesem Konto zugeordnet, sobald das Shop-Backend angebunden ist.</p>
				<?php } else { ?>
					<p>Einloggen mit Benutzername und Passwort.</p>
					<form method="post" action="<?php echo shop_h(shop_href('/shop/konto.html')); ?>" class="shop-form">
						<label>Benutzer<input type="text" name="form_username" /></label>
						<label>Passwort<input type="password" name="form_password" /></label>
						<p><a href="<?php echo shop_h(shop_href('/shop/konto.html?task=forgot_pwd')); ?>">Passwort vergessen?</a></p>
						<p class="shop-form-actions"><button type="submit" class="shop-btn">Anmelden ›</button></p>
					</form>
				<?php } ?>
			</div>
			<div class="shop-panel">
				<h2>Ich bin Neukunde</h2>
				<form method="post" action="<?php echo shop_h(shop_href('/shop/kasse.html')); ?>" class="shop-form">
					<input type="hidden" name="shop_action" value="checkout_address" />
					<label>Ich bin*
						<select name="customer_type" required>
							<option value="privat">Privatkunde</option>
							<option value="firma">Firma</option>
						</select>
					</label>
					<label>Anrede*
						<select name="salutation" required>
							<option value="">Bitte wählen</option>
							<option value="frau">Frau</option>
							<option value="herr">Herr</option>
						</select>
					</label>
					<label>Vorname*<input type="text" name="firstname" required value="<?php echo shop_h(isset($checkout['firstname']) ? $checkout['firstname'] : ''); ?>" /></label>
					<label>Nachname*<input type="text" name="lastname" required value="<?php echo shop_h(isset($checkout['lastname']) ? $checkout['lastname'] : ''); ?>" /></label>
					<label class="shop-check"><input type="checkbox" name="guest" value="1" <?php echo !empty($checkout['guest']) ? 'checked' : ''; ?> /> Kein Kundenkonto anlegen</label>
					<label>E-Mail*<input type="email" name="email" required value="<?php echo shop_h(isset($checkout['email']) ? $checkout['email'] : ''); ?>" /></label>
					<label>Telefon*<input type="text" name="phone" required value="<?php echo shop_h(isset($checkout['phone']) ? $checkout['phone'] : ''); ?>" /></label>
					<h3>Ihre Adresse</h3>
					<label>Straße und Nr.*<input type="text" name="street" required value="<?php echo shop_h(isset($checkout['street']) ? $checkout['street'] : ''); ?>" /></label>
					<div class="shop-form-row">
						<label>PLZ*<input type="text" name="zip" required value="<?php echo shop_h(isset($checkout['zip']) ? $checkout['zip'] : ''); ?>" /></label>
						<label>Ort*<input type="text" name="city" required value="<?php echo shop_h(isset($checkout['city']) ? $checkout['city'] : ''); ?>" /></label>
					</div>
					<label>Land
						<select name="country">
							<option value="AT"<?php echo $country === 'AT' ? ' selected' : ''; ?>>Österreich</option>
							<option value="DE"<?php echo $country === 'DE' ? ' selected' : ''; ?>>Deutschland</option>
						</select>
					</label>
					<p class="shop-hint">* Pflichtfeld. Die Bestellung wird in dieser Vorschau nur im Browser gespeichert.</p>
					<p class="shop-form-actions"><button type="submit" class="shop-btn">Weiter ›</button></p>
				</form>
			</div>
		</div>
	<?php } elseif ($step === 3) { ?>
		<form method="post" action="<?php echo shop_h(shop_href('/shop/kasse.html')); ?>" class="shop-form shop-panel">
			<input type="hidden" name="shop_action" value="checkout_payment" />
			<h2>Zahlungsart</h2>
			<label class="shop-check"><input type="radio" name="payment" value="Kreditkarte" checked /> Kreditkarte</label>
			<label class="shop-check"><input type="radio" name="payment" value="Sofortüberweisung" /> Sofortüberweisung</label>
			<label class="shop-check"><input type="radio" name="payment" value="Vorauskasse" /> Vorauskasse</label>
			<h2>Versandart</h2>
			<label class="shop-check"><input type="radio" name="shipping_method" value="DPD" checked /> DPD, <?php echo shop_h(shop_money($shipping)); ?></label>
			<p class="shop-form-actions">
				<button type="submit" class="shop-btn" name="shop_action" value="checkout_back">Zurück</button>
				<button type="submit" class="shop-btn">Weiter ›</button>
			</p>
		</form>
	<?php } else { ?>
		<div class="shop-panel">
			<h2>Prüfen und Bestellen</h2>
			<div class="shop-review-grid">
				<div>
					<h3>Lieferadresse</h3>
					<p>
						<?php echo shop_h((isset($checkout['firstname']) ? $checkout['firstname'] : '') . ' ' . (isset($checkout['lastname']) ? $checkout['lastname'] : '')); ?><br />
						<?php echo shop_h(isset($checkout['street']) ? $checkout['street'] : ''); ?><br />
						<?php echo shop_h((isset($checkout['zip']) ? $checkout['zip'] : '') . ' ' . (isset($checkout['city']) ? $checkout['city'] : '')); ?><br />
						<?php echo shop_h($country === 'DE' ? 'Deutschland' : 'Österreich'); ?>
					</p>
					<p><?php echo shop_h(isset($checkout['email']) ? $checkout['email'] : ''); ?></p>
				</div>
				<div>
					<h3>Zahlung und Versand</h3>
					<p><?php echo shop_h(isset($checkout['payment']) ? $checkout['payment'] : ''); ?></p>
					<p><?php echo shop_h(isset($checkout['shipping_method']) ? $checkout['shipping_method'] : 'DPD'); ?></p>
				</div>
			</div>
			<table class="shop-table">
				<thead><tr><th>Artikel</th><th>Anzahl</th><th>Summe</th></tr></thead>
				<tbody>
					<?php foreach ($items as $item) { ?>
						<tr>
							<td><?php echo shop_h($item['product']['name']); ?></td>
							<td><?php echo (int)$item['qty']; ?></td>
							<td><?php echo shop_h(shop_money($item['line'])); ?></td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
			<dl class="shop-invoice">
				<div><dt>Summe</dt><dd><?php echo shop_h(shop_money($subtotal)); ?></dd></div>
				<div><dt>Versandkosten</dt><dd><?php echo shop_h(shop_money($shipping)); ?></dd></div>
				<div class="shop-sum-total"><dt>Gesamtsumme</dt><dd><?php echo shop_h(shop_money($total)); ?></dd></div>
			</dl>
			<form method="post" action="<?php echo shop_h(shop_href('/shop/kasse.html')); ?>" class="shop-form">
				<label class="shop-check"><input type="checkbox" name="agb" value="1" required /> Ich habe die AGB und das Widerrufsrecht zur Kenntnis genommen.</label>
				<p class="shop-form-actions">
					<button type="submit" class="shop-btn" name="shop_action" value="checkout_back" formnovalidate>Zurück</button>
					<button type="submit" class="shop-btn shop-btn-dark" name="shop_action" value="checkout_place">Zahlungspflichtig bestellen</button>
				</p>
			</form>
		</div>
	<?php } ?>
</section>
