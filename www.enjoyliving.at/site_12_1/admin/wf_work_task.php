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
$task_id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
$message = '';

wfl_handle_close_tab($task_id);

if ($task_id > 0) {
	wfl_open_task_tab($task_id);
}

if (isset($_POST['work_action']) && $_POST['work_action'] === 'claim') {
	$result = wfl_claim_task($task_id, $user_id, $is_admin);
	$message = !empty($result['ok']) ? 'Aufgabe übernommen.' : $result['error'];
}
if (isset($_POST['work_action']) && $_POST['work_action'] === 'link_article') {
	$menu_id = isset($_POST['article_menu_id']) ? (int) $_POST['article_menu_id'] : 0;
	$q_wf = mysql_query("select workflow_id from wfl_tasks where id=$task_id limit 1");
	$wf_row = $q_wf ? mysql_fetch_assoc($q_wf) : null;
	$result = $wf_row ? wfl_link_article((int) $wf_row['workflow_id'], $menu_id, $user_id, $is_admin) : array('ok' => false, 'error' => 'Aufgabe nicht gefunden.');
	$message = !empty($result['ok']) ? 'Artikel verknüpft.' : $result['error'];
}
if (isset($_POST['work_action']) && $_POST['work_action'] === 'complete') {
	$outcome = isset($_POST['outcome']) ? $_POST['outcome'] : 'weiter';
	$comment = isset($_POST['comment']) ? $_POST['comment'] : '';
	$answer = isset($_POST['customer_answer']) ? $_POST['customer_answer'] : '';
	$result = wfl_complete_task($task_id, $user_id, $outcome, $comment, $answer, $is_admin);
	if (!empty($result['ok'])) {
		wfl_close_task_tab($task_id);
		echo '<p>Aufgabe erledigt.</p>';
		echo '<p><a href="wf_work.php">Zurück zur Liste</a></p>';
		exit;
	}
	$message = $result['error'];
}

$article_select = wfl_workflows_have_article_column() ? ', w.article_menu_id' : '';
$q = mysql_query("select t.*, w.title as workflow_title, w.customer_input, w.customer_answer, w.subject_type, w.subject_id, w.status as workflow_status, w.site_id as workflow_site_id $article_select from wfl_tasks t join wfl_workflows w on w.id=t.workflow_id where t.id=$task_id limit 1");
$task = ($q && mysql_num_rows($q) > 0) ? mysql_fetch_assoc($q) : null;
$template = $task ? wfl_template_task($task['template_task_id']) : null;
$claimed_by_me = $task && !empty($task['claimed_user_id']) && (int) $task['claimed_user_id'] === $user_id;
$unassigned = $task && (empty($task['claimed_user_id']) || (int) $task['claimed_user_id'] === 0);
$needs_article = wfl_step_needs_article($template);
$article_menu_id = $task ? wfl_article_menu_id_from_workflow($task) : 0;
$article_query = isset($_GET['article_q']) ? (string) $_GET['article_q'] : '';
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN">
<html>
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><title>Aufgabe</title></head>
<body>
<?php wfl_render_task_tabs($task_id, $home_menu_id, $is_admin); ?>
<?php if ($message !== '') { echo '<p>' . wfl_h($message) . '</p>'; } ?>
<?php if (!$task || !$template) { echo '<p>Aufgabe nicht gefunden.</p></body></html>'; exit; } ?>
<h1><?php echo wfl_h($task['title']); ?></h1>
<p><?php echo nl2br(wfl_h($task['description'])); ?></p>
<p>Workflow: <?php echo wfl_h($task['workflow_title']); ?><br>
Fällig: <?php echo wfl_h($task['due_date']); ?><br>
Status: <?php echo wfl_h($task['status']); ?><br>
Übernommen: <?php echo wfl_h(wfl_claimed_label($task) !== '' ? wfl_claimed_label($task) : 'noch nicht'); ?></p>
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
	<p><?php echo nl2br(wfl_h($task['customer_input'])); ?></p>
