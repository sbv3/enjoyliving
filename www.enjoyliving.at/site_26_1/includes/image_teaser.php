<?php
require_once($_SERVER['DOCUMENT_ROOT']."Connections/usrdb_enjftfxb2_12_1.php");
?>
<?php
if($texts[1]=="menu_id")
{$ref=$href_root.find_googleurl($texts[2]);
$target="_self";}

if($texts[1]=="href")
{$ref="http://".$texts[3];$target="_blank";}
if($imgs[1]!=""){?>
	<div title='<?php echo $imgs_alt_tag[1]?>' alt='<?php echo $imgs_alt_tag[1]?>' class='<?php echo $imgs_type[1]?>'><a href="<?php echo $ref;?>" target="<?php echo $target;?>"><img src='<?php echo $imgs[1]?>' /></a></div>
<?php }?>