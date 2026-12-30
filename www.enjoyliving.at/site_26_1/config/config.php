<?php
#ini_set("session.use_trans_sid", "0"); 
require_once("pwd.php");
$dbhost= "127.0.0.1:3307";
$dbuser= "enjftfxb2";
$dbpassword= $db_pwd;
$dbdatabase= "usrdb_enjftfxb2";
require_once dirname(__DIR__, 2) . '/Connections/mysql_shim.php';
mysql_connect("$dbhost","$dbuser","$dbpassword") or die ("Could not connect to the server...");
mysql_select_db("$dbdatabase");
?>

<?php
if (!function_exists("GetSQLValueString")) {
function GetSQLValueString($theValue, $theType, $theDefinedValue = "", $theNotDefinedValue = "") 
{
  if (PHP_VERSION < 6) {
    $theValue = get_magic_quotes_gpc() ? stripslashes($theValue) : $theValue;
  }

  $theValue = function_exists("mysql_real_escape_string") ? mysql_real_escape_string($theValue) : mysql_escape_string($theValue);

  switch ($theType) {
    case "text":
      $theValue = ($theValue != "") ? "'" . $theValue . "'" : "NULL";
      break;    
    case "long":
    case "int":
      $theValue = ($theValue != "") ? intval($theValue) : "NULL";
      break;
    case "double":
      $theValue = ($theValue != "") ? doubleval($theValue) : "NULL";
      break;
    case "date":
      $theValue = ($theValue != "") ? "'" . $theValue . "'" : "NULL";
      break;
    case "defined":
      $theValue = ($theValue != "") ? $theDefinedValue : $theNotDefinedValue;
      break;
  }
  return $theValue;
}
}
?>