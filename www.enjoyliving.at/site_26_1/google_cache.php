#!/usr/local/php5/bin/php-cli
<?php session_start();?>
<?php
require_once($_SERVER['DOCUMENT_ROOT']."Connections/usrdb_enjftfxb2_12_1.php");

$cache_sites_q=mysql_query("select id,top_menu_id,host_string from sites");
while ($cache_sites_r=mysql_fetch_assoc($cache_sites_q))
{
	$cache_sites=$cache_sites_r['id'];
	$top_menu_id=$cache_sites_r['top_menu_id'];
	$host_string=$cache_sites_r['host_string'];
	$is_purelywoman = (bool) preg_match('/(^|\.)purelywoman\.at$/i', $host_string);
	$href_root=($is_purelywoman ? "http://" : "https://").$host_string;

	$urls=menu_select($top_menu_id,'down','99','1','','1',$cache_sites);
	
	$anz=count($urls['id']);
	$text='<'.'?xml version="1.0" encoding="UTF-8"?'.'>'; 
	$text="$text<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">";
	$text="$text<url><loc>".htmlspecialchars($href_root."/", ENT_XML1 | ENT_QUOTES, "UTF-8")."</loc></url>";
	
	for($i = 0; $i <= $anz-1; ++$i)
	{
		$path=$urls['googleurl'][$i];
		if (!is_string($path) || $path=="" || $path=="/") { continue; }
		if ($path[0] != "/") { $path="/".$path; }
		$text="$text<url>";
		$text="$text<loc>".htmlspecialchars($href_root.$path, ENT_XML1 | ENT_QUOTES, "UTF-8")."</loc>";
			$id=$urls['id'][$i];
			$lastmod=mysql_query("select date(up_date) from menu where id=$id") or die (mysql_error());
			$lastmod=mysql_fetch_row($lastmod);
			$lastmod=$lastmod[0];
		if ($lastmod && $lastmod != "0000-00-00") {
			$text=$text."<lastmod>".$lastmod."</lastmod>";
		}
		$text="$text</url>";
	}
	$text="$text</urlset>";
	$text=str_replace("'","\'",$text);
	$text=GetSQLValueString($text,"text");
	mysql_query("insert into google_sitemap_cache (cache,site_id) values($text,$cache_sites)") or die (mysql_error());
}
?>