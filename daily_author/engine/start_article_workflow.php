<?php
/**
 * Local dry-run starter. Uses the PR 3 workflow engine against a SQLite file.
 * Refuses any database path that looks like production.
 */

if ($argc < 6) {
	fwrite(STDERR, "usage: php start_article_workflow.php <sqlite> <template_id> <site_id> <menu_id> <input>\n");
	exit(2);
}

$db_path = $argv[1];
$template_id = (int) $argv[2];
$site_id = (int) $argv[3];
$menu_id = (int) $argv[4];
$input = $argv[5];

$blocked = array('enjoyliving.at', 'liabgmocht', 'usrdb_', '/vorschau');
foreach ($blocked as $marker) {
	if (stripos($db_path, $marker) !== false) {
		fwrite(STDERR, "refusing production-like database path\n");
		exit(3);
	}
}
if (!is_file($db_path)) {
	fwrite(STDERR, "sqlite file missing\n");
	exit(4);
}

require_once __DIR__ . '/mysql_sqlite_shim.php';
wfl_sqlite_open($db_path);
require_once __DIR__ . '/workflow.php';

$result = wfl_start($template_id, $site_id, null, null, null, 'menu', $menu_id, $input);
echo json_encode($result, JSON_UNESCAPED_UNICODE) . "\n";
exit(!empty($result['ok']) ? 0 : 1);
