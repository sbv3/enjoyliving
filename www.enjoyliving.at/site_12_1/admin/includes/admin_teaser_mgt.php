<?php $adminpath=$_SERVER['DOCUMENT_ROOT'];
require_once($_SERVER['DOCUMENT_ROOT']."Connections/usrdb_enjftfxb2_12_1.php"); 
?>
<script>
    if (typeof(jQuery) == 'undefined') {
		document.write("<scr" + "ipt type='text/javascript' src='/Connections/jquery-1.9.1.js'></scr" + "ipt>");
    }            

	if(typeof (jQuery_easing_loaded)=="undefined")
	{
		document.write("<scr" + "ipt type='text/javascript' src='/Connections/Slider/source/jquery_easing.js'></scr" + "ipt>");
		document.write("<scr" + "ipt type='text/javascript' src='/Connections/Slider/source/slides.min.jquery.js'></scr" + "ipt>");
	}
</script>
<style>
.grey {
  position: absolute;
  z-index: 1;
  width: 100%;
  height: 100%;
  left: 0;
  top: 0;
  bottom: 0;
  background: #000000;
  filter:alpha(opacity=60); /* IE5.5+ */
  -moz-opacity:0.6; /* Gecko browsers including Netscape 6+ and Firefox */
  -khtml-opacity: 0.6; /* Safari 1.1-1.3 */
  opacity: 0.6; /* Netscape 7.2+, Firefox, Safari 2+, Opera 9 */
  min-height: 1px; /* to trigger hasLayout in IE7 */
}
.teaser-over-text-layer {
  position: absolute;
  inset: 0;
  z-index: 2;
  display: flex;
  box-sizing: border-box;
  container-type: inline-size;
  pointer-events: none;
  font-size: calc(var(--teaser-overlay-size, 24px) * var(--teaser-height-scale, 1) * 2) !important;
}
.teaser-over-text-layer .teaser-over-text-title,
.teaser-over-text-layer a.teaser-over-text-title {
  pointer-events: auto;
  display: block;
  max-width: 100%;
  color: #ffffff !important;
  font-family: "Cormorant Garamond", Garamond, "Times New Roman", serif !important;
  font-style: italic;
  font-weight: 600;
  font-size: min(calc(var(--teaser-overlay-size, 24px) * var(--teaser-height-scale, 1) * 2), 20cqi) !important;
  line-height: 1 !important;
  overflow-wrap: break-word;
  text-decoration: none;
}
.teaser-over-top-left { align-items: flex-start; justify-content: flex-start; padding: 0.55em 0 0 0.35em; text-align: left; }
.teaser-over-top { align-items: flex-start; justify-content: center; padding: 0.55em 0 0 0; text-align: center; }
.teaser-over-top-right { align-items: flex-start; justify-content: flex-end; padding: 0.55em 0.35em 0 0; text-align: right; }
.teaser-over-left { align-items: center; justify-content: flex-start; padding: 0 0 0 0.35em; text-align: left; }
.teaser-over-center { align-items: center; justify-content: center; padding: 0; text-align: center; }
.teaser-over-right { align-items: center; justify-content: flex-end; padding: 0 0.35em 0 0; text-align: right; }
.teaser-over-bottom-left { align-items: flex-end; justify-content: flex-start; padding: 0 0 0.55em 0.35em; text-align: left; }
.teaser-over-bottom { align-items: flex-end; justify-content: center; padding: 0 0 0.55em 0; text-align: center; }
.teaser-over-bottom-right { align-items: flex-end; justify-content: flex-end; padding: 0 0.35em 0.55em 0; text-align: right; }
.teaser-over-image-pos {
  position: absolute;
  left: 50%;
  top: 50%;
  z-index: 5;
  width: 78px;
  padding: 5px 4px;
  border-radius: 12px;
  background: #6e6e6e;
  box-sizing: border-box;
  display: grid;
  grid-template-columns: repeat(3, 22px);
  justify-content: center;
  gap: 2px;
  transform: translate(-50%, -50%);
}
.teaser-over-image-pos button {
  width: 22px;
  height: 22px;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: 4px;
  background: transparent;
  cursor: pointer;
}
</style>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@1,600&display=swap" />

<?php

/////////////////////////////////////////// POST Funktionen
##change sort order
$task=$_POST['task'];
$swap_sort=$_POST['swap_sort'];
$own=$_POST['own'];
$own_sort=$_POST['own_sort'];
$swap=$_POST['swap'];

if($task=="sort_element_content_menu"){
	###zuerst die eigene sort-order überschreiben
	if($own!="" && $swap!=""){
		$updateSQL=sprintf("update element_content_menu SET sort=%u where ID=%u",
			GetSQLValueString($swap_sort,"int"),
			GetSQLValueString($own,"int"));
		$Result1=mysql_query($updateSQL) or die (mysql_error());
	}
	
	###Dann die andere sort-order überschreiben
	if($own!="" && $swap!=""){
		$updateSQL=sprintf("update element_content_menu SET sort=%u where ID=%u",
			GetSQLValueString($own_sort,"int"),
			GetSQLValueString($swap,"int"));
		$Result1=mysql_query($updateSQL) or die (mysql_error());
	}
	$task="";
	//$refresh_path=$_SERVER['REQUEST_URI'];
	//echo"<meta http-equiv=\"refresh\" content=\"0; URL=$refresh_path\" />";
}


##remove element
if($task=="remove_element_content_menu"){
	if($own!=""){
	$deleteSQL=mysql_query("delete from element_content_menu where ID='$own' limit 1") or die("delete".mysql_error());
	}
	$task="";
	//$refresh_path=$_SERVER['REQUEST_URI'];
	//echo"<meta http-equiv=\"refresh\" content=\"0; URL=$refresh_path\" />";
}

if($task=="make_manual"){
	if($teaser_make_manual_id!="" && $elem_id=$teaser_make_manual_element_id){
		create_menu_teaser($teaser_make_manual_id,$elem_id);
	}
	$task="";
}

if($task=="remove_manual"){
	if($teaser_remove_manual_id!="" && $elem_id=$teaser_remove_manual_element_id){
		mysql_query("delete from menu_teaser where id='$teaser_remove_manual_id' limit 1") or die(mysql_error());
	}
	$task="";
}

?>

<?php
///////////////////////////////////Prep Queries

////load current settings
//set defaults
if($texts[1]=="" and $scope=="main" or $scope=="subcontent"){$texts[1]=1;}elseif($texts[1]=="" and $scope=="seitencontent"){$texts[1]=4;}//rowsetup ID
if($texts[2]==""){$texts[2]=1;}//img needed
if($texts[3]==""){$texts[3]=1;}//read more needed
if($texts[4]==""){$texts[4]=1;}//Einleitung needed
if($texts[5]==""){$texts[5]=1;}//Parent needed
if($texts[6]=="" and $scope=="main" or $scope=="subcontent"){$texts[6]=1;}elseif($texts[6]=="" and $scope=="seitencontent"){$texts[6]=4;}//img_pos setup ID
if($texts[7]==""){$texts[7]=1;}//selection method setup
if($texts[8]==""){$texts[8]=0;}//truncate text
if($texts[9]==""){$texts[9]=99;}//truncate length
if($texts[10]==""){$texts[10]=0;}//truncate forced
if($texts[11]==""){$texts[11]=3;}//sort1 (Startdate)
if($texts[12]==""){$texts[12]=1;}//sort 2 (create Seite)
if($texts[13]==""){$texts[13]=2;}//sort 3 create im Magazin
if($texts[14]==""){$texts[14]=2;}//depth siblings
if($texts[15]==""){$texts[15]=20;}//count entries
if($texts[16]==""){$texts[16]="false";}//text wrap
if($texts[17]=="" and $scope=="main" or $scope=="subcontent"){$texts[17]=1;}elseif($texts[17]=="" and $scope=="seitencontent"){$texts[17]=4;}//layout ID
if($texts[18]==""){$texts[18]="false";}//rollup
if($texts[19]==""){$texts[19]="false";}//thin separator

