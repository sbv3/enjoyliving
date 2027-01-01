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
$country = isset($checkout['country']) ? $checkout['country'] : 'AT';
$totals = function_exists('shop_cart_totals') ? shop_cart_totals($country) : array('subtotal' => shop_cart_subtotal(), 'voucher' => 0, 'shipping' => shop_shipping_cost(shop_cart_subtotal(), $country), 'total' => shop_cart_subtotal() + shop_shipping_cost(shop_cart_subtotal(), $country));
$subtotal = $totals['subtotal'];
$shipping = $totals['shipping'];
$voucher = $totals['voucher'];
$total = $totals['total'];
$visitor = null;
if (function_exists('visitor_current')) {
	$visitor = @visitor_current();
}
?>
<section class="shop-checkout">
	<?php if (shop_is_liab()) { ?>
		<ol class="shop-steps">
			<li class="is-done" data-step="1">Einkaufswagen</li>
			<li class="<?php echo $step === 2 ? 'is-active' : ($step > 2 ? 'is-done' : ''); ?>" data-step="2">Ihre Adresse</li>
			<li class="<?php echo $step === 3 ? 'is-active' : ($step > 3 ? 'is-done' : ''); ?>" data-step="3">Zahlungsart &amp; Versandart</li>
			<li class="<?php echo $step === 4 ? 'is-active' : ''; ?>" data-step="4">Prüfen und Bestellen</li>
		</ol>
	<?php } else { ?>
		<ol class="shop-steps">
			<li class="is-done">1 Einkaufswagen</li>
			<li class="<?php echo $step === 2 ? 'is-active' : ($step > 2 ? 'is-done' : ''); ?>">2 Ihre Adresse</li>
			<li class="<?php echo $step === 3 ? 'is-active' : ($step > 3 ? 'is-done' : ''); ?>">3 Zahlungsart &amp; Versandart</li>
			<li class="<?php echo $step === 4 ? 'is-active' : ''; ?>">4 Prüfen und Bestellen</li>
		</ol>
	<?php } ?>

	<?php if ($step <= 2) { ?>
		<?php if (shop_is_liab()) { ?>
			<select class="liab-checkout-switch" id="liab-checkout-switch" aria-label="Kundenart">
				<option value="login">Ich bin bereits Kunde</option>
				<option value="guest">Ich bin Neukunde</option>
			</select>
		<?php } ?>
		<div class="shop-checkout-grid">
			<div class="shop-panel">
				<h2>Ich bin bereits Kunde</h2>
				<?php if ($visitor) { ?>
					<p>Angemeldet als <?php echo shop_h($visitor['username']); ?>.</p>
					<p>Die Bestellung wird diesem Konto zugeordnet, sobald das Shop-Backend angebunden ist.</p>
				<?php } else { ?>
					<p><?php echo shop_is_liab() ? 'Einloggen mit Ihrer E-Mail-Adresse und Ihrem Passwort' : 'Einloggen mit Benutzername und Passwort.'; ?></p>
					<form method="post" action="<?php echo shop_h(shop_href('/shop/konto.html')); ?>" class="shop-form">
						<label><?php echo shop_is_liab() ? '' : 'Benutzer'; ?><input type="text" name="form_username" placeholder="<?php echo shop_is_liab() ? 'Ihre E-Mail-Adresse' : ''; ?>" /></label>
						<label><?php echo shop_is_liab() ? '' : 'Passwort'; ?><input type="password" name="form_password" placeholder="<?php echo shop_is_liab() ? 'Ihr Passwort' : ''; ?>" /></label>
						<p><a href="<?php echo shop_h(shop_href('/shop/konto.html?task=forgot_pwd')); ?>">Passwort vergessen?</a></p>
						<p class="shop-form-actions"><button type="submit" class="shop-btn">Anmelden ›</button></p>
					</form>
				<?php } ?>
			</div>
			<div class="shop-panel">
				<h2>Ich bin Neukunde</h2>
				<form method="post" action="<?php echo shop_h(shop_href('/shop/kasse.html')); ?>" class="shop-form">
					<input type="hidden" name="shop_action" value="checkout_address" />
					<label><?php echo shop_is_liab() ? '' : 'Ich bin*'; ?>
						<select name="customer_type" required>
							<option value="privat"><?php echo shop_is_liab() ? 'Ich bin*' : 'Privatkunde'; ?></option>
							<option value="firma">Firma</option>
						</select>
					</label>
					<label><?php echo shop_is_liab() ? '' : 'Anrede*'; ?>
						<select name="salutation" required>
							<option value=""><?php echo shop_is_liab() ? 'Anrede*' : 'Bitte wählen'; ?></option>
							<option value="frau">Frau</option>
							<option value="herr">Herr</option>
						</select>
					</label>
					<label><?php echo shop_is_liab() ? '' : 'Vorname*'; ?><input type="text" name="firstname" required placeholder="<?php echo shop_is_liab() ? 'Vorname*' : ''; ?>" value="<?php echo shop_h(isset($checkout['firstname']) ? $checkout['firstname'] : ''); ?>" /></label>
					<label><?php echo shop_is_liab() ? '' : 'Nachname*'; ?><input type="text" name="lastname" required placeholder="<?php echo shop_is_liab() ? 'Nachname*' : ''; ?>" value="<?php echo shop_h(isset($checkout['lastname']) ? $checkout['lastname'] : ''); ?>" /></label>
					<label class="shop-check"><input type="checkbox" name="guest" value="1" <?php echo !empty($checkout['guest']) ? 'checked' : ''; ?> /> Kein Kundenkonto anlegen</label>
					<label><?php echo shop_is_liab() ? '' : 'E-Mail*'; ?><input type="email" name="email" required placeholder="<?php echo shop_is_liab() ? 'Ihre E-Mail-Adresse*' : ''; ?>" value="<?php echo shop_h(isset($checkout['email']) ? $checkout['email'] : ''); ?>" /></label>
					<?php if (shop_is_liab()) { ?>
						<label><input type="password" name="preview_password" placeholder="Ihr Passwort*" /></label>
						<p class="shop-hint">Ihr Passwort muss mindestens 8 Zeichen umfassen. Berücksichtigen Sie Groß- und Kleinschreibung.</p>
					<?php } ?>
					<label><?php echo shop_is_liab() ? '' : 'Telefon*'; ?><input type="text" name="phone" required placeholder="<?php echo shop_is_liab() ? 'Telefon*' : ''; ?>" value="<?php echo shop_h(isset($checkout['phone']) ? $checkout['phone'] : ''); ?>" /></label>
					<?php if (shop_is_liab()) { ?>
						<h3>Geburtsdatum</h3>
						<div class="liab-birth">
							<select name="birth_day"><option>Tag</option><?php for ($d = 1; $d <= 31; $d++) { echo '<option>' . $d . '</option>'; } ?></select>
							<select name="birth_month"><option>Monat</option><?php for ($m = 1; $m <= 12; $m++) { echo '<option>' . $m . '</option>'; } ?></select>
							<select name="birth_year"><option>Jahr</option><?php for ($y = 2008; $y >= 1930; $y--) { echo '<option>' . $y . '</option>'; } ?></select>
						</div>
					<?php } ?>
					<h3>Ihre Adresse</h3>
					<label><?php echo shop_is_liab() ? '' : 'Straße und Nr.*'; ?><input type="text" name="street" required placeholder="<?php echo shop_is_liab() ? 'Straße und Nr.*' : ''; ?>" value="<?php echo shop_h(isset($checkout['street']) ? $checkout['street'] : ''); ?>" /></label>
					<div class="shop-form-row">
						<label><?php echo shop_is_liab() ? '' : 'PLZ*'; ?><input type="text" name="zip" required placeholder="<?php echo shop_is_liab() ? 'PLZ*' : ''; ?>" value="<?php echo shop_h(isset($checkout['zip']) ? $checkout['zip'] : ''); ?>" /></label>
						<label><?php echo shop_is_liab() ? '' : 'Ort*'; ?><input type="text" name="city" required placeholder="<?php echo shop_is_liab() ? 'Ort*' : ''; ?>" value="<?php echo shop_h(isset($checkout['city']) ? $checkout['city'] : ''); ?>" /></label>
					</div>
					<label><?php echo shop_is_liab() ? '' : 'Land'; ?>
						<select name="country">
							<option value="AT"<?php echo $country === 'AT' ? ' selected' : ''; ?>>Österreich</option>
							<option value="DE"<?php echo $country === 'DE' ? ' selected' : ''; ?>>Deutschland</option>
						</select>
					</label>
					<?php if (shop_is_liab()) { ?>
						<label class="shop-check"><input type="checkbox" name="other_shipping" value="1" /> Die Lieferadresse weicht von der Rechnungsadresse ab.</label>
						<label class="shop-check"><input type="checkbox" name="privacy" value="1" /> Die Datenschutzbestimmungen habe ich zur Kenntnis genommen.</label>
						<h3>Datenschutz</h3>
						<p>Ich habe die Datenschutzbestimmungen zur Kenntnis genommen.</p>
					<?php } ?>
					<p class="shop-hint">* hierbei handelt es sich um ein Pflichtfeld.<?php echo shop_is_liab() ? ' Die Bestellung wird im Shop gespeichert. Die Zahlung bleibt im Testmodus.' : ' Die Bestellung wird in dieser Vorschau nur im Browser gespeichert.'; ?></p>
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
				<?php if (shop_is_liab() && $voucher > 0) { ?>
					<div><dt>Gutschein</dt><dd>-<?php echo shop_h(shop_money($voucher)); ?></dd></div>
				<?php } ?>
				<div><dt>Versandkosten</dt><dd><?php echo shop_h(shop_money($shipping)); ?></dd></div>
				<div class="shop-sum-total"><dt>Gesamtsumme</dt><dd><?php echo shop_h(shop_money($total)); ?></dd></div>
			</dl>
			<?php if (shop_is_liab()) { ?>
				<form method="post" action="<?php echo shop_h(shop_href('/shop/kasse.html')); ?>" class="shop-form liab-voucher">
					<input type="hidden" name="shop_action" value="apply_voucher" />
					<label>Gutscheincode <input type="text" name="voucher_code" value="<?php echo shop_h(function_exists('shop_current_voucher_code') ? shop_current_voucher_code() : ''); ?>" /></label>
					<button type="submit" class="shop-btn">Einlösen</button>
				</form>
			<?php } ?>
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
