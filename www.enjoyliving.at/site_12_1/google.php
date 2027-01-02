<?php
/**
 * XML sitemap for Google Search Console.
 * Uses the sitemaps.org protocol that Google currently accepts.
 */
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
if ($doc_root === '') {
	$doc_root = dirname(__DIR__);
}

ob_start();
require_once $doc_root . '/Connections/usrdb_enjftfxb2_12_1.php';
ob_end_clean();
while (ob_get_level() > 0) {
	ob_end_clean();
}

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$host = '';
if (!empty($host_string)) {
	$host = $host_string;
} elseif (!empty($_SERVER['HTTP_HOST'])) {
	$host = $_SERVER['HTTP_HOST'];
}
$host = preg_replace('/:\d+$/', '', $host);
$is_purelywoman = (bool) preg_match('/(^|\.)purelywoman\.at$/i', $host);
$scheme = $is_purelywoman ? 'http' : 'https';
$base = $scheme . '://' . $host;

$entries = array();
$seen = array();

function enjoyliving_sitemap_add(&$entries, &$seen, $loc, $lastmod)
{
	$loc = trim((string) $loc);
	if ($loc === '' || isset($seen[$loc])) {
		return;
	}
	$seen[$loc] = true;
	$item = array('loc' => $loc);
	if (is_string($lastmod) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $lastmod) && strpos($lastmod, '0000-00-00') !== 0) {
		$item['lastmod'] = $lastmod;
	}
	$entries[] = $item;
}

function enjoyliving_sitemap_lastmods($ids)
{
	$map = array();
	$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
	if (!$ids) {
		return $map;
	}
	$chunks = array_chunk($ids, 400);
	foreach ($chunks as $chunk) {
		$q = mysql_query('SELECT id, DATE(up_date) AS lastmod FROM menu WHERE id IN (' . implode(',', $chunk) . ')');
		if (!$q) {
			continue;
		}
		while ($row = mysql_fetch_assoc($q)) {
			$map[(int) $row['id']] = $row['lastmod'];
		}
	}
	return $map;
}

$home_id = !empty($home_menu_id) ? (int) $home_menu_id : 0;
$menu_ids = array();
$paths = array();

if ($home_id > 0) {
	$menu_ids[] = $home_id;
	$home_path = find_googleurl($home_id);
	$paths[] = array('id' => $home_id, 'path' => $home_path);

	$urls = menu_select($home_id, 'down', '99', '1', '', '1');
	$count = isset($urls['id']) ? count($urls['id']) : 0;
	for ($i = 0; $i < $count; $i++) {
		$id = (int) $urls['id'][$i];
		$path = isset($urls['googleurl'][$i]) ? $urls['googleurl'][$i] : '';
		$menu_ids[] = $id;
		$paths[] = array('id' => $id, 'path' => $path);
	}
}

$lastmods = enjoyliving_sitemap_lastmods($menu_ids);

# Canonical homepage. Older sitemap rows used the bare host.
enjoyliving_sitemap_add($entries, $seen, $base . '/', isset($lastmods[$home_id]) ? $lastmods[$home_id] : null);

foreach ($paths as $row) {
	$path = $row['path'];
	if (!is_string($path) || $path === '' || $path === '/') {
		continue;
	}
	if ($path[0] !== '/') {
		$path = '/' . $path;
	}
	# Keep preview and admin URLs out of the public sitemap.
	if (strpos($path, '/vorschau') === 0 || strpos($path, '/site_12_1/admin') === 0) {
		continue;
	}
	$id = (int) $row['id'];
	enjoyliving_sitemap_add(
		$entries,
		$seen,
		$base . $path,
		isset($lastmods[$id]) ? $lastmods[$id] : null
	);
}

$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($entries as $entry) {
	$xml .= "  <url>\n";
	$xml .= '    <loc>' . htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
	if (!empty($entry['lastmod'])) {
		$xml .= '    <lastmod>' . htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
	}
	$xml .= "  </url>\n";
}
$xml .= '</urlset>' . "\n";

# Keep a static file for the public EnjoyLiving sitemap URL.
# Search Console fetches /sitemap.xml directly, without running PHP.
if ($host === 'www.enjoyliving.at' && count($entries) > 0) {
	$target = $doc_root . '/sitemap.xml';
	$tmp = $target . '.tmp';
	if (@file_put_contents($tmp, $xml, LOCK_EX) !== false) {
		@rename($tmp, $target);
	}
}

echo $xml;
