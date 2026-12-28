<?php 
if($google_ad_slot_seitencontent!="" and $google_ad_client!=""){?>
	
	<script type="text/javascript"><!--
	google_ad_client = "<?php echo $google_ad_client; ?>";
	google_ad_slot = "<?php echo $google_ad_slot_seitencontent; ?>";
	google_ad_width = 300;
	google_ad_height = 250;
	//-->
	</script>
	<script type="text/javascript"
	src="http://pagead2.googlesyndication.com/pagead/show_ads.js">
	</script>
<?php }?>