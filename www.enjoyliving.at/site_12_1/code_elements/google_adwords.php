<?php 
if($google_ad_client!="" and $google_ad_channel!=""){
	
	$URL1 = $_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];?>
	
	<table width="100%" border="0" cellspacing="0" cellpadding="0">
	  <tr>
		<td width="50%"><script type="text/javascript"><!--
	google_ad_client = "<?php echo $google_ad_client; ?>";
	//google_alternate_color = "ffffff";
	google_ad_slot = "<?php echo $google_ad_slot?>";
	google_ad_width = 300;
	google_ad_height = 250;
	//google_ad_format = "250x250_as";
	//google_ad_width = 336;
	//google_ad_height = 280;
	//google_ad_format = "336x280_as";
	//google_language = 'de';
	//google_ad_type = "text";
	//2007-03-03: gesundheit
	google_ad_channel = "<?php echo $google_ad_channel; ?>";
	//google_color_border = "FFFFFF";
	//google_color_bg = "FFFFFF";
	//google_color_link = "4682B4";
	//google_color_text = "313131";
	//google_color_url = "4682B4";
	//--></script>
	<script type="text/javascript" src="http://pagead2.googlesyndication.com/pagead/show_ads.js"></script></td>
		<td width="50%"><script type="text/javascript"><!--
	google_ad_client = "<?php echo $google_ad_client; ?>";
	//google_alternate_color = "ffffff";
	google_ad_slot = "<?php echo $google_ad_slot?>";
	google_ad_width = 300;
	google_ad_height = 250;
	//google_ad_format = "250x250_as";
	//google_ad_width = 336;
	//google_ad_height = 280;
	//google_ad_format = "336x280_as";
	//google_language = 'de';
	//google_ad_type = "text";
	//2007-03-03: gesundheit
	google_ad_channel = "<?php echo $google_ad_channel; ?>";
	//google_color_border = "FFFFFF";
	//google_color_bg = "FFFFFF";
	//google_color_link = "4682B4";
	//google_color_text = "313131";
	//google_color_url = "4682B4";
	//--></script>
	<script type="text/javascript" src="http://pagead2.googlesyndication.com/pagead/show_ads.js"></script></td>
	  </tr>
	</table>
<?php }?>