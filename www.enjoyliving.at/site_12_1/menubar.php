<?php //////////vorbereitende Queries
require_once($_SERVER['DOCUMENT_ROOT']."Connections/usrdb_enjftfxb2_12_1.php");

$parent_channel_id = null;
$parent_channel = null;
///Finding active channel for highlighting.
if($menu_id!=$home_menu_id and $menu_id!=0){
	$parent_channel=menu_select($menu_id,'up','','1','1','1');
	if(isset($parent_channel['id']) && !empty($parent_channel['id']) && count($parent_channel['id'])>0)
	{
		$parent_channel_level=end($parent_channel['id']);
		$parent_channel_level=array_search($parent_channel_level,$parent_channel['id']);
		$parent_channel_level=$parent_channel_level-1;
		if ($parent_channel_level >= 0) {
			$parent_channel_id=$parent_channel['id'][$parent_channel_level];
		} else {
			$parent_channel_id = null;
		}
	}
}
?>

<?php
$menubar=menu_select($home_menu_id,'down','3','1','1','1');
if (!is_array($menubar) || !isset($menubar['id'])) {
	$menubar = array('id'=>array(),'description'=>array(),'googleurl'=>array(),'level_down'=>array());
}
/*for($i=0;$i<count($menubar['id']);$i++)

{
	echo str_repeat("..",$menubar[level_down][$i]).$menubar[description][$i]." (".$menubar[level_down][$i].")<br>";
	}
*///print_r($menubar);?>
<div id="menu"><!-- ?ffnet die Navigationsleiste-->
	<?php 
	$menubar['level_down'][-1]=-1;
	for($i=0;$i<count($menubar['id']);$i++)
	{?>
		<?php if($menubar['level_down'][$i]-1 == $menubar['level_down'][$i-1]){echo "<ul><li";if($menubar['id'][$i]==$parent_channel_id){echo " class='menu_li_selected'";}echo ">";}?>
		<?php if($menubar['level_down'][$i]+0 == $menubar['level_down'][$i-1]){echo "</li><li";if($menubar['id'][$i]==$parent_channel_id){echo " class='menu_li_selected'";}echo ">";}?>
		<?php if($menubar['level_down'][$i]+1 == $menubar['level_down'][$i-1]){echo "</li></ul></li><li";if($menubar['id'][$i]==$parent_channel_id){echo " class='menu_li_selected'";}echo ">";}?>
		<?php if($menubar['level_down'][$i]+2 == $menubar['level_down'][$i-1]){echo "</li></ul></li></ul></li><li";if($menubar['id'][$i]==$parent_channel_id){echo " class='menu_li_selected'";}echo ">";}?>
		<a href="<?php echo $menubar['googleurl'][$i]; ?>"><?php echo $menubar['description'][$i];?></a>
	<?php } //Ende 1<?php
	
	?>
</div>
<?php
if($menu_id!=$home_menu_id and $menu_id!=0 && $parent_channel_id !== null && isset($parent_channel['id']) && !empty($parent_channel['id']) && count($parent_channel['id'])>0)
{?>
	<div class="menubar_submenu">
		<?php
		$rubriken=menu_select($parent_channel_id,'down','1','1','1','1');
		if (!is_array($rubriken) || !isset($rubriken['id'])) {
			$rubriken = array('id'=>array(),'description'=>array(),'googleurl'=>array(),'level_down'=>array());
		}
		$subcount=0;
		while ($subcount < count($rubriken['id']) && isset($rubriken['googleurl'][$subcount], $rubriken['description'][$subcount]))
		{?>
			<a href="<?php echo $rubriken['googleurl'][$subcount]; ?>" class="submenu"><?php echo $rubriken['description'][$subcount];?></a>
			<?php if(isset($rubriken['description'][$subcount+1]) && $rubriken['description'][$subcount+1]!=""){echo " | ";}
			$subcount=$subcount+1;
		} ?>
	</div>		
<?php }
?>
