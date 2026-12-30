<span class="einleitung">Seitensuche</span>

<form id="form1" class="el-search-form" name="form1" method="post" target="_self">
	<input name="suchbegriff" type="text" id="suchbegriff" value="<?php echo htmlspecialchars($suchbegriff, ENT_QUOTES, 'UTF-8'); ?>" maxlength="80" />
	<input type="submit" name="button" id="button" value="Suchen" class="button" />
</form>
<?php

$akturl = $_SERVER['REQUEST_URI'];
if ($limit1=="" or $limit1==0){$limit1=0;$limit=1;$prev="";}else{$prev=$limit1-10;}
if ($limit==""){$limit=$limit1+1;}
$limit2=10;
if ($suchbegriff !=""){
$suchabfrage1=mysql_query("select element.menu_id, menu.search_type from element, element_content_text, menu, menu_hierarchy where CONVERT(element_content_text.text USING utf8mb4) like '%$suchbegriff%' and (menu_hierarchy.active_startdate<=now() or menu_hierarchy.active_startdate<'1902-01-01') and (menu_hierarchy.active_enddate>=now() or menu_hierarchy.active_enddate<'1902-01-01') and menu_hierarchy.active='A' and element_content_text.element_id=element.id and element.menu_id=menu_hierarchy.menu_id and menu_hierarchy.site_id=$site_id and search_type!='Subseiten' and menu.id=menu_hierarchy.menu_id group by element.menu_id") or die ("x2.1");
$ergebniscount1=mysql_num_rows($suchabfrage1);
$suchabfrage=mysql_query("select element.menu_id, menu.search_type from element, element_content_text, menu, menu_hierarchy where CONVERT(element_content_text.text USING utf8mb4) like '%$suchbegriff%' and (menu_hierarchy.active_startdate<=now() or menu_hierarchy.active_startdate<'1902-01-01') and (menu_hierarchy.active_enddate>=now() or menu_hierarchy.active_enddate<'1902-01-01') and menu_hierarchy.active='A' and element_content_text.element_id=element.id and element.menu_id=menu_hierarchy.menu_id and menu_hierarchy.site_id=$site_id and search_type!='Subseiten' and menu.id=menu_hierarchy.menu_id group by element.menu_id limit $limit1, $limit2 ") or die ("x2.2");
$ergebniscount=mysql_num_rows($suchabfrage);
$limit1=$limit1+10;
?>

<p class="el-search-count"><?php echo (int)$ergebniscount1; ?> Ergebnisse gefunden für Suchbegriff <b><?php echo htmlspecialchars($suchbegriff, ENT_QUOTES, 'UTF-8'); ?></b></p>
<div class="el-search-pager">
	<span class="el-search-pager-label">Ergebnisse: <?php echo "$limit bis $limit1"; ?></span>
	<div class="el-search-pager-actions">
	<?php if ($prev >=0 and $prev!=""){ ?>
		<form method="post" target="_self">
			<input type="submit" value="« zurück" />
			<input name="suchbegriff" type="hidden" value="<?php echo htmlspecialchars($suchbegriff, ENT_QUOTES, 'UTF-8'); ?>" />
			<input name="limit1" type="hidden" value="<?php echo (int)$prev; ?>" />
		</form>
	<?php } ?>
	<?php if ($limit1 < $ergebniscount1){ ?>
		<form method="post" target="_self">
			<input type="submit" value="vorwärts »" />
			<input name="suchbegriff" type="hidden" value="<?php echo htmlspecialchars($suchbegriff, ENT_QUOTES, 'UTF-8'); ?>" />
			<input name="limit1" type="hidden" value="<?php echo (int)$limit1; ?>" />
		</form>
	<?php } ?>
	</div>
</div>

<?php
$number_menus=$ergebniscount;
$i=0;

while($menu_id_latest_result=mysql_fetch_assoc($suchabfrage))
{
	if($i>$number_menus){break;}
	$test_menu_id=$menu_id_latest_result['menu_id'];
	$search_result_titel=teaser_text($test_menu_id,"Titel",0,$elem_id);$search_result_titel=$search_result_titel['text'];
	$search_result_subhead=teaser_text($test_menu_id,"Copy",280,$elem_id);$search_result_subhead=$search_result_subhead['text'];
	$titel_href=find_googleurl($test_menu_id);
	$search_result_img=teaser_bild($test_menu_id,88,$elem_id);
	$i=$i+1;
		?>
		<article class="el-search-hit">
			<?php if($search_result_img['asset_id'] != "") { ?>
			<a class="el-search-hit-image" href="<?php echo htmlspecialchars($titel_href, ENT_QUOTES, 'UTF-8'); ?>">
				<img title="<?php echo htmlspecialchars($search_result_img['alt_tag'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($search_result_img['alt_tag'], ENT_QUOTES, 'UTF-8'); ?>" src="<?php echo htmlspecialchars($search_result_img['imgs_url'], ENT_QUOTES, 'UTF-8'); ?>" />
			</a>
			<?php } else { ?>
			<span class="el-search-hit-image" aria-hidden="true"></span>
			<?php } ?>
			<div class="el-search-hit-body">
				<a href="<?php echo htmlspecialchars($titel_href, ENT_QUOTES, 'UTF-8'); ?>" class="teaser_einleitung"><?php echo $search_result_titel; ?></a>
				<a href="<?php echo htmlspecialchars($titel_href, ENT_QUOTES, 'UTF-8'); ?>" class="teasertext"><?php echo $search_result_subhead; ?></a>
				<span class="el-search-hit-type"><?php echo htmlspecialchars($menu_id_latest_result['search_type'], ENT_QUOTES, 'UTF-8'); ?></span>
			</div>
		</article>
		<?php
}
?>

<div class="el-search-pager">
	<span class="el-search-pager-label">Ergebnisse: <?php echo "$limit bis $limit1"; ?></span>
	<div class="el-search-pager-actions">
	<?php if ($prev >=0 and $prev!=""){ ?>
		<form method="post" target="_self">
			<input type="submit" value="« zurück" />
			<input name="suchbegriff" type="hidden" value="<?php echo htmlspecialchars($suchbegriff, ENT_QUOTES, 'UTF-8'); ?>" />
			<input name="limit1" type="hidden" value="<?php echo (int)$prev; ?>" />
		</form>
	<?php } ?>
	<?php if ($limit1 < $ergebniscount1){ ?>
		<form method="post" target="_self">
			<input type="submit" value="vorwärts »" />
			<input name="suchbegriff" type="hidden" value="<?php echo htmlspecialchars($suchbegriff, ENT_QUOTES, 'UTF-8'); ?>" />
			<input name="limit1" type="hidden" value="<?php echo (int)$limit1; ?>" />
		</form>
	<?php } ?>
	</div>
</div>
<?php } ?>