if($used_menu_id!=""){$auto_menu_id=$used_menu_id;}else{$auto_menu_id=$active_menu_id;}//to cater for the "Seitencontent"
if($texts[20]==""){$texts[20]=$auto_menu_id;}//Menu-ID für auto-selections
$auto_menu_id=$texts[20];
if(!isset($texts[21]) || $texts[21]==""){$texts[21]="false";}//hover zoom
if(!isset($texts[22])){$texts[22]="";}//slider shown
if(!isset($texts[23])){$texts[23]="";}//slider total
if(!isset($texts[24]) || $texts[24]==""){$texts[24]="100";}//height scale
if(!isset($texts[25]) || $texts[25]==""){$texts[25]="0";}//bottom padding
if(!isset($texts[26]) || $texts[26]==""){$texts[26]="false";}//over text placement

$img_needed=$texts[2];
$lesen_flag_needed=$texts[3];
$einleitung_needed=$texts[4];
$parent_needed=$texts[5];
$truncate_yn=$texts[8];
$truncate_length=$texts[9];
$truncate_forced=$texts[10];

$default_only="no";

//load details of setup
##rowsetup
$teaser_rowsetup_q=mysql_query("select * from menu_teaser_config_rowsetup where id=$texts[1] order by sort") or die ("rowsetup".mysql_error());
$teaser_rowsetup_r=mysql_fetch_assoc($teaser_rowsetup_q);
$teaser_col_nr[$elem_id]=$teaser_rowsetup_r['col_nr']; //vormals $col_nr
$teaser_teasercopycols[$elem_id]=$teaser_rowsetup_r['teasercopycols'];//vormals $teasercopycols
$teaser_containerwidth[$elem_id]=$teaser_rowsetup_r['containerwidth'];//vormals $containerwidth
$teaser_siblings_depth=$texts[14];
$teaser_count_entries=$texts[15];

##layout setup
$menu_teaser_layout_q=mysql_query("select * from menu_teaser_config_layout where id=$texts[17]") or die ("teaser layouts".mysql_error());
$menu_teaser_layout_r=mysql_fetch_assoc($menu_teaser_layout_q);
$menu_teaser_layout_is_slider=$menu_teaser_layout_r['slider_mode'];

///////Darstellung der Optionen
?>
<?php 
//selection & sorting


list($teaser_menu_ids[$elem_id],$teaser_skipped[$elem_id],$teaser_menu_duplicate[$elem_id],$teaser_menu_ids_global,$teaser_select_auto_manual,$mru_new) = select_teaser_ids($texts[7],$auto_menu_id,$menus,$teaser_siblings_depth,$teaser_count_entries,$teaser_menu_ids_global,$img_needed,$einleitung_needed,$mru,0);
if(is_array($mru_new) and count($mru_new)>0 and $texts[7]=="6" and $scope=="seitencontent")
{
	if(is_array($mru)){$mru_len=count($mru);}
	if(is_array($mru_new)){$mru_new_len=count($mru_new);}
	if(is_array($mru)){
		$mru_to_delete=array_slice($mru,-$mru_new_len);
		$mru_keep=array_slice($mru,0,($mru_len-$mru_new_len));
	}
	if(is_array($mru_keep))
	{
		unset($mru);
		$mru=array_merge($mru_new,$mru_keep);
	}else{
		unset($mru);
		$mru=$mru_new;
	}
	?>
	<script>
		var mru_ids=new Array(<?php if(is_array($mru)){echo "'".implode("','",$mru)."'";}else{}?>);
		var texts=new Array(<?php echo "'".implode("','",$texts)."'";?>);
		var texts_id=new Array(<?php echo "'".implode("','",$texts_id)."'";?>);
		var used_menu_id="<?php echo $auto_menu_id;?>";
		var menus=new Array(<?php echo "'".implode("','",$menus)."'";?>);
		var elem_id="<?php echo $elem_id;?>";
	</script>
<?php }
if($texts[7]=="6"){$texts[11]=0;$texts[12]=0;$texts[13]=0;}//wenn "recent" als Auswahl verwendet wurde, dann ist die Sortierreihenfolge fix "keep".
list($teaser_menu_ids[$elem_id],$teaser_sorting[$elem_id],$teaser_element_content_menu_id[$elem_id]) = sort_teaser_ids($teaser_menu_ids[$elem_id],$elem_id,$texts[11],$texts[12],$texts[13],$teaser_select_auto_manual);

$teaser_number_menus[$elem_id]=count($teaser_menu_ids[$elem_id]);
?>
<?php

ensure_teaser_neu_extra_texts($elem_id,$texts,$texts_id);
teaser_setup($elem_id,$texts,$texts_id,$menus,$teaser_select_auto_manual,$teaser_skipped[$elem_id],$teaser_menu_duplicate[$elem_id]);

///////////////////////display section starts
$clipping_box_q=mysql_query("select * from menu_teaser_config_rowsetup_X_img_pos where img_pos_id='$texts[6]' and rowsetup_id='$texts[1]'");
$clipping_box_r=mysql_fetch_assoc($clipping_box_q);

$teaser_img_pos_q=mysql_query("select * from menu_teaser_config_img_pos where id='$texts[6]'");
$teaser_img_pos_r=mysql_fetch_assoc($teaser_img_pos_q);

if($menu_teaser_layout_is_slider!=0)//Wenn es ein slider ist wird die angegebene clipping-box und die teaser_containerwidth um 48px reduziert. 
{
	$clipping_box_r['width']=$clipping_box_r['width']-(48/$teaser_col_nr[$elem_id]);//48px is die Breite der beiden Tasten
	$teaser_containerwidth[$elem_id]=$teaser_containerwidth[$elem_id]-(48/$teaser_col_nr[$elem_id]);
}

if($clipping_box_r['width']>0){$teaser_clipping_width=$clipping_box_r['width'];}else{$teaser_clipping_width=$teaser_containerwidth[$elem_id];} // die clipping box hat entweder eine eigene Angabe oder ist so groß wir die containerbreite.
if($clipping_box_r['height']>0){$teaser_clipping_height=$clipping_box_r['height'];}else{$teaser_clipping_height=$teaser_clipping_width/7*4;} // die clipping box hat entweder eine eigene Angabe oder ist so groß wir die containerbreite/7*4.


if($texts[16]=="false")//textwrap=false
{	
	if($img_needed==1)
	{
		$imgspacer=$teaser_img_pos_r['textbox_distance']+max($clipping_box_r['width'],0);//85
		$texte_container_width=$teaser_containerwidth[$elem_id]-$imgspacer;
		$texte_container_style="width:".$texte_container_width."px;float:{$teaser_img_pos_r['textbox_float']};";
	}
	else
	{
		$texte_container_width=$teaser_containerwidth[$elem_id];
		$texte_container_style="width:100%;";
	}
}

if($teaser_img_pos_r['text_overlaps']==1){$img_needed=1;$parent_needed=0;$einleitung_needed=0;$lesen_flag_needed=0;}
?>
<style>
		#container {
			/*width:572px;*/
			/*padding:10px;*/
			margin:0 auto;
			position:relative;
			/*z-index:0;*/
			float:left;
			width:100%;
		}
		
		/*
			Slideshow style
		*/
		
		.slides {
			/*position:absolute;*/
			top:0px;
			left:0px;
			z-index:100;
		}
		
		/*
			Slides container
			Important:
			Set the width of your slides container
			If height not specified height will be set by the slide content
			Set to display none, prevents content flash
		*/
		
		.slides_container {
			width:572px;
			/*height:270px;*/
			overflow:hidden;
			position:relative;
			/*display:none;*/
			float:left;
		}
		
		/*
			Each slide
			Important:
			Set the width of your slides
			Offeset for the 20px of padding
			If height not specified height will be set by the slide content
			Set to display block
		*/
		
		.slides .slide {
			/*padding:20px;*/
			width:572px;
			/*height:130px;*/
			display:block;
			/*background-color:#CCCCCC;*/
		}
		
		/*
			Pagination
		*/
		
		.pagination {
			margin:10px auto 0;
			width:100px;
			padding:0px;
			clear:both;
		}
		
		.pagination li {
			float:left;
			margin:0 1px;
			list-style:none;
		}
		
		.pagination li a {
			display:block;
			width:12px;
			height:0;
			padding-top:12px;
			background-image:url(/site_12_1/css/pagination.png);
			background-position:0 0;
			float:left;
			overflow:hidden;
		}
		
		.pagination li.current a {
			background-position:0 -12px;
		}
	</style>
