<?php
/**
 * Workflow execution.
 * Definitions live in wfl_*_templates. Running work lives in wfl_workflows and wfl_tasks.
 */

function wfl_sql($value, $type = 'text')
{
	return GetSQLValueString($value, $type);
}

function wfl_now()
{
	return date('Y-m-d H:i:s');
}

function wfl_event($workflow_id, $task_id, $user_id, $visitor_credential_id, $event_type, $detail)
{
	$workflow_id = (int) $workflow_id;
	$task_sql = $task_id ? (int) $task_id : 'NULL';
	$user_sql = $user_id ? (int) $user_id : 'NULL';
	$visitor_sql = $visitor_credential_id ? (int) $visitor_credential_id : 'NULL';
	$type_sql = wfl_sql($event_type, 'text');
	$detail_sql = wfl_sql($detail, 'text');
	$now_sql = wfl_sql(wfl_now(), 'text');
	mysql_query("insert into wfl_events (workflow_id, task_id, user_id, visitor_credential_id, event_type, detail, created) values ($workflow_id, $task_sql, $user_sql, $visitor_sql, $type_sql, $detail_sql, $now_sql)");
}

function wfl_user_group_ids($user_id)
{
	$user_id = (int) $user_id;
	$ids = array();
	$q = mysql_query("select groups_ID from user_users_x_groups where users_ID=$user_id");
	if ($q) {
		while ($row = mysql_fetch_assoc($q)) {
			$ids[] = (int) $row['groups_ID'];
		}
	}
	return $ids;
}

function wfl_template_start_task($template_id)
{
	$template_id = (int) $template_id;
	$q = mysql_query("select * from wfl_tasks_templates where wfl_id=$template_id and task_type='Start' order by id limit 1");
	if ($q && mysql_num_rows($q) > 0) {
		return mysql_fetch_assoc($q);
	}
	return null;
}

function wfl_template_task($task_id)
{
	$task_id = (int) $task_id;
	$q = mysql_query("select * from wfl_tasks_templates where id=$task_id limit 1");
	if ($q && mysql_num_rows($q) > 0) {
		return mysql_fetch_assoc($q);
	}
	return null;
}

function wfl_next_template_task($from_task_id, $outcome)
{
	$from_task_id = (int) $from_task_id;
	$outcome_sql = wfl_sql($outcome, 'text');
	$q = mysql_query("select to_task_id from wfl_transitions where from_task_id=$from_task_id and outcome=$outcome_sql limit 1");
	if ($q && mysql_num_rows($q) > 0) {
		$row = mysql_fetch_assoc($q);
		return wfl_template_task($row['to_task_id']);
	}
	return null;
}

function wfl_open_instance_task($workflow_id, $template_task, $site_id)
{
	$workflow_id = (int) $workflow_id;
	$due_days = (int) $template_task['due_date_distance'];
	if ($due_days <= 0) {
		$due_days = 7;
	}
	$title = wfl_sql($template_task['title'], 'text');
	$description = wfl_sql($template_task['description'], 'text');
	$due = wfl_sql(date('Y-m-d', strtotime('+' . $due_days . ' day')), 'text');
	$now = wfl_sql(wfl_now(), 'text');
	$group_id = (int) $template_task['user_group_id'];
	$template_task_id = (int) $template_task['id'];
	$status = ($template_task['task_type'] === 'Ende') ? 'erledigt' : 'offen';
	$status_sql = wfl_sql($status, 'text');
	$finish_sql = ($status === 'erledigt') ? $now : 'NULL';
	mysql_query("insert into wfl_tasks (title, description, due_date, assign_date, accept_date, finish_date, result, user_id, workflow_id, template_task_id, user_group_id, status, outcome, comment, claimed_user_id) values ($title, $description, $due, $now, NULL, $finish_sql, '', NULL, $workflow_id, $template_task_id, $group_id, $status_sql, NULL, NULL, NULL)");
	return (int) mysql_insert_id();
}

