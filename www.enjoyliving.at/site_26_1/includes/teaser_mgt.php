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
.teaser-hover-zoom .teaser_clipping_width_hight { overflow: hidden; }
.teaser-hover-zoom .teaser_box img { transition: transform .28s ease, filter .28s ease; transform-origin: center center; }
.teaser-hover-zoom .teaser_box:hover img { transform: scale(1.06); filter: brightness(0.86); }
.teaser-neu-slider { position: relative; }
.teaser-neu-slider .slide_<?php echo isset($elem_id)?$elem_id:''; ?> { display: none; }
.teaser-neu-slider .slide_<?php echo isset($elem_id)?$elem_id:''; ?>.is-active { display: block; }
.teaser-carousel-btn { position:absolute; top:50%; z-index:6; width:36px; height:36px; margin-top:-18px; padding:0; border:0; background:#000; opacity:0; visibility:hidden; pointer-events:none; cursor:pointer; }
.teaser-neu-carousel.is-near .teaser-carousel-btn, .teaser-neu-carousel:focus-within .teaser-carousel-btn { opacity:.7; visibility:visible; pointer-events:auto; }
.teaser-carousel-prev { left:8px; }
.teaser-carousel-next { right:8px; }
.teaser-carousel-arrow { display:block; width:9px; height:9px; margin:0 auto; border-top:1px solid #fff; border-right:1px solid #fff; }
.teaser-carousel-prev .teaser-carousel-arrow { transform: rotate(-135deg); margin-left:14px; }
.teaser-carousel-next .teaser-carousel-arrow { transform: rotate(45deg); margin-right:14px; }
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
</style>
<?php if (empty($GLOBALS['teaser_overlay_font_loaded'])) { $GLOBALS['teaser_overlay_font_loaded'] = true; ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@1,600&display=swap" />
<?php } ?>

<?php
// Accumulators for teasers on this page; init empty on first use (PHP 8).
if (!isset($teaser_menu_ids_global)) {
	$teaser_menu_ids_global = array();
}
if (!isset($mru)) {
	$mru = array();
}
if (!isset($imgrandom)) {
	$imgrandom = rand(1, 999999);
}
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
if(!isset($texts[22])){$texts[22]="";}//unused slider shown
if(!isset($texts[23])){$texts[23]="";}//unused slider total
if(!isset($texts[24]) || $texts[24]==""){$texts[24]="100";}//height scale
if(!isset($texts[25]) || $texts[25]==""){$texts[25]="0";}//bottom padding
if(!isset($texts[26]) || $texts[26]==""){$texts[26]="false";}//over text placement
if(isset($texts_sort) && is_array($texts_sort))
{
	foreach($texts_sort as $teaser_text_index=>$teaser_text_sort)
	{
		if(intval($teaser_text_sort)==210 && isset($texts[$teaser_text_index])){$texts[21]=$texts[$teaser_text_index];}
		if(intval($teaser_text_sort)==240 && isset($texts[$teaser_text_index])){$texts[24]=$texts[$teaser_text_index];}
		if(intval($teaser_text_sort)==250 && isset($texts[$teaser_text_index])){$texts[25]=$texts[$teaser_text_index];}
		if(intval($teaser_text_sort)==260 && isset($texts[$teaser_text_index])){$texts[26]=$texts[$teaser_text_index];}
	}
}
if(isset($elem_id) && intval($elem_id)>0)
{
	$teaser_extra_q=mysql_query("select text, sort from element_content_text where element_id='".intval($elem_id)."' and sort in (210,240,250,260)");
	if($teaser_extra_q)
	{
		while($teaser_extra_r=mysql_fetch_assoc($teaser_extra_q))
		{
			if(intval($teaser_extra_r['sort'])==210){$texts[21]=$teaser_extra_r['text'];}
			if(intval($teaser_extra_r['sort'])==240){$texts[24]=$teaser_extra_r['text'];}
			if(intval($teaser_extra_r['sort'])==250){$texts[25]=$teaser_extra_r['text'];}
			if(intval($teaser_extra_r['sort'])==260){$texts[26]=$teaser_extra_r['text'];}
		}
	}
}
$teaser_hover_zoom=false;
$teaser_group_size=1;
$teaser_slider_needs_nav=false;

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
$menu_teaser_layout_q=mysql_query("select * from menu_teaser_config_layout where id='$texts[17]'") or die ("teaser layouts".mysql_error());
$menu_teaser_layout_r=mysql_fetch_assoc($menu_teaser_layout_q);
$menu_teaser_layout_is_slider=$menu_teaser_layout_r['slider_mode'];

if($menu_teaser_layout_is_slider==2){$menu_teaser_layout_is_slider=1;}

$teaser_hover_zoom_value=strtolower(trim((string)$texts[21]));
$teaser_hover_zoom=($teaser_hover_zoom_value=="true" || $teaser_hover_zoom_value=="1" || $teaser_hover_zoom_value=="on" || $teaser_hover_zoom_value=="yes");
$teaser_group_size=intval($teaser_col_nr[$elem_id]);
if($teaser_group_size<1){$teaser_group_size=1;}
$teaser_height_scale=intval($texts[24]);
if($teaser_height_scale<50){$teaser_height_scale=50;}
if($teaser_height_scale>200){$teaser_height_scale=200;}
$teaser_height_factor=$teaser_height_scale/100;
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

?>
<?php
//selection & sorting
/*if($pc_id="5388324293308" and $elem_id==40985)
{
	echo "texts: ".$texts[7];
	echo "<br>auto_menu_id: ".$auto_menu_id;
	echo "<br>menus: ";print_r($menus);
	echo "<br>teaser_siblings_depth: ".$teaser_siblings_depth;
	echo "<br>teaser_count_entries: ".$teaser_count_entries;
	echo "<br>teaser_menu_ids_global: ";print_r($teaser_menu_ids_global);
	echo "<br>img_needed: ".$img_needed;
	echo "<br>einleitung_needed: ".$einleitung_needed;
	echo "<br>mru: ".$mru;
}


*/
list($teaser_menu_ids[$elem_id],$teaser_skipped[$elem_id],$teaser_menu_duplicate[$elem_id],$teaser_menu_ids_global,$teaser_select_auto_manual,$mru_new) = select_teaser_ids($texts[7],$auto_menu_id,$menus,$teaser_siblings_depth,$teaser_count_entries,$teaser_menu_ids_global,$img_needed,$einleitung_needed,$mru,1);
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
		var texts_id=new Array();// brauchen wir im public nicht...
		var used_menu_id="<?php echo $auto_menu_id;?>";
		var menus=new Array(<?php echo "'".implode("','",$menus)."'";?>);
		var elem_id="<?php echo $elem_id;?>";
	</script>
<?php }

if($texts[7]=="6"){$texts[11]=0;$texts[12]=0;$texts[13]=0;}//wenn "recent" als Auswahl verwendet wurde, dann ist die Sortierreihenfolge fix "keep".

list($teaser_menu_ids[$elem_id],$teaser_sorting[$elem_id],$teaser_element_content_menu_id[$elem_id]) = sort_teaser_ids($teaser_menu_ids[$elem_id],$elem_id,$texts[11],$texts[12],$texts[13],$teaser_select_auto_manual);
$teaser_number_menus[$elem_id]=count($teaser_menu_ids[$elem_id]);
$teaser_slider_needs_nav=($menu_teaser_layout_is_slider==1 && $teaser_number_menus[$elem_id]>$teaser_group_size);
?>
<?php
$clipping_box_q=mysql_query("select * from menu_teaser_config_rowsetup_X_img_pos where img_pos_id='$texts[6]' and rowsetup_id='$texts[1]'");
$clipping_box_r=mysql_fetch_assoc($clipping_box_q);

$teaser_img_pos_q=mysql_query("select * from menu_teaser_config_img_pos where id='$texts[6]'");
$teaser_img_pos_r=mysql_fetch_assoc($teaser_img_pos_q);

if($menu_teaser_layout_is_slider!=0)//Wenn es ein slider ist wird die angegebene clipping-box und die teaser_containerwidth um 48px reduziert. 
{
	$clipping_box_r['width']=$clipping_box_r['width']-(48/$teaser_col_nr[$elem_id]);//48px is die Breite der beiden Tasten
	$teaser_containerwidth[$elem_id]=$teaser_containerwidth[$elem_id]-(48/$teaser_col_nr[$elem_id]);
}

if($clipping_box_r['width']>0){$teaser_clipping_width=$clipping_box_r['width'];}else{$teaser_clipping_width=$teaser_containerwidth[$elem_id];} // die clipping box hat entweder eine eigene Angabe oder ist so gro? wir die containerbreite.
if($clipping_box_r['height']>0){$teaser_clipping_height=$clipping_box_r['height'];}else{$teaser_clipping_height=$teaser_clipping_width/7*4;} // die clipping box hat entweder eine eigene Angabe oder ist so gro? wir die containerbreite/7*4.


if($texts[16]=="false")//textwrap=false
{	
	if($img_needed==1)
	{
		$imgspacer=$teaser_img_pos_r['textbox_distance']+max($clipping_box_r['width'],0);//85
		$texte_container_width=$teaser_containerwidth[$elem_id]-$imgspacer;
		$texte_container_style="width:".$texte_container_width."px;float:".$teaser_img_pos_r['textbox_float'].";";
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
<?php $teaser_overlay_size=max(22, round($teaser_clipping_height*0.18)); ?>
<div id="teaser_content_<?php echo $elem_id;?>" class="<?php echo $teaser_hover_zoom ? 'teaser-hover-zoom ' : '';?>teaser-neu-height <?php echo ($teaser_over_text && $teaser_img_pos_r['text_overlaps']==1) ? 'teaser-over-text ' : '';?><?php echo ($menu_teaser_layout_is_slider==1) ? 'teaser-neu-slider' : '';?><?php echo !empty($teaser_slider_needs_nav) ? ' teaser-neu-carousel' : '';?>" style="--teaser-shown:<?php echo intval($teaser_group_size);?>;--teaser-height-scale:<?php echo htmlspecialchars((string)$teaser_height_factor, ENT_QUOTES, 'UTF-8');?>;--teaser-overlay-size:<?php echo intval($teaser_overlay_size);?>px;padding-bottom:<?php echo intval($teaser_padding_bottom);?>px;">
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
			
			?><div class="slide_<?php echo $elem_id;?><?php if($menu_teaser_layout_is_slider==1 && $anz==0){echo ' is-active';}?>">
					<?php do
					{
						$teaser_counter[$elem_id]=$teaser_counter[$elem_id]+1;
					
						$teaser_head_arr=teaser_text($teaser_menu_ids[$elem_id][$anz],"Titel",0,$elem_id);
						$teaser_head=$teaser_head_arr['text'];
						$teaser_menu_teaser_id=$teaser_head_arr['id'];
						$teaser_over_place=isset($teaser_over_map[strval($teaser_menu_ids[$elem_id][$anz])]) ? $teaser_over_map[strval($teaser_menu_ids[$elem_id][$anz])] : $teaser_over_default;
						$teaser_editor=$teaser_head_arr['editor'];
						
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
						<div class="teaser_management_box_<?php echo $elem_id;?>" style="width:<?php echo $teaser_containerwidth[$elem_id]."px";?>; float:left;"> 
							<div class="teaser_box" style="width:<?php echo $teaser_containerwidth[$elem_id];?>px; position:relative; background-color:<?php echo $teaser_backgroundcolor;?>; <?php if($teaser_img_pos_r['text_overlaps']==1){echo "height:".$teaser_clipping_height."px;";} ?>">
								<?php
									if($img_needed=="1")
									{
										$clipping_aspect=$teaser_clipping_width/$teaser_clipping_height;
										$imgs_aspect=$teaser_imgs_breite/$teaser_imgs_hoehe;
										$slider_name="slider_".$teaser_menu_ids[$elem_id][$anz]."_".$imgrandom;
										if($imgs_aspect<=$clipping_aspect)
										{//Bild ist l?nglicher als clipping box
											$output_hoehe=$teaser_clipping_width/$teaser_imgs_breite*$teaser_imgs_hoehe;
											$top_crop=($teaser_clipping_height-$output_hoehe)/2;
											?>
											<div class="textbox_distance" style="float:left;width:<?php echo $teaser_clipping_width+$teaser_img_pos_r['textbox_distance']; ?>px;height:<?php echo $teaser_clipping_height?>px;"> <!--container box1-->
												<div class="teaser_clipping_width" style="width:<?php echo $teaser_clipping_width?>px; float:left;"> <!--image-->
													<div class="teaser_clipping_width_hight" style='float:left;width:<?php echo $teaser_clipping_width?>px; height:<?php echo $teaser_clipping_height?>px;overflow:hidden'>
														<div id="img_vertical_<?php echo $slider_name?>" style="position:relative; top:<?php echo $teaser_v_offset;?>px;"> 
															<div class="output_hoehe" style="height:<?php echo $output_hoehe;?>px">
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
											<div class="textbox_distance" style="float:left;width:<?php echo $teaser_clipping_width+$teaser_img_pos_r['textbox_distance']?>px;height:<?php echo $teaser_clipping_height?>px;"> <!--container box-->
												<div class="teaser_clipping_width" style="height:<?php echo $teaser_clipping_height?>px; float:left;"> <!--image-->
													<div class="teaser_clipping_width_hight" style='float:left;width:<?php echo $teaser_clipping_width?>px; height:<?php echo $teaser_clipping_height?>px;overflow:hidden'>
														<div id="img_horizontal_<?php echo $slider_name?>" style="position:relative; left:<?php echo $teaser_h_offset;?>px;"> 
															<div class="output_hoehe" style="width:<?php echo $output_breite;?>px">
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
													
													<a href='<?php echo $teaser_url;?>' <?php if($teaser_img_pos_r['text_overlaps']==1 && $teaser_over_text){echo "class='teaser-over-text-title'";}elseif($teaser_img_pos_r['text_overlaps']==1){echo "class='".$clipping_box_r['textbox_style_head_grey']."'";}else{echo "class='".$clipping_box_r['textbox_style_head']."'";}?>><?php echo $teaser_head;?></a>
													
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
													if(substr(trace(),0,5)=="admin"){echo "Weder Titel-Element noch Metatag Title f?r Menu_ID $teaser_test_menu_id gefunden.";}
												}?>
											</div>
										</div>
									<?php if($teaser_img_pos_r['text_overlaps']==1){?></div><?php }?>
									<div style='clear:left'></div>
							</div>
						</div>
						<div id='spacer'  class='teaser_spacer'></div>
						<?php 
						$anz=$anz+1;
					} while ($teaser_counter[$elem_id]<$teaser_group_size and $anz<$anz_limit);//hier wird die Schleife der Zeile geschlossen.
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
		<?php if(!empty($teaser_slider_needs_nav)){?>
			<button type="button" class="teaser-carousel-btn teaser-carousel-prev" aria-label="Zurück"><span class="teaser-carousel-arrow"></span></button>
			<button type="button" class="teaser-carousel-btn teaser-carousel-next" aria-label="Weiter"><span class="teaser-carousel-arrow"></span></button>
		<?php }?>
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
			url="/site_12_1/includes/teaser_mgt.php";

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
		(function(){
			var root=document.getElementById("teaser_content_<?php echo $elem_id;?>");
			if(!root){return;}
			var slides=root.querySelectorAll(".slide_<?php echo $elem_id;?>");
			var index=0;
			function showSlide(nextIndex){
				if(!slides.length){return;}
				index=(nextIndex+slides.length)%slides.length;
				for(var i=0;i<slides.length;i++){
					if(i===index){slides[i].classList.add("is-active");}
					else{slides[i].classList.remove("is-active");}
				}
			}
			showSlide(0);
			var prev=root.querySelector(".teaser-carousel-prev");
			var next=root.querySelector(".teaser-carousel-next");
			if(prev){prev.addEventListener("click",function(e){e.preventDefault();showSlide(index-1);});}
			if(next){next.addEventListener("click",function(e){e.preventDefault();showSlide(index+1);});}
			function distanceToRoot(x,y){
				var box=root.getBoundingClientRect();
				var dx=x<box.left?box.left-x:(x>box.right?x-box.right:0);
				var dy=y<box.top?box.top-y:(y>box.bottom?y-box.bottom:0);
				return Math.sqrt(dx*dx+dy*dy);
			}
			function setNear(isNear){
				if(isNear){root.classList.add("is-near");}
				else{root.classList.remove("is-near");}
			}
			document.addEventListener("mousemove",function(e){
				setNear(distanceToRoot(e.clientX,e.clientY)<=80);
			});
			root.addEventListener("mouseleave",function(){setNear(false);});
			root.addEventListener("touchstart",function(){setNear(true);},{passive:true});
		})();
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
				var maxHeight = Math.max.apply(null, $(".teaser_management_box_<?php echo $elem_id;?>").map(function ()
				{
					return Math.max(43,$(this).height());
				}).get());
			}
			$("#slides_<?php echo $elem_id;?> .slide").css("height",maxHeight);//setzt die H?he des Banners, so dass alle Bilder gleich sind.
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
