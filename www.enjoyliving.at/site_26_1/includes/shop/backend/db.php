<?php
/**
 * Shop database connection. Uses environment credentials when present,
 * otherwise the existing CMS connection files. Never prints secrets.
 */

if (!function_exists('shop_db')) {
	function shop_db() {
		static $db = null;
		static $failed = false;
		if ($db instanceof mysqli) {
			return $db;
		}
		if ($failed) {
			return null;
		}

		$host = getenv('enjoyliving_domain');
		$user = getenv('enjoyliving_db_user');
		$pwd = getenv('enjoyliving_db_pwd');
		$name = getenv('enjoyliving_db');
		$port = 3307;

		if (!$host || !$user || $pwd === false || $pwd === null || !$name) {
			$root = dirname(__DIR__, 4);
			$pwd_file = $root . '/Connections/pwd.php';
			$link_file = $root . '/Connections/db_link.php';
			if (is_file($pwd_file)) {
				require_once $pwd_file;
			}
			if (is_file($link_file)) {
				require_once $link_file;
			}
			foreach (get_defined_vars() as $var_name => $var_value) {
				if (strpos($var_name, 'hostname_') === 0 && is_string($var_value) && $var_value !== '') {
					if (strpos($var_value, ':') !== false) {
						$parts = explode(':', $var_value, 2);
						$host = $parts[0];
						$port = (int)$parts[1];
					} else {
						$host = $var_value;
					}
				}
				if (strpos($var_name, 'username_') === 0 && is_string($var_value) && $var_value !== '') {
					$user = $var_value;
				}
				if (strpos($var_name, 'database_') === 0 && is_string($var_value) && $var_value !== '') {
					$name = $var_value;
				}
			}
			if (isset($db_pwd)) {
				$pwd = $db_pwd;
			}
		}

		if (!$host || !$user || $pwd === false || $pwd === null || !$name) {
			$failed = true;
			return null;
		}

		mysqli_report(MYSQLI_REPORT_OFF);
		$mysqli = @new mysqli($host, $user, $pwd, $name, $port);
		if ($mysqli->connect_error) {
			$failed = true;
			return null;
		}
		$mysqli->set_charset('utf8mb4');
		$db = $mysqli;
		return $db;
	}
}

if (!function_exists('shop_db_ready')) {
	function shop_db_ready() {
		$db = shop_db();
		if (!$db) {
			return false;
		}
		$q = $db->query("SHOW TABLES LIKE 'shops'");
		return $q && $q->num_rows > 0;
	}
}

if (!function_exists('shop_esc')) {
	function shop_esc($value) {
		$db = shop_db();
		return $db ? $db->real_escape_string((string)$value) : addslashes((string)$value);
	}
}

if (!function_exists('shop_q')) {
	function shop_q($sql) {
		$db = shop_db();
		if (!$db) {
			return false;
		}
		return $db->query($sql);
	}
}

if (!function_exists('shop_one')) {
	function shop_one($sql) {
		$q = shop_q($sql);
		if (!$q) {
			return null;
		}
		$row = $q->fetch_assoc();
		return $row ? $row : null;
	}
}

if (!function_exists('shop_all')) {
	function shop_all($sql) {
		$q = shop_q($sql);
		$rows = array();
		if ($q) {
			while ($row = $q->fetch_assoc()) {
				$rows[] = $row;
			}
		}
		return $rows;
	}
}

if (!function_exists('shop_insert_id')) {
	function shop_insert_id() {
		$db = shop_db();
		return $db ? (int)$db->insert_id : 0;
	}
}