function wfl_close_if_end($workflow_id, $template_task, $answer)
{
	if (!$template_task || $template_task['task_type'] !== 'Ende') {
		return;
	}
	$workflow_id = (int) $workflow_id;
	$now = wfl_sql(wfl_now(), 'text');
	$answer_sql = wfl_sql($answer, 'text');
	mysql_query("update wfl_workflows set status='erledigt', finished_date=$now, customer_answer=if($answer_sql is null or $answer_sql='', customer_answer, $answer_sql) where id=$workflow_id limit 1");
	$wf = mysql_query("select subject_type, subject_id from wfl_workflows where id=$workflow_id limit 1");
	if ($wf && mysql_num_rows($wf) > 0) {
		$row = mysql_fetch_assoc($wf);
		if ($row['subject_type'] === 'customer_request' && (int) $row['subject_id'] > 0) {
			$request_id = (int) $row['subject_id'];
			mysql_query("update customer_requests set status='beantwortet', answer=if($answer_sql is null or $answer_sql='', answer, $answer_sql), updated=$now where id=$request_id limit 1");
		}
	}
}

function wfl_start($template_id, $site_id, $starter_user_id, $visitor_credential_id, $pc_id, $subject_type, $subject_id, $customer_input)
{
	$template_id = (int) $template_id;
	$site_id = (int) $site_id;
	$tpl = mysql_query("select * from wfl_workflows_templates where id=$template_id and site_id=$site_id limit 1");
	if (!$tpl || mysql_num_rows($tpl) === 0) {
		return array('ok' => false, 'error' => 'Workflow nicht gefunden.');
	}
	$template = mysql_fetch_assoc($tpl);
	$start = wfl_template_start_task($template_id);
	if (!$start) {
		return array('ok' => false, 'error' => 'Der Workflow hat keinen Start.');
	}
	$title = wfl_sql($template['title'], 'text');
	$description = wfl_sql($template['description'], 'text');
	$now = wfl_sql(wfl_now(), 'text');
	$due = wfl_sql(date('Y-m-d', strtotime('+14 day')), 'text');
	$starter_sql = $starter_user_id ? (int) $starter_user_id : 'NULL';
	$visitor_sql = $visitor_credential_id ? (int) $visitor_credential_id : 'NULL';
	$pc_sql = ($pc_id !== '' && $pc_id !== null) ? wfl_sql($pc_id, 'int') : 'NULL';
	$subject_type_sql = wfl_sql($subject_type, 'text');
	$subject_id_sql = $subject_id ? (int) $subject_id : 'NULL';
	$input_sql = wfl_sql($customer_input, 'text');
	mysql_query("insert into wfl_workflows (title, description, due_date, creation_date, template_id, site_id, status, starter_user_id, visitor_credential_id, pc_id, subject_type, subject_id, customer_input, customer_answer, finished_date) values ($title, $description, $due, $now, $template_id, $site_id, 'offen', $starter_sql, $visitor_sql, $pc_sql, $subject_type_sql, $subject_id_sql, $input_sql, NULL, NULL)");
	$workflow_id = (int) mysql_insert_id();
	if ($workflow_id <= 0) {
		return array('ok' => false, 'error' => 'Workflow konnte nicht gestartet werden.');
	}

	$start_task_id = wfl_open_instance_task($workflow_id, $start, $site_id);
	mysql_query("update wfl_tasks set status='erledigt', outcome='weiter', finish_date=$now, user_id=$starter_sql where id=$start_task_id limit 1");
	wfl_event($workflow_id, $start_task_id, $starter_user_id, $visitor_credential_id, 'gestartet', $template['title']);

	$next = wfl_next_template_task($start['id'], 'weiter');
	if (!$next) {
		mysql_query("update wfl_workflows set status='erledigt', finished_date=$now where id=$workflow_id limit 1");
		return array('ok' => true, 'workflow_id' => $workflow_id);
	}
	$next_id = wfl_open_instance_task($workflow_id, $next, $site_id);
	wfl_close_if_end($workflow_id, $next, '');
	wfl_event($workflow_id, $next_id, $starter_user_id, $visitor_credential_id, 'aufgabe', $next['title']);
	return array('ok' => true, 'workflow_id' => $workflow_id);
}

function wfl_staff_can_handle($user_id, $task_row, $is_workflow_admin)
{
	if ($is_workflow_admin) {
		return true;
	}
	$groups = wfl_user_group_ids($user_id);
	return in_array((int) $task_row['user_group_id'], $groups, true);
}

function wfl_workflows_have_article_column()
{
	static $has = null;
	if ($has !== null) {
		return $has;
	}
	$q = mysql_query("show columns from wfl_workflows like 'article_menu_id'");
	$has = ($q && mysql_num_rows($q) > 0);
	return $has;
}

