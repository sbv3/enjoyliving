<?php
require_once __DIR__ . '/shop_helpers.php';
shop_boot();
$db_ready = false;
$visitor = null;
$pwd_file = $_SERVER['DOCUMENT_ROOT'] . 'Connections/pwd.php';
$link_file = $_SERVER['DOCUMENT_ROOT'] . 'Connections/db_link.php';
if (is_file($pwd_file) && is_file($link_file)) {
	require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/mysql_shim.php';
	require_once $link_file;
	require_once $pwd_file;
	if (!empty($hostname_usrdb_enjftfxb2) && !empty($db_pwd)) {
		$usrdb_enjftfxb2 = @mysql_pconnect($hostname_usrdb_enjftfxb2, 'enjftfxb2', $db_pwd);
		if ($usrdb_enjftfxb2 && mysql_select_db('usrdb_enjftfxb2', $usrdb_enjftfxb2)) {
			$site_id = 1;
			require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/visitor_auth.php';
			$db_ready = true;
			$visitor = visitor_current();
		}
	}
}
?>
<section class="shop-account">
	<h1>Konto</h1>
	<div class="shop-checkout-grid">
		<div class="shop-panel">
			<h2>Ich bin bereits Kunde</h2>
			<?php
			if ($db_ready) {
				include dirname(__DIR__) . '/seitencontent/login.php';
			} else {
				?>
				<p>Das bestehende Login-Element braucht die Live-Datenbank. In dieser Vorschau können Bestellungen ohne Konto über die Kasse laufen.</p>
				<form method="post" action="<?php echo shop_h(shop_href('/shop/konto.html')); ?>" class="shop-form">
					<label>Benutzer<input type="text" name="form_username" /></label>
					<label>Passwort<input type="password" name="form_password" /></label>
					<p class="shop-form-actions"><button type="submit" class="shop-btn">Einloggen</button></p>
				</form>
				<?php
			}
			?>
		</div>
		<div class="shop-panel">
			<h2>Nach der Anmeldung</h2>
			<p>Im Konto liegen Bestellungen, Versandstand, Rechnungen und Retouren.</p>
			<?php if (shop_is_liab()) {
				$session_orders = shop_orders();
				if ($session_orders) {
					$latest = $session_orders[0];
					?>
					<p>Aktuelle Bestellung in diesem Browser: <?php echo shop_h($latest['id']); ?></p>
					<p><?php echo shop_h($latest['address']['name']); ?><br />
					<?php echo shop_h($latest['address']['street']); ?><br />
					<?php echo shop_h($latest['address']['zip'] . ' ' . $latest['address']['city']); ?></p>
					<ul>
						<?php foreach ($latest['items'] as $item) { ?>
							<li><?php echo shop_h($item['product']['name'] . ' · ' . $item['qty'] . ' · ' . shop_money($item['line'])); ?></li>
						<?php } ?>
					</ul>
					<?php
				} else {
					echo '<p>In diesem Browser liegt noch keine Shop-Bestellung.</p>';
				}
			} ?>
			<p><a class="shop-btn" href="<?php echo shop_h(shop_href('/shop/bestellungen.html')); ?>">Bestellungen</a></p>
			<p><a class="shop-btn" href="<?php echo shop_h(shop_href('/shop/retouren.html')); ?>">Retouren</a></p>
		</div>
	</div>
</section>
