<?php
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/visitor_auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/workflow.php';
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/browser_id.php';
visitor_restore_remember();

$request_message = '';
$request_visitor = visitor_current();
if ($request_visitor && visitor_request_value('customer_request_task') === 'send') {
	$result = wfl_submit_customer_request(
		$site_id,
		$request_visitor['id'],
		enjoyliving_browser_id(),
		'frage',
		visitor_request_value('customer_request_subject'),
		visitor_request_value('customer_request_body')
	);
	$request_message = !empty($result['ok']) ? 'Die Frage ist bei der Redaktion angekommen.' : $result['error'];
}
?>
<div>
	<strong>Frage an die Redaktion</strong>
	<?php if ($request_message !== '') { ?>
		<p><?php echo htmlspecialchars($request_message, ENT_QUOTES, 'UTF-8'); ?></p>
	<?php } ?>
	<?php if (!$request_visitor) { ?>
		<p>Bitte zuerst einloggen, dann können Sie eine Frage schicken.</p>
	<?php } else { ?>
		<form method="post" target="_self">
			<p>Betreff<br><input type="text" name="customer_request_subject" style="width:240px;"></p>
			<p>Frage<br><textarea name="customer_request_body" rows="5" style="width:240px;"></textarea></p>
			<input type="hidden" name="customer_request_task" value="send">
			<input type="submit" value="Frage senden">
		</form>
	<?php } ?>
</div>