<?php
$teaser_padding_bottom=intval($texts[25]);
if($teaser_padding_bottom<0){$teaser_padding_bottom=0;}
if($teaser_padding_bottom>200){$teaser_padding_bottom=200;}
$teaser_over_positions=array("top-left","top","top-right","left","center","right","bottom-left","bottom","bottom-right");
$teaser_over_raw=strtolower(trim((string)$texts[26]));
$teaser_over_text=false;
$teaser_over_default="bottom-left";
$teaser_over_map=array();
if($teaser_over_raw!="" && $teaser_over_raw!="false" && $teaser_over_raw!="0")
{
	$teaser_over_text=true;
	if(in_array($teaser_over_raw, $teaser_over_positions, true)){$teaser_over_default=$teaser_over_raw;}
	foreach(explode(",", $teaser_over_raw) as $teaser_over_part)
	{
		$teaser_over_bits=explode(":", $teaser_over_part, 2);
		if(count($teaser_over_bits)==2 && ctype_digit($teaser_over_bits[0]) && in_array($teaser_over_bits[1], $teaser_over_positions, true))
		{
			$teaser_over_map[$teaser_over_bits[0]]=$teaser_over_bits[1];
		}
	}
}
$teaser_over_text_id=isset($texts_id[26]) ? $texts_id[26] : "";
$teaser_over_arrows=array(
	"top-left"=>"M16 6 L6 6 L6 16 M6 6 L16 16",
	"top"=>"M11 17 L11 5 M6 10 L11 5 L16 10",
	"top-right"=>"M6 6 L16 6 L16 16 M16 6 L6 16",
	"left"=>"M17 11 L5 11 M10 6 L5 11 L10 16",
	"center"=>"",
	"right"=>"M5 11 L17 11 M12 6 L17 11 L12 16",
	"bottom-left"=>"M16 16 L6 16 L6 6 M6 16 L16 6",
	"bottom"=>"M11 5 L11 17 M6 12 L11 17 L16 12",
	"bottom-right"=>"M6 16 L16 16 L16 6 M16 16 L6 6"
);
$teaser_height_scale=intval($texts[24]);
if($teaser_height_scale<50){$teaser_height_scale=50;}
if($teaser_height_scale>200){$teaser_height_scale=200;}
$teaser_overlay_size=max(22, round($teaser_clipping_height*0.18));
?>
<div id="teaser_content_<?php echo $elem_id;?>" style="--teaser-height-scale:<?php echo htmlspecialchars((string)($teaser_height_scale/100), ENT_QUOTES, 'UTF-8');?>;--teaser-overlay-size:<?php echo intval($teaser_overlay_size);?>px;padding-bottom:<?php echo intval($teaser_padding_bottom);?>px;">
	<?php
	if($menu_teaser_layout_is_slider>0)
	{?>
		<div id="container" name="overall_container_<?php echo $elem_id;?>" style="float:left;">
			<div class="slides" id="slides_<?php echo $elem_id;?>">
			<div name="leftnavi_<?php echo $elem_id;?>" style="width:23px; float: left; position: relative;right:4px;overflow:hidden;"></div>
				<div name="container_<?php echo $elem_id;?>" class="slides_container"><?php
	} 
	else 
	{?>
		<div name="overall_container_<?php echo $elem_id;?>">
			<div>
				<div>
			<?php }//Ende des obersetn slide setups. ?>
			<?php
			for ($anz=0,$anz_limit=count($teaser_menu_ids[$elem_id]);$anz<$anz_limit;$anz++)
			{
				$teaser_counter[$elem_id]=0;
			
			?><div class="slide_<?php echo $elem_id;?>">
					<?php do
					{
						$teaser_counter[$elem_id]=$teaser_counter[$elem_id]+1;
					
						$teaser_head_arr=teaser_text($teaser_menu_ids[$elem_id][$anz],"Titel",0,$elem_id);
						$teaser_head=$teaser_head_arr['text'];
						
						switch($teaser_head_arr['source'])
						{
							case "menu_teaser_own_element": $content_editing_mode="edit_entry"; break;
							case "menu_teaser_foreign_element":  $content_editing_mode="duplicate_mode"; break;
							case "menu_teaser_default_element":  $content_editing_mode="duplicate_mode"; break;
							case "text":  $content_editing_mode="duplicate_mode"; break;
							case "metadata":  $content_editing_mode="duplicate_mode"; break;
							default: $content_editing_mode="create_mode";
						}
						if($menu_teaser_layout_is_slider==1){$content_editing_mode="duplicate_mode";}
		
						$teaser_menu_teaser_id=$teaser_head_arr['id'];
						$teaser_editor=$teaser_head_arr['editor'];
						$teaser_over_place=isset($teaser_over_map[strval($teaser_menu_ids[$elem_id][$anz])]) ? $teaser_over_map[strval($teaser_menu_ids[$elem_id][$anz])] : $teaser_over_default;
						
						if($einleitung_needed==1)
						{
							if($truncate_yn==0){$truncate_length=0;}
							elseif($content_editing_mode=="edit_entry" && $truncate_forced==0){$truncate_length=0;}
							
							$teaser_copy_arr=teaser_text($teaser_menu_ids[$elem_id][$anz],"Copy",$truncate_length,$elem_id);
							$teaser_copy=$teaser_copy_arr['text'];
						}
						
						if($img_needed==1)
						{
							$teaser_asset_arr=teaser_bild($teaser_menu_ids[$elem_id][$anz],$teaser_clipping_width,$elem_id);
							$teaser_asset_id=$teaser_asset_arr['asset_id'];//assets.ID
							$teaser_category=$teaser_asset_arr['category'];//category
							$teaser_class=$teaser_asset_arr['class'];//class
							$teaser_path=$teaser_asset_arr['path'];//path
							$teaser_filename=$teaser_asset_arr['filename'];//filename
							$teaser_imgs_url=$teaser_asset_arr['imgs_url'];//imgs_url
							$teaser_imgs_breite=$teaser_asset_arr['imgs_breite'];//breite
							$teaser_imgs_hoehe=$teaser_asset_arr['imgs_hoehe'];//hoehe
							$teaser_alt_tag=$teaser_asset_arr['alt_tag'];//alt_tag
							$teaser_imgs_type=$teaser_asset_arr['type'];
							$teaser_menu_teaser_id_img=$teaser_asset_arr['menu_teaser_id'];
		
							$teaser_h_offset_percent=$teaser_asset_arr['asset_h_offset_percent'];
							$teaser_v_offset_percent=$teaser_asset_arr['asset_v_offset_percent'];
		
							if($teaser_v_offset_percent===NULL){$teaser_v_offset_percent=0.5;}
							$teaser_v_offset=($teaser_clipping_height-($teaser_clipping_width/$teaser_imgs_breite*$teaser_imgs_hoehe))*$teaser_v_offset_percent;
							
							if($teaser_h_offset_percent!==NULL){$teaser_h_offset_percent=0.5;}
							$asset_h_offset=($teaser_clipping_width-($teaser_clipping_height/$teaser_imgs_hoehe*$teaser_imgs_breite))*$teaser_h_offset_percent;
						}
					
						if($parent_needed==1)
						{
							$teaser_parent_id=find_parent($teaser_menu_ids[$elem_id][$anz]);
							$teaser_parent_url=find_googleurl($teaser_parent_id);
							$teaser_parent_description=find_description($teaser_parent_id);
						}
					
						$teaser_url = find_googleurl($teaser_menu_ids[$elem_id][$anz]);
						
						?>
						<div name="teaser_management_box_<?php echo $elem_id;?>" style="width:<?php echo $teaser_containerwidth[$elem_id]."px";?>; float:left;"> 
							<?php if($menu_teaser_layout_is_slider!=1){?>
								<div name="config_box" style="float:right;">
									<div style="float:right"><img src='/site_12_1/css/Element_subcontent_rechts.png' border='0' height='19px'></div>
									<div style='height:19px; position:relative; z-index:1000; float:right;'><img class="bg_image_scale" src="/site_12_1/css/Element_subcontent_taste_Mitte.png"/>
										<div name="config_box_middle" style="height:17px; float:left;position:relative; z-index:2000;padding-top:2px;padding-left:2px; padding-right:2px;" title="<?php echo "Quelle des Inhalts: ".$teaser_head_arr['source']." Quelle des Bildes: ".$teaser_asset_arr['source'];?>">
											<div name="config_box_id" style="float:left;">
												<?php echo "ID: ".$teaser_menu_ids[$elem_id][$anz];?>
											</div>
										</div>
										<div name="config_box_middle_functions" style="float:left;">
											<?php
											if($teaser_select_auto_manual=="manual")//Manuelle Auswahl = manuelles sorting, Eintrag kann gelöscht werden und active warning
											{
												//hier kommen die Sortierbuttons rein.
												//zuerst die sort-Funktionen vorbereiten
												$teaser_element_content_own_id=$teaser_element_content_menu_id[$elem_id][$anz];
												$teaser_element_content_next_id=$teaser_element_content_menu_id[$elem_id][$anz+1];
												$teaser_element_content_prev_id=$teaser_element_content_menu_id[$elem_id][$anz-1];
												
												$teaser_element_content_own_sort=$teaser_sorting[$elem_id][$anz];
												$teaser_element_content_next_sort=$teaser_sorting[$elem_id][$anz+1];
												$teaser_element_content_prev_sort=$teaser_sorting[$elem_id][$anz-1];
												
												///jetzt Warnflags: bei Manual kann es sein, dass ein Artikel nicht aktiv ist. Bei Auto kann es sein, dass nicht alle Elemente vorab geprüft werden.
												if($menus_active[$anz+1]=="A" and (($menus_start[$anz+1]<$date or $menus_start[$anz+1]=="0000-00-00") and ($menus_end[$anz+1]>$date or $menus_end[$anz+1]=="0000-00-00"))){} 
												else {?>
													<div style="height:17px; float:left; position:relative; z-index:2000; padding-top:1px;" title="ACHTUNG: Wird nicht angezeigt! Menüeintrag ist nicht aktiv, oder nicht im freigeschaltenen Datumsbereich."><a href="/site_12_1/admin/papa/menu.php?men_id=<?php echo $menus_parent[$anz]?>"><img src="/site_12_1/css/Attention_small.png" height="16px"/></a></div>
												<?php }
												
												if(
													($teaser_head!="")//test_id=menu_id, test_type=element_layout_description (zB "Titel"), truncate= wenn>0 wird der Text abgeschnitten nach x Zeichen, sonst nicht
													and ($teaser_copy!="" or $einleitung_needed==0) //test_id=menu_id, test_type=element_layout_description (zB "Copy"), truncate= wenn>0 wird der Text abgeschnitten nach x Zeichen, sonst nicht
													and ($teaser_asset_id>0 or $img_needed==0)//testet of ein Bild, das nicht das default-Bild ist, vorhanden ist.
												){} else {?>
													<div style="height:17px; float:left; position:relative; z-index:2000; padding-top:1px;" title="ACHTUNG: Wird nicht angezeigt! Es sind nicht alle Elemente vorhanden."><img src="/site_12_1/css/Attention_small.png" height="16px"/></div>
												<?php }
												
												//dann die sort funktionen anzeigen?>
												<?php if($anz > 0 and $teaser_number_menus[$elem_id] > 1)?>
													<div style="height:17px; float:left;">
														<?php {?>
														<form action="<?php echo $_SERVER['REQUEST_URI'];?>" method="post" target="_self">
															<input type="hidden" name="task" value="sort_element_content_menu">
															<input type="hidden" name="own" value="<?php echo $teaser_element_content_own_id ;?>">
															<input type="hidden" name="own_sort" value="<?php echo $teaser_element_content_own_sort ;?>">
															<input type="hidden" name="swap" value="<?php echo $teaser_element_content_prev_id ;?>">
															<input type="hidden" name="swap_sort" value="<?php echo $teaser_element_content_prev_sort ;?>">
															<input type="image" src="/site_12_1/css/button_up.png" style="height:17px; position:relative; z-index:2000;" title="Der Eintrag wird eines höher sortiert.">
														</form>
													</div>
												<?php }?>
												<?php if($anz < $teaser_number_menus[$elem_id]-1 and $teaser_number_menus[$elem_id] > 1){?> 
													<div style="height:17px; float:left;">
													<form action="<?php echo $_SERVER['REQUEST_URI'];?>" method="post" target="_self">
														<input type="hidden" name="task" value="sort_element_content_menu">
														<input type="hidden" name="own" value="<?php echo $teaser_element_content_own_id ;?>">
														<input type="hidden" name="own_sort" value="<?php echo $teaser_element_content_own_sort ;?>">
														<input type="hidden" name="swap" value="<?php echo $teaser_element_content_next_id ;?>">
														<input type="hidden" name="swap_sort" value="<?php echo $teaser_element_content_next_sort ;?>">
														<input type="image" src="/site_12_1/css/button_down.png" style="height:17px; position:relative; z-index:2000;" title="Der Eintrag wird eines runter sortiert.">
													</form>	
													</div>
												<?php }
												// Eintrag aus der element_content_menu löschen (quasi ohne den menu_id_selector zu bemühen?>		     
												<div style="height:17px; float:left;">
													<form action="<?php echo $_SERVER['REQUEST_URI'];?>" method="post" target="_self">
														<input type="hidden" name="task" value="remove_element_content_menu">
														<input type="hidden" name="own" value="<?php echo $teaser_element_content_own_id ;?>">
														<input type="image" src="/site_12_1/css/button_delete.png" style="height:17px; position:relative; z-index:2000;" title="Der Eintrag wird aus der manuellen Auswahl entfernt - ohne den Menu-ID-selector zu öffnen.">
													</form>	
												</div>
											<?php }
											if($content_editing_mode!="edit_entry")//Quelle ist nicht das eigene Element, es kann also angelegt werden.
											{?>
												<div style="height:17px; float:left;">
													<form action="<?php echo $_SERVER['REQUEST_URI'];?>" method="post" target="_self">
														<input type="hidden" name="task" value="make_manual">
														<input type="hidden" name="teaser_make_manual_element_id" value="<?php echo $elem_id;?>">
														<input type="hidden" name="teaser_make_manual_id" value="<?php echo $teaser_menu_ids[$elem_id][$anz];?>">
														<input type="image" src="/site_12_1/css/button_add.png" style="height:17px; position:relative; z-index:2000;" title="Die h&auml;ndische Bearbeitung wird m&ouml;glich gemacht.">
													</form>
												</div>
											<?php }
											if($content_editing_mode=="edit_entry")//Quelle ist nicht das eigene Element, der Inhalt kann also resettet werden.
											{?>
												<div style="height:17px; float:left;">
													<form action="<?php echo $_SERVER['REQUEST_URI'];?>" method="post" target="_self">
														<input type="hidden" name="task" value="remove_manual">
														<input type="hidden" name="teaser_remove_manual_element_id" value="<?php echo $elem_id;?>">
														<input type="hidden" name="teaser_remove_manual_id" value="<?php echo $teaser_menu_teaser_id;?>">
														<input type="image" src="/site_12_1/css/button_delete_content.png" style="height:17px; position:relative; z-index:2000;" title="Die manuelle Bearbeitung des Inhaltes wird gelöscht.">
													</form>
												</div>
											<?php }
											?>
										</div>
									</div>		
									<div style="float:right"><img src='/site_12_1/css/Element_subcontent_links.png' border='0' height='19px'></div>
								</div>
								<div style="clear:both;"></div>
							<?php }?>
							<div name="teaser_box" style="width:<?php echo $teaser_containerwidth[$elem_id];?>px; position:relative; background-color:<?php echo $teaser_backgroundcolor;?>; <?php if($teaser_img_pos_r['text_overlaps']==1){echo "height:".$teaser_clipping_height."px;";} ?>">
								<?php if($teaser_img_pos_r['text_overlaps']==1 && $teaser_over_text){?>
									<div class="teaser-over-image-pos" data-menu="<?php echo intval($teaser_menu_ids[$elem_id][$anz]); ?>">
										<?php foreach($teaser_over_positions as $teaser_over_option){?>
											<button type="button" data-place="<?php echo $teaser_over_option;?>" title="<?php echo $teaser_over_option;?>" onclick="over_text_image_place('<?php echo $elem_id;?>','<?php echo intval($teaser_menu_ids[$elem_id][$anz]);?>','<?php echo htmlspecialchars($teaser_over_text_id, ENT_QUOTES, 'UTF-8');?>','<?php echo $teaser_over_option;?>')" style="background:<?php echo ($teaser_over_option==$teaser_over_place) ? '#8a8a8a' : 'transparent';?>;">
												<?php if($teaser_over_option=="center"){?>
													<span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#ffffff;"></span>
												<?php }else{?>
													<svg width="18" height="18" viewBox="0 0 22 22" aria-hidden="true"><path d="<?php echo $teaser_over_arrows[$teaser_over_option];?>" fill="none" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
												<?php }?>
											</button>
										<?php }?>
									</div>
								<?php }?>
								<?php
								if($content_editing_mode=="edit_entry")// es handelt sich um einen editierbaren Eintrag
								{
									if($img_needed==1)
									{
										$imgrandom = rand(1000000000,9999999999);
										$clipping_aspect=$teaser_clipping_width/$teaser_clipping_height;
										$imgs_aspect=$teaser_imgs_breite/$teaser_imgs_hoehe;
										$slider_name="slider_".$teaser_menu_ids[$elem_id][$anz]."_".$imgrandom;
										if($imgs_aspect<=$clipping_aspect)
										{//Bild ist länglicher als clipping box = Vertikaler Slider
											$output_hoehe=$teaser_clipping_width/$teaser_imgs_breite*$teaser_imgs_hoehe;
											$top_crop=($teaser_clipping_height-$output_hoehe)/2;								
											require_once($_SERVER['DOCUMENT_ROOT'].'site_12_1/admin/slider.php');//den darf ich erst hier laden!
											?>
											<div class="teaser_image_config" style="float:left;width:<?php echo $teaser_clipping_width+$teaser_img_pos_r['textbox_distance']; ?>px;height:<?php echo $teaser_clipping_height?>px;"> <!--container box-->
												<div class="teaser_image" style="width:<?php echo $teaser_clipping_width?>px; float:left;"> <!--image-->
													 <div style='float:left;width:<?php echo $teaser_clipping_width?>px; height:<?php echo $teaser_clipping_height?>px;overflow:hidden'>
														<div id="img_vertical_<?php echo $slider_name?>" style="position:relative; top:<?php echo $teaser_v_offset;?>px;z-index:1;"> 
															<div style="height:<?php echo $output_hoehe;?>px">
																<?php $row_id=$slider_name;
																if (!isset($imgs_type) || !is_array($imgs_type)) { $imgs_type = array(); }
																if (!isset($assets_id) || !is_array($assets_id)) { $assets_id = array(); }
																if (!isset($imgs_id) || !is_array($imgs_id)) { $imgs_id = array(); }
																if (!isset($filename) || !is_array($filename)) { $filename = array(); }
																if (!isset($path) || !is_array($path)) { $path = array(); }
																if (!isset($imgs_category) || !is_array($imgs_category)) { $imgs_category = array(); }
																if (!isset($imgs_class) || !is_array($imgs_class)) { $imgs_class = array(); }
																if (!isset($imgs) || !is_array($imgs)) { $imgs = array(); }
																if (!isset($imgs_scale_to_fit) || !is_array($imgs_scale_to_fit)) { $imgs_scale_to_fit = array(); }
																if (!isset($imgs_table) || !is_array($imgs_table)) { $imgs_table = array(); }
																$imgs_type[$row_id]=$teaser_imgs_type;
																$assets_id[$row_id]=$teaser_asset_id; 
																$imgs_id[$row_id]=$teaser_menu_teaser_id_img; 
																$filename[$row_id]=$teaser_filename;
																$path[$row_id]=$teaser_path; 
																$imgs_category[$row_id]=$teaser_category;
																$imgs_class[$row_id]=$teaser_class;
																$imgs[$row_id]=$teaser_imgs_url;
																$imgs_scale_to_fit[$row_id]='true';
																$imgs_table[$row_id]='menu_teaser';
																$no_class=1;
																include("$adminpath/site_12_1/admin/admin_imageeditor.php");
																?>
															</div>
														</div>
													 </div>      
												</div>
												<div class="teaser_slider" style="width:0px; float:left;position:relative;right:19px;z-index:2;"> <!--vertical slider-->
													  <form method="get" name="form_<?php echo $teaser_menu_ids[$elem_id][$anz];?>">
													  <input type="hidden" name="vertical_<?php echo $slider_name;?>" id="vertical_<?php echo $slider_name;?>" size="3">
													  <script language="JavaScript">
														   var A_TPL = {
																'b_vertical' : true,
																'b_watch': true,
																'n_controlWidth': 16,
																'n_controlHeight': <?php echo 1*$teaser_clipping_height;?>,
																'n_sliderWidth': 15,
																'n_sliderHeight': 16,
																'n_pathLeft' : 1,
																'n_pathTop' : 1,
																'n_pathLength' : <?php echo 1*$teaser_clipping_height;?>-17,
																's_imgControl': '/site_12_1/assets/img/adminarea/slider_imgs/sldr2v_bg.gif',
																's_imgSlider': '/site_12_1/assets/img/adminarea/slider_imgs/sldr2v_sl.gif',
																'n_zIndex': 1,
																'n_menu_teaser_id': '<?php echo $teaser_menu_teaser_id;?>',
																'n_img_height': '<?php echo $teaser_imgs_hoehe;?>',
																'n_img_width': '<?php echo $teaser_imgs_breite;?>',
																'n_clipping_height': '<?php echo $teaser_clipping_height;?>',
																'n_clipping_width': '<?php echo $teaser_clipping_width;?>'
														   }
														   var A_INIT = {
																's_form' : 'form_<?php echo $teaser_menu_ids[$elem_id][$anz];?>',
																's_name': 'vertical_<?php echo $slider_name?>',
																'n_minValue' : 0,
																'n_maxValue' : -1*<?php echo 1*$top_crop*2;?>,
																'n_value' : -1*<?php echo 1*$teaser_v_offset;?>,
																'n_step' : 1
														   }
													  
														   new slider(A_INIT, A_TPL);
													  </script>
													  </form>
												</div>
											</div>
											<?php 
										}
										elseif($imgs_aspect>$clipping_aspect)
										{//Bild ist hochformatiger als clipping box = Horizontaler Slider
											$output_breite=$teaser_clipping_height/$teaser_imgs_hoehe*$teaser_imgs_breite;
											$left_crop=($teaser_clipping_width-$output_breite)/2;
											require_once($_SERVER['DOCUMENT_ROOT'].'site_12_1/admin/slider.php');//den darf ich erst hier laden!
										
											?>
											<div class="teaser_image_config" style="float:left;width:<?php echo $teaser_clipping_width+$teaser_img_pos_r['textbox_distance']?>px;height:<?php echo $teaser_clipping_height?>px;"> <!--container box-->
												<div class="teaser_image" style="height:<?php echo $teaser_clipping_height?>px; float:left;"> <!--image-->
													 <div style='float:left;width:<?php echo $teaser_clipping_width?>px; height:<?php echo $teaser_clipping_height?>px;overflow:hidden'>
														<div id="img_horizontal_<?php echo $slider_name?>" style="position:relative; left:<?php echo $teaser_h_offset;?>px;z-index:1;"> 
															<div style="width:<?php echo $output_breite;?>px">
																<?php $row_id=$slider_name;
																if (!isset($imgs_type) || !is_array($imgs_type)) { $imgs_type = array(); }
																if (!isset($assets_id) || !is_array($assets_id)) { $assets_id = array(); }
																if (!isset($imgs_id) || !is_array($imgs_id)) { $imgs_id = array(); }
																if (!isset($filename) || !is_array($filename)) { $filename = array(); }
																if (!isset($path) || !is_array($path)) { $path = array(); }
																if (!isset($imgs_category) || !is_array($imgs_category)) { $imgs_category = array(); }
																if (!isset($imgs_class) || !is_array($imgs_class)) { $imgs_class = array(); }
																if (!isset($imgs) || !is_array($imgs)) { $imgs = array(); }
																if (!isset($imgs_scale_to_fit) || !is_array($imgs_scale_to_fit)) { $imgs_scale_to_fit = array(); }
																if (!isset($imgs_table) || !is_array($imgs_table)) { $imgs_table = array(); }
																$imgs_type[$row_id]=$teaser_imgs_type;
																$assets_id[$row_id]=$teaser_asset_id; 
																$imgs_id[$row_id]=$teaser_menu_teaser_id_img; 
																$filename[$row_id]=$teaser_filename;
																$path[$row_id]=$teaser_path; 
																$imgs_category[$row_id]=$teaser_category;
																$imgs_class[$row_id]=$teaser_class;
																$imgs[$row_id]=$teaser_imgs_url;
																$imgs_scale_to_fit[$row_id]='true';
																$imgs_table[$row_id]='menu_teaser';
																$no_class=1;
																include("$adminpath/site_12_1/admin/admin_imageeditor.php");
																?>
															</div>
														</div>
													 </div>      
												</div>
												<div class="teaser_slider" style="height:17px; float:left;position:relative;bottom:19px;z-index:2"> <!--horizontal slider-->
													<form method="get" name="form_<?php echo $teaser_menu_ids[$elem_id][$anz];?>">
													<input type="hidden" name="horizontal_<?php echo $slider_name;?>" id="horizontal_<?php echo $slider_name;?>" size="3">
													<script language="JavaScript">
														var A_TPL = {
															'b_vertical' : false,
															'b_watch': true,
															'n_controlWidth': <?php echo 1*$teaser_clipping_width;?>,
															'n_controlHeight': 16,
															'n_sliderWidth': 15,
															'n_sliderHeight': 16,
															'n_pathLeft' : 1,
															'n_pathTop' : 1,
															'n_pathLength' : <?php echo 1*$teaser_clipping_width;?>-17,
															's_imgControl': '/site_12_1/assets/img/adminarea/slider_imgs/sldr2h_bg.gif',
															's_imgSlider': '/site_12_1/assets/img/adminarea/slider_imgs/sldr2h_sl.gif',
															'n_zIndex': 1,
															'n_menu_teaser_id': '<?php echo $teaser_menu_teaser_id;?>',
															'n_img_height': '<?php echo $teaser_imgs_hoehe;?>',
															'n_img_width': '<?php echo $teaser_imgs_breite;?>',
															'n_clipping_height': '<?php echo $teaser_clipping_height;?>',
															'n_clipping_width': '<?php echo $teaser_clipping_width;?>'
														}
														var A_INIT = {
															's_form' : 'form_<?php echo $teaser_menu_ids[$elem_id][$anz];?>',
															's_name': 'horizontal_<?php echo $slider_name?>',
															'n_minValue' : <?php echo 1*$left_crop*2;?>,
															'n_maxValue' : 0,
															'n_value' : <?php echo 1*$asset_h_offset;?>,
															'n_step' : 1
														}
													
														new slider(A_INIT, A_TPL);
													</script>
													</form>
												</div>
											</div>
											<?php 
										}
										$no_class=0;
									}
									?>
									<div id="texte_container" style=' <?php echo $texte_container_style;?>'>
										<?php if($teaser_img_pos_r['text_overlaps']==1 && $teaser_over_text){?>
											<div class="teaser-over-text-layer teaser-over-<?php echo htmlspecialchars($teaser_over_place, ENT_QUOTES, 'UTF-8'); ?>">
										<?php }elseif($teaser_img_pos_r['text_overlaps']==1){?>
											<div name="grey"style="position:absolute;bottom:0px;padding-bottom:5px;padding-right:5px; padding-left:5px; padding-top:2px; width:<?php echo $teaser_containerwidth[$elem_id]-10;?>px">
											<div class="grey"></div>
										<?php }?>
										<div style="z-index:1;<?php if($teaser_img_pos_r['text_overlaps']==1 && !$teaser_over_text){echo "position:relative;";}?>">
											<?php if($parent_needed==1){?>
												<a href='<?php echo $teaser_parent_url;?>' class="teaser_parent"><?php echo $teaser_parent_description;?></a>
												<br>
											<?php }?>
											
											<?php $field="teaser_head"; $table="menu_teaser"; $row_id="1"; $TXT_breite=$teaser_containerwidth[$elem_id]-5*$teaser_col_nr[$elem_id]; $rows="1"; $FCK_breite="700"; if (!isset($texts) || !is_array($texts)) { $texts = array(); } if (!isset($texts_style) || !is_array($texts_style)) { $texts_style = array(); } if (!isset($texts_id) || !is_array($texts_id)) { $texts_id = array(); } if (!isset($editors) || !is_array($editors)) { $editors = array(); } $texts[1]=$teaser_head; if($teaser_img_pos_r['text_overlaps']==1 && $teaser_over_text){$texts_style[1]="teaser-over-text-title";}elseif($teaser_img_pos_r['text_overlaps']==1){$texts_style[1]="{$clipping_box_r['textbox_style_head_grey']}";}else{$texts_style[1]="{$clipping_box_r['textbox_style_head']}";} $texts_id[1]=$teaser_menu_teaser_id; $editors[1]=$teaser_editor; include("$adminpath/site_12_1/admin/admin_editor.php")?>
										
											<?php if($einleitung_needed==1){?>
												<div style='height:1px;'>&nbsp;</div>
												<?php $field="teaser_copy"; $table="menu_teaser"; $row_id="1"; $TXT_breite=$teaser_containerwidth[$elem_id]-5*$teaser_col_nr[$elem_id]; $rows="1"; $FCK_breite="700"; if (!isset($texts) || !is_array($texts)) { $texts = array(); } if (!isset($texts_style) || !is_array($texts_style)) { $texts_style = array(); } if (!isset($texts_id) || !is_array($texts_id)) { $texts_id = array(); } if (!isset($editors) || !is_array($editors)) { $editors = array(); } $texts[1]=$teaser_copy; $texts_style[1]='teasertext'; $texts_id[1]=$teaser_menu_teaser_id; $editors[1]=$teaser_editor; include("$adminpath/site_12_1/admin/admin_editor.php")?>
											<?php }?>
										
											<?php if($lesen_flag_needed==1){?>
												<div style='height:8px;'>&nbsp;</div>
												<a href='<?php echo $teaser_url;?>' class='teasertext'>&raquo; Artikel lesen</a>
											<?php }?>
										</div>
									</div>
									<?php if($teaser_img_pos_r['text_overlaps']==1){?></div><?php }?>
									<div style='clear:left'></div>
								<?php }
								if($content_editing_mode!="edit_entry")// es handelt sich um einen nicht editierbaren Eintrag
								{
									if($img_needed=="1")
									{
										$clipping_aspect=$teaser_clipping_width/$teaser_clipping_height;
										$imgs_aspect=$teaser_imgs_breite/$teaser_imgs_hoehe;
										$slider_name="slider_".$teaser_menu_ids[$elem_id][$anz]."_".$imgrandom;
										if($imgs_aspect<=$clipping_aspect)
										{//Bild ist länglicher als clipping box
											$output_hoehe=$teaser_clipping_width/$teaser_imgs_breite*$teaser_imgs_hoehe;
											$top_crop=($teaser_clipping_height-$output_hoehe)/2;
											?>
											<div style="float:left;width:<?php echo $teaser_clipping_width+$teaser_img_pos_r['textbox_distance']; ?>px;height:<?php echo $teaser_clipping_height?>px;"> <!--container box1-->
												<div style="width:<?php echo $teaser_clipping_width?>px; float:left;"> <!--image-->
													<div style='float:left;width:<?php echo $teaser_clipping_width?>px; height:<?php echo $teaser_clipping_height?>px;overflow:hidden'>
														<div id="img_vertical_<?php echo $slider_name?>" style="position:relative; top:<?php echo $teaser_v_offset;?>px;"> 
															<div style="height:<?php echo $output_hoehe;?>px">
																<a href='<?php echo $teaser_url;?>'>
																	<img title='<?php echo $teaser_alt_tag;?>' alt='<?php echo $teaser_alt_tag;?>' src='<?php echo $teaser_imgs_url;?>' border='0' height='<?php echo $output_hoehe;?>px'> 
																</a>
															</div>
														</div>
													</div>      
												</div>
											</div>
											<?php 
										}
										elseif($imgs_aspect>$clipping_aspect)
										{//Bild ist hochformatiger als clipping box
											$output_breite=$teaser_clipping_height/$teaser_imgs_hoehe*$teaser_imgs_breite;
											$left_crop=($teaser_clipping_width-$output_breite)/2;
											?>
											<div style="float:left;width:<?php echo $teaser_clipping_width+$teaser_img_pos_r['textbox_distance']?>px;height:<?php echo $teaser_clipping_height?>px;"> <!--container box-->
												<div style="height:<?php echo $teaser_clipping_height?>px; float:left;"> <!--image-->
													<div style='float:left;width:<?php echo $teaser_clipping_width?>px; height:<?php echo $teaser_clipping_height?>px;overflow:hidden'>
														<div id="img_horizontal_<?php echo $slider_name?>" style="position:relative; left:<?php echo $teaser_h_offset;?>px;"> 
															<div style="width:<?php echo $output_breite;?>px">
																<a href='<?php echo $teaser_url;?>'>
																	<img title='<?php echo $teaser_alt_tag;?>' alt='<?php echo $teaser_alt_tag;?>' src='<?php echo $teaser_imgs_url;?>' border='0' width='<?php echo $output_breite;?>px'> 
																</a>
															</div>
														</div>
													</div>      
												</div>
											</div>
											<?php 
										}
									}?>
									
										<div id="texte_container" style=' <?php echo $texte_container_style;?>'>
											<?php if($teaser_img_pos_r['text_overlaps']==1 && $teaser_over_text){?>
												<div class="teaser-over-text-layer teaser-over-<?php echo htmlspecialchars($teaser_over_place, ENT_QUOTES, 'UTF-8'); ?>">
											<?php }elseif($teaser_img_pos_r['text_overlaps']==1){?>
												<div name="grey"style="position:absolute;bottom:0px;padding-bottom:5px;padding-right:5px; padding-left:5px; padding-top:2px; width:<?php echo $teaser_containerwidth[$elem_id]-10;?>px">
												<div class="grey"></div>
											<?php }?>
											<div style="z-index:1;<?php if($teaser_img_pos_r['text_overlaps']==1 && !$teaser_over_text){echo "position:relative;";}?>">
												<?php if($teaser_head!="")
												{?>
													<?php if($parent_needed==1){?>
														<a href='<?php echo $teaser_parent_url;?>'class="teaser_parent"><?php echo $teaser_parent_description;?></a>
														<br>
													<?php }?>
													
													<a href='<?php echo $teaser_url;?>' <?php if($teaser_img_pos_r['text_overlaps']==1 && $teaser_over_text){echo "class='teaser-over-text-title'";}elseif($teaser_img_pos_r['text_overlaps']==1){echo "class='{$clipping_box_r['textbox_style_head_grey']}'";}else{echo "class='{$clipping_box_r['textbox_style_head']}'";}?>><?php echo $teaser_head;?></a>
													
													<?php if($einleitung_needed==1){?>
														<div style='height:1px;'>&nbsp;</div>
														<a href='<?php echo $teaser_url;?>' class='teasertext'><?php echo $teaser_copy;?></a>
													<?php }?>
													
													<?php if($lesen_flag_needed==1){?>
														<div style='height:8px;'>&nbsp;</div>
														<a href='<?php echo $teaser_url;?>' class='teasertext'>&raquo; Artikel lesen</a>
													<?php }?>
												<?php } 
												else {
													if(substr(trace(),0,5)=="admin"){echo "Weder Titel-Element noch Metatag Title für Menu_ID $teaser_test_menu_id gefunden.";}
												}?>
											</div>
										</div>
									<?php if($teaser_img_pos_r['text_overlaps']==1){?></div><?php }?>
									<div style='clear:left'></div>
								<?php }
								?>
							</div>
						</div>
						<div id='spacer' class='teaser_spacer'></div>
						<?php 
						$anz=$anz+1;
					} while ($teaser_counter[$elem_id]<$teaser_col_nr[$elem_id] and $anz<$anz_limit);//hier wird die Schleife der Zeile geschlossen.
					$anz=$anz-1;
		
					if($menu_teaser_layout_is_slider!=1 && $anz<$anz_limit){?><div style="clear:both;"></div><?php }?>
				</div>
				<?php if($menu_teaser_layout_is_slider!=1 && $anz<$anz_limit-1){?><div name="teaser_trenner" style='width:100%;height:1px;float:left;'class='trenner'></div><?php }?>
			<?php
			}//Schleife Ende for all Menu ids
			?>
			
		</div>
		<?php	if($menu_teaser_layout_is_slider>0)
			{?><div name="leftnavi_<?php echo $elem_id;?>" style="width:23px; float: left; position: relative;left:4px;overflow:hidden;"></div><?php }?>
		</div>
	</div>
