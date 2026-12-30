<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/vorschau2' || $path === '/vorschau2/' || strpos($path, '/vorschau2/') === 0) {
	$googleurl = '/shop.html';
	if (strpos($path, '/vorschau2/') === 0) {
		$googleurl = substr($path, strlen('/vorschau2'));
		if ($googleurl === '' || $googleurl === '/') {
			$googleurl = '/shop.html';
		}
	}
	$_GET['googleurl'] = $googleurl;
	require __DIR__ . '/site_26_1/vorschau2.php';
	return true;
}
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
	return false;
}
http_response_code(404);
echo 'Not found';
return true;
