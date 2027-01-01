<?php
/**
 * Stripe webhook for the Vorschau3 shop. Test mode only.
 * Resolves the shop from PaymentIntent metadata shop_id.
 */
ini_set('display_errors', '0');
define('EL_SHOP_BASE', '/vorschau3');
require_once __DIR__ . '/includes/shop/shop_helpers.php';

$payload = file_get_contents('php://input');
$event = json_decode((string)$payload, true);
if (!is_array($event)) {
	http_response_code(400);
	echo 'invalid';
	exit;
}

$secret = '';
foreach (array('STRIPE_WEBHOOK_SECRET', 'stripe_webhook_secret') as $name) {
	$value = getenv($name);
	if (is_string($value) && $value !== '') {
		$secret = $value;
		break;
	}
}
if ($secret !== '') {
	$sig = isset($_SERVER['HTTP_STRIPE_SIGNATURE']) ? (string)$_SERVER['HTTP_STRIPE_SIGNATURE'] : '';
	$ok = false;
	foreach (explode(',', $sig) as $part) {
		$part = trim($part);
		if (strpos($part, 'v1=') === 0) {
			$timestamp = '';
			if (preg_match('/t=([0-9]+)/', $sig, $match)) {
				$timestamp = $match[1];
			}
			$expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
			if (hash_equals($expected, substr($part, 3))) {
				$ok = true;
			}
		}
	}
	if (!$ok) {
		http_response_code(400);
		echo 'bad signature';
		exit;
	}
}

$type = isset($event['type']) ? $event['type'] : '';
$object = isset($event['data']['object']) ? $event['data']['object'] : array();
$intent_id = isset($object['id']) ? $object['id'] : '';
$shop_id = isset($object['metadata']['shop_id']) ? (int)$object['metadata']['shop_id'] : 0;
$order_id = isset($object['metadata']['order_id']) ? (int)$object['metadata']['order_id'] : 0;

if ($shop_id > 0 && shop_id() && $shop_id !== shop_id()) {
	http_response_code(200);
	echo 'ignored';
	exit;
}

if ($order_id <= 0 && $intent_id !== '') {
	$payment = shop_one("SELECT * FROM shop_payments WHERE stripe_payment_intent_id='" . shop_esc($intent_id) . "' LIMIT 1");
	if ($payment) {
		$order_id = (int)$payment['order_id'];
	}
}

if ($type === 'payment_intent.succeeded' && $order_id > 0) {
	shop_mark_paid($order_id, $intent_id);
} elseif (($type === 'payment_intent.payment_failed' || $type === 'payment_intent.canceled') && $order_id > 0) {
	shop_q("UPDATE shop_payments SET status='failed', updated='" . shop_esc(shop_now()) . "' WHERE order_id=$order_id");
}

http_response_code(200);
echo 'ok';
