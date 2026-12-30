<?php
echo"<link rel='image_src' href='$href_root/$imgs[1]' />";
if($imgs[1]!=""){echo "<div title='$imgs_alt_tag[1]' alt='$imgs_alt_tag[1]' class='$imgs_type[1] el-gallery-image'><img src='$imgs[1]' alt='".htmlspecialchars($imgs_alt_tag[1], ENT_QUOTES, 'UTF-8')."'></div>";}
echo "<div class='$texts_style[1]'>$texts[1]</div>";
echo "<div class='$texts_style[2]'>$texts[2]</div>";
echo "<div class='$texts_style[3]'>$texts[3]</div>";
echo "<br>";
?>