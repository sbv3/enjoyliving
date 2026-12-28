<?php
$t_style = isset($texts_style[1]) ? $texts_style[1] : '';
$t_text = isset($texts[1]) ? $texts[1] : '';
echo "<div class='" . htmlspecialchars($t_style, ENT_QUOTES, 'UTF-8') . "'>" . $t_text . "</div>";
?>