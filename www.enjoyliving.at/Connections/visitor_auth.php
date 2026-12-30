<?php
/**
 * Visitor accounts for the public site.
 * Staff accounts stay in user_users. Customers and readers use visitor_credentials.
 */

function visitor_request_value($key)
{
	if (isset($_POST[$key]) && is_string($_POST[$key])) {
		return $_POST[$key];
	}
	if (isset($_GET[$key]) && is_string($_GET[$key])) {
		return $_GET[$key];
	}
	return '';
}

function visitor_password_hash($password)
{
	return password_hash($password, PASSWORD_DEFAULT);
}

function visitor_password_ok($password, $stored)
{
	if (!is_string($stored) || $stored === '' || !is_string($password) || $password === '') {
		return false;
	}
	if (strpos($stored, '$2y$') === 0 || strpos($stored, '$2a$') === 0 || strpos($stored, '$argon2') === 0) {
		return password_verify($password, $stored);
	}
	// Older accounts used crypt() with a fixed salt. PHP 8 no longer produces those
	// hashes, so a stored legacy hash can only be replaced through password reset.
	$legacy = @crypt($password, '$2a$30$mangoo');
	if (is_string($legacy) && $legacy !== '' && $legacy[0] !== '*' && hash_equals($stored, $legacy)) {
		return true;
	}
	return false;
}

function visitor_current()
{
	global $site_id;
	if (empty($_SESSION['visitor_credential_id']) || empty($_SESSION['visitor_site_id'])) {
		return null;
	}
	if ((int) $_SESSION['visitor_site_id'] !== (int) $site_id) {
		return null;
	}
	$id = (int) $_SESSION['visitor_credential_id'];
	$q = mysql_query("select id, visitor_id, username, user_email, site_id from visitor_credentials where id=$id and site_id=" . (int) $site_id . " limit 1");
	if (!$q || mysql_num_rows($q) === 0) {
		return null;
	}
	return mysql_fetch_assoc($q);
}

function visitor_set_session($row)
{
	$_SESSION['visitor_credential_id'] = (int) $row['id'];
	$_SESSION['visitor_id'] = (int) $row['visitor_id'];
	$_SESSION['visitor_username'] = $row['username'];
	$_SESSION['visitor_site_id'] = (int) $row['site_id'];
}

function visitor_clear_session()
{
	unset($_SESSION['visitor_credential_id'], $_SESSION['visitor_id'], $_SESSION['visitor_username'], $_SESSION['visitor_site_id']);
	if (!headers_sent()) {
		setcookie('visitor_remember', '', array('expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax'));
	}
	unset($_COOKIE['visitor_remember']);
}

function visitor_link_browser($visitor_id)
{
	require_once __DIR__ . '/browser_id.php';
	$pc_id = enjoyliving_browser_id();
	$visitor_id = (int) $visitor_id;
	if ($visitor_id <= 0 || !enjoyliving_browser_id_valid($pc_id)) {
		return;
	}
	$pc_sql = GetSQLValueString($pc_id, 'int');
	$existing = mysql_query("select id, visitor_id from visitor_pc_id where pc_id=$pc_sql limit 1");
	if ($existing && mysql_num_rows($existing) > 0) {
		$row = mysql_fetch_assoc($existing);
		if ((int) $row['visitor_id'] !== $visitor_id) {
			mysql_query("update visitor_pc_id set visitor_id=$visitor_id where id=" . (int) $row['id'] . " limit 1");
		}
		return;
	}
	mysql_query("insert into visitor (id) values (null)");
	if ($visitor_id <= 0) {
		$visitor_id = (int) mysql_insert_id();
	}
	mysql_query("insert into visitor_pc_id (pc_id, visitor_id) values ($pc_sql, $visitor_id)");
}

function visitor_issue_remember($credential_id)
{
	if (headers_sent()) {
		return;
	}
	$selector = bin2hex(random_bytes(8));
	$token = bin2hex(random_bytes(16));
	$hash = hash('sha256', $token);
	$credential_id = (int) $credential_id;
	$selector_sql = GetSQLValueString($selector, 'text');
	$hash_sql = GetSQLValueString($hash, 'text');
	mysql_query("update visitor_credentials set remember_selector=$selector_sql, remember_hash=$hash_sql, remember_expires=date_add(now(), interval 365 day) where id=$credential_id limit 1");
	$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
	setcookie('visitor_remember', $selector . ':' . $token, array(
		'expires' => time() + 365 * 24 * 60 * 60,
		'path' => '/',
		'secure' => $secure,
		'httponly' => true,
		'samesite' => 'Lax',
	));
}

