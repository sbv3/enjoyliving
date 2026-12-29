<?php
if (!isset($row_id) || $row_id === '') { $row_id = 1; }
if (isset($codes_active[$row_id]) && $codes_active[$row_id] == 1 && isset($codes[$row_id]) && $codes[$row_id] !== '') {
	$code_path = $codes[$row_id];
	$resolved = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/site_26_1/' . ltrim($code_path, '/');
	include file_exists($resolved) ? $resolved : $code_path;
}
?>
