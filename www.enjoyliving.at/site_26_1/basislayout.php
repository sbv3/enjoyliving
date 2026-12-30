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
<link rel="stylesheet" href="/site_26_1/css/magazine.css?v=20261230e" />
<script src="/Connections/jquery-1.9.1.js"></script>
<script src="/site_26_1/css/preview.js?v=20261229i" defer></script>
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
<div class="el-preview-banner">Vorschau des neuen Magazinlayouts. Die Live-Seite bleibt unverändert.</div>
<div class="el-page">
	<header class="el-header">
		<a class="el-wordmark" href="<?php echo htmlspecialchars($home_href, ENT_QUOTES, 'UTF-8'); ?>"><img src="/site_26_1/css/enjoyliving-logo.png" alt="EnjoyLiving" width="431" height="125" /></a>
		<?php include __DIR__ . '/menubar.php'; ?>
		<div class="el-header-actions">
			<a class="el-icon-link" href="<?php echo htmlspecialchars($search_href, ENT_QUOTES, 'UTF-8'); ?>">Suche</a>
			<a class="el-button" href="<?php echo htmlspecialchars($newsletter_href, ENT_QUOTES, 'UTF-8'); ?>">Newsletter</a>
		</div>
	</header>
	<div class="basislayout_whereami_container el-breadcrumbs">
		<?php echo el_preview_breadcrumbs($menu_id, $home_menu_id); ?>
	</div>
	<?php
	if ($menu_id != $home_menu_id && $menu_id != 0 && isset($parent_channel_id) && $parent_channel_id !== null) {
		$rubriken = menu_select($parent_channel_id, 'down', '1', '1', '1', '1');
		if (!is_array($rubriken) || !isset($rubriken['id'])) {
			$rubriken = array('id'=>array(), 'description'=>array(), 'googleurl'=>array(), 'level_down'=>array());
		}
		if (count($rubriken['id']) > 0) {
			echo '<nav class="menubar_submenu el-subnav" aria-label="Rubriken">';
			$subcount = 0;
			while ($subcount < count($rubriken['id']) && isset($rubriken['googleurl'][$subcount], $rubriken['description'][$subcount])) {
				echo '<a class="submenu" href="' . htmlspecialchars(el_preview_href($rubriken['googleurl'][$subcount]), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($rubriken['description'][$subcount], ENT_QUOTES, 'UTF-8') . '</a>';
				$subcount++;
			}
			echo '</nav>';
		}
	}
	?>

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
			<div class="el-share">
				<span>Share options</span>
				<a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode((isset($href_root)?$href_root:'') . $_SERVER['REQUEST_URI']); ?>" target="_blank" rel="noopener">Facebook</a>
				<a href="mailto:?subject=<?php echo rawurlencode('EnjoyLiving'); ?>&amp;body=<?php echo rawurlencode((isset($href_root)?$href_root:'') . $_SERVER['REQUEST_URI']); ?>">E-Mail</a>
			</div>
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
