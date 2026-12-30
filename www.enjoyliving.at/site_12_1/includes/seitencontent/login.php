<?php
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/visitor_auth.php';
visitor_restore_remember();

$login_message = '';
$task = visitor_request_value('task');

if ($task === 'login') {
	$username = visitor_request_value('form_username');
	$password = visitor_request_value('form_password');
	$remember = visitor_request_value('form_keep_logged_in') !== '';
	if ($username === '' || $password === '' || !visitor_login($username, $password, $remember)) {
		$login_message = 'Login hat fehlgeschlagen.';
	}
	$task = '';
}
if ($task === 'logoff') {
	visitor_clear_session();
	$task = '';
}
if ($task === 'signup_new_user') {
	$password1 = visitor_request_value('form_password1');
	$password2 = visitor_request_value('form_password2');
	if ($password1 !== $password2) {
		$login_message = 'Die beiden Passwörter stimmen nicht überein.';
	} else {
		$login_message = visitor_register(visitor_request_value('form_username'), visitor_request_value('form_email'), $password1);
	}
	if ($login_message === '') {
		$task = '';
	} else {
		$task = 'register';
	}
}
if ($task === 'PWD_neu') {
	$password1 = visitor_request_value('password1');
	$password2 = visitor_request_value('password2');
	$token = visitor_request_value('reset_string');
	if ($password1 === '' || $password1 !== $password2) {
		$login_message = 'Die beiden Passwörter stimmen nicht überein.';
		$task = 'pwd_reset';
	} else {
		$login_message = visitor_finish_reset($token, $password1);
		if ($login_message === '') {
			$login_message = 'Das Passwort wurde gesetzt. Bitte einloggen.';
			$task = '';
		} else {
			$task = 'pwd_reset';
		}
	}
}

$visitor_row = visitor_current();
if ($visitor_row && !class_exists('visitor')) {
	class visitor
	{
		public $visitor_id;
		public $username;
		public $pc_ids = array();
		public $visited_menu_ids = array();

		public function __construct($visitor_id, $username)
		{
			$this->visitor_id = $visitor_id;
			$this->username = $username;
			$this->load_pc_ids();
			$this->load_visited_menu_ids();
		}

		function load_pc_ids()
		{
			global $site_id;
			$this->pc_ids = array();
			$username_sql = GetSQLValueString($this->username, 'text');
			$visitor_pc_ids_q = mysql_query("select pc_id from visitor_pc_id where visitor_id in (select visitor_id from visitor_credentials where username=$username_sql and site_id=" . (int) $site_id . ")");
			if ($visitor_pc_ids_q) {
				while ($visitor_pc_ids_r = mysql_fetch_assoc($visitor_pc_ids_q)) {
					$this->pc_ids[] = $visitor_pc_ids_r['pc_id'];
				}
			}
		}

		function load_visited_menu_ids()
		{
			global $site_id;
			$this->visited_menu_ids = array();
			if (count($this->pc_ids) > 0) {
				$pc_ids = implode(',', array_map('intval', $this->pc_ids));
				$visited_menu_ids_q = mysql_query("select menu_id, visits from statistik_pc_id where pc_id in ($pc_ids) and site_id=" . (int) $site_id . " order by id desc");
				if ($visited_menu_ids_q) {
					while ($visited_menu_ids_r = mysql_fetch_assoc($visited_menu_ids_q)) {
						$this->visited_menu_ids[$visited_menu_ids_r['menu_id']] = $visited_menu_ids_r['visits'];
					}
				}
			}
		}
	}
}
if ($visitor_row) {
	$visitor = new visitor($visitor_row['visitor_id'], $visitor_row['username']);
}

if ($login_message !== '') {
	echo '<p>' . htmlspecialchars($login_message, ENT_QUOTES, 'UTF-8') . '</p>';
}

if ($task === 'register') {
	?>
	<form method="post" target="_self">
		<table>
			<tr><td align="right">Benutzer:</td><td><input type="text" name="form_username"></td></tr>
			<tr><td align="right">E-Mail:</td><td><input type="text" name="form_email"></td></tr>
			<tr><td align="right">Passwort:</td><td><input type="password" name="form_password1"></td></tr>
			<tr><td align="right">Passwort wiederholen:</td><td><input type="password" name="form_password2"></td></tr>
			<tr>
				<td><input type="button" value="abbrechen" onclick="window.location='?task='"></td>
				<td align="right">
					<input type="hidden" name="task" value="signup_new_user">
					<input type="submit" value="Registrieren">
				</td>
			</tr>
		</table>
	</form>
	<?php
} elseif ($task === 'forgot_pwd') {
	?>
	<form method="post" target="_self">
		<table>
			<tr><td align="right">E-Mail:</td><td><input type="text" name="form_email"></td></tr>
			<tr>
				<td></td>
				<td align="right">
					<input type="hidden" name="task" value="send_reset">
					<input type="submit" value="Passwort zurücksetzen">
				</td>
			</tr>
		</table>
	</form>
	<?php
} elseif ($task === 'send_reset') {
	echo '<p>' . htmlspecialchars(visitor_start_reset(visitor_request_value('form_email')), ENT_QUOTES, 'UTF-8') . '</p>';
} elseif ($task === 'pwd_reset') {
	$token = visitor_request_value('reset_string');
	if (!visitor_reset_token_row($token)) {
		echo '<p>Der Link ist ungültig oder abgelaufen.</p>';
	} else {
		?>
		<form method="post" target="_self">
			<table>
				<tr><td align="right">Neues Passwort:</td><td><input type="password" name="password1"></td></tr>
				<tr><td align="right">Passwort wiederholen:</td><td><input type="password" name="password2"></td></tr>
				<tr>
					<td></td>
					<td align="right">
						<input type="hidden" name="task" value="PWD_neu">
						<input type="hidden" name="reset_string" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
						<input type="submit" value="Passwort setzen">
					</td>
				</tr>
			</table>
		</form>
		<?php
	}
} elseif ($visitor_row) {
	?>
	<form method="post" target="_self">
		<table>
			<tr><td align="right">Eingeloggt als:</td><td><?php echo htmlspecialchars($visitor_row['username'], ENT_QUOTES, 'UTF-8'); ?></td></tr>
			<tr>
				<td></td>
				<td align="right">
					<input type="hidden" name="task" value="logoff">
					<input type="submit" value="log off">
				</td>
			</tr>
		</table>
	</form>
	<?php
} else {
	?>
	<form method="post" target="_self">
		<table>
			<tr><td align="right">Benutzer:</td><td><input type="text" name="form_username"></td></tr>
			<tr><td align="right">Passwort:</td><td><input type="password" name="form_password"></td></tr>
			<tr><td></td><td><input type="checkbox" name="form_keep_logged_in" value="1"> Eingeloggt bleiben</td></tr>
			<tr><td></td><td><a href="?task=forgot_pwd">Passwort vergessen.</a></td></tr>
			<tr>
				<td><input type="button" value="Registrieren" onclick="window.location='?task=register'"></td>
				<td align="right">
					<input type="hidden" name="task" value="login">
					<input type="submit" value="Einloggen">
				</td>
			</tr>
		</table>
	</form>
	<?php
}
