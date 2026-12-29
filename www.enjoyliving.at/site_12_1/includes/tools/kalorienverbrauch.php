<a name="kaloreslt" id="kaloreslt"></a>
<h1>Berechnen Sie Ihren Kalorienverbrauch!</h1>
Wenn Sie abnehmen wollen reicht oftmals eine Ern&auml;hrungsumstellung
alleine nicht aus. Bewegung und Sport ist dabei das Zauberwort,
dass die &uuml;bersch&uuml;ssigen Kilos zum Schmelzen bringt. Aber
wissen Sie auch wie viele Kalorien Ihr Lieblingssport verbrennt?
<br>
<br>
Mit unserem Rechner finden Sie es heraus. W&auml;hlen Sie einfach
Ihre Sportart aus, geben Sie Ihr Gewicht in Kilogramm sowie die
Dauer der Aktivit&auml;t in Minuten ein und klicken Sie auf &quot;Berechnen&quot;.<br>
<br>
<table class=bordertabletotal width="100%" border="0" cellspacing="2" cellpadding="2">
	<tr>
		<td>
			<form id="form_tool" method="post" action="<?php if ($subpage!=""){$subpage1="/$subpage";}echo $testpfad."$googleurl$subpage1#kaloreslt";?>" target="_self">
				<table boder="0" cellspacing="0" cellpadding="0" width="100%">
					<tr valign="top">
						<td>
						<input type="hidden" name="eintrag" value="1">
						<select name="sportart" style="font-family: Verdana; font-size: 8pt;">
							<option value="6" <?php if ($sportart=="6"){echo"selected";}?>>Aerobic (locker)</option>
							<option value="8.3" <?php if ($sportart=="8.3"){echo"selected";}?>>Aerobic (intensiv)</option>
							<option value="4" <?php if ($sportart=="4"){echo"selected";}?>>Badminton (Einzel)</option>
							<option value="3" <?php if ($sportart=="3"){echo"selected";}?>>Badminton (Doppel)</option>
							<option value="6.0001" <?php if ($sportart=="6.0001"){echo"selected";}?>>Basketball</option>
							<option value="8.6" <?php if ($sportart=="8.6"){echo"selected";}?>>Bergsteigen</option>
							<option value="4.0001" <?php if ($sportart=="4.0001"){echo"selected";}?>>Bogenschie&szlig;en</option>
							<option value="8.8" <?php if ($sportart=="8.8"){echo"selected";}?>>Eishockey</option>
							<option value="5.6" <?php if ($sportart=="5.6"){echo"selected";}?>>Eiskunstlauf</option>
							<option value="4.0002" <?php if ($sportart=="4.0002"){echo"selected";}?>>Federball (Einzel)</option>
							<option value="3.0001" <?php if ($sportart=="3.0001"){echo"selected";}?>>Federball (Doppel)</option>
							<option value="7.8" <?php if ($sportart=="7.8"){echo"selected";}?>>Fu&szlig;ball (Freizeitkicken)</option>
							<option value="11.6" <?php if ($sportart=="11.6"){echo"selected";}?>>Fu&szlig;ball (Mannschaft)</option>
							<option value="5" <?php if ($sportart=="5"){echo"selected";}?>>Golf</option>
							<option value="3.8" <?php if ($sportart=="3.80"){echo"selected";}?>>Gymnastik</option>
							<option value="8.6001" <?php if ($sportart=="8.6001"){echo"selected";}?>>Handball (Freizeit)</option>
							<option value="7" <?php if ($sportart=="7"){echo"selected";}?>>Inlineskaten</option>
							<option value="8" <?php if ($sportart=="8"){echo"selected";}?>>Joggen (langsam)</option>
							<option value="10.0001" <?php if ($sportart=="10.0001"){echo"selected";}?>>Joggen (mittel)</option>
							<option value="12.8" <?php if ($sportart=="12.8"){echo"selected";}?>>Joggen (schnell)</option>
							<option value="9" <?php if ($sportart=="9"){echo"selected";}?>>Kanusport</option>
							<option value="3.1" <?php if ($sportart=="3.1"){echo"selected";}?>>Kegeln/Bowling</option>
							<option value="6.8" <?php if ($sportart=="6.8"){echo"selected";}?>>Krafttraining/Bodybuilding</option>
							<option value="10.0002" <?php if ($sportart=="10.0002"){echo"selected";}?>>Nordic Walking</option>
							<option value="6.0002" <?php if ($sportart=="6.0002"){echo"selected";}?>>Radfahren (langsam)</option>
							<option value="9.6" <?php if ($sportart=="9.6"){echo"selected";}?>>Radfahren (mittel)</option>
							<option value="14.1" <?php if ($sportart=="14.1"){echo"selected";}?>>Radfahren (schnell)</option>
							<option value="7.6" <?php if ($sportart=="7.6"){echo"selected";}?>>Reiten</option>
							<option value="10" <?php if ($sportart=="10"){echo"selected";}?>>Rudern</option>
							<option value="4.3" <?php if ($sportart=="4.3"){echo"selected";}?>>Schwimmen (Brust langsam)</option>
							<option value="9.6001" <?php if ($sportart=="9.6001"){echo"selected";}?>>Schwimmen (Brust schnell)</option>
							<option value="6.3" <?php if ($sportart=="6.3"){echo"selected";}?>>Schwimmen (Kraul langsam)</option>
							<option value="12.2" <?php if ($sportart=="12.2"){echo"selected";}?>>Schwimmen (Kraul schnell)</option>
							<option value="3.3" <?php if ($sportart=="3.3"){echo"selected";}?>>Schwimmen (R&uuml;cken langsam)</option>
							<option value="7.3" <?php if ($sportart=="7.3"){echo"selected";}?>>Schwimme (R&uuml;cken schnell)</option>
							<option value="3.0002" <?php if ($sportart=="3.0002"){echo"selected";}?>>Segeln (Jolle)</option>
							<option value="6.2" <?php if ($sportart=="6.2"){echo"selected";}?>>Ski alpin</option>
							<option value="6.5" <?php if ($sportart=="6.5"){echo"selected";}?>>Skilanglauf (langsam)</option>
							<option value="11.9" <?php if ($sportart=="11.9"){echo"selected";}?>>Skilanglauf (mittel)</option>
							<option value="16.7" <?php if ($sportart=="16.7"){echo"selected";}?>>Skilanglauf (schnell)</option>
							<option value="8.0001" <?php if ($sportart=="8.0001"){echo"selected";}?>>Snowboard fahren</option>
							<option value="3.1001" <?php if ($sportart=="3.1001"){echo"selected";}?>>Spazieren gehen</option>
							<option value="12.8001" <?php if ($sportart=="12.8001"){echo"selected";}?>>Squash</option>
							<option value="6.0003" <?php if ($sportart=="6.0003"){echo"selected";}?>>Streetball</option>
							<option value="11" <?php if ($sportart=="11"){echo"selected";}?>>Surfen</option>
							<option value="3.3001" <?php if ($sportart=="3.3001"){echo"selected";}?>>Tanzen (langsam)</option>
							<option value="7.0001" <?php if ($sportart=="7.0001"){echo"selected";}?>>Tanzen (sportlich)</option>
							<option value="6.6" <?php if ($sportart=="6.6"){echo"selected";}?>>Tennis (Einzel)</option>
							<option value="4.5" <?php if ($sportart=="4.5"){echo"selected";}?>>Tenni (Doppel)</option>
							<option value="4.0003" <?php if ($sportart=="4.0003"){echo"selected";}?>>Tischtennis</option>
							<option value="3.5" <?php if ($sportart=="3.5"){echo"selected";}?>>Volleyball (Freizeit)</option>
							<option value="5.5" <?php if ($sportart=="5.5"){echo"selected";}?>>Walking (mittel)</option>
							<option value="8.4" <?php if ($sportart=="8.4"){echo"selected";}?>>Walking (schnell)</option>
							<option value="6.0004" <?php if ($sportart=="6.0004"){echo"selected";}?>>Wandern</option>
							<option value="6.5001" <?php if ($sportart=="6.5001"){echo"selected";}?>>Wasserski</option>
							<option value="2.8" <?php if ($sportart=="2.8"){echo"selected";}?>>Yoga</option>
						</select>
					</td>
					</tr>
					<tr valign="top">
						<td>
							<input name="gewicht" value="<?php echo"$gewicht";?>" size="3" maxlength="3" style="font-family: Verdana; font-size: 8pt;"> Ihr Gewicht in Kilogramm
						</td>
					</tr>
					<tr valign="top">
						<td>
							<input name="dauer" value="<?php echo"$dauer";?>" size="3" maxlength="3" style="font-family: Verdana; font-size: 8pt;"> Dauer der Aktivit&auml;t in Minuten<br>
						</td>
					</tr>
				</table>
			</form>
			<?php if ($eintrag!="1"){include("tools_forced_click.php");}?>
		</td>
	</tr>
</table>
<br>
<?php if ($eintrag=="1"){?>
	<br>
	<strong> Ergebnis:</strong>
	<br>
	<br>
	Verbrauchte Kalorien:
	<?php
	$erggg=(($gewicht * $sportart) * $dauer) /60;
	$erggg=round($erggg, 0);
	echo "$erggg";?>
	<br /><br />
	<a href="<?php if ($subpage!=""){$subpage1="/$subpage";}echo $testpfad."$googleurl$subpage1";?>"><b><span class="bigfont_headline-grey">Kalorienverbrauch neu berechnen</span></b></a>
	<br /><br />
<?php }?>