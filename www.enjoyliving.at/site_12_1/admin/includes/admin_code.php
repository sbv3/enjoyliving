<div style="height:35px;">
	<?php if($row_id==""){$row_id=1;}?>
	<?php if($codes_active[$row_id]==0){ /////Hier kommen die "nicht aktiv"?>
		<a style="width:23px; height:35px; overflow:hidden; float:right"><img id="<?php echo 'code_active'.$codes_id[$row_id] ?>" src="/site_12_1/css/checkbox_unchecked.png" width="23" title="Das Element wird nicht angezeigt." onClick="update_code_active(<?php echo "$codes_id[$row_id]";?>,1);"></a>
	<?php }
	if($codes_active[$row_id]==1){ /////Hier kommen die "aktiv"?>
		<a style="width:23px; height:35px; overflow:hidden; float:right"><img id="<?php echo 'code_active'.$codes_id[$row_id] ?>" src="/site_12_1/css/checkbox_checked.png" width="23" title="Das Element wird angezeigt." onClick="update_code_active(<?php echo "$codes_id[$row_id]";?>,0);"></a>
	<?php }?>
	<div style="float:left; height:19px;">Code-Element-Typ:</div>
	<div style="clear:left;overflow:hidden"><?php echo (!empty($codes[$row_id]) ? strrchr($codes[$row_id],'/') : '');?></div>
</div>
<div style="clear:both;"></div>
<div class="trenner"></div>
<?php
$code_include = (isset($codes[$row_id]) ? $codes[$row_id] : '');
if (is_string($code_include) && $code_include !== '') {
	include $code_include;
}
$row_id="";
?>
<div id="table_result_error_messages"></div>