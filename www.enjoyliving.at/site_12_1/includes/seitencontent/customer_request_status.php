<?php
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/visitor_auth.php';
visitor_restore_remember();
$status_visitor = visitor_current();
?>
<div>
	<strong>Meine Anfragen</strong>
	<?php if (!$status_visitor) { ?>
		<p>Bitte einloggen, um Ihre Anfragen und Antworten zu sehen.</p>
	<?php } else {
		$credential_id = (int) $status_visitor['id'];
		$site = (int) $site_id;
		$list = mysql_query("select id, subject, body, status, answer, created from customer_requests where visitor_credential_id=$credential_id and site_id=$site order by id desc");
		if (!$list || mysql_num_rows($list) === 0) {
			echo '<p>Noch keine Anfrage.</p>';
		} else {
			while ($item = mysql_fetch_assoc($list)) {
				echo '<div style="margin-top:8px; padding-top:6px; border-top:1px solid #ccc;">';
				echo '<div><strong>' . htmlspecialchars($item['subject'], ENT_QUOTES, 'UTF-8') . '</strong> — ' . htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') . '</div>';
				echo '<div>' . nl2br(htmlspecialchars($item['body'], ENT_QUOTES, 'UTF-8')) . '</div>';
				if ($item['answer'] !== null && $item['answer'] !== '') {
					echo '<div style="margin-top:4px;"><em>Antwort:</em> ' . nl2br(htmlspecialchars($item['answer'], ENT_QUOTES, 'UTF-8')) . '</div>';
				}
				echo '</div>';
			}
		}
	} ?>
</div>
