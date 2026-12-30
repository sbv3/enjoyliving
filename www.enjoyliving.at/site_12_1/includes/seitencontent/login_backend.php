<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/usrdb_enjftfxb2_12_1.php';
require_once $_SERVER['DOCUMENT_ROOT'] . 'Connections/visitor_auth.php';

$email = isset($_POST['user_email']) ? $_POST['user_email'] : '';
if ($email !== '') {
	echo htmlspecialchars(visitor_start_reset($email), ENT_QUOTES, 'UTF-8');
}
