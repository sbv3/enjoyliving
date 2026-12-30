<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
define('EL_PREVIEW', true);
ob_start();
session_start();
$_SERVER['DOCUMENT_ROOT'] = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/';
$adminpath = $_SERVER['DOCUMENT_ROOT'];
require_once($_SERVER['DOCUMENT_ROOT']."Connections/usrdb_enjftfxb2_12_1.php");
require_once(__DIR__ . '/includes/preview_helpers.php');
// The shared CMS bootstrap prints the old HTML 4.01 head. Drop that for the preview renderer.
while (ob_get_level() > 0) { ob_end_clean(); }

if (!isset($googleurl) || $googleurl === '') {
	if (isset($_GET['googleurl']) && $_GET['googleurl'] !== '') {
		$googleurl = $_GET['googleurl'];
	} elseif (isset($_SERVER['REQUEST_URI'])) {
		$googleurl = $_SERVER['REQUEST_URI'];
		if (($q = strpos($googleurl, '?')) !== false) {
			$googleurl = substr($googleurl, 0, $q);
		}
	}
	if (empty($googleurl) || $googleurl === '/vorschau' || $googleurl === '/vorschau/') {
		$googleurl = '/home.html';
	}
}
if (strpos($googleurl, '/vorschau/') === 0) {
	$googleurl = substr($googleurl, strlen('/vorschau'));
	if ($googleurl === '' || $googleurl === '/') {
		$googleurl = '/home.html';
	}
}
$preview_route = el_preview_split_subpage($googleurl);
$googleurl = $preview_route['googleurl'];
if ($preview_route['subpage'] !== '') {
	$_GET['subpage'] = $preview_route['subpage'];
	$subpage = $preview_route['subpage'];
}
if ($preview_route['getcode'] !== '') {
	$_GET['getcode'] = $preview_route['getcode'];
	$getcode = $preview_route['getcode'];
}
if (isset($_GET['subpage']) && $_GET['subpage'] !== '') {
	$subpage = $_GET['subpage'];
}

$active_menu_id = isset($home_menu_id) ? $home_menu_id : '';
$active_menu_id_select = mysql_query("select googleurl.menu_id from googleurl, menu_hierarchy where googleurl='$googleurl' and menu_hierarchy.menu_id=googleurl.menu_id and menu_hierarchy.site_id=$site_id and menu_hierarchy.site_id=googleurl.site_id order by (googleurl.menu_id=". (int)$home_menu_id .") desc, create_date desc limit 1") or die ("x1");
while ($active_menu_id_show = mysql_fetch_object($active_menu_id_select)) { $active_menu_id = "$active_menu_id_show->menu_id"; }
if ($active_menu_id == "") { $active_menu_id = $home_menu_id; }
$menu_id = $active_menu_id;

if (isset($_SERVER['HTTP_USER_AGENT'])) { $user_agent = $_SERVER['HTTP_USER_AGENT']; } else { $user_agent = ""; }
if (checkBot($user_agent)) { $bot = 1; } else { $bot = 0; }

