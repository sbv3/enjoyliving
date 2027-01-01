<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/usrdb_enjftfxb2_12_1.php';
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/workflow.php';

$is_admin = test_right($_SESSION['user'], 'enter_workflow_admin') == 'true';
$can_execute = test_right($_SESSION['user'], 'execute_workflow') == 'true';
if (!$is_admin && !$can_execute) {
	echo '<meta HTTP-EQUIV="REFRESH" content="0; url=' . $href_root . '/site_12_1/admin/papa/menu.php?men_id=' . $home_menu_id . '">';
	exit;
}

$user_id = (int) $_SESSION['user_id'];
$site = (int) $site_id;
$groups = wfl_user_group_ids($user_id);
$group_sql = count($groups) ? implode(',', $groups) : '0';
$where = "(w.site_id=$site or (w.site_id=7 and w.subject_type in ('shop_order','shop_return'))) and t.status='offen' and t.template_task_id in (select id from wfl_tasks_templates where task_type<>'Ende')";
if (!$is_admin) {
	$where .= " and t.user_group_id in ($group_sql)";
}
$tasks = mysql_query("select t.id, t.title, t.due_date, t.claimed_user_id, t.user_group_id, w.id as workflow_id, w.title as workflow_title, w.customer_input, w.subject_type from wfl_tasks t join wfl_workflows w on w.id=t.workflow_id where $where order by t.due_date, t.id");
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN">
<html>
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><title>Meine Aufgaben</title></head>
<body>
<p><a href="papa/menu.php?men_id=<?php echo (int) $home_menu_id; ?>">Zurück zum Menü</a>
<?php if ($is_admin) { ?> | <a href="wf_mgt_workflows.php">Workflow admin</a> | <a href="wf_overview.php">Übersicht</a><?php } ?></p>
<h1>Meine Aufgaben</h1>
<table border="1" cellpadding="6" cellspacing="0">
	<tr><th>Fällig</th><th>Workflow</th><th>Aufgabe</th><th>Eingang</th><th>Übernommen</th><th></th></tr>
	<?php
	if ($tasks && mysql_num_rows($tasks) > 0) {
		while ($row = mysql_fetch_assoc($tasks)) {
			$claimed = '';
			if (!empty($row['claimed_user_id'])) {
				$uq = mysql_query('select username from user_users where ID=' . (int) $row['claimed_user_id'] . ' limit 1');
				$ur = $uq ? mysql_fetch_assoc($uq) : null;
				$claimed = $ur ? $ur['username'] : '';
			}
			echo '<tr>';
			echo '<td>' . htmlspecialchars((string) $row['due_date'], ENT_QUOTES, 'UTF-8') . '</td>';
			echo '<td>' . htmlspecialchars($row['workflow_title'], ENT_QUOTES, 'UTF-8') . '</td>';
			echo '<td>' . htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') . '</td>';
			$eingang = trim((string) $row['customer_input']);
			if (strlen($eingang) > 80) {
				$eingang = substr($eingang, 0, 80) . '…';
			}
			echo '<td>' . htmlspecialchars($eingang, ENT_QUOTES, 'UTF-8') . '</td>';
			echo '<td>' . htmlspecialchars($claimed, ENT_QUOTES, 'UTF-8') . '</td>';
			echo '<td><a href="wf_work_task.php?id=' . (int) $row['id'] . '">öffnen</a></td>';
			echo '</tr>';
		}
	} else {
		echo '<tr><td colspan="6">Keine offenen Aufgaben.</td></tr>';
	}
	?>
</table>
</body>
</html>
