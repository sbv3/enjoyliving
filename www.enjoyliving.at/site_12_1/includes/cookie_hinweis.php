<?php
// Shown only for sites that have a 'cookie' row in site_menu_ids; that row names the policy page.
$cookie_page_q = mysql_query("select menu_id from site_menu_ids where site_id=$site_id and kopf_fuss='cookie' order by id limit 1");
$cookie_page_r = $cookie_page_q ? mysql_fetch_assoc($cookie_page_q) : false;
if ($cookie_page_r) {
	$cookie_page_url = $href_root . find_googleurl($cookie_page_r['menu_id']);
?>
<style type="text/css">
#cookie_hinweis{display:none;position:fixed;left:0;right:0;bottom:0;z-index:10000;background-color:#ffffff;border-top:3px solid #73ACE1;box-shadow:0 -2px 8px rgba(0,0,0,0.2);font-family:Verdana,Geneva,sans-serif;font-size:12px;line-height:1.5;color:#444444;text-align:left;-webkit-text-size-adjust:100%;text-size-adjust:100%;}
#cookie_hinweis div,#cookie_hinweis span,#cookie_hinweis a,#cookie_hinweis button{font-family:inherit;font-size:inherit;line-height:inherit;}
#cookie_hinweis .cookie_inhalt{max-width:80em;margin:0 auto;padding:0.9em 1.5em;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;}
#cookie_hinweis .cookie_text{flex:1 1 30em;margin:0.25em 1.5em 0.25em 0;}
#cookie_hinweis .cookie_titel{display:block;color:#73ACE1;font-family:Georgia,serif;font-style:italic;font-weight:bold;font-size:1.5em;}
#cookie_hinweis .cookie_aktionen{margin:0.25em 0;white-space:nowrap;}
#cookie_hinweis a.cookie_link{color:#73ACE1;font-weight:bold;text-decoration:underline;margin-right:1.5em;}
#cookie_hinweis a.cookie_link:hover{color:#FF9900;}
#cookie_hinweis button{border:0;margin:0;padding:0.5em 1.2em;}
@media print{#cookie_hinweis{display:none !important;}}
</style>
<div id="cookie_hinweis" role="region" aria-label="Cookie-Hinweis">
	<div class="cookie_inhalt">
		<div class="cookie_text">
			<span class="cookie_titel">Cookie-Hinweis</span>
			Diese Website verwendet Cookies, auch von Drittanbietern wie Google (Statistik, Werbung). Wie Sie Cookies ablehnen oder l&ouml;schen k&ouml;nnen, steht in unserer Cookie-Richtlinie.
		</div>
		<div class="cookie_aktionen">
			<a class="cookie_link" href="<?php echo htmlspecialchars($cookie_page_url, ENT_QUOTES, 'UTF-8'); ?>">Zur Cookie-Richtlinie</a>
			<button type="button" class="button" id="cookie_hinweis_ok">Verstanden</button>
		</div>
	</div>
</div>
<script type="text/javascript">
(function () {
	var key = 'el_cookie_hinweis';
	var box = document.getElementById('cookie_hinweis');
	try { if (window.localStorage.getItem(key)) { return; } } catch (e) {}

	// The magazine has no viewport meta tag, so phones lay it out about 1000px wide and
	// zoom out. The banner's sizes are in em and scale up by the same factor to stay readable.
	function fit() {
		var factor = 1;
		if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) {
			var landscape = window.matchMedia('(orientation: landscape)').matches;
			var screenWidth = landscape ? Math.max(screen.width, screen.height) : Math.min(screen.width, screen.height);
			var layoutWidth = Math.max(document.documentElement.clientWidth, document.documentElement.scrollWidth);
			factor = Math.min(3, Math.max(1, layoutWidth / screenWidth));
		}
		box.style.fontSize = ((factor > 1.5 ? 11.5 : 12) * factor) + 'px';
		document.body.style.paddingBottom = box.offsetHeight + 'px';
	}

	box.style.display = 'block';
	fit();
	window.addEventListener('resize', fit);
	window.addEventListener('load', fit);

	document.getElementById('cookie_hinweis_ok').onclick = function () {
		try { window.localStorage.setItem(key, '1'); } catch (e) {}
		window.removeEventListener('resize', fit);
		window.removeEventListener('load', fit);
		box.style.display = 'none';
		document.body.style.paddingBottom = '';
	};
})();
</script>
<?php } ?>