function visitor_restore_remember()
{
	global $site_id;
	if (!empty($_SESSION['visitor_credential_id']) || empty($_COOKIE['visitor_remember'])) {
		return;
	}
	$parts = explode(':', (string) $_COOKIE['visitor_remember'], 2);
	if (count($parts) !== 2 || !preg_match('/^[a-f0-9]{16}$/', $parts[0]) || !preg_match('/^[a-f0-9]{32}$/', $parts[1])) {
		return;
	}
	$selector_sql = GetSQLValueString($parts[0], 'text');
	$q = mysql_query("select id, visitor_id, username, user_email, site_id, remember_hash from visitor_credentials where remember_selector=$selector_sql and site_id=" . (int) $site_id . " and remember_expires>=now() limit 1");
	if (!$q || mysql_num_rows($q) === 0) {
		return;
	}
	$row = mysql_fetch_assoc($q);
	if (!hash_equals((string) $row['remember_hash'], hash('sha256', $parts[1]))) {
		return;
	}
	visitor_set_session($row);
}

function visitor_login($username, $password, $remember)
{
	global $site_id;
	$username_sql = GetSQLValueString($username, 'text');
	$q = mysql_query("select * from visitor_credentials where username=$username_sql and site_id=" . (int) $site_id . " limit 1");
	if (!$q || mysql_num_rows($q) === 0) {
		return false;
	}
	$row = mysql_fetch_assoc($q);
	if (!visitor_password_ok($password, $row['password'])) {
		return false;
	}
	if (password_needs_rehash($row['password'], PASSWORD_DEFAULT) || strpos($row['password'], '$2y$') !== 0) {
		$new_hash = visitor_password_hash($password);
		$hash_sql = GetSQLValueString($new_hash, 'text');
		mysql_query("update visitor_credentials set password=$hash_sql where id=" . (int) $row['id'] . " limit 1");
	}
	if ((int) $row['visitor_id'] <= 0) {
		visitor_link_browser(0);
		$pc = GetSQLValueString(enjoyliving_browser_id(), 'int');
		$vq = mysql_query("select visitor_id from visitor_pc_id where pc_id=$pc limit 1");
		if ($vq && mysql_num_rows($vq) > 0) {
			$vr = mysql_fetch_assoc($vq);
			$row['visitor_id'] = $vr['visitor_id'];
			mysql_query("update visitor_credentials set visitor_id=" . (int) $row['visitor_id'] . " where id=" . (int) $row['id'] . " limit 1");
		}
	} else {
		visitor_link_browser($row['visitor_id']);
	}
	visitor_set_session($row);
	if ($remember) {
		visitor_issue_remember($row['id']);
	}
	return true;
}

function visitor_register($username, $email, $password)
{
	global $site_id;
	$username = trim($username);
	$email = trim($email);
	if ($username === '' || $email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
		return 'Bitte Benutzername, gültige E-Mail-Adresse und Passwort angeben.';
	}
	if (strlen($password) < 8) {
		return 'Das Passwort muss mindestens 8 Zeichen haben.';
	}
	$username_sql = GetSQLValueString($username, 'text');
	$email_sql = GetSQLValueString($email, 'text');
	$site = (int) $site_id;
	$exists = mysql_query("select id from visitor_credentials where site_id=$site and (username=$username_sql or user_email=$email_sql) limit 1");
	if ($exists && mysql_num_rows($exists) > 0) {
		return 'Dieser Benutzername oder diese E-Mail-Adresse ist bereits vergeben.';
	}
	$hash_sql = GetSQLValueString(visitor_password_hash($password), 'text');
	mysql_query("insert into visitor (id) values (null)");
	$visitor_id = (int) mysql_insert_id();
	mysql_query("insert into visitor_credentials (visitor_id, username, password, user_email, site_id) values ($visitor_id, $username_sql, $hash_sql, $email_sql, $site)");
	$credential_id = (int) mysql_insert_id();
	visitor_link_browser($visitor_id);
	visitor_set_session(array(
		'id' => $credential_id,
		'visitor_id' => $visitor_id,
		'username' => $username,
		'site_id' => $site,
	));
	return '';
}

