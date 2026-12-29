<?php
if (!isset($row_id) || $row_id === '') { $row_id = 1; }
if (isset($codes_active[$row_id]) && $codes_active[$row_id] == 1 && isset($codes[$row_id]) && $codes[$row_id] !== '') {
	include $codes[$row_id];
}
?>