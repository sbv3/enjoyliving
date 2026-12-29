<div style="float:left; margin-right:10px">

<?php $row_id=1; if (!isset($imgs_scale_to_fit) || !is_array($imgs_scale_to_fit)) { $imgs_scale_to_fit = array(); } $imgs_scale_to_fit[1]=true; include("$adminpath/site_12_1/admin/admin_imageeditor.php");?>
</div>

<?php
$field="text"; $table="element_content_text"; $row_id="1"; $TXT_breite="550"; $rows="5"; $FCK_breite="550";
include("$adminpath/site_12_1/admin/admin_editor.php");

$field="text"; $table="element_content_text"; $row_id="2"; $TXT_breite="550"; $rows="5"; $FCK_breite="550";
include("$adminpath/site_12_1/admin/admin_editor.php");

$field="text"; $table="element_content_text"; $row_id="3"; $TXT_breite="550"; $rows="5"; $FCK_breite="550";
include("$adminpath/site_12_1/admin/admin_editor.php");
?>
<div style="clear:left"></div>