<div>
<?php

//Identifikation von robots
$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
if (checkBot($user_agent)) {} else {

	if (!isset($kampagne_element_id) || $kampagne_element_id === '') { $kampagne_element_id = (isset($zeige) && isset($zeige->id)) ? $zeige->id : null; }
	if (!isset($kampagne_element_id) || $kampagne_element_id === '') { $kampagne_element_id = isset($curr_element_id) ? $curr_element_id : null; }
	if (!isset($element_content_id)) { $element_content_id = array(); }
	if (isset($kampagne_element_id) && (!isset($element_content_id[$kampagne_element_id]) || $element_content_id[$kampagne_element_id] === '') && isset($zeige) && isset($zeige->element_layout_id)) { $element_content_id[$kampagne_element_id] = $zeige->element_layout_id; }
	if (isset($kampagne_element_id) && (!isset($element_content_id[$kampagne_element_id]) || $element_content_id[$kampagne_element_id] === '') && isset($curr_element_layout_id)) { $element_content_id[$kampagne_element_id] = $curr_element_layout_id; }
	if (!isset($kampagne_element_id) || $kampagne_element_id === '' || !isset($element_content_id[$kampagne_element_id]) || $element_content_id[$kampagne_element_id] === '') { /* skip when called without valid sponsorbanner context */ } else {
	
	//////////////////////////////////////////Ausgabe
	//Zuerst den anzuzeigenden code laden
	//dann die ...tags... wieder zurückkonvertieren
	//dann ausgeben
	//danach die Statistik dazu
			
	$kampagnen_element_query=mysql_query("select kampagnen_code.id, code, insert_click_tags from kampagnen_code, kampagnen,kampagnen_element
	where element_layout_id ='$element_content_id[$kampagne_element_id]'
	and kampagnen_element.element_id='$kampagne_element_id'
	and kampagnen.id=kampagnen_code.kampagnen_id
	and kampagnen_code.id=kampagnen_element.kampagnen_code_id
	and (now() > startdate or enddate <'1902-01-01')
	and (now() < enddate or enddate <'1902-01-01')") or die ("Kampagnen Query".mysql_error());
	$kampagnen_element_row_num=mysql_num_rows($kampagnen_element_query);
	$kampagnen_element_text=mysql_fetch_row($kampagnen_element_query);
	if($kampagnen_element_text && is_array($kampagnen_element_text)){
		$code_id=$kampagnen_element_text[0];
		$code=$kampagnen_element_text[1];
		$code=str_replace("...tagopen...","<",$code);
		$code=str_replace("...tagclose...",">",$code);
		
		$insert_click_tags = isset($kampagnen_element_text[2]) ? (int)$kampagnen_element_text[2] : 0;
		if ($insert_click_tags === 1) {
?>
<div id="banners_<?php echo $kampagne_element_id;?>" class="banners">
<?php }
		echo "$code";
		if ($insert_click_tags === 1) {?> 
</div>
<?php }
	}
	if($kampagnen_element_row_num >0){	
		//als nächstes tragen wir den Aufruf in die Datenbank kampagne_statistik ein.
		$kampagne_menu_id=$active_menu_id;
		$count_query=mysql_query("select count, id from kampagnen_statistik where kampagnen_element_id='$kampagne_element_id' and menu_id='$kampagne_menu_id' and kampagnen_code_id='$code_id' and date=date(now()) and hour=hour(now())") or die ("Count query 1 hat nicht geklappt".mysql_error());
		$count_row_num=mysql_num_rows($count_query);
		
		
		if($count_row_num=="0")
		{
			$count_insert_query=mysql_query("insert into kampagnen_statistik (kampagnen_element_id,menu_id,kampagnen_code_id,count) values ('$kampagne_element_id','$kampagne_menu_id','$code_id','0')") or die ("Count query initial insert hat nicht geklappt".mysql_error());
			$count_query=mysql_query("select count, id from kampagnen_statistik where kampagnen_element_id='$kampagne_element_id' and menu_id='$kampagne_menu_id' and kampagnen_code_id='$code_id' and date=date(now()) and hour=hour(now())") or die ("Count query 2 hat nicht geklappt".mysql_error());
		}
		$count_neu_result=mysql_fetch_assoc($count_query);
		
		$count_neu = (isset($count_neu_result['count']) ? (int)$count_neu_result['count'] : 0) + 1;
		$kampagnen_statistik_id = isset($count_neu_result['id']) ? $count_neu_result['id'] : null;
		if ($kampagnen_statistik_id !== null) {
			mysql_query("update kampagnen_statistik set count='$count_neu' where id='$kampagnen_statistik_id'") or die ("Insert hat nicht geklappt".mysql_error());
		}
	}

	$kampagne_element_id = "";
	if (isset($element_content_id) && is_array($element_content_id)) { $element_content_id[$kampagne_element_id] = ""; }
	}
}?>
</div>