</div>


<div style="clear:both"></div>
<div id="rollup_<?php echo $elem_id;?>"></div> 

<?php
if($texts[7]=="6" and $scope=="seitencontent"){
	//Auswahl = recent, es wird immer aktualisiert. 
	?>
	<div id="mru_response_hidden" style="display:none"></div>
	<script>
		var max_count="<?php echo $teaser_count_entries;?>";
	
		function refresh_mru(mru_ids,texts,texts_id,used_menu_id,menus,elem_id,initiate)
		{
			url="/site_12_1/admin/includes/admin_teaser_mgt.php";

			$.ajax({
				type: "POST",
				url:  url,
				data: { 
					mru:mru_ids,
					texts:texts,
					texts_id:texts_id,
					used_menu_id:used_menu_id,
					menus:menus,
					elem_id:elem_id,
					menu_id:used_menu_id,
					initiate:initiate,
					css_is_included:"1",
					scope:"<?php echo $scope;?>"
					},
				success: function(result)
				{
				   	$('#mru_response_hidden').html(result);
					$(document).ready(function(e) {
						count_new=$('#mru_response_hidden').find('.slide_<?php echo $elem_id;?>').length;
						existing=$('#teaser_content_<?php echo $elem_id;?>').find('.slide_<?php echo $elem_id;?>');
						count_existing=existing.length;
						
						count_delete=Math.max(0,count_new+count_existing-max_count);
						count_add_overhang=Math.max(0,count_new-count_delete);
						count_delete_overhang=Math.max(0,count_delete-count_new);
						count_both=count_new-count_add_overhang;
						
						var	add_target=$('#teaser_content_<?php echo $elem_id;?>  > > >');

						if(count_add_overhang>0)
						{
							for(var neu=1;neu<=count_add_overhang;neu++)
							{alert("wrong1");
								step=count_add_overhang-neu;
								add_entry=$('#mru_response_hidden .slide_<?php echo $elem_id;?>').eq(step);
								add_entry.hide();
								add_target.prepend($("<div name='teaser_trenner' style='width:100%;height:1px;float:left;'class='trenner'></div>"));
								add_entry.prependTo(add_target);
								add_entry.slideDown("slow");
							}
						}
						
						for(var both=1;both<=count_both;both++)
						{
							step=count_both-both;
							add_entry=$('#mru_response_hidden .slide_<?php echo $elem_id;?>').eq(step);
							add_entry.hide();
							add_target.prepend($("<div name='teaser_trenner' style='width:100%;height:1px;float:left;'class='trenner'></div>"));
							add_entry.prependTo(add_target);

							theQueue=$({});
							theQueue.queue("both_"+both,function(next)
							{
								add_entry.slideDown("slow");
								add_target.children().eq(max_count*2).slideUp("slow",function(){$(this).remove();});
								add_target.children().eq(max_count*2-1).slideUp("slow",function(){$(this).remove();});
								
								next();
							});
							theQueue.dequeue("both_"+both); 
						}
												
						if("<?php echo $scope?>"=="seitencontent"){seitenconfig_middle_functions();}
						if("<?php echo $texts[19]?>"=="true"){thin_separator();}
						
						$('#mru_response_hidden').html("")	
					});
				}
			});
		}
	</script>
	<?php
	if($initiate ==""){?>
	<script>
		setInterval(function(){refresh_mru(mru_ids,texts,texts_id,used_menu_id,menus,elem_id,"1");},5000);
	</script>
	<?php };

}
?>