<?php } ?>
<?php if (!empty($task['customer_answer'])) { ?>
	<h2>Antwort</h2>
	<p><?php echo nl2br(wfl_h($task['customer_answer'])); ?></p>
<?php } ?>
<?php if ($task['status'] === 'offen') { ?>
	<?php if ($unassigned) { ?>
		<form method="post">
			<input type="hidden" name="id" value="<?php echo (int) $task_id; ?>">
			<input type="hidden" name="work_action" value="claim">
			<input type="submit" value="Übernehmen">
		</form>
		<p>Diese Aufgabe ist noch nicht übernommen. Erledigen geht erst nach dem Übernehmen.</p>
	<?php } elseif (!$claimed_by_me) { ?>
		<p>Die Aufgabe ist von jemand anderem übernommen.</p>
	<?php } else { ?>
		<form method="post">
			<input type="hidden" name="id" value="<?php echo (int) $task_id; ?>">
			<input type="hidden" name="work_action" value="claim">
			<input type="submit" value="Übernehmen">
		</form>
		<?php if ($needs_article && $article_menu_id <= 0) { ?>
			<p>Dieser Schritt braucht einen Artikel-Link. Ohne Artikel kann die Aufgabe nicht erledigt werden.</p>
		<?php } ?>
		<form method="post">
			<input type="hidden" name="id" value="<?php echo (int) $task_id; ?>">
			<input type="hidden" name="work_action" value="complete">
			<?php if ($template['task_type'] === 'Entscheidung') { ?>
				<p>
					<label><input type="radio" name="outcome" value="ja" checked> <?php echo wfl_h($template['ja_label'] ? $template['ja_label'] : 'Ja'); ?></label>
					<label><input type="radio" name="outcome" value="nein"> <?php echo wfl_h($template['nein_label'] ? $template['nein_label'] : 'Nein'); ?></label>
				</p>
			<?php } else { ?>
				<input type="hidden" name="outcome" value="weiter">
			<?php } ?>
			<p>Anmerkung<br><textarea name="comment" rows="3" cols="60"><?php echo wfl_h($task['comment']); ?></textarea></p>
			<?php if ($task['subject_type'] === 'customer_request') { ?>
				<p>Antwort an die fragende Person<br><textarea name="customer_answer" rows="5" cols="60"><?php echo wfl_h($task['customer_answer']); ?></textarea></p>
			<?php } ?>
			<input type="submit" value="Erledigt" <?php echo ($needs_article && $article_menu_id <= 0) ? 'disabled="disabled"' : ''; ?>>
		</form>
	<?php } ?>
<?php } ?>
<?php if ($needs_article) { ?>
	<h2>Artikel</h2>
	<?php if ($claimed_by_me && $task['status'] === 'offen') { ?>
		<form method="get" action="wf_work_task.php">
			<input type="hidden" name="id" value="<?php echo (int) $task_id; ?>">
			Artikel suchen <input type="text" name="article_q" value="<?php echo wfl_h($article_query); ?>">
			<input type="submit" value="Suchen">
		</form>
		<form method="post">
			<input type="hidden" name="id" value="<?php echo (int) $task_id; ?>">
			<input type="hidden" name="work_action" value="link_article">
			Artikel-ID <input type="text" name="article_menu_id" value="<?php echo $article_menu_id > 0 ? (int) $article_menu_id : ''; ?>">
			<input type="submit" value="Artikel verknüpfen">
		</form>
		<?php
		$article_site = !empty($task['workflow_site_id']) ? (int) $task['workflow_site_id'] : (int) $site_id;
		$found = wfl_article_search_rows($article_site, $article_query);
		if ($found) {
			echo '<ul>';
			foreach ($found as $article) {
				echo '<li>' . (int) $article['id'] . ' ' . wfl_h($article['description']);
				echo ' <form method="post" style="display:inline">';
				echo '<input type="hidden" name="id" value="' . (int) $task_id . '">';
				echo '<input type="hidden" name="work_action" value="link_article">';
				echo '<input type="hidden" name="article_menu_id" value="' . (int) $article['id'] . '">';
				echo '<input type="submit" value="verknüpfen">';
				echo '</form></li>';
			}
			echo '</ul>';
		}
		?>
	<?php } ?>
	<?php if ($article_menu_id > 0) { ?>
		<p>Verknüpfter Artikel: <?php echo (int) $article_menu_id; ?> <?php echo wfl_h(wfl_article_title($article_menu_id)); ?></p>
		<iframe src="/site_12_1/admin/admin_V1.php?menu_id=<?php echo (int) $article_menu_id; ?>" title="Artikeladmin" style="width:100%; min-height:900px; border:1px solid #ccc;"></iframe>
	<?php } else { ?>
		<p>Noch kein Artikel verknüpft.</p>
	<?php } ?>
<?php } ?>
</body>
</html>
