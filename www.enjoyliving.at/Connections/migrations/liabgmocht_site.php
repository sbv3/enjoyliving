<?php
/**
 * Create or repair the Liabgmocht CMS site for www.liabgmocht.at.
 * Safe to re-run. Does not change Vorschau3 site 7, shops.site_id, or magazine sites.
 * CLI only. Does not print secrets.
 */
if (PHP_SAPI !== 'cli') {
	fwrite(STDERR, "CLI only\n");
	exit(1);
}

$host = getenv('enjoyliving_domain');
$db = getenv('enjoyliving_db');
$user = getenv('enjoyliving_db_user');
$pwd = getenv('enjoyliving_db_pwd');
if (!$host || !$db || !$user || $pwd === false || $pwd === null) {
	fwrite(STDERR, "Missing database environment\n");
	exit(1);
}

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli($host, $user, $pwd, $db, 3307);
if ($mysqli->connect_error) {
	fwrite(STDERR, "Database connection failed\n");
	exit(1);
}
$mysqli->set_charset('utf8mb4');

$host_string = 'www.liabgmocht.at';
$css_path = '/site_26_1/css/liabgmocht.css';
$source_host = 'vorschau3.enjoyliving.preview';

if (strlen($host_string) > 50 || strlen($css_path) > 50) {
	fwrite(STDERR, "host_string or css_path exceeds 50 characters\n");
	exit(1);
}

function q($mysqli, $sql) {
	$result = $mysqli->query($sql);
	if ($result === false) {
		throw new Exception('query failed');
	}
	return $result;
}

function one($mysqli, $sql) {
	$result = q($mysqli, $sql);
	$row = $result->fetch_assoc();
	return $row ? $row : null;
}

$source = one($mysqli, "SELECT id FROM sites WHERE host_string='" . $mysqli->real_escape_string($source_host) . "' LIMIT 1");
$source_site_id = $source ? (int)$source['id'] : 7;

