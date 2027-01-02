<?php
/**
 * Local-only mysql_* shim over SQLite so PR 3 workflow.php can run without MySQL.
 * Never points at the production database.
 */

$GLOBALS['wfl_sqlite'] = null;
$GLOBALS['wfl_results'] = array();
$GLOBALS['wfl_result_seq'] = 0;

function wfl_sqlite_open($path)
{
	$GLOBALS['wfl_sqlite'] = new SQLite3($path);
	$GLOBALS['wfl_sqlite']->busyTimeout(5000);
}

function GetSQLValueString($theValue, $theType, $theDefinedValue = '', $theNotDefinedValue = '')
{
	if ($theValue === null) {
		return 'NULL';
	}
	$theValue = (string) $theValue;
	switch ($theType) {
		case 'int':
			return (string) intval($theValue);
		default:
			return "'" . str_replace("'", "''", $theValue) . "'";
	}
}

function wfl_sqlite_rewrite($sql)
{
	return preg_replace('/\bif\s*\(/i', 'iif(', $sql);
}

function mysql_query($sql)
{
	$db = $GLOBALS['wfl_sqlite'];
	$sql = wfl_sqlite_rewrite($sql);
	$trimmed = ltrim($sql);
	if (preg_match('/^(select|pragma)/i', $trimmed)) {
		$result = $db->query($sql);
		if ($result === false) {
			fwrite(STDERR, $db->lastErrorMsg() . "\nSQL: " . $sql . "\n");
			return false;
		}
		$rows = array();
		while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
			$rows[] = $row;
		}
		$GLOBALS['wfl_result_seq']++;
		$id = $GLOBALS['wfl_result_seq'];
		$GLOBALS['wfl_results'][$id] = array('rows' => $rows, 'i' => 0);
		return $id;
	}
	$ok = $db->exec($sql);
	if ($ok === false) {
		fwrite(STDERR, $db->lastErrorMsg() . "\nSQL: " . $sql . "\n");
		return false;
	}
	return true;
}

function mysql_fetch_assoc($result)
{
	if (!is_int($result) || !isset($GLOBALS['wfl_results'][$result])) {
		return false;
	}
	$handle = &$GLOBALS['wfl_results'][$result];
	if ($handle['i'] >= count($handle['rows'])) {
		return false;
	}
	$row = $handle['rows'][$handle['i']];
	$handle['i']++;
	return $row;
}

function mysql_num_rows($result)
{
	if (!is_int($result) || !isset($GLOBALS['wfl_results'][$result])) {
		return 0;
	}
	return count($GLOBALS['wfl_results'][$result]['rows']);
}

function mysql_insert_id()
{
	return (int) $GLOBALS['wfl_sqlite']->lastInsertRowID();
}
