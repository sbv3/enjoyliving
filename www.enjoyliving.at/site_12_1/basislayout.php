<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
session_start();
// Ensure DOCUMENT_ROOT ends with / so "DOCUMENT_ROOT.Connections/..." works (Apache often has no trailing slash)
$_SERVER['DOCUMENT_ROOT'] = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/';
?>

<?php
$adminpath=$_SERVER['DOCUMENT_ROOT'];
require_once($_SERVER['DOCUMENT_ROOT']."Connections/usrdb_enjftfxb2_12_1.php");
// Set $googleurl from request (required for content lookup). register_globals is off in PHP 5.4+.
if (!isset($googleurl) || $googleurl === '') {
	if (isset($_GET['googleurl']) && $_GET['googleurl'] !== '') {
		$googleurl = $_GET['googleurl'];
	} elseif (isset($_SERVER['REQUEST_URI'])) {
		$googleurl = $_SERVER['REQUEST_URI'];
		if (($q = strpos($googleurl, '?')) !== false) {
			$googleurl = substr($googleurl, 0, $q);
		}
	}
	if (empty($googleurl)) {
		$googleurl = '/home.html';
	}
}

// Header/footer link color (default; CSS may override via its own variable when included)
$color_kopf = '#73ACE1';

?>
<?php
$heute = date("Y-m-d");
//echo $googleurl."_1<br>";
//echo $subpage."_2<br>";
//echo $getcode."_3<br>";

//if(substr($googleurl,-3)=="php"){$googleurl=substr($googleurl,0,-3)."html";}
//echo $googleurl;
###definition der aktuellen MenuID des aktuelllen menus (channel, rubrik, schwerpunkt oder artikel)

$active_menu_id = isset($home_menu_id) ? $home_menu_id : '';
// Prefer the row that matches the site's home menu (e.g. /home.html -> 230 for site_id 1)
$active_menu_id_select=mysql_query("select googleurl.menu_id from googleurl, menu_hierarchy where googleurl='$googleurl' and menu_hierarchy.menu_id=googleurl.menu_id and menu_hierarchy.site_id=$site_id and menu_hierarchy.site_id=googleurl.site_id order by (googleurl.menu_id=". (int)$home_menu_id .") desc, create_date desc limit 1") or die ("x1");
while ($active_menu_id_show=mysql_fetch_object($active_menu_id_select)){$active_menu_id="$active_menu_id_show->menu_id";}
if($active_menu_id==""){$active_menu_id=$home_menu_id;}
$menu_id=$active_menu_id; 

/*echo $site_id;

echo "<br>";
echo "select googleurl.menu_id from googleurl, menu_hierarchy where googleurl='$googleurl' and menu_hierarchy.menu_id=googleurl.menu_id and menu_hierarchy.site_id=$site_id and menu_hierarchy.site_id=googleurl.site_id order by create_date desc limit 1";
echo "<br>";
echo $menu_id;*/


include_once($_SERVER['DOCUMENT_ROOT']."Connections/flash_cookie/pc_id_tracking.php");

//Identifikation von robots
if (isset($_SERVER['HTTP_USER_AGENT'])){ $user_agent = ($_SERVER['HTTP_USER_AGENT']); } else { $b4yc_user_agent = ""; }
if (checkBot($user_agent)) {$bot=1;} else {$bot=0;}

if($onsitestats==1)
{//als n?chstes tragen wir den Seitenaufruf in die googleurl_statistik ein.//
	$googleurl_sql=GetSQLValueString($googleurl,"text");
	$useragent_sql=GetSQLValueString($_SERVER['HTTP_USER_AGENT'],"text");
	mysql_query("call googleurl_count($googleurl_sql,$menu_id,$bot,$useragent_sql,$site_id);") or die (mysql_error());
}

