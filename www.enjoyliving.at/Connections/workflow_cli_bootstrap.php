<?php
// CLI bootstrap for workflow tests. Not used by the website.
if (PHP_SAPI !== 'cli') {
	exit;
}
$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__) . '/';
$_SERVER['HTTP_HOST'] = '127.0.0.1';
$_SERVER['SCRIPT_NAME'] = '/cli';
$_SERVER['REQUEST_URI'] = '/';
require_once __DIR__ . '/mysql_shim.php';
require_once __DIR__ . '/pwd.php';
$hostname_usrdb_enjftfxb2 = '127.0.0.1:3307';
$database_usrdb_enjftfxb2 = 'usrdb_enjftfxb2';
$usrdb_enjftfxb2 = mysql_pconnect($hostname_usrdb_enjftfxb2, 'enjftfxb2', $db_pwd) or die(mysql_error());
mysql_select_db($database_usrdb_enjftfxb2, $usrdb_enjftfxb2);
if (!function_exists('GetSQLValueString')) {
	function GetSQLValueString($theValue, $theType, $theDefinedValue = '', $theNotDefinedValue = '')
	{
		$theValue = mysql_real_escape_string($theValue);
		switch ($theType) {
			case 'text':
				$theValue = ($theValue != '') ? "'" . $theValue . "'" : 'NULL';
				break;
			case 'int':
				$theValue = ($theValue != '') ? intval($theValue) : 'NULL';
				break;
		}
		return $theValue;
	}
}
require_once __DIR__ . '/workflow.php';