<?php if ($scope=='seitencontent'){//fade in controls?>
<script>
	function seitenconfig_middle_functions()
	{
		$("[name='config_box_middle_functions']").hide();
		$("[name='config_box']").hover(
		function(){$(this).css("width","163px").find("[name='config_box_middle_functions']").show();},
		function(){$(this).css("width","auto").find("[name='config_box_middle_functions']").hide();})
	}
	seitenconfig_middle_functions();
</script>
<?php }?>

<?php if($texts[19]=="true"){//thin separator?>
<script>
	function thin_separator()
	{
		$("[name='teaser_trenner']").css("margin-top","2px").css("margin-bottom","2px");
	}
	thin_separator();
</script>
<?php }?>

<?php if($menu_teaser_layout_is_slider==1){//slider setup?>
	<script>
		$(document).ready(function () {
			$("[name='leftnavi_<?php echo $elem_id;?>']").first().append("<a href='#' class='prev'><img src='/site_12_1/css/arrow-prev.png' width='24' height='43' alt='Arrow Prev'></a>");
			$("[name='leftnavi_<?php echo $elem_id;?>']").last().append("<a href='#' class='next'><img src='/site_12_1/css/arrow-next.png' width='24' height='43' alt='Arrow Next'></a>");
			if($(".slide_<?php echo $elem_id;?>").length<2)
			{maxHeight=<?php echo $teaser_clipping_height;?>}
			else
			{
				$("[name='teaser_management_box_<?php echo $elem_id;?>']").css("height","auto");
				var maxHeight = Math.max.apply(null, $("[name='teaser_management_box_<?php echo $elem_id;?>']").map(function ()
				{
					return Math.max(43,$(this).height());
				}).get());
			}
			$("#slides_<?php echo $elem_id;?> .slide_<?php echo $elem_id;?>").css("height",maxHeight);//setzt die Höhe des Banners, so dass alle Bilder gleich sind.
			$("#slides_<?php echo $elem_id;?> .slides_container").css("height",(maxHeight));//setzt die Höhe des Containers
			
			$("[name='leftnavi_<?php echo $elem_id;?>']").css("height",$("[name='overall_container_<?php echo $elem_id;?>']").height());
			$("[name='leftnavi_<?php echo $elem_id;?>'] img").css("position","relative").css("top",$("[name='overall_container_<?php echo $elem_id;?>']").height()/2-28);
			$("[name='overall_container_<?php echo $elem_id;?>']").css("height",(maxHeight)+22);//setzt die Höhe des Containers inkl. den Navi-Punkten
		});
		$(function(){
			$('#slides_<?php echo $elem_id;?>').slides({
				preload: true,
				preloadImage: '/site_12_1/css/wait.gif',
				play: 5000,
				pause: 2500,
				hoverPause: true,
				generatePagination: true,
			});
			$('.pagination').css("width",$('.pagination').children().length*14).css("position","relative").css("top","8px");//zentriert die Navipunkte in die Mitte
		});	
	</script>
<?php }?>
<?php if($menu_teaser_layout_is_slider==2){//slider-preview setup?>
	<script>
		$(document).ready(function () {
			$("[name='leftnavi_<?php echo $elem_id;?>']").first().css("border-right-style","dashed").css("border-right-color","#999999").css("border-right-width","thin").css("background-color","#eeeeee")
			$("[name='leftnavi_<?php echo $elem_id;?>']").first().append("<img src='/site_12_1/css/arrow-prev.png' width='24' height='43' alt='Arrow Prev'>");
			$("[name='leftnavi_<?php echo $elem_id;?>']").last().css("border-left-style","dashed").css("border-left-color","#999999").css("border-left-width","thin").css("background-color","#eeeeee")
			$("[name='leftnavi_<?php echo $elem_id;?>']").last().append("<img src='/site_12_1/css/arrow-next.png' width='24' height='43' alt='Arrow Next'>");
			if($(".slide_<?php echo $elem_id;?>").length<2)
			{maxHeight=<?php echo $teaser_clipping_height;?>}
			else
			{
				var maxHeight = Math.max.apply(null, $("[name='teaser_management_box_<?php echo $elem_id;?>']").map(function ()
				{
					return Math.max(43,$(this).height());
				}).get());
			}
			$("#slides_<?php echo $elem_id;?> .slide").css("height",maxHeight);//setzt die Höhe des Banners, so dass alle Bilder gleich sind.
			$("[name='leftnavi_<?php echo $elem_id;?>']").css("height",$("[name='overall_container_<?php echo $elem_id;?>']").height());
			$("[name='leftnavi_<?php echo $elem_id;?>'] img").css("position","relative").css("top",$("[name='overall_container_<?php echo $elem_id;?>']").height()/2-28);
		});
	</script>
<?php }?>

