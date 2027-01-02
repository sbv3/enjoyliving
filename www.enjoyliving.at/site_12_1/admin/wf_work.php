<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/usrdb_enjftfxb2_12_1.php';
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/workflow.php';
require_once __DIR__ . '/wf_work_ui.php';

$is_admin = test_right($_SESSION['user'], 'enter_workflow_admin') == 'true';
$can_execute = test_right($_SESSION['user'], 'execute_workflow') == 'true';
if (!$is_admin && !$can_execute) {
	echo '<meta HTTP-EQUIV="REFRESH" content="0; url=' . $href_root . '/site_12_1/admin/papa/menu.php?men_id=' . $home_menu_id . '">';
	exit;
}

$user_id = (int) $_SESSION['user_id'];
$site = (int) $site_id;
$message = '';

wfl_handle_close_tab(0);

if (isset($_POST['work_action']) && $_POST['work_action'] === 'claim') {
	$claim_id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
	$result = wfl_claim_task($claim_id, $user_id, $is_admin);
	$message = !empty($result['ok']) ? 'Aufgabe übernommen.' : $result['error'];
}

$groups = wfl_user_group_ids($user_id);
$group_sql = count($groups) ? implode(',', $groups) : '0';
$where = "(w.site_id=$site or (w.site_id=7 and w.subject_type in ('shop_order','shop_return'))) and t.status='offen' and t.template_task_id in (select id from wfl_tasks_templates where task_type<>'Ende')";
if (!$is_admin) {
	$where .= " and t.user_group_id in ($group_sql)";
}

$select = "select t.id, t.title, t.due_date, t.claimed_user_id, t.accept_date, t.user_group_id, w.id as workflow_id, w.title as workflow_title, w.customer_input, w.subject_type from wfl_tasks t join wfl_workflows w on w.id=t.workflow_id where $where";
$team_q = mysql_query($select . " and (t.claimed_user_id is null or t.claimed_user_id=0) order by t.due_date, t.id");
$mine_q = mysql_query($select . " and t.claimed_user_id=$user_id order by t.due_date, t.id");
$team_rows = array();
$mine_rows = array();
if ($team_q) {
	while ($row = mysql_fetch_assoc($team_q)) {
		$team_rows[] = $row;
	}
}
if ($mine_q) {
	while ($row = mysql_fetch_assoc($mine_q)) {
		$mine_rows[] = $row;
	}
}
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN">
<html>
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><title>Meine Aufgaben</title></head>
<body>
<?php wfl_render_task_tabs(0, $home_menu_id, $is_admin); ?>
<?php if ($message !== '') { echo '<p>' . wfl_h($message) . '</p>'; } ?>
<h1>Team-Aufgaben</h1>
<p>Nicht übernommene Aufgaben. Übernehmen legt die Aufgabe in Meine Aufgaben. Erledigen geht erst danach.</p>
<table border="1" cellpadding="6" cellspacing="0">
	<tr><th>Fällig</th><th>Workflow</th><th>Aufgabe</th><th>Eingang</th><th>Übernommen von</th><th></th><th></th></tr>
	<?php wfl_render_task_rows($team_rows, 'team'); ?>
</table>
<h1>Meine Aufgaben</h1>
<p>Nur diese übernommenen Aufgaben können bearbeitet und erledigt werden.</p>
<table border="1" cellpadding="6" cellspacing="0">
	<tr><th>Fällig</th><th>Workflow</th><th>Aufgabe</th><th>Eingang</th><th>Übernommen von</th><th></th><th></th></tr>
	<?php wfl_render_task_rows($mine_rows, 'mine'); ?>
</table>
</body>
</html>
