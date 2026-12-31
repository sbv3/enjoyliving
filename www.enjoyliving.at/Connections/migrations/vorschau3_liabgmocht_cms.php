<?php
/**
 * Seed Vorschau3 Liabgmocht pages into the EnjoyLiving CMS.
 * Safe to re-run: existing Vorschau3 rows for the preview host are replaced.
 * Does not change magazine menus or production sites.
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

$mysqli = @new mysqli($host, $user, $pwd, $db, 3307);
if ($mysqli->connect_error) {
	fwrite(STDERR, "Database connection failed\n");
	exit(1);
}
$mysqli->set_charset('utf8mb4');

$catalog_path = dirname(__DIR__, 2) . '/site_26_1/data/liabgmocht_catalog.json';
if (!is_file($catalog_path)) {
	fwrite(STDERR, "Catalog missing\n");
	exit(1);
}
$catalog = json_decode(file_get_contents($catalog_path), true);
if (!is_array($catalog)) {
	fwrite(STDERR, "Catalog invalid\n");
	exit(1);
}

$host_string = 'vorschau3.enjoyliving.preview';
$site = $mysqli->query("SELECT id, top_menu_id FROM sites WHERE host_string='" . $mysqli->real_escape_string($host_string) . "' LIMIT 1")->fetch_assoc();

$mysqli->begin_transaction();
try {
	if ($site) {
		$site_id = (int)$site['id'];
		$old = $mysqli->query("SELECT id FROM menu WHERE master_site_id=" . $site_id);
		$ids = array();
		while ($row = $old->fetch_assoc()) {
			$ids[] = (int)$row['id'];
		}
		if ($ids) {
			$in = implode(',', $ids);
			$elements = $mysqli->query("SELECT id FROM element WHERE menu_id IN ($in)");
			$eids = array();
			while ($row = $elements->fetch_assoc()) {
				$eids[] = (int)$row['id'];
			}
			if ($eids) {
				$ein = implode(',', $eids);
				$mysqli->query("DELETE FROM element_content_text WHERE element_id IN ($ein)");
				$mysqli->query("DELETE FROM element_content_img WHERE element_id IN ($ein)");
				$mysqli->query("DELETE FROM element WHERE id IN ($ein)");
			}
			$mysqli->query("DELETE FROM googleurl WHERE menu_id IN ($in)");
			$mysqli->query("DELETE FROM menu_hierarchy WHERE menu_id IN ($in)");
			$mysqli->query("DELETE FROM menu WHERE id IN ($in)");
		}
	} else {
		$mysqli->query("INSERT INTO sites (description, subline, host_string, language, title, css_path, top_menu_id) VALUES ('Liabgmocht Vorschau3', 'Schmuckmanufaktur', '" . $mysqli->real_escape_string($host_string) . "', 'de', 'Liabgmocht', '/site_26_1/css/liabgmocht.css', 0)");
		$site_id = (int)$mysqli->insert_id;
	}

	$pages = array(
		array('home', '/home.html', 'Startseite', 'Liabgmocht Schmuckmanufaktur'),
		array('schmuck', '/schmuck.html', 'Schmuck', 'Handgefertigter Schmuck'),
		array('kleine-nettigkeiten', '/kleine-nettigkeiten.html', 'Kleine Nettigkeiten', 'Kleine Nettigkeiten'),
		array('geschenkeboxen', '/geschenkeboxen.html', 'Geschenkeboxen', 'Geschenkeboxen'),
		array('genussvolles', '/genussvolles.html', 'Genussvolles', 'Genussvolles'),
		array('magazin', '/magazin.html', 'Magazin', 'Magazin'),
		array('ueber-uns', '/ueber-uns.html', 'Über uns', page_text($catalog, '/ueber-uns')),
		array('unsere-mission', '/unsere-mission.html', 'Unsere Mission', page_text($catalog, '/unsere-mission')),
		array('partner', '/unsere-gemeinnuetzigen-partner.html', 'Partner', page_text($catalog, '/unsere-gemeinnuetzigen-partner')),
		array('faq', '/faq.html', 'FAQ', page_text($catalog, '/faq')),
		array('impressum', '/impressum.html', 'Impressum', page_text($catalog, '/impressum')),
		array('agb', '/agb.html', 'AGB', page_text($catalog, '/agb')),
		array('datenschutz', '/datenschutz.html', 'Datenschutz', page_text($catalog, '/datenschutz')),
		array('widerrufsrecht', '/widerrufsrecht.html', 'Widerrufsrecht', page_text($catalog, '/widerrufsrecht')),
		array('warenkorb', '/shop/warenkorb.html', 'Warenkorb', 'Warenkorb'),
		array('kasse', '/shop/kasse.html', 'Kasse', 'Kasse'),
		array('bestellungen', '/shop/bestellungen.html', 'Bestellungen', 'Bestellungen'),
		array('retouren', '/shop/retouren.html', 'Retouren', 'Retouren'),
		array('konto', '/shop/konto.html', 'Konto', 'Konto'),
	);

	foreach (($catalog['articles'] ?? array()) as $article) {
		$pages[] = array(
			'magazin-' . $article['slug'],
			'/magazin/' . $article['slug'] . '.html',
			$article['title'],
			$article['text'],
		);
	}

	$top_menu_id = 0;
	$sort = 1;
	$parent_for_articles = 0;
	foreach ($pages as $page) {
		$desc = $mysqli->real_escape_string($page[2]);
		$url = $mysqli->real_escape_string($page[1]);
		$title = $mysqli->real_escape_string($page[2] . ' | Liabgmocht');
		$parent = 0;
		if (strpos($page[1], '/magazin/') === 0 && $parent_for_articles) {
			$parent = $parent_for_articles;
		}
		$sql = "INSERT INTO menu (xxx_hierarchy_level, description, page_finished, xxx_url, `yyy url`, xxx_appendix, pagetype, search_type, parent_id, sort, master_site_id, display, active_startdate, active_enddate, active, metatag_title, metatag_keywords, metatag_description, createdate)
			VALUES (1, '$desc', '1', '$url', '$url', '', 'content', '', $parent, $sort, $site_id, '1', '2020-01-01', '2099-12-31', 'D', '$title', '', '$desc', NOW())";
		if (!$mysqli->query($sql)) {
			throw new Exception('menu insert failed');
		}
		$menu_id = (int)$mysqli->insert_id;
		if ($top_menu_id === 0) {
			$top_menu_id = $menu_id;
		}
		if ($page[0] === 'magazin') {
			$parent_for_articles = $menu_id;
		}
		$mysqli->query("INSERT INTO googleurl (menu_id, site_id, googleurl, appendix_counter) VALUES ($menu_id, $site_id, '$url', 0)");
		$pfad = $mysqli->real_escape_string($page[1]);
		$mysqli->query("INSERT INTO menu_hierarchy (menu_id, absolute_sort, is_menu_hierarchy, is_active_hierarchy, parent_id, pfad, level, site_id, sort, display, active_startdate, active_enddate, active) VALUES ($menu_id, $sort, 1, 1, $parent, '$pfad', 1, $site_id, $sort, '1', '2020-01-01', '2099-12-31', 'D')");

		$layout = 62;
		if ($page[0] === 'home') {
			$layout = 61;
		} elseif ($page[0] === 'warenkorb') {
			$layout = 64;
		} elseif ($page[0] === 'kasse') {
			$layout = 65;
		}
		$mysqli->query("INSERT INTO element (menu_id, element_layout_id, sort, site_id) VALUES ($menu_id, $layout, 1, $site_id)");
		$element_id = (int)$mysqli->insert_id;
		$text = $mysqli->real_escape_string(mb_substr((string)$page[3], 0, 60000));
		$mysqli->query("INSERT INTO element_content_text (element_id, text, editor, style_tag, sort, createdate) VALUES ($element_id, '$text', 'TXT', '', 1, NOW())");
		$sort++;
	}

	$mysqli->query("UPDATE sites SET top_menu_id=$top_menu_id WHERE id=$site_id");
	$mysqli->commit();
	echo "site_id=$site_id pages=" . count($pages) . " top_menu_id=$top_menu_id\n";
} catch (Exception $e) {
	$mysqli->rollback();
	fwrite(STDERR, "CMS seed failed\n");
	exit(1);
}

function page_text($catalog, $path) {
	if (!empty($catalog['pages'][$path]['text'])) {
		return $catalog['pages'][$path]['text'];
	}
	return '';
}
