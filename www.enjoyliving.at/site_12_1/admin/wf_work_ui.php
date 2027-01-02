<?php
/**
 * Shared task-queue chrome: workflow-admin tabs, claim labels, article panel.
 */

function wfl_h($value)
{
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function wfl_open_task_tabs()
{
	if (!isset($_SESSION['wf_open_task_tabs']) || !is_array($_SESSION['wf_open_task_tabs'])) {
		$_SESSION['wf_open_task_tabs'] = array();
	}
	$clean = array();
	foreach ($_SESSION['wf_open_task_tabs'] as $id) {
		$id = (int) $id;
		if ($id > 0 && !in_array($id, $clean, true)) {
			$clean[] = $id;
		}
	}
	$_SESSION['wf_open_task_tabs'] = $clean;
	return $clean;
}

function wfl_open_task_tab($task_id)
{
	$task_id = (int) $task_id;
	$tabs = wfl_open_task_tabs();
	if ($task_id > 0 && !in_array($task_id, $tabs, true)) {
		$tabs[] = $task_id;
		$_SESSION['wf_open_task_tabs'] = $tabs;
	}
	return $tabs;
}

function wfl_close_task_tab($task_id)
{
	$task_id = (int) $task_id;
	$tabs = array();
	foreach (wfl_open_task_tabs() as $id) {
		if ($id !== $task_id) {
			$tabs[] = $id;
		}
	}
	$_SESSION['wf_open_task_tabs'] = $tabs;
	return $tabs;
}

function wfl_task_tab_title($task_id)
{
	$task_id = (int) $task_id;
	$q = mysql_query("select title from wfl_tasks where id=$task_id limit 1");
	$row = $q ? mysql_fetch_assoc($q) : null;
	if ($row && trim((string) $row['title']) !== '') {
		$title = (string) $row['title'];
		if (strlen($title) > 22) {
			$title = substr($title, 0, 22) . '…';
		}
		return $title . ' (' . $task_id . ')';
	}
	return 'Aufgabe ' . $task_id;
}

function wfl_handle_close_tab($active_task_id)
{
	if (!isset($_GET['close_tab'])) {
		return;
	}
	$closed = (int) $_GET['close_tab'];
	wfl_close_task_tab($closed);
	$active_task_id = (int) $active_task_id;
	if ($active_task_id > 0 && $closed !== $active_task_id) {
		echo '<meta HTTP-EQUIV="REFRESH" content="0; url=wf_work_task.php?id=' . $active_task_id . '">';
		exit;
	}
	echo '<meta HTTP-EQUIV="REFRESH" content="0; url=wf_work.php">';
	exit;
}

function wfl_render_task_tabs($active_task_id, $home_menu_id, $is_admin)
{
	$active_task_id = (int) $active_task_id;
	$tabs = wfl_open_task_tabs();
	$list_active = ($active_task_id <= 0);
	?>
<div>
	<div style="width:100%;background-image:url(/site_12_1/css/Element_Tops_Schatten.png);height:34px;background-repeat:repeat-x;">
		<div style="background-image:url(/site_12_1/css/Element_Tops_Schatten.png);background-repeat:repeat-x;height:34px;width:34px;float:left"></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_links.png);width:4px;height:34px;float:left"></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_taste_Mitte.png);background-repeat:repeat-x;height:18px; min-width:200px; float:left; text-align:left; padding:8px;<?php echo $list_active ? ' font-weight:bolder; text-decoration:underline' : ''; ?>">
			<?php if ($list_active) { echo 'Meine Aufgaben'; } else { echo '<a href="wf_work.php">Meine Aufgaben</a>'; } ?>
		</div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_rechts.png);width:4px;height:34px;float:left"></div>
		<div style="clear:right"></div>
		<?php if ($is_admin) { ?>
		<div style="background-image:url(/site_12_1/css/Element_Tops_Schatten.png);background-repeat:repeat-x;height:34px;width:34px;float:left"></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_links.png);width:4px;height:34px;float:left"></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_taste_Mitte.png);background-repeat:repeat-x;height:18px; min-width:200px; float:left; text-align:left; padding:8px"><a href="wf_overview.php">Workflow übersicht</a></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_rechts.png);width:4px;height:34px;float:left"></div>
		<div style="clear:right"></div>
		<?php } ?>
		<div style="background-image:url(/site_12_1/css/Element_Tops_Schatten.png);background-repeat:repeat-x;height:34px;width:34px;float:left"></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_links.png);width:4px;height:34px;float:left"></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_taste_Mitte.png);background-repeat:repeat-x;height:34px; float:left; text-align:left; padding:3px"><a href="papa/menu.php?men_id=<?php echo (int) $home_menu_id; ?>"><img src="/site_12_1/css/button_menu.png" title="Zurück zur Menüverwaltung"></a></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_rechts.png);width:4px;height:34px;float:left"></div>
		<div style="clear:right"></div>
		<?php foreach ($tabs as $tab_id) {
			$tab_active = ($tab_id === $active_task_id);
			?>
		<div style="background-image:url(/site_12_1/css/Element_Tops_Schatten.png);background-repeat:repeat-x;height:34px;width:34px;float:left"></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_links.png);width:4px;height:34px;float:left"></div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_taste_Mitte.png);background-repeat:repeat-x;height:18px; min-width:160px; float:left; text-align:left; padding:8px;<?php echo $tab_active ? ' font-weight:bolder; text-decoration:underline' : ''; ?>">
			<?php if ($tab_active) { echo wfl_h(wfl_task_tab_title($tab_id)); } else { echo '<a href="wf_work_task.php?id=' . (int) $tab_id . '">' . wfl_h(wfl_task_tab_title($tab_id)) . '</a>'; } ?>
			<a href="<?php echo $active_task_id > 0 ? 'wf_work_task.php?id=' . (int) $active_task_id . '&amp;close_tab=' . (int) $tab_id : 'wf_work.php?close_tab=' . (int) $tab_id; ?>" title="Tab schließen" style="margin-left:8px; text-decoration:none; font-weight:bolder;">x</a>
		</div>
		<div style="background-image:url(/site_12_1/css/Element_Tops_rechts.png);width:4px;height:34px;float:left"></div>
		<div style="clear:right"></div>
		<?php } ?>
	</div>
