<?php
require_once __DIR__ . '/shop_helpers.php';
$store = shop_store();
$articles = isset($store['articles']) && is_array($store['articles']) ? $store['articles'] : array();
$slug = isset($GLOBALS['el_liab_article']) ? (string)$GLOBALS['el_liab_article'] : '';
$img = '/site_26_1/shop_media/liabgmocht/';

function liab_article_cover($article) {
	if (empty($article['images']) || !is_array($article['images'])) {
		return '';
	}
	foreach ($article['images'] as $image) {
		$file = isset($image['file']) ? (string)$image['file'] : '';
		if ($file === '' || stripos($file, 'logo') !== false || stripos($file, 'icon') !== false || stripos($file, 'favicon') !== false) {
			continue;
		}
		return $file;
	}
	return '';
}

function liab_article_date($article) {
	$raw = isset($article['date']) ? (string)$article['date'] : '';
	if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $match)) {
		return $match[3] . '.' . $match[2] . '.' . substr($match[1], 2) . ' 08:00';
	}
	return $raw;
}

$order = array(
	'blumen-zum-valentinstag',
	'die-schoensten-liebeslieder',
	'aphrodisierendes-valentinsmenue',
	'valentinstag-tag-der-verliebten',
	'verfuehrerische-kulinarik-die-lustmacher-aus-der-kueche',
	'der-granatapfel-das-kleine-rote-kraftpaket',
	'die-gewuerznelke-hocharomatisch-und-wirksam',
	'safran-der-koenig-unter-den-gewuerzen',
	'zimt-ist-nicht-nur-zum-wuerzen-da',
	'kardamom-zitronig-pfeffrige-aromabombe',
	'der-richtige-tonic-fuer-ihren-gin',
);
usort($articles, function ($a, $b) use ($order) {
	$left = array_search($a['slug'], $order, true);
	$right = array_search($b['slug'], $order, true);
	$left = $left === false ? 100 : $left;
	$right = $right === false ? 100 : $right;
	return $left <=> $right;
});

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
	$cover = liab_article_cover($article);
	$tags = array('Valentinstag', 'valentin', 'liebe', '14.februar', 'blumen');
	if ($article['slug'] !== 'blumen-zum-valentinstag') {
		$tags = array('Magazin', 'Liabgmocht');
	}
	?>
	<article class="liab-article">
		<h1><?php echo shop_h($article['title']); ?></h1>
		<p class="liab-article-meta">
			<span><?php echo shop_h(liab_article_date($article)); ?></span>
			<span>0 Kommentare</span>
		</p>
		<?php if ($cover) { ?>
			<img class="liab-article-cover" src="<?php echo shop_h($img . $cover); ?>" alt="" />
		<?php } ?>
		<div class="liab-content-text">
			<?php
			$text = isset($article['text']) ? (string)$article['text'] : '';
			$cut = preg_split('/\n\s*Tags:|\n\s*Kommentar schreiben/u', $text);
			$text = trim($cut[0]);
			foreach (preg_split("/\n{2,}/", $text) as $para) {
				$para = trim($para);
				if ($para === '') {
					continue;
				}
				echo '<p>' . shop_h($para) . '</p>';
			}
			?>
		</div>
		<div class="liab-article-foot">
			<p class="liab-tags"><strong>Tags:</strong> <?php foreach ($tags as $tag) { echo '<span>' . shop_h($tag) . '</span>'; } ?></p>
			<p class="liab-share"><span class="tw">t</span><span class="fb">f</span></p>
		</div>
		<p class="liab-comment"><a class="shop-btn" href="#kommentar">Kommentar schreiben ›</a></p>
	</article>
	<?php
	return;
}
?>
<section class="liab-magazin">
	<h1>Neuigkeiten und Aktuelles</h1>
	<div class="liab-mag-grid">
		<?php foreach ($articles as $article) {
			$cover = liab_article_cover($article);
			$href = shop_href('/magazin/' . $article['slug'] . '.html');
			?>
			<article class="liab-mag-card">
				<?php if ($cover) { ?>
					<a href="<?php echo shop_h($href); ?>">
						<img src="<?php echo shop_h($img . $cover); ?>" alt="" />
					</a>
				<?php } ?>
				<div class="liab-mag-body">
					<h2><a href="<?php echo shop_h($href); ?>"><?php echo shop_h($article['title']); ?></a></h2>
					<p class="liab-mag-date"><?php echo shop_h(liab_article_date($article)); ?></p>
					<p><?php
						$teaser = isset($article['teaser']) ? trim((string)$article['teaser']) : '';
						if (function_exists('mb_strlen') && mb_strlen($teaser) > 150) {
							$teaser = rtrim(mb_substr($teaser, 0, 147)) . '...';
						} elseif (strlen($teaser) > 150) {
							$teaser = rtrim(substr($teaser, 0, 147)) . '...';
						}
						echo shop_h($teaser);
					?></p>
					<p><a class="liab-readmore" href="<?php echo shop_h($href); ?>">Hier weiterlesen ›</a></p>
				</div>
			</article>
		<?php } ?>
	</div>
</section>