$mysqli->begin_transaction();
try {
	$site = one($mysqli, "SELECT id, top_menu_id FROM sites WHERE host_string='" . $mysqli->real_escape_string($host_string) . "' LIMIT 1");
	if ($site) {
		$site_id = (int)$site['id'];
		q($mysqli, "UPDATE sites SET description='Liabgmocht', subline='Schmuckmanufaktur', language='de', title='Liabgmocht', css_path='" . $mysqli->real_escape_string($css_path) . "' WHERE id=$site_id LIMIT 1");
	} else {
		q($mysqli, "INSERT INTO sites (description, subline, host_string, language, title, css_path, top_menu_id) VALUES ('Liabgmocht', 'Schmuckmanufaktur', '" . $mysqli->real_escape_string($host_string) . "', 'de', 'Liabgmocht', '" . $mysqli->real_escape_string($css_path) . "', 0)");
		$site_id = (int)$mysqli->insert_id;
	}

	$home = one($mysqli, "SELECT m.id FROM menu m INNER JOIN googleurl g ON g.menu_id=m.id AND g.site_id=$site_id WHERE m.master_site_id=$site_id AND g.googleurl='/home.html' LIMIT 1");
	if (!$home) {
		$source_menus = q($mysqli, "SELECT * FROM menu WHERE master_site_id=$source_site_id ORDER BY id");
		$id_map = array();
		while ($row = $source_menus->fetch_assoc()) {
			$old_id = (int)$row['id'];
			$desc = $mysqli->real_escape_string($row['description']);
			$url = $mysqli->real_escape_string($row['xxx_url']);
			$url2 = $mysqli->real_escape_string($row['yyy url']);
			$appendix = $mysqli->real_escape_string($row['xxx_appendix']);
			$pagetype = $mysqli->real_escape_string($row['pagetype']);
			$search_type = $mysqli->real_escape_string($row['search_type']);
			$parent = (int)$row['parent_id'];
			$sort = (int)$row['sort'];
			$display = $mysqli->real_escape_string($row['display']);
			$start = $mysqli->real_escape_string($row['active_startdate']);
			$end = $mysqli->real_escape_string($row['active_enddate']);
			$title = $mysqli->real_escape_string((string)$row['metatag_title']);
			$keywords = $mysqli->real_escape_string($row['metatag_keywords']);
			$metadesc = $mysqli->real_escape_string($row['metatag_description']);
			$level = (int)$row['xxx_hierarchy_level'];
			q($mysqli, "INSERT INTO menu (xxx_hierarchy_level, description, page_finished, xxx_url, `yyy url`, xxx_appendix, pagetype, search_type, parent_id, sort, master_site_id, display, active_startdate, active_enddate, active, metatag_title, metatag_keywords, metatag_description, createdate)
				VALUES ($level, '$desc', '1', '$url', '$url2', '$appendix', '$pagetype', '$search_type', $parent, $sort, $site_id, '$display', '$start', '$end', 'A', '$title', '$keywords', '$metadesc', NOW())");
			$id_map[$old_id] = (int)$mysqli->insert_id;
		}
		if (!$id_map) {
			throw new Exception('source site has no pages');
		}

		foreach ($id_map as $old_id => $new_id) {
			$parent_row = one($mysqli, "SELECT parent_id FROM menu WHERE id=$new_id LIMIT 1");
			$old_parent = $parent_row ? (int)$parent_row['parent_id'] : 0;
			$new_parent = ($old_parent && isset($id_map[$old_parent])) ? $id_map[$old_parent] : 0;
			q($mysqli, "UPDATE menu SET parent_id=$new_parent WHERE id=$new_id LIMIT 1");
		}

		$source_hier = q($mysqli, "SELECT * FROM menu_hierarchy WHERE site_id=$source_site_id ORDER BY id");
		while ($row = $source_hier->fetch_assoc()) {
			$old_menu = (int)$row['menu_id'];
			if (!isset($id_map[$old_menu])) {
				continue;
			}
			$new_menu = $id_map[$old_menu];
			$old_parent = (int)$row['parent_id'];
			$new_parent = ($old_parent && isset($id_map[$old_parent])) ? $id_map[$old_parent] : 0;
			$sort = (int)$row['sort'];
			$display = $mysqli->real_escape_string($row['display']);
			$start = $mysqli->real_escape_string($row['active_startdate']);
			$end = $mysqli->real_escape_string($row['active_enddate']);
			$pfad = $mysqli->real_escape_string($row['pfad']);
			$level = (int)$row['level'];
			$abs = (int)$row['absolute_sort'];
			q($mysqli, "INSERT INTO menu_hierarchy (menu_id, absolute_sort, is_menu_hierarchy, is_active_hierarchy, parent_id, pfad, level, site_id, sort, display, active_startdate, active_enddate, active)
				VALUES ($new_menu, $abs, 1, 1, $new_parent, '$pfad', $level, $site_id, $sort, '$display', '$start', '$end', 'A')");
		}

		$source_urls = q($mysqli, "SELECT menu_id, googleurl, appendix_counter FROM googleurl WHERE site_id=$source_site_id ORDER BY id");
		while ($row = $source_urls->fetch_assoc()) {
			$old_menu = (int)$row['menu_id'];
			if (!isset($id_map[$old_menu])) {
				continue;
			}
			$new_menu = $id_map[$old_menu];
			$url = $mysqli->real_escape_string($row['googleurl']);
			$counter = (int)$row['appendix_counter'];
			q($mysqli, "INSERT INTO googleurl (menu_id, site_id, googleurl, appendix_counter) VALUES ($new_menu, $site_id, '$url', $counter)");
		}

		$source_elements = q($mysqli, "SELECT id, menu_id, element_layout_id, sort FROM element WHERE site_id=$source_site_id ORDER BY id");
		while ($row = $source_elements->fetch_assoc()) {
			$old_menu = (int)$row['menu_id'];
			if (!isset($id_map[$old_menu])) {
				continue;
			}
			$new_menu = $id_map[$old_menu];
			$layout = (int)$row['element_layout_id'];
			$sort = (int)$row['sort'];
			q($mysqli, "INSERT INTO element (menu_id, element_layout_id, sort, site_id) VALUES ($new_menu, $layout, $sort, $site_id)");
			$new_element = (int)$mysqli->insert_id;
			$old_element = (int)$row['id'];
			$texts = q($mysqli, "SELECT text, editor, style_tag, sort FROM element_content_text WHERE element_id=$old_element ORDER BY id");
			while ($text = $texts->fetch_assoc()) {
				$body = $mysqli->real_escape_string((string)$text['text']);
				$editor = $mysqli->real_escape_string($text['editor']);
				$style = $mysqli->real_escape_string($text['style_tag']);
				$text_sort = (int)$text['sort'];
				q($mysqli, "INSERT INTO element_content_text (element_id, text, editor, style_tag, sort, createdate) VALUES ($new_element, '$body', '$editor', '$style', $text_sort, NOW())");
			}
		}

		$home = one($mysqli, "SELECT m.id FROM menu m INNER JOIN googleurl g ON g.menu_id=m.id AND g.site_id=$site_id WHERE m.master_site_id=$site_id AND g.googleurl='/home.html' LIMIT 1");
	}

	if (!$home) {
		throw new Exception('home page missing');
	}
	$top_menu_id = (int)$home['id'];
	q($mysqli, "UPDATE sites SET top_menu_id=$top_menu_id WHERE id=$site_id LIMIT 1");

	$home_hier = one($mysqli, "SELECT ID FROM menu_hierarchy WHERE site_id=$site_id AND menu_id=$top_menu_id LIMIT 1");
	if (!$home_hier) {
		q($mysqli, "INSERT INTO menu_hierarchy (menu_id, absolute_sort, is_menu_hierarchy, is_active_hierarchy, parent_id, pfad, level, site_id, sort, display, active_startdate, active_enddate, active)
			VALUES ($top_menu_id, 1, 1, 1, 0, '/home.html', 1, $site_id, 1, '1', '2020-01-01', '2099-12-31', 'A')");
	} else {
		q($mysqli, "UPDATE menu_hierarchy SET parent_id=0 WHERE site_id=$site_id AND menu_id=$top_menu_id LIMIT 1");
	}

	$home_url = one($mysqli, "SELECT id FROM googleurl WHERE site_id=$site_id AND googleurl='/home.html' LIMIT 1");
	if (!$home_url) {
		q($mysqli, "INSERT INTO googleurl (menu_id, site_id, googleurl, appendix_counter) VALUES ($top_menu_id, $site_id, '/home.html', 0)");
	}

	q($mysqli, "SET @@SESSION.max_sp_recursion_depth=25");
	q($mysqli, "SET @absolute_sort_order=0");
	q($mysqli, "CALL menu_hierarchy_make_paths(0, 0, 0, $site_id, 1, 1)");
	while ($mysqli->more_results() && $mysqli->next_result()) {
		$extra = $mysqli->store_result();
		if ($extra) {
			$extra->free();
		}
	}

	$groups = q($mysqli, "SELECT groups_ID FROM user_sites_x_groups WHERE sites_ID=$source_site_id");
	$group_ids = array();
	while ($row = $groups->fetch_assoc()) {
		$group_ids[] = (int)$row['groups_ID'];
	}
	if (!$group_ids) {
		$group_ids = array(1, 8);
	}
	foreach ($group_ids as $group_id) {
		$exists_group = one($mysqli, "SELECT id FROM user_groups WHERE id=$group_id LIMIT 1");
		if (!$exists_group) {
			continue;
		}
		$link = one($mysqli, "SELECT ID FROM user_sites_x_groups WHERE sites_ID=$site_id AND groups_ID=$group_id LIMIT 1");
		if (!$link) {
			q($mysqli, "INSERT INTO user_sites_x_groups (sites_ID, groups_ID) VALUES ($site_id, $group_id)");
		}
	}

	$pagetypes = q($mysqli, "SELECT id, available_to FROM pagetype");
	while ($row = $pagetypes->fetch_assoc()) {
		$available = (string)$row['available_to'];
		$needle = ',' . $site_id . ',';
		if (strpos(',' . trim($available, ',') . ',', $needle) !== false) {
			continue;
		}
		if ($available === '' || $available === null) {
			$updated = ',' . $site_id . ',';
		} else {
			$updated = rtrim($available, ',') . ',' . $site_id . ',';
			if ($updated[0] !== ',') {
				$updated = ',' . $updated;
			}
		}
		$pid = (int)$row['id'];
		q($mysqli, "UPDATE pagetype SET available_to='" . $mysqli->real_escape_string($updated) . "' WHERE id=$pid LIMIT 1");
	}

	$mysqli->commit();

	$menu_count = one($mysqli, "SELECT COUNT(*) AS c FROM menu WHERE master_site_id=$site_id");
	$hier_count = one($mysqli, "SELECT COUNT(*) AS c FROM menu_hierarchy WHERE site_id=$site_id");
	$url_count = one($mysqli, "SELECT COUNT(*) AS c FROM googleurl WHERE site_id=$site_id");
	$elem_count = one($mysqli, "SELECT COUNT(*) AS c FROM element WHERE site_id=$site_id");
	$staff_count = one($mysqli, "SELECT COUNT(*) AS c FROM user_sites_x_groups WHERE sites_ID=$site_id");
	$home_parent = one($mysqli, "SELECT parent_id, pfad FROM menu_hierarchy WHERE site_id=$site_id AND menu_id=$top_menu_id LIMIT 1");
	echo "site_id=$site_id host_string=$host_string top_menu_id=$top_menu_id home_parent=" . (int)$home_parent['parent_id'] . " menus=" . (int)$menu_count['c'] . " hierarchy=" . (int)$hier_count['c'] . " googleurl=" . (int)$url_count['c'] . " elements=" . (int)$elem_count['c'] . " staff=" . (int)$staff_count['c'] . "\n";
} catch (Exception $e) {
	$mysqli->rollback();
	fwrite(STDERR, "Site migration failed\n");
	exit(1);
}