function visitor_change_password($credential_id, $current, $next)
{
	$credential_id = (int) $credential_id;
	$q = mysql_query("select password from visitor_credentials where id=$credential_id limit 1");
	if (!$q || mysql_num_rows($q) === 0) {
		return 'Konto nicht gefunden.';
	}
	$row = mysql_fetch_assoc($q);
	if (!visitor_password_ok($current, $row['password'])) {
		return 'Das bisherige Passwort ist nicht richtig.';
	}
	if (strlen($next) < 8) {
		return 'Das neue Passwort muss mindestens 8 Zeichen haben.';
	}
	$hash_sql = GetSQLValueString(visitor_password_hash($next), 'text');
	mysql_query("update visitor_credentials set password=$hash_sql, password_reset_hash=null, password_reset_expires=null where id=$credential_id limit 1");
	return '';
}

function visitor_change_email($credential_id, $email)
{
	global $site_id;
	$email = trim($email);
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		return 'Bitte eine gültige E-Mail-Adresse angeben.';
	}
	$email_sql = GetSQLValueString($email, 'text');
	$credential_id = (int) $credential_id;
	$site = (int) $site_id;
	$exists = mysql_query("select id from visitor_credentials where site_id=$site and user_email=$email_sql and id<>$credential_id limit 1");
	if ($exists && mysql_num_rows($exists) > 0) {
		return 'Diese E-Mail-Adresse ist bereits vergeben.';
	}
	mysql_query("update visitor_credentials set user_email=$email_sql where id=$credential_id and site_id=$site limit 1");
	return '';
}

function visitor_start_reset($email)
{
	global $site_id, $site_title, $managing_editor, $href_root, $googleurl;
	$email = trim($email);
	$email_sql = GetSQLValueString($email, 'text');
	$site = (int) $site_id;
	$q = mysql_query("select id, username, user_email from visitor_credentials where user_email=$email_sql and site_id=$site limit 1");
	if (!$q || mysql_num_rows($q) === 0) {
		return 'Wenn diese E-Mail-Adresse bekannt ist, schicken wir einen Link zum Zurücksetzen.';
	}
	$row = mysql_fetch_assoc($q);
	$token = bin2hex(random_bytes(16));
	$hash_sql = GetSQLValueString(hash('sha256', $token), 'text');
	mysql_query("update visitor_credentials set password_reset_hash=$hash_sql, password_reset_expires=date_add(now(), interval 2 day) where id=" . (int) $row['id'] . " limit 1");
	$path = isset($googleurl) && $googleurl !== '' ? $googleurl : '/';
	$link = $href_root . $path . '?task=pwd_reset&reset_string=' . rawurlencode($token);
	$to = $row['user_email'];
	$subject = $site_title . ' - Passwort zurücksetzen';
	$body = "Liebe(r) " . $row['username'] . "!\n\nMit diesem Link setzen Sie Ihr Passwort zurück:\n" . $link . "\n\nDer Link gilt zwei Tage.\n";
	$from = $managing_editor ? $managing_editor : 'noreply@localhost';
	$headers = 'From: ' . $site_title . ' <' . $from . ">\r\n";
	$sent = @mail($to, $subject, $body, $headers);
	$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
	if (!$sent && preg_match('/^(localhost|127\.0\.0\.1)(:[0-9]+)?$/', $host)) {
		@file_put_contents('/tmp/enjoyliving-mail.log', date('c') . ' ' . $to . ' ' . $link . "\n", FILE_APPEND);
	}
	return 'Wenn diese E-Mail-Adresse bekannt ist, schicken wir einen Link zum Zurücksetzen.';
}

function visitor_reset_token_row($token)
{
	global $site_id;
	if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
		return null;
	}
	$hash_sql = GetSQLValueString(hash('sha256', $token), 'text');
	$q = mysql_query("select id, user_email from visitor_credentials where password_reset_hash=$hash_sql and site_id=" . (int) $site_id . " and password_reset_expires>=now() limit 1");
	if (!$q || mysql_num_rows($q) === 0) {
		return null;
	}
	return mysql_fetch_assoc($q);
}

function visitor_finish_reset($token, $password)
{
	$row = visitor_reset_token_row($token);
	if (!$row) {
		return 'Der Link ist ungültig oder abgelaufen.';
	}
	if (strlen($password) < 8) {
		return 'Das Passwort muss mindestens 8 Zeichen haben.';
	}
	$hash_sql = GetSQLValueString(visitor_password_hash($password), 'text');
	mysql_query("update visitor_credentials set password=$hash_sql, password_reset_hash=null, password_reset_expires=null, remember_selector=null, remember_hash=null where id=" . (int) $row['id'] . " limit 1");
	return '';
}