function wfl_workflow_by_id($workflow_id)
{
	$workflow_id = (int) $workflow_id;
	$q = mysql_query("select * from wfl_workflows where id=$workflow_id limit 1");
	if ($q && mysql_num_rows($q) > 0) {
		return mysql_fetch_assoc($q);
	}
	return null;
}

function wfl_article_menu_id_from_workflow($workflow)
{
	if (!$workflow) {
		return 0;
	}
	if (!empty($workflow['article_menu_id'])) {
		return (int) $workflow['article_menu_id'];
	}
	if (isset($workflow['subject_type']) && $workflow['subject_type'] === 'menu' && (int) $workflow['subject_id'] > 0) {
		return (int) $workflow['subject_id'];
	}
	return 0;
}

function wfl_step_needs_article($template)
{
	return $template && isset($template['is_menu_id']) && (int) $template['is_menu_id'] === 1;
}

function wfl_menu_exists($menu_id)
{
	$menu_id = (int) $menu_id;
	if ($menu_id <= 0) {
		return false;
	}
	$q = mysql_query("select id from menu where id=$menu_id limit 1");
	return ($q && mysql_num_rows($q) > 0);
}

function wfl_link_article($workflow_id, $menu_id, $user_id, $is_workflow_admin)
{
	$workflow_id = (int) $workflow_id;
	$menu_id = (int) $menu_id;
	$user_id = (int) $user_id;
	$workflow = wfl_workflow_by_id($workflow_id);
	if (!$workflow) {
		return array('ok' => false, 'error' => 'Workflow nicht gefunden.');
	}
	if ($menu_id <= 0 || !wfl_menu_exists($menu_id)) {
		return array('ok' => false, 'error' => 'Bitte einen vorhandenen Artikel wählen.');
	}
	$open = mysql_query("select * from wfl_tasks where workflow_id=$workflow_id and status='offen' order by id desc limit 1");
	$task = ($open && mysql_num_rows($open) > 0) ? mysql_fetch_assoc($open) : null;
	if ($task && !wfl_staff_can_handle($user_id, $task, $is_workflow_admin)) {
		return array('ok' => false, 'error' => 'Keine Berechtigung für diese Aufgabe.');
	}
	if ($task && (empty($task['claimed_user_id']) || (int) $task['claimed_user_id'] !== $user_id)) {
		return array('ok' => false, 'error' => 'Bitte die Aufgabe zuerst übernehmen.');
	}
	if (wfl_workflows_have_article_column()) {
		mysql_query("update wfl_workflows set article_menu_id=$menu_id where id=$workflow_id limit 1");
	}
	$subject_type = isset($workflow['subject_type']) ? (string) $workflow['subject_type'] : '';
	if ($subject_type === '' || $subject_type === 'menu') {
		mysql_query("update wfl_workflows set subject_type='menu', subject_id=$menu_id where id=$workflow_id limit 1");
	}
	wfl_event($workflow_id, $task ? (int) $task['id'] : 0, $user_id, null, 'artikel', (string) $menu_id);
	return array('ok' => true, 'menu_id' => $menu_id);
}

function wfl_claimed_username($claimed_user_id)
{
	$claimed_user_id = (int) $claimed_user_id;
	if ($claimed_user_id <= 0) {
		return '';
	}
	$q = mysql_query("select username from user_users where ID=$claimed_user_id limit 1");
	$row = $q ? mysql_fetch_assoc($q) : null;
	return $row ? (string) $row['username'] : '';
}

function wfl_ago($datetime)
{
	$datetime = trim((string) $datetime);
	if ($datetime === '' || $datetime === '0000-00-00 00:00:00') {
		return '';
	}
	$then = strtotime($datetime);
	if ($then === false) {
		return '';
	}
	$diff = time() - $then;
	if ($diff < 0) {
		$diff = 0;
	}
	if ($diff < 60) {
		return 'gerade eben';
	}
	if ($diff < 3600) {
		$n = (int) floor($diff / 60);
		return 'vor ' . $n . ($n === 1 ? ' Minute' : ' Minuten');
	}
	if ($diff < 86400) {
		$n = (int) floor($diff / 3600);
		return 'vor ' . $n . ($n === 1 ? ' Stunde' : ' Stunden');
	}
	$n = (int) floor($diff / 86400);
	return 'vor ' . $n . ($n === 1 ? ' Tag' : ' Tagen');
}

function wfl_complete_task($task_id, $user_id, $outcome, $comment, $customer_answer, $is_workflow_admin)
{
	$task_id = (int) $task_id;
	$user_id = (int) $user_id;
	$q = mysql_query("select * from wfl_tasks where id=$task_id limit 1");
	if (!$q || mysql_num_rows($q) === 0) {
		return array('ok' => false, 'error' => 'Aufgabe nicht gefunden.');
	}
	$task = mysql_fetch_assoc($q);
	if ($task['status'] !== 'offen') {
		return array('ok' => false, 'error' => 'Die Aufgabe ist schon erledigt.');
	}
	if (!wfl_staff_can_handle($user_id, $task, $is_workflow_admin)) {
		return array('ok' => false, 'error' => 'Keine Berechtigung für diese Aufgabe.');
	}
	if (empty($task['claimed_user_id']) || (int) $task['claimed_user_id'] !== $user_id) {
		if (!empty($task['claimed_user_id']) && (int) $task['claimed_user_id'] !== $user_id) {
			return array('ok' => false, 'error' => 'Die Aufgabe ist von jemand anderem übernommen.');
		}
		return array('ok' => false, 'error' => 'Bitte die Aufgabe zuerst übernehmen.');
	}
	$template = wfl_template_task($task['template_task_id']);
	if (!$template) {
		return array('ok' => false, 'error' => 'Vorlage der Aufgabe fehlt.');
	}
	if ($template['task_type'] === 'Entscheidung' && $outcome !== 'ja' && $outcome !== 'nein') {
		return array('ok' => false, 'error' => 'Bitte Ja oder Nein wählen.');
	}
	if ($template['task_type'] !== 'Entscheidung') {
		$outcome = 'weiter';
	}
	if ((int) $template['comment_type'] === 2 && trim((string) $comment) === '' && trim((string) $customer_answer) === '') {
		return array('ok' => false, 'error' => 'Bitte eine Anmerkung oder Antwort eintragen.');
	}
	if (wfl_step_needs_article($template)) {
		$workflow = wfl_workflow_by_id($task['workflow_id']);
		if (wfl_article_menu_id_from_workflow($workflow) <= 0) {
			return array('ok' => false, 'error' => 'Bitte zuerst einen Artikel verknüpfen.');
		}
	}
	$next = wfl_next_template_task($template['id'], $outcome);
	if (!$next && $template['task_type'] !== 'Ende') {
		return array('ok' => false, 'error' => 'Für dieses Ergebnis ist kein nächster Schritt eingetragen.');
	}

	$now = wfl_sql(wfl_now(), 'text');
	$outcome_sql = wfl_sql($outcome, 'text');
	$comment_sql = wfl_sql($comment, 'text');
	mysql_query("update wfl_tasks set status='erledigt', outcome=$outcome_sql, comment=$comment_sql, finish_date=$now, user_id=$user_id, claimed_user_id=$user_id where id=$task_id and status='offen' limit 1");
	$workflow_id = (int) $task['workflow_id'];
	wfl_event($workflow_id, $task_id, $user_id, null, 'erledigt', $outcome);
	$shop_root = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') : dirname(__DIR__);
	$shop_hook = $shop_root . '/site_26_1/includes/shop/backend/shop_backend.php';
	if (is_file($shop_hook)) {
		if (!defined('EL_SHOP_BASE')) {
			define('EL_SHOP_BASE', '/vorschau3');
		}
		require_once $shop_root . '/site_26_1/includes/shop/shop_helpers.php';
		if (function_exists('shop_workflow_on_complete')) {
			shop_workflow_on_complete($workflow_id, $template['title'], $outcome, $comment);
		}
	}

	if (trim((string) $customer_answer) !== '') {
		$answer_sql = wfl_sql($customer_answer, 'text');
		mysql_query("update wfl_workflows set customer_answer=$answer_sql where id=$workflow_id limit 1");
		$wf = mysql_query("select subject_type, subject_id from wfl_workflows where id=$workflow_id limit 1");
		if ($wf && mysql_num_rows($wf) > 0) {
			$wf_row = mysql_fetch_assoc($wf);
			if ($wf_row['subject_type'] === 'customer_request' && (int) $wf_row['subject_id'] > 0) {
				$request_id = (int) $wf_row['subject_id'];
				mysql_query("update customer_requests set answer=$answer_sql, updated=$now where id=$request_id limit 1");
			}
		}
	}

	if (!$next) {
		wfl_close_if_end($workflow_id, $template, $customer_answer);
		return array('ok' => true, 'workflow_id' => $workflow_id);
	}
	$site_q = mysql_query("select site_id from wfl_workflows where id=$workflow_id limit 1");
	$site_row = mysql_fetch_assoc($site_q);
	$next_id = wfl_open_instance_task($workflow_id, $next, $site_row ? $site_row['site_id'] : 0);
	wfl_close_if_end($workflow_id, $next, $customer_answer);
	wfl_event($workflow_id, $next_id, $user_id, null, 'aufgabe', $next['title']);
	return array('ok' => true, 'workflow_id' => $workflow_id);
}

