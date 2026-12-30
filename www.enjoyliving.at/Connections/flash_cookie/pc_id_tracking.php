<?php
require_once dirname(__DIR__) . '/browser_id.php';
$enjoyliving_pc_id = enjoyliving_browser_id();
$enjoyliving_pc_googleurl = isset($googleurl) ? $googleurl : '';
$enjoyliving_pc_menu_id = isset($menu_id) ? $menu_id : '';
?>
<script type="text/javascript">
(function () {
	var pc_id = <?php echo json_encode($enjoyliving_pc_id); ?>;
	var googleurl = <?php echo json_encode($enjoyliving_pc_googleurl); ?>;
	var menu_id = <?php echo json_encode((string) $enjoyliving_pc_menu_id); ?>;
	if (!pc_id || !googleurl || !menu_id) {
		return;
	}
	if (typeof update_statistik_pc_id === 'function') {
		update_statistik_pc_id(pc_id, googleurl, menu_id);
	}
})();
</script>
