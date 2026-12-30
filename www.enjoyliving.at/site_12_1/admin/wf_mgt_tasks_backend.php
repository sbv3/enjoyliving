<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/usrdb_enjftfxb2_12_1.php';
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/workflow.php';

if (empty($_SESSION['user']) || test_right($_SESSION['user'], 'enter_workflow_admin') != 'true') {
	http_response_code(403);
	echo 'Keine Berechtigung.';
	exit;
}

$allowed = array(
	'title' => 'text',
	'description' => 'text',
	'user_group_id' => 'int',
	'due_date_distance' => 'int',
	'task_type' => 'text',
	'decision_a_task' => 'int',
	'decision_b_task' => 'int',
	'is_menu_id' => 'int',
	'money_value' => 'text',
	'next_task_id' => 'int',
	'comment_type' => 'int',
	'ja_label' => 'text',
	'nein_label' => 'text',
);

$task = isset($_POST['task']) ? $_POST['task'] : '';
if ($task === 'update_task_prop') {
	$prop = isset($_POST['name']) ? $_POST['name'] : '';
	$task_id = isset($_POST['pk']) ? (int) $_POST['pk'] : 0;
	$value = isset($_POST['value']) ? $_POST['value'] : '';
	if (is_array($value)) {
		$value = implode(',', $value);
	}
	if ($task_id > 0 && isset($allowed[$prop])) {
		$value_sql = GetSQLValueString($value, $allowed[$prop] === 'int' ? 'int' : 'text');
		mysql_query("update wfl_tasks_templates set `$prop`=$value_sql where id=$task_id limit 1") or die(mysql_error());
		$row_q = mysql_query("select wfl_id, task_type, next_task_id, decision_a_task, decision_b_task from wfl_tasks_templates where id=$task_id limit 1");
		$row = mysql_fetch_assoc($row_q);
		$wfl_id = (int) $row['wfl_id'];
		mysql_query("delete from wfl_transitions where from_task_id=$task_id");
		if (($row['task_type'] === 'Start' || $row['task_type'] === 'Aktion') && (int) $row['next_task_id'] > 0) {
			mysql_query("insert into wfl_transitions (wfl_id, from_task_id, outcome, to_task_id) values ($wfl_id, $task_id, 'weiter', " . (int) $row['next_task_id'] . ")");
		}
		if ($row['task_type'] === 'Entscheidung') {
			if ((int) $row['decision_a_task'] > 0) {
				mysql_query("insert into wfl_transitions (wfl_id, from_task_id, outcome, to_task_id) values ($wfl_id, $task_id, 'ja', " . (int) $row['decision_a_task'] . ")");
			}
			if ((int) $row['decision_b_task'] > 0) {
				mysql_query("insert into wfl_transitions (wfl_id, from_task_id, outcome, to_task_id) values ($wfl_id, $task_id, 'nein', " . (int) $row['decision_b_task'] . ")");
			}
		}
	}
}