function wfl_claim_task($task_id, $user_id, $is_workflow_admin)
{
	$task_id = (int) $task_id;
	$user_id = (int) $user_id;
	$q = mysql_query("select * from wfl_tasks where id=$task_id limit 1");
	if (!$q || mysql_num_rows($q) === 0) {
		return array('ok' => false, 'error' => 'Aufgabe nicht gefunden.');
	}
	$task = mysql_fetch_assoc($q);
	if ($task['status'] !== 'offen') {
		return array('ok' => false, 'error' => 'Die Aufgabe ist schon erledigt.');
	}
	if (!wfl_staff_can_handle($user_id, $task, $is_workflow_admin)) {
		return array('ok' => false, 'error' => 'Keine Berechtigung für diese Aufgabe.');
	}
	if (!empty($task['claimed_user_id']) && (int) $task['claimed_user_id'] !== $user_id) {
		return array('ok' => false, 'error' => 'Die Aufgabe ist schon übernommen.');
	}
	if (!empty($task['claimed_user_id']) && (int) $task['claimed_user_id'] === $user_id) {
		return array('ok' => true);
	}
	$now = wfl_sql(wfl_now(), 'text');
	mysql_query("update wfl_tasks set claimed_user_id=$user_id, accept_date=$now where id=$task_id and (claimed_user_id is null or claimed_user_id=0) limit 1");
	wfl_event($task['workflow_id'], $task_id, $user_id, null, 'übernommen', '');
	return array('ok' => true);
}

function wfl_customer_template($site_id)
{
	$site_id = (int) $site_id;
	$q = mysql_query("select id from wfl_workflows_templates where site_id=$site_id and customer_start=1 order by id limit 1");
	if ($q && mysql_num_rows($q) > 0) {
		$row = mysql_fetch_assoc($q);
		return (int) $row['id'];
	}
	return 0;
}

function wfl_submit_customer_request($site_id, $credential_id, $pc_id, $kind, $subject, $body)
{
	$site_id = (int) $site_id;
	$credential_id = (int) $credential_id;
	$subject = trim($subject);
	$body = trim($body);
	if ($credential_id <= 0) {
		return array('ok' => false, 'error' => 'Bitte zuerst einloggen.');
	}
	if ($subject === '' || $body === '') {
		return array('ok' => false, 'error' => 'Bitte Betreff und Text eintragen.');
	}
	$template_id = wfl_customer_template($site_id);
	if ($template_id <= 0) {
		return array('ok' => false, 'error' => 'Für diese Seite ist kein Anfrage-Workflow eingerichtet.');
	}
	$now = wfl_sql(wfl_now(), 'text');
	$kind_sql = wfl_sql($kind !== '' ? $kind : 'frage', 'text');
	$subject_sql = wfl_sql($subject, 'text');
	$body_sql = wfl_sql($body, 'text');
	$pc_sql = ($pc_id !== '' && $pc_id !== null) ? wfl_sql($pc_id, 'int') : 'NULL';
	mysql_query("insert into customer_requests (site_id, visitor_credential_id, pc_id, kind, subject, body, status, workflow_id, answer, created, updated) values ($site_id, $credential_id, $pc_sql, $kind_sql, $subject_sql, $body_sql, 'offen', NULL, NULL, $now, $now)");
	$request_id = (int) mysql_insert_id();
	$input = $subject . "\n\n" . $body;
	$started = wfl_start($template_id, $site_id, null, $credential_id, $pc_id, 'customer_request', $request_id, $input);
	if (empty($started['ok'])) {
		return $started;
	}
	$workflow_id = (int) $started['workflow_id'];
	mysql_query("update customer_requests set workflow_id=$workflow_id where id=$request_id limit 1");
	return array('ok' => true, 'request_id' => $request_id, 'workflow_id' => $workflow_id);
}