<?php if($texts[18]=="true"){//rollup?>
<script>
		
	$(document).ready(function () {
		$('#rollup_<?php echo $elem_id;?>').html("<div id='rollup_controller' style='margin-top:5px; background-color: #eeeeee; text-align:center;font-size: 9px;color: #666666;height:14px;cursor:pointer;'><img style='vertical-align:bottom;' src='/site_12_1/css/aufklappen.png'> Hier gibt's noch mehr...</div>")
		$('#teaser_content_<?php echo $elem_id;?>').hide();
		$('#rollup_<?php echo $elem_id;?>').toggle(
				function(){$('#teaser_content_<?php echo $elem_id;?>').slideDown("slow");$('#rollup_<?php echo $elem_id;?>').html("<div id='rollup_controller' style='margin-top:5px; background-color: #eeeeee; text-align:center;font-size: 9px;color: #666666;height:14px;cursor:pointer;'><img style='vertical-align:bottom;' src='/site_12_1/css/zuklappen.png'> Zuklappen...</div>");}
				,function(){$('#teaser_content_<?php echo $elem_id;?>').slideUp("slow");$('#rollup_<?php echo $elem_id;?>').html("<div id='rollup_controller' style='margin-top:5px; background-color: #eeeeee; text-align:center;font-size: 9px;color: #666666;height:14px;cursor:pointer;'><img style='vertical-align:bottom;' src='/site_12_1/css/aufklappen.png'> Hier gibt's noch mehr...</div>");}
				)
		  });
</script>
<?php }?>
<script>
function adjust_grey_teaser_bars()
{
	$("[name='grey']").css("height","auto");
	var maxHeight = Math.max.apply(null, $("[name='grey']").map(function ()
	{
		return $(this).height();
	}).get());
	$("[name='grey']").css("height",maxHeight);
}
</script>
