<?php
require_once($_SERVER['DOCUMENT_ROOT']."Connections/usrdb_enjftfxb2_12_1.php");
require_once(__DIR__ . '/includes/preview_helpers.php');

$parent_channel_id = null;
$parent_channel = null;
if ($menu_id != $home_menu_id && $menu_id != 0) {
	$parent_channel = menu_select($menu_id, 'up', '', '1', '1', '1');
	if (isset($parent_channel['id']) && !empty($parent_channel['id']) && count($parent_channel['id']) > 0) {
		$parent_channel_level = end($parent_channel['id']);
		$parent_channel_level = array_search($parent_channel_level, $parent_channel['id']);
		$parent_channel_level = $parent_channel_level - 1;
		if ($parent_channel_level >= 0) {
			$parent_channel_id = $parent_channel['id'][$parent_channel_level];
		}
	}
}

$menubar = menu_select($home_menu_id, 'down', '3', '1', '1', '1');
if (!is_array($menubar) || !isset($menubar['id'])) {
	$menubar = array('id'=>array(), 'description'=>array(), 'googleurl'=>array(), 'level_down'=>array());
}

$channels = array();
for ($i = 0; $i < count($menubar['id']); $i++) {
	if ((int)$menubar['level_down'][$i] === 0) {
		$channels[] = array(
			'id' => $menubar['id'][$i],
			'description' => $menubar['description'][$i],
			'googleurl' => $menubar['googleurl'][$i],
		);
	}
}
?>
<nav class="el-nav" id="menu" aria-label="Kanäle">
	<button type="button" class="el-menu-toggle" id="el-menu-toggle" aria-controls="el-channel-list" aria-expanded="false">Menü</button>
	<ul class="el-channel-list" id="el-channel-list">
		<?php foreach ($channels as $channel) {
			$selected = ((int)$channel['id'] === (int)$parent_channel_id) ? ' is-active' : '';
			?>
			<li class="el-channel<?php echo $selected; ?>">
				<a href="<?php echo htmlspecialchars(el_preview_href($channel['googleurl']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($channel['description'], ENT_QUOTES, 'UTF-8'); ?></a>
			</li>
		<?php } ?>
	</ul>
</nav>
<?php
if ($menu_id != $home_menu_id && $menu_id != 0 && $parent_channel_id !== null) {
	$rubriken = menu_select($parent_channel_id, 'down', '1', '1', '1', '1');
	if (!is_array($rubriken) || !isset($rubriken['id'])) {
		$rubriken = array('id'=>array(), 'description'=>array(), 'googleurl'=>array(), 'level_down'=>array());
	}
	if (count($rubriken['id']) > 0) {
		echo '<div class="menubar_submenu el-subnav">';
		$subcount = 0;
		while ($subcount < count($rubriken['id']) && isset($rubriken['googleurl'][$subcount], $rubriken['description'][$subcount])) {
			echo '<a class="submenu" href="' . htmlspecialchars(el_preview_href($rubriken['googleurl'][$subcount]), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($rubriken['description'][$subcount], ENT_QUOTES, 'UTF-8') . '</a>';
			$subcount++;
		}
		echo '</div>';
	}
}
?>