</div>
<div style="clear:left;"></div>
	<?php
}

function wfl_claimed_label($row)
{
	if (empty($row['claimed_user_id'])) {
		return '';
	}
	$name = wfl_claimed_username($row['claimed_user_id']);
	$ago = wfl_ago(isset($row['accept_date']) ? $row['accept_date'] : '');
	if ($name === '') {
		$name = 'User ' . (int) $row['claimed_user_id'];
	}
	if ($ago !== '') {
		return $name . ', ' . $ago;
	}
	return $name;
}

function wfl_render_task_rows($rows, $mode)
{
	if (!$rows) {
		echo '<tr><td colspan="7">Keine Aufgaben.</td></tr>';
		return;
	}
	foreach ($rows as $row) {
		$eingang = trim((string) $row['customer_input']);
		if (strlen($eingang) > 80) {
			$eingang = substr($eingang, 0, 80) . '…';
		}
		echo '<tr>';
		echo '<td>' . wfl_h($row['due_date']) . '</td>';
		echo '<td>' . wfl_h($row['workflow_title']) . '</td>';
		echo '<td>' . wfl_h($row['title']) . '</td>';
		echo '<td>' . wfl_h($eingang) . '</td>';
		echo '<td>' . wfl_h(wfl_claimed_label($row)) . '</td>';
		echo '<td><a href="wf_work_task.php?id=' . (int) $row['id'] . '">öffnen</a></td>';
		echo '<td>';
		if ($mode === 'team') {
			echo '<form method="post" action="wf_work.php" style="margin:0">';
			echo '<input type="hidden" name="id" value="' . (int) $row['id'] . '">';
			echo '<input type="hidden" name="work_action" value="claim">';
			echo '<input type="submit" value="Übernehmen">';
			echo '</form>';
		}
		echo '</td>';
		echo '</tr>';
	}
}

function wfl_article_search_rows($site_id, $query)
{
	$site_id = (int) $site_id;
	$query = trim((string) $query);
	$where = "h.site_id=$site_id";
	if ($query !== '') {
		if (ctype_digit($query)) {
			$where .= ' and (m.id=' . (int) $query . " or m.description like '%" . mysql_real_escape_string($query) . "%')";
		} else {
			$where .= " and m.description like '%" . mysql_real_escape_string($query) . "%'";
		}
	}
	$rows = array();
	$q = mysql_query("select m.id, m.description from menu m join menu_hierarchy h on h.menu_id=m.id where $where order by m.id desc limit 20");
	if ($q) {
		while ($row = mysql_fetch_assoc($q)) {
			$rows[] = $row;
		}
	}
	return $rows;
}

function wfl_article_title($menu_id)
{
	$menu_id = (int) $menu_id;
	$q = mysql_query("select description from menu where id=$menu_id limit 1");
	$row = $q ? mysql_fetch_assoc($q) : null;
	return $row ? (string) $row['description'] : ('Artikel ' . $menu_id);
}
