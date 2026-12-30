<?php
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/visitor_auth.php';
$profile_visitor = visitor_current();
$profile_message = '';
if ($profile_visitor && visitor_request_value('profile_task') === 'save_profile') {
	$new_email = visitor_request_value('profile_email');
	if ($new_email !== '' && $new_email !== $profile_visitor['user_email']) {
		$profile_message = visitor_change_email($profile_visitor['id'], $new_email);
	}
	$current_password = visitor_request_value('profile_password');
	$new_password = visitor_request_value('profile_password_new');
	if ($profile_message === '' && $new_password !== '') {
		$profile_message = visitor_change_password($profile_visitor['id'], $current_password, $new_password);
	}
	if ($profile_message === '') {
		$profile_message = 'Profil gespeichert.';
		$profile_visitor = visitor_current();
	}
}
if (!$profile_visitor) {
	echo 'Bitte einloggen.';
	return;
}
if ($profile_message !== '') {
	echo '<p>' . htmlspecialchars($profile_message, ENT_QUOTES, 'UTF-8') . '</p>';
}
?>
<form method="post" target="_self">
	<table>
		<tr><td>Benutzer</td><td><?php echo htmlspecialchars($profile_visitor['username'], ENT_QUOTES, 'UTF-8'); ?></td></tr>
		<tr><td>E-Mail</td><td><input type="text" name="profile_email" value="<?php echo htmlspecialchars($profile_visitor['user_email'], ENT_QUOTES, 'UTF-8'); ?>"></td></tr>
		<tr><td>Bisheriges Passwort</td><td><input type="password" name="profile_password"></td></tr>
		<tr><td>Neues Passwort</td><td><input type="password" name="profile_password_new"></td></tr>
		<tr>
			<td></td>
			<td>
				<input type="hidden" name="profile_task" value="save_profile">
				<input type="submit" value="Speichern">
			</td>
		</tr>
	</table>
</form>
