<?php
/**
 * MySQL → mysqli compatibility shim for PHP 8.x
 * Include this file once before any mysql_* calls (e.g. at top of usrdb_enjftfxb2_12_1.php).
 * Requires: db_link.php and pwd.php to be loaded first only if you use them for connection;
 * this file only defines the function wrappers.
 */

if (defined('ENJOYLIVING_MYSQL_SHIM')) {
    return; // already loaded
}
define('ENJOYLIVING_MYSQL_SHIM', 1);

// PHP 8.1+ mysqli throws by default; old mysql_* returned false and let the page continue.
mysqli_report(MYSQLI_REPORT_OFF);

$GLOBALS['__mysqli_default_link'] = null;

function _mysql_connect_impl($hostname, $username, $password) {
    $host = $hostname;
    $port = 3306;
    if (strpos($hostname, ':') !== false) {
        list($host, $port) = explode(':', $hostname, 2);
        $port = (int) $port;
    }
    $conn = @mysqli_connect($host, $username, $password, '', $port);
    if (!$conn) {
        return false;
    }
    // menu/sites are utf8; article text is latin1. utf8mb4 converts both to UTF-8.
    @mysqli_set_charset($conn, 'utf8mb4');
    // CMS text columns use utf8_unicode_ci. The utf8mb4 default general_ci cannot compare with them.
    @mysqli_query($conn, "SET collation_connection = 'utf8mb4_unicode_ci'");
    // CMS date fields use 0000-00-00 for "unset". Keep the rest of sql_mode.
    $mode_sql = @mysqli_query($conn, 'SELECT @@SESSION.sql_mode');
    if ($mode_sql) {
        $mode_row = mysqli_fetch_row($mode_sql);
        $mode = ($mode_row && isset($mode_row[0])) ? $mode_row[0] : '';
        $parts = array();
        foreach (explode(',', $mode) as $part) {
            $part = trim($part);
            if ($part === '' || $part === 'NO_ZERO_DATE' || $part === 'NO_ZERO_IN_DATE') {
                continue;
            }
            $parts[] = $part;
        }
        @mysqli_query($conn, "SET SESSION sql_mode = '" . mysqli_real_escape_string($conn, implode(',', $parts)) . "'");
    }
    $GLOBALS['__mysqli_default_link'] = $conn;
    return $conn;
}

function mysql_connect($hostname, $username, $password) {
    return _mysql_connect_impl($hostname, $username, $password);
}

function mysql_pconnect($hostname, $username, $password) {
    return _mysql_connect_impl($hostname, $username, $password);
}

function _mysql_link($link = null) {
    $link = $link ?? $GLOBALS['__mysqli_default_link'];
    return ($link instanceof mysqli) ? $link : null;
}

function mysql_select_db($database, $link = null) {
    $link = _mysql_link($link);
    return $link ? mysqli_select_db($link, $database) : false;
}

function mysql_query($query, $link = null) {
    $link = _mysql_link($link);
    return $link ? mysqli_query($link, $query) : false;
}

function mysql_fetch_assoc($result) {
    return ($result instanceof mysqli_result) ? $result->fetch_assoc() : null;
}

function mysql_fetch_row($result) {
    return ($result instanceof mysqli_result) ? $result->fetch_row() : null;
}

function mysql_fetch_object($result) {
    return ($result instanceof mysqli_result) ? $result->fetch_object() : null;
}

if (!defined('MYSQL_ASSOC')) {
    define('MYSQL_ASSOC', 1);
}
if (!defined('MYSQL_NUM')) {
    define('MYSQL_NUM', 2);
}
if (!defined('MYSQL_BOTH')) {
    define('MYSQL_BOTH', 3);
}

function mysql_fetch_array($result, $result_type = MYSQL_BOTH) {
    if (!($result instanceof mysqli_result)) {
        return null;
    }
    $map = array(
        MYSQL_ASSOC => MYSQLI_ASSOC,
        MYSQL_NUM => MYSQLI_NUM,
        MYSQL_BOTH => MYSQLI_BOTH,
    );
    $type = isset($map[$result_type]) ? $map[$result_type] : MYSQLI_BOTH;
    return $result->fetch_array($type);
}

function mysql_data_seek($result, $offset) {
    if (!($result instanceof mysqli_result)) {
        return false;
    }
    return $result->data_seek((int) $offset);
}

function mysql_affected_rows($link = null) {
    $link = _mysql_link($link);
    return $link ? mysqli_affected_rows($link) : -1;
}

function mysql_errno($link = null) {
    $link = _mysql_link($link);
    return $link ? mysqli_errno($link) : 0;
}

function mysql_close($link = null) {
    $link = _mysql_link($link);
    if (!$link) {
        return false;
    }
    $ok = mysqli_close($link);
    if ($GLOBALS['__mysqli_default_link'] === $link) {
        $GLOBALS['__mysqli_default_link'] = null;
    }
    return $ok;
}

function mysql_num_rows($result) {
    return ($result instanceof mysqli_result) ? $result->num_rows : 0;
}

function mysql_numrows($result) {
    return mysql_num_rows($result);
}

function mysql_error($link = null) {
    $link = _mysql_link($link);
    return $link ? mysqli_error($link) : '';
}

function mysql_insert_id($link = null) {
    $link = _mysql_link($link);
    return $link ? mysqli_insert_id($link) : 0;
}

function mysql_free_result($result) {
    if ($result instanceof mysqli_result) {
        $result->free();
    }
}

function mysql_escape_string($string) {
    $link = _mysql_link(null);
    return $link ? mysqli_real_escape_string($link, $string) : addslashes($string);
}

function mysql_real_escape_string($string, $link = null) {
    $link = _mysql_link($link);
    return $link ? mysqli_real_escape_string($link, $string) : addslashes($string);
}

// PHP 8: get_magic_quotes_gpc() was removed; stub so existing code doesn't fatal
if (!function_exists('get_magic_quotes_gpc')) {
    function get_magic_quotes_gpc() {
        return false;
    }
}
