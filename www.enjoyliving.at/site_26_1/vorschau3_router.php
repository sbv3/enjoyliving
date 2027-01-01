<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . '/..' . $uri;
if ($uri !== '/' && is_file($file)) {
	return false;
}
if (strpos($uri, '/vorschau3/shop-admin') === 0) {
	$_GET['screen'] = isset($_GET['screen']) ? $_GET['screen'] : '';
	if (preg_match('#^/vorschau3/shop-admin/([a-z_]+)#', $uri, $match) && empty($_GET['screen'])) {
		$_GET['screen'] = $match[1];
	}
	require __DIR__ . '/shop_admin.php';
	return true;
}
if (strpos($uri, '/vorschau3/stripe-webhook') === 0) {
	require __DIR__ . '/shop_stripe_webhook.php';
	return true;
}
if ($uri === '/vorschau3' || $uri === '/vorschau3/' || strpos($uri, '/vorschau3/') === 0) {
	$googleurl = $uri;
	if (strpos($googleurl, '/vorschau3') === 0) {
		$googleurl = substr($googleurl, strlen('/vorschau3'));
	}
	if ($googleurl === '' || $googleurl === '/') {
		$googleurl = '/home.html';
	}
	$_GET['googleurl'] = $googleurl;
	require __DIR__ . '/vorschau3.php';
	return true;
}
if (strpos($uri, '/vorschau2') === 0) {
	require __DIR__ . '/vorschau2.php';
	return true;
}
http_response_code(404);
echo 'Not found';
return true;