$newsletter_href = el_preview_href('/newsletter/');
$search_href = el_preview_href('/suche/');
$home_href = el_preview_href('/home.html');
$request_path = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH);
$preview_first_page = in_array($request_path, array('/vorschau', '/vorschau/', '/vorschau/home.html'), true);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="robots" content="noindex, nofollow" />
<link rel="alternate" type="application/rss+xml" title="EnjoyLiving" href="<?php echo htmlspecialchars((isset($href_root) ? $href_root : '') . '/xml/rss.xml', ENT_QUOTES, 'UTF-8'); ?>" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,650&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="/site_26_1/css/magazine.css?v=20261230p" />
<script src="/Connections/jquery-1.9.1.js"></script>
<script src="/site_26_1/css/preview.js?v=20261230j" defer></script>
<?php
$location = mysql_query("select metatag_title, metatag_keywords, metatag_description from menu where id='$menu_id'") or die ("x2");
while ($locationshow = mysql_fetch_object($location)) {
	$meta_fb_title = htmlentities($locationshow->metatag_title, ENT_COMPAT, 'UTF-8');
	$meta_fb_description = htmlentities($locationshow->metatag_description, ENT_COMPAT, 'UTF-8');
	$meta_fb_keywords = htmlentities($locationshow->metatag_keywords, ENT_COMPAT, 'UTF-8');
	echo "<title>$meta_fb_title</title>\n";
	echo "<meta name=\"description\" content=\"$meta_fb_description\" />\n";
	echo "<meta name=\"keywords\" content=\"$meta_fb_keywords\" />\n";
}
if ($google_analytics != "" && $bot == 0) { include_once($_SERVER['DOCUMENT_ROOT']."Connections/analyticstracking.php"); }
?>
<script>
function doPrint(reqUrl) {
	window.open(reqUrl, "displayWindow", "width=570,height=670,resizable=yes,scrollbars=yes").focus();
}
if (typeof OAS_AD === 'undefined') { function OAS_AD() {} }
</script>
</head>
<body class="basislayout_body el-preview">
<?php if (!$preview_first_page) { ?>
<div class="el-preview-banner">Vorschau des neuen Magazinlayouts. Die Live-Seite bleibt unverändert.</div>
<?php } ?>
<div class="el-page">
	<header class="el-header">
		<a class="el-wordmark" href="<?php echo htmlspecialchars($home_href, ENT_QUOTES, 'UTF-8'); ?>"><img src="/site_26_1/css/enjoyliving-logo-white.png" alt="EnjoyLiving" width="431" height="125" /></a>
		<?php include __DIR__ . '/menubar.php'; ?>
		<div class="el-header-actions">
			<form class="el-search" id="el-search" method="get" action="<?php echo htmlspecialchars($search_href, ENT_QUOTES, 'UTF-8'); ?>" role="search">
				<input class="el-search-field" id="el-search-field" name="suchbegriff" type="search" maxlength="80" placeholder="Suchen" aria-label="Suchbegriff" />
				<button type="button" class="el-search-toggle" id="el-search-toggle" aria-expanded="false" aria-controls="el-search-field">
					<span class="el-search-label">Suche</span>
					<svg class="el-search-lens" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M16 16.5 L21 21.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
				</button>
			</form>
			<a class="el-icon-btn" href="<?php echo htmlspecialchars($newsletter_href, ENT_QUOTES, 'UTF-8'); ?>" aria-label="Newsletter">
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5.5" width="18" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 7.5 L12 13 L20 7.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</a>
			<button type="button" class="el-icon-btn" id="el-share-btn" aria-label="Teilen">
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3.5 V14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M8 7 L12 3.5 L16 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 11.5 H5.5 A1.5 1.5 0 0 0 4 13 V19 A1.5 1.5 0 0 0 5.5 20.5 H18.5 A1.5 1.5 0 0 0 20 19 V13 A1.5 1.5 0 0 0 18.5 11.5 H18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
			</button>
			<span class="el-share-status" id="el-share-status" hidden>Link kopiert</span>
		</div>
	</header>
	<?php
	$child_links = '';
	if ((int)$menu_id !== (int)$home_menu_id && (int)$menu_id !== 0) {
		$child_links = el_preview_child_links($menu_id);
	}
	?>
	<nav class="el-trail basislayout_whereami_container" aria-label="Seitenpfad">
		<div class="el-breadcrumbs">
			<?php echo el_preview_breadcrumbs($menu_id, $home_menu_id); ?>
		</div>
		<?php if ($child_links !== '') { ?>
		<span class="el-trail-sep" aria-hidden="true">&gt;&gt;</span>
		<div class="el-subnav menubar_submenu">
			<?php echo $child_links; ?>
		</div>
		<?php } ?>
	</nav>

	<div id="Sponsorbanner" class="basislayout_sponsorbanner_container">
	<?php
	$used_menu_id = '';
	$test_menu_id = $menu_id;
	while ((int)$test_menu_id > 0) {
		$elements_exist_query = mysql_query("select count(1) as Anz, exklusiver_sponsorbanner from element, menu_hierarchy where element_layout_id in (select id from element_layout where type like '%sponsorbanner%') and element.menu_id=$test_menu_id and element.site_id=$site_id and element.menu_id=menu_hierarchy.menu_id and menu_hierarchy.site_id=element.site_id") or die("x1.3");
		$elements_anzahl = mysql_fetch_assoc($elements_exist_query);
		$test_menu_id_parent = find_parent($test_menu_id);
		if (!$elements_anzahl || (int)$elements_anzahl['Anz'] == 0 || (isset($elements_anzahl['exklusiver_sponsorbanner']) && $elements_anzahl['exklusiver_sponsorbanner']==1 && (!isset($ergebnis) || $test_menu_id!=$ergebnis->id))) {
			$test_menu_id = $test_menu_id_parent;
		} else {
			$used_menu_id = $test_menu_id;
			break;
		}
	}
	if ($used_menu_id !== '') {
		$sponsorbanner_element_layout_id_query = mysql_query("select id, php_snippet from element_layout where type like '%sponsorbanner%'");
		$sponsorbanner_element_layout_id_result = mysql_fetch_assoc($sponsorbanner_element_layout_id_query);
		if (is_array($sponsorbanner_element_layout_id_result) && isset($sponsorbanner_element_layout_id_result['php_snippet'])) {
			$sponsorbanner_element_layout_id = $sponsorbanner_element_layout_id_result['id'];
			$sponsorbanner_element_layout_path = $sponsorbanner_element_layout_id_result['php_snippet'];
			$sponsorbanner_query = mysql_query("select element.id from element, menu_hierarchy where element_layout_id in (select id from element_layout where type like '%sponsorbanner%') and element.menu_id=$used_menu_id and element.site_id=$site_id and element.menu_id=menu_hierarchy.menu_id and menu_hierarchy.site_id=element.site_id") or die(mysql_error());
			if (mysql_num_rows($sponsorbanner_query) > 0) {
				$sponsorbanner = mysql_fetch_assoc($sponsorbanner_query);
				$kampagne_element_id = $sponsorbanner['id'];
				$element_content_id[$kampagne_element_id] = $sponsorbanner_element_layout_id;
				$include_path = $sponsorbanner_element_layout_path;
				$resolved = $adminpath . 'site_26_1/' . ltrim($include_path, '/');
				if (file_exists($resolved)) { include $resolved; }
			}
		}
	}
	$used_menu_id = '';
	?>
	</div>

	<div class="el-layout">
		<main class="basislayout_contentcontainer1 el-main" id="contentcontainer2">
			<?php include $adminpath . 'site_26_1/content_V1.php'; ?>
		</main>
		<aside class="basislayout_seitencontent_container el-sidebar">
			<div class="el-sidebar-card">
				<p class="el-kicker">Mehr entdecken</p>
				<h2>Aus dem Magazin</h2>
				<?php if ($seitencontent == 1) { include $adminpath . 'site_26_1/seitencontent_V1.php'; } ?>
			</div>
		</aside>
	</div>

	<footer class="basislayout_footer el-footer" id="footer1">
		<?php
		$footer_run = 0;
		$find_header_q = mysql_query("select menu_id from site_menu_ids where site_id=$site_id and kopf_fuss='fuss'");
		while ($find_header_r = mysql_fetch_assoc($find_header_q)) {
			if ($footer_run == 1) { echo '<span class="el-crumb-sep">·</span>'; }
			$footer_run = 1;
			echo '<a class="kopf_fusszeile" href="' . htmlspecialchars(el_preview_href(find_googleurl($find_header_r['menu_id'])), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars(find_description($find_header_r['menu_id']), ENT_QUOTES, 'UTF-8') . '</a>';
		}
		?>
	</footer>
</div>
</body>
</html>
