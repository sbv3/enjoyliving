<?php
/**
 * Browser ID (PC-ID).
 * Issued by the server and stored in the my_pc_id cookie.
 * The value is a random number used to recognise the same browser for
 * visit statistics and to link earlier visits to a visitor account.
 */

function enjoyliving_browser_id_valid($value)
{
	return is_string($value) && preg_match('/^[1-9][0-9]{5,17}$/', $value);
}

function enjoyliving_ensure_browser_id()
{
	$current = isset($_COOKIE['my_pc_id']) ? (string) $_COOKIE['my_pc_id'] : '';
	if (enjoyliving_browser_id_valid($current)) {
		return $current;
	}
	if (headers_sent()) {
		return '';
	}
	$id = (string) random_int(100000000000, 999999999999);
	$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
	setcookie('my_pc_id', $id, array(
		'expires' => time() + 365 * 24 * 60 * 60,
		'path' => '/',
		'secure' => $secure,
		'httponly' => true,
		'samesite' => 'Lax',
	));
	$_COOKIE['my_pc_id'] = $id;
	return $id;
}

function enjoyliving_browser_id()
{
	$current = isset($_COOKIE['my_pc_id']) ? (string) $_COOKIE['my_pc_id'] : '';
	if (enjoyliving_browser_id_valid($current)) {
		return $current;
	}
	return enjoyliving_ensure_browser_id();
}
