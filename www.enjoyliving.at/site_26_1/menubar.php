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

$kopf_links = el_preview_active_site_menu_links($site_id, array('kopf'));
$fuss_links = el_preview_active_site_menu_links($site_id, array('fuss', 'cookie'));
?>
<nav class="el-nav" id="menu" aria-label="Kanäle">
	<button type="button" class="el-menu-toggle" id="el-menu-toggle" aria-controls="el-channel-list" aria-expanded="false" aria-label="Menü">
		<span class="el-menu-toggle-icon" aria-hidden="true">
			<svg viewBox="0 0 22 16" width="22" height="16" focusable="false">
				<rect class="el-bar el-bar-top" x="0" y="0" width="22" height="2"></rect>
				<rect class="el-bar el-bar-mid" x="0" y="7" width="22" height="2"></rect>
				<rect class="el-bar el-bar-bottom" x="0" y="14" width="22" height="2"></rect>
			</svg>
		</span>
	</button>
	<ul class="el-pc-channels" aria-label="Kanäle">
		<?php foreach ($channels as $channel) {
			$selected = ((int)$channel['id'] === (int)$parent_channel_id) ? ' is-active' : '';
			?>
			<li class="el-pc-channel<?php echo $selected; ?>">
				<a href="<?php echo htmlspecialchars(el_preview_href($channel['googleurl']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($channel['description'], ENT_QUOTES, 'UTF-8'); ?></a>
			</li>
		<?php } ?>
	</ul>
	<ul class="el-channel-list" id="el-channel-list">
		<?php foreach ($channels as $channel) {
			$selected = ((int)$channel['id'] === (int)$parent_channel_id) ? ' is-active' : '';
			?>
			<li class="el-channel<?php echo $selected; ?>">
				<a href="<?php echo htmlspecialchars(el_preview_href($channel['googleurl']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($channel['description'], ENT_QUOTES, 'UTF-8'); ?></a>
			</li>
		<?php } ?>
		<?php if (count($kopf_links) > 0 || count($fuss_links) > 0) { ?>
			<li class="el-menu-bottom">
				<ul class="el-menu-bottom-list">
		<?php if (count($kopf_links) > 0) { ?>
			<li class="el-menu-rule" aria-hidden="true"></li>
			<?php foreach ($kopf_links as $kopf_link) { ?>
			<li class="el-channel el-menu-meta">
				<a href="<?php echo htmlspecialchars($kopf_link['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($kopf_link['label'], ENT_QUOTES, 'UTF-8'); ?></a>
			</li>
			<?php } ?>
		<?php } ?>
		<?php if (count($fuss_links) > 0) { ?>
			<li class="el-menu-rule" aria-hidden="true"></li>
			<?php foreach ($fuss_links as $fuss_link) { ?>
			<li class="el-channel el-menu-meta">
				<a href="<?php echo htmlspecialchars($fuss_link['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($fuss_link['label'], ENT_QUOTES, 'UTF-8'); ?></a>
			</li>
			<?php } ?>
		<?php } ?>
				</ul>
			</li>
		<?php } ?>
	</ul>
</nav>

