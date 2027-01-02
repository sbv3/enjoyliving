<?php
require __DIR__ . '/workflow_cli_bootstrap.php';

function assert_true($cond, $message)
{
	if (!$cond) {
		fwrite(STDERR, "FAIL: $message\n");
		exit(1);
	}
	echo "OK: $message\n";
}

$site_id = 1;
$cred_q = mysql_query("select id from visitor_credentials where site_id=1 order by id limit 1");
$cred = mysql_fetch_assoc($cred_q);
assert_true($cred && (int) $cred['id'] > 0, 'visitor credential exists');

$submitted = wfl_submit_customer_request($site_id, (int) $cred['id'], '123456789012', 'frage', 'Testfrage', 'Wie geht das?');
assert_true(!empty($submitted['ok']), 'customer request starts workflow');
$workflow_id = (int) $submitted['workflow_id'];

$open = mysql_query("select id, title, status, user_group_id from wfl_tasks where workflow_id=$workflow_id and status='offen' limit 1");
$task = mysql_fetch_assoc($open);
assert_true($task && $task['title'] === 'Frage beantworten', 'editorial task is open');

$admin_q = mysql_query("select ID from user_users where username='bela' limit 1");
$admin = mysql_fetch_assoc($admin_q);
$unclaimed = wfl_complete_task((int) $task['id'], (int) $admin['ID'], 'weiter', 'intern', 'Das geht so.', true);
assert_true(empty($unclaimed['ok']), 'unclaimed task cannot be completed');
$claimed = wfl_claim_task((int) $task['id'], (int) $admin['ID'], true);
assert_true(!empty($claimed['ok']), 'staff claims the answer task');
$done = wfl_complete_task((int) $task['id'], (int) $admin['ID'], 'weiter', 'intern', 'Das geht so.', true);
assert_true(!empty($done['ok']), 'staff completes the answer task');

$wf = mysql_fetch_assoc(mysql_query("select status, customer_answer from wfl_workflows where id=$workflow_id"));
assert_true($wf['status'] === 'erledigt', 'workflow is closed');
assert_true($wf['customer_answer'] === 'Das geht so.', 'customer answer is stored');

$req = mysql_fetch_assoc(mysql_query('select status, answer from customer_requests where id=' . (int) $submitted['request_id']));
assert_true($req['status'] === 'beantwortet' && $req['answer'] === 'Das geht so.', 'customer request shows the answer');

echo "ALL PASSED\n";
