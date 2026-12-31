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
$task_id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
$message = '';

if (isset($_POST['work_action']) && $_POST['work_action'] === 'claim') {
	$result = wfl_claim_task($task_id, $user_id, $is_admin);
	$message = !empty($result['ok']) ? 'Aufgabe übernommen.' : $result['error'];
}
if (isset($_POST['work_action']) && $_POST['work_action'] === 'complete') {
	$outcome = isset($_POST['outcome']) ? $_POST['outcome'] : 'weiter';
	$comment = isset($_POST['comment']) ? $_POST['comment'] : '';
	$answer = isset($_POST['customer_answer']) ? $_POST['customer_answer'] : '';
	$result = wfl_complete_task($task_id, $user_id, $outcome, $comment, $answer, $is_admin);
	if (!empty($result['ok'])) {
		echo '<p>Aufgabe erledigt.</p>';
		echo '<p><a href="wf_work.php">Zurück zur Liste</a></p>';
		exit;
	}
	$message = $result['error'];
}

$q = mysql_query("select t.*, w.title as workflow_title, w.customer_input, w.customer_answer, w.subject_type, w.subject_id, w.status as workflow_status from wfl_tasks t join wfl_workflows w on w.id=t.workflow_id where t.id=$task_id limit 1");
$task = ($q && mysql_num_rows($q) > 0) ? mysql_fetch_assoc($q) : null;
$template = $task ? wfl_template_task($task['template_task_id']) : null;
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN">
<html>
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><title>Aufgabe</title></head>
<body>
<p><a href="wf_work.php">Zurück zu den Aufgaben</a></p>
<?php if ($message !== '') { echo '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'; } ?>
<?php if (!$task || !$template) { echo '<p>Aufgabe nicht gefunden.</p>'; exit; } ?>
<h1><?php echo htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
<p><?php echo nl2br(htmlspecialchars($task['description'], ENT_QUOTES, 'UTF-8')); ?></p>
<p>Workflow: <?php echo htmlspecialchars($task['workflow_title'], ENT_QUOTES, 'UTF-8'); ?><br>
Fällig: <?php echo htmlspecialchars((string) $task['due_date'], ENT_QUOTES, 'UTF-8'); ?><br>
Status: <?php echo htmlspecialchars($task['status'], ENT_QUOTES, 'UTF-8'); ?></p>
<?php
$shop_root = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$shop_panel = $shop_root . '/site_26_1/includes/shop/backend/shop_backend.php';
if ($task && is_file($shop_panel) && ($task['subject_type'] === 'shop_order' || $task['subject_type'] === 'shop_return')) {
	if (!defined('EL_SHOP_BASE')) {
		define('EL_SHOP_BASE', '/vorschau3');
	}
	require_once $shop_root . '/site_26_1/includes/shop/shop_helpers.php';
	if (function_exists('shop_workflow_subject_html')) {
		echo shop_workflow_subject_html($task['subject_type'], $task['subject_id']);
	}
}
?>
<?php if (!empty($task['customer_input'])) { ?>
	<h2>Eingang</h2>
	<p><?php echo nl2br(htmlspecialchars($task['customer_input'], ENT_QUOTES, 'UTF-8')); ?></p>
<?php } ?>
<?php if (!empty($task['customer_answer'])) { ?>
	<h2>Antwort</h2>
	<p><?php echo nl2br(htmlspecialchars($task['customer_answer'], ENT_QUOTES, 'UTF-8')); ?></p>
<?php } ?>
<?php if ($task['status'] === 'offen') { ?>
	<form method="post">
		<input type="hidden" name="id" value="<?php echo (int) $task_id; ?>">
		<input type="hidden" name="work_action" value="claim">
		<input type="submit" value="Übernehmen">
	</form>
	<form method="post">
		<input type="hidden" name="id" value="<?php echo (int) $task_id; ?>">
		<input type="hidden" name="work_action" value="complete">
		<?php if ($template['task_type'] === 'Entscheidung') { ?>
			<p>
				<label><input type="radio" name="outcome" value="ja" checked> <?php echo htmlspecialchars($template['ja_label'] ? $template['ja_label'] : 'Ja', ENT_QUOTES, 'UTF-8'); ?></label>
				<label><input type="radio" name="outcome" value="nein"> <?php echo htmlspecialchars($template['nein_label'] ? $template['nein_label'] : 'Nein', ENT_QUOTES, 'UTF-8'); ?></label>
			</p>
		<?php } else { ?>
			<input type="hidden" name="outcome" value="weiter">
		<?php } ?>
		<p>Anmerkung<br><textarea name="comment" rows="3" cols="60"><?php echo htmlspecialchars((string) $task['comment'], ENT_QUOTES, 'UTF-8'); ?></textarea></p>
		<?php if ($task['subject_type'] === 'customer_request') { ?>
			<p>Antwort an die fragende Person<br><textarea name="customer_answer" rows="5" cols="60"><?php echo htmlspecialchars((string) $task['customer_answer'], ENT_QUOTES, 'UTF-8'); ?></textarea></p>
		<?php } ?>
		<input type="submit" value="Erledigt">
	</form>
<?php } ?>
</body>
</html>
