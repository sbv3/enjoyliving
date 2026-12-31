<?php
require_once __DIR__ . '/shop_helpers.php';
$store = shop_store();
$articles = isset($store['articles']) && is_array($store['articles']) ? $store['articles'] : array();
$slug = isset($GLOBALS['el_liab_article']) ? (string)$GLOBALS['el_liab_article'] : '';
$img = '/site_26_1/shop_media/liabgmocht/';
if ($slug !== '') {
	$article = null;
	foreach ($articles as $candidate) {
		if ($candidate['slug'] === $slug) {
			$article = $candidate;
			break;
		}
	}
	if (!$article) {
		echo '<p class="shop-empty">Dieser Beitrag wurde nicht gefunden.</p>';
		return;
	}
	?>
	<article class="liab-article">
		<p class="liab-kicker">Magazin</p>
		<h1><?php echo shop_h($article['title']); ?></h1>
		<p class="liab-meta"><?php echo shop_h(trim(($article['date'] ?? '') . ' ' . ($article['author'] ?? ''))); ?></p>
		<?php if (!empty($article['images'][0]['file'])) { ?>
			<img class="liab-article-cover" src="<?php echo shop_h($img . $article['images'][0]['file']); ?>" alt="" />
		<?php } ?>
		<div class="liab-content-text">
			<?php
			$text = isset($article['text']) ? (string)$article['text'] : '';
			foreach (preg_split("/\n{2,}/", $text) as $para) {
				$para = trim($para);
				if ($para === '') {
					continue;
				}
				echo '<p>' . shop_h($para) . '</p>';
			}
			?>
		</div>
		<p><a href="<?php echo shop_h(shop_href('/magazin.html')); ?>">Zurück zum Magazin</a></p>
	</article>
	<?php
	return;
}
?>
<section class="liab-magazin">
	<h1>Magazin</h1>
	<div class="liab-mag-grid">
		<?php foreach ($articles as $article) {
			$cover = !empty($article['images'][0]['file']) ? $img . $article['images'][0]['file'] : '';
			?>
			<article>
				<?php if ($cover) { ?>
					<a href="<?php echo shop_h(shop_href('/magazin/' . $article['slug'] . '.html')); ?>">
						<img src="<?php echo shop_h($cover); ?>" alt="" />
					</a>
				<?php } ?>
				<h2><a href="<?php echo shop_h(shop_href('/magazin/' . $article['slug'] . '.html')); ?>"><?php echo shop_h($article['title']); ?></a></h2>
				<p><?php echo shop_h(isset($article['teaser']) ? $article['teaser'] : ''); ?></p>
			</article>
		<?php } ?>
	</div>
</section>
