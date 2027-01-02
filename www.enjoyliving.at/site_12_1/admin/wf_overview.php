<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/usrdb_enjftfxb2_12_1.php';
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/workflow.php';
require_once __DIR__ . '/wf_work_ui.php';

if (test_right($_SESSION['user'], 'enter_workflow_admin') != 'true') {
	echo '<meta HTTP-EQUIV="REFRESH" content="0; url=' . $href_root . '/site_12_1/admin/papa/menu.php?men_id=' . $home_menu_id . '">';
	exit;
}
$site = (int) $site_id;
$workflows = mysql_query("select id, title, status, creation_date, finished_date, subject_type from wfl_workflows where site_id=$site order by id desc limit 100");
$overdue = mysql_query("select t.id, t.title, t.due_date, t.claimed_user_id, t.accept_date, w.title as workflow_title from wfl_tasks t join wfl_workflows w on w.id=t.workflow_id where w.site_id=$site and t.status='offen' and t.due_date < curdate() order by t.due_date");
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN">
<html>
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><title>Workflow Übersicht</title></head>
<body>
<p><a href="wf_mgt_workflows.php">Workflow anlegen</a> | <a href="wf_work.php">Meine Aufgaben</a> | <a href="papa/menu.php?men_id=<?php echo (int) $home_menu_id; ?>">Menü</a></p>
<h1>Überfällige Aufgaben</h1>
<table border="1" cellpadding="6" cellspacing="0">
	<tr><th>Fällig</th><th>Workflow</th><th>Aufgabe</th><th>Übernommen von</th></tr>
	<?php
	if ($overdue && mysql_num_rows($overdue) > 0) {
		while ($row = mysql_fetch_assoc($overdue)) {
			echo '<tr><td>' . wfl_h($row['due_date']) . '</td><td>' . wfl_h($row['workflow_title']) . '</td><td><a href="wf_work_task.php?id=' . (int) $row['id'] . '">' . wfl_h($row['title']) . '</a></td><td>' . wfl_h(wfl_claimed_label($row)) . '</td></tr>';
		}
	} else {
		echo '<tr><td colspan="4">Keine überfälligen Aufgaben.</td></tr>';
	}
	?>
</table>
<h1>Laufende und erledigte Workflows</h1>
<table border="1" cellpadding="6" cellspacing="0">
	<tr><th>Nr</th><th>Workflow</th><th>Status</th><th>Gestartet</th><th>Beendet</th><th>Bezug</th></tr>
	<?php
	if ($workflows && mysql_num_rows($workflows) > 0) {
		while ($row = mysql_fetch_assoc($workflows)) {
			echo '<tr>';
			echo '<td>' . (int) $row['id'] . '</td>';
			echo '<td>' . wfl_h($row['title']) . '</td>';
			echo '<td>' . wfl_h($row['status']) . '</td>';
			echo '<td>' . wfl_h($row['creation_date']) . '</td>';
			echo '<td>' . wfl_h($row['finished_date']) . '</td>';
			echo '<td>' . wfl_h($row['subject_type']) . '</td>';
			echo '</tr>';
		}
	} else {
		echo '<tr><td colspan="6">Noch kein Workflow gestartet.</td></tr>';
	}
	?>
</table>
</body>
</html>
