<?php if($imgs[1]!=""){?><div title='<?php echo $imgs_alt_tag[1]?>' alt='<?php echo $imgs_alt_tag[1]?>' class='<?php echo $imgs_type[1]?> el-gallery-image'><img src='<?php echo $imgs[1]?>' alt='<?php echo htmlspecialchars($imgs_alt_tag[1], ENT_QUOTES, 'UTF-8'); ?>'></div><?php }?>
<?php if($texts[1]!=""){?><div class='<?php echo $texts_style[1]?>'><?php echo $texts[1]?></div><?php }?>
<?php if($texts[2]!=""){?><div class='<?php echo $texts_style[2]?>'><?php echo $texts[2]?></div><?php }?>
<?php if($texts[3]!=""){?><div class='<?php echo $texts_style[3]?>'><?php echo $texts[3]?></div><?php }?>