?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN">
<head>
<link rel="alternate" type="application/rss+xml" title="EnjoyLiving" href="<?php echo (isset($href_root) ? $href_root : 'https://www.enjoyliving.at'); ?>/xml/rss.xml" />
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<?php
// Single stylesheet in head; fallback if DB didn't set path
$css_href = '';
if (!empty($href_root) && !empty($css_path)) {
	$css_href = $href_root . $css_path;
} else {
	$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
	$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
	$path = (!empty($css_path) && $css_path[0] === '/') ? $css_path : '/site_12_1/css/style.php';
	$css_href = $scheme . '://' . $host . $path;
}
echo '<link rel="stylesheet" type="text/css" href="' . htmlspecialchars($css_href) . '" />' . "\n";
$zufallszahl = rand(1000000000,9999999999);
?>
<?php
######METATAGS Abfrage der table cache_cms mittels googleurl
$location=mysql_query("select metatag_title, metatag_keywords, metatag_description from menu where id='$menu_id'") or die ("x2");
while ($locationshow=mysql_fetch_object($location))
{
#$meta_fb_title=utf8_encode($locationshow->metatag_title);
	
	//echo $locationshow->metatag_title;
	
$meta_fb_title=htmlentities($locationshow->metatag_title, ENT_COMPAT, 'UTF-8');
$meta_fb_description=htmlentities($locationshow->metatag_description, ENT_COMPAT, 'UTF-8');
$meta_fb_keywords=htmlentities($locationshow->metatag_keywords, ENT_COMPAT, 'UTF-8');

	
echo"<title>$meta_fb_title</title>";
echo"<META NAME=\"description\" CONTENT=\"$meta_fb_description\"/>";
echo"<META NAME=\"keywords\" CONTENT=\"$meta_fb_keywords\"/>";
//opengraph metatags f?r pinterest
$aktuelleseiteurl = $_SERVER['REQUEST_URI'];
echo"<meta property=\"og:type\" content=\"article\" />
<meta property=\"og:title\" content=\"$meta_fb_title\" />
<meta property=\"og:description\" content=\"$meta_fb_description\" />
<meta property=\"og:url\" content=\"".(isset($href_root)?$href_root:'https://www.enjoyliving.at')."$aktuelleseiteurl\" />
<meta property=\"og:site_name\" content=\"EnjoyLiving.at\" />
<meta property=\"article:published_time\" content=\"2016-02-10T00:04:25+00:00\" />
<meta property=\"article:author\" content=\"EnjoyLiving.at\" />";
///code f?r pintereest
echo"<meta name=\"p:domain_verify\" content=\"2a3dbc8f9f608eef8ae0474e67d778cd\"/>";
//// ende open graph
}
####interactive code
//if($bot==0){include ("$adminpath/site_12_1/interactive_code.php");}
?>
<script>
function doPrint(reqUrl) {
 window.open(reqUrl, "displayWindow", "width=570,height=670,resizable=yes,scrollbars=yes").focus();
}
function openGuide(reqUrl) {
 window.open(reqUrl, "displayWindow", "width=570,height=1200,resizable=yes,scrollbars=yes").focus();
}
if (typeof OAS_AD === 'undefined') { function OAS_AD() {} }
</script>

<?php

if($google_analytics!="" and $bot==0){include_once($_SERVER['DOCUMENT_ROOT']."Connections/analyticstracking.php");}

?>


</head>
<body class="basislayout_body"> 
<div id="pc_id_update_response" style="pointer-events:none; position:absolute; width:0; height:0; overflow:hidden; z-index:-1;" aria-hidden="true"></div>
<table class="basistable" width="1034px" border="0" cellpadding="0" cellspacing="0">
	<tr>
		<td width="984" valign="top">
			<div class="basislayout_setup" id='basisdiv'>
				<!--Sky/Bigsize banner-->
     				<div class="basislayout_seitenabstand" id='banner1'>
						<?php ####m?glicher Ad f?r Kombi Ad aus Sky/Bigsize
						if($banners==1){echo"<div style='padding-bottom:6px;width:965px;'><script>OAS_AD('x01'); </script></div>";}//Bigsize
						?>
					</div>
				<!--Header-->
				<div class="basislayout_seitenabstand" id='header1'>
					<div class="basislayout_kopfzeile">
						<?php 
						$head_run = 0;
						$find_header_q=mysql_query("select site_menu_ids.menu_id from site_menu_ids, menu_hierarchy where site_menu_ids.site_id=$site_id and site_menu_ids.kopf_fuss='kopf' and menu_hierarchy.site_id=site_menu_ids.site_id and menu_hierarchy.menu_id=site_menu_ids.menu_id and menu_hierarchy.active='A' order by site_menu_ids.id");
						while ($find_header_r=mysql_fetch_assoc($find_header_q))
						{
							if($head_run==1){?><font color="<?php echo $color_kopf;?>">&#8226;</font><?php } $head_run=1;
							?>
							<a class="kopf_fusszeile" href="<?php echo $href_root.find_googleurl($find_header_r['menu_id']);?>"><?php echo find_description($find_header_r['menu_id'])?></a>
						<?php
						}
						 ?>
					</div>
					<a href="<?php echo $href_root //Kopfbildlink?>">
						<?php echo $basislayout_seitenkopf; //Kopfbild
						?> 
					</a>
				</div>
				<div class="basislayout_seitenabstand" id='containerx1'>
					<!--Menubar-->
					<?php 
					include ('menubar.php');
					?>
						<!--whereami-->
					<div class="basislayout_whereami_container">
						<?php echo whereami("content",$menu_id); // der erste Parameter muss "content" oder "admin" sein, je nachdem welche Addresse als href ausgegeben werden soll?>
					</div>
					<!--sponsorbaner-->
					<div id="Sponsorbanner" class="basislayout_sponsorbanner_container">
	
						<?php /////////////Sponsorbanner

						$used_menu_id = '';
						$test_menu_id = $menu_id;
						while ((int)$test_menu_id > 0) {
							$elements_exist_query=mysql_query("select count(1) as Anz, exklusiver_sponsorbanner from element, menu_hierarchy where element_layout_id in (select id from element_layout where type like '%sponsorbanner%') and element.menu_id=$test_menu_id and element.site_id=$site_id and element.menu_id=menu_hierarchy.menu_id and menu_hierarchy.site_id=element.site_id") or die("x1.3");
																	
							$elements_anzahl=mysql_fetch_assoc($elements_exist_query);
							$test_menu_id_parent = find_parent($test_menu_id);
							if (!$elements_anzahl || (int)$elements_anzahl['Anz'] == 0 || (isset($elements_anzahl['exklusiver_sponsorbanner']) && $elements_anzahl['exklusiver_sponsorbanner']==1 && (!isset($ergebnis) || $test_menu_id!=$ergebnis->id))) {
								$test_menu_id = $test_menu_id_parent;
							} else {
								$used_menu_id = $test_menu_id;
								break;
							}
						}

						if ($used_menu_id !== '') {
							$sponsorbanner_element_layout_id_query=mysql_query("select id, php_snippet from element_layout where type like '%sponsorbanner%'");
							$sponsorbanner_element_layout_id_result=mysql_fetch_assoc($sponsorbanner_element_layout_id_query);
							if (is_array($sponsorbanner_element_layout_id_result) && isset($sponsorbanner_element_layout_id_result['php_snippet'])) {
								$sponsorbanner_element_layout_id = $sponsorbanner_element_layout_id_result['id'];
								$sponsorbanner_element_layout_path = $sponsorbanner_element_layout_id_result['php_snippet'];
								$sponsorbanner_query=mysql_query("select element.id from element, menu_hierarchy where element_layout_id in (select id from element_layout where type like '%sponsorbanner%') and element.menu_id=$used_menu_id and element.site_id=$site_id and element.menu_id=menu_hierarchy.menu_id and menu_hierarchy.site_id=element.site_id") or die(mysql_error());
								if (mysql_num_rows($sponsorbanner_query) > 0) {
									$sponsorbanner=mysql_fetch_assoc($sponsorbanner_query);
									$kampagne_element_id=$sponsorbanner['id'];
									$element_content_id[$kampagne_element_id]=$sponsorbanner_element_layout_id;
									$include_path = $sponsorbanner_element_layout_path;
									if ($include_path !== '' && $include_path[0] !== '/' && strpos($include_path, ':') === false) {
										$resolved = $adminpath . 'site_12_1/' . ltrim($include_path, '/');
										if (file_exists($resolved)) {
											include $resolved;
										} else {
											@include $sponsorbanner_element_layout_path;
										}
									} elseif ($include_path !== '') {
										@include $sponsorbanner_element_layout_path;
									}
								}
							}
						}
						$used_menu_id="";

						?>				
					</div>
				</div>
				<!--Content-->
				<div class="basislayout_contentcontainer1" id='contentcontainer2'>
					<!-- google_ad_section_start -->
						<?php include ("$adminpath/site_12_1/content_V1.php");?>
					<!-- google_ad_section_end -->
				</div>
				<!--Seitencontent-->
				<div class="basislayout_seitencontent_container">
					<?php 

					if($seitencontent==1){include ("$adminpath/site_12_1/seitencontent_V1.php");}
					?>
				</div>
				<!--Footer-->
				<div class='basislayout_footer' id='footer1'>
					<div align="center">
						<?php 
						$footer_run = 0;
						$find_header_q=mysql_query("select site_menu_ids.menu_id from site_menu_ids, menu_hierarchy where site_menu_ids.site_id=$site_id and site_menu_ids.kopf_fuss in ('fuss','cookie') and menu_hierarchy.site_id=site_menu_ids.site_id and menu_hierarchy.menu_id=site_menu_ids.menu_id and menu_hierarchy.active='A' order by site_menu_ids.id");
						while ($find_header_r=mysql_fetch_assoc($find_header_q))
						{
							if($footer_run==1){?><font color="<?php echo $color_kopf;?>">&#8226;</font><?php } $footer_run=1;
							?>
							<a class="kopf_fusszeile" href="<?php echo $href_root.find_googleurl($find_header_r['menu_id']);?>"><?php echo find_description($find_header_r['menu_id'])?></a>
						<?php
						}

						 ?>
					</div>
				</div>
			</div>
		</td>
<?php /*?>		<td valign="top">
			<!--Skyscraper-->
			<div style='float:left;' id='sky'; >
				<?php if($banners==1){?><script>OAS_AD('Right1'); //sky</script><?php }?>
				<script>
					$("#sky").add($('#sky').children()).css("width","300px");
				</script>
			</div>
			<!--Footer-->
			<div style='float:left;' id='footer_banner'; >
				<?php if($banners==1){?><script>OAS_AD('Right2'); //sky</script><?php }?>
			</div>
		</td><?php */?>
	</tr>
</table>

<?php include $_SERVER['DOCUMENT_ROOT'].'site_12_1/includes/cookie_hinweis.php'; ?>
<script async defer src="//assets.pinterest.com/js/pinit.js"></script>
</body>
</html>