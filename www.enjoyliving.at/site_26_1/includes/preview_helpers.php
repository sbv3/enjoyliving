<?php
if (!function_exists('el_preview_href')) {
	function el_preview_href($url) {
		if (!is_string($url) || $url === '') {
			return $url;
		}
		if (preg_match('#^(https?:)?//#i', $url) || strpos($url, 'mailto:') === 0 || strpos($url, 'javascript:') === 0 || (isset($url[0]) && $url[0] === '#')) {
			return $url;
		}
		if ($url[0] !== '/') {
			$url = '/' . $url;
		}
		if (strpos($url, '/vorschau/') === 0 || $url === '/vorschau' || $url === '/vorschau/') {
			return $url;
		}
		if (strpos($url, '/site_') === 0 || strpos($url, '/Connections/') === 0) {
			return $url;
		}
		return '/vorschau' . $url;
	}
}

if (!function_exists('el_preview_active_site_menu_links')) {
	function el_preview_active_site_menu_links($site_id, $kinds) {
		$site_id = (int)$site_id;
		$allowed = array('kopf' => true, 'fuss' => true, 'cookie' => true);
		$kind_sql = array();
		if (!is_array($kinds)) {
			$kinds = array($kinds);
		}
		foreach ($kinds as $kind) {
			if (isset($allowed[$kind])) {
				$kind_sql[] = "'" . $kind . "'";
			}
		}
		$links = array();
		if ($site_id <= 0 || count($kind_sql) === 0) {
			return $links;
		}
		$query = mysql_query(
			"select site_menu_ids.menu_id from site_menu_ids, menu_hierarchy where site_menu_ids.site_id=$site_id and site_menu_ids.kopf_fuss in (" . implode(',', $kind_sql) . ") and menu_hierarchy.site_id=site_menu_ids.site_id and menu_hierarchy.menu_id=site_menu_ids.menu_id and menu_hierarchy.active='A' order by site_menu_ids.id"
		);
		if (!$query) {
			return $links;
		}
		while ($row = mysql_fetch_assoc($query)) {
			$menu_id = isset($row['menu_id']) ? (int)$row['menu_id'] : 0;
			if ($menu_id <= 0) {
				continue;
			}
			$label = find_description($menu_id);
			$href = find_googleurl($menu_id);
			if ($label === '' || $label === null || $href === '' || $href === null) {
				continue;
			}
			$links[] = array(
				'menu_id' => $menu_id,
				'label' => $label,
				'href' => el_preview_href($href),
			);
		}
		return $links;
	}
}

if (!function_exists('el_preview_split_subpage')) {
	function el_preview_split_subpage($googleurl) {
		$result = array('googleurl' => $googleurl, 'subpage' => '', 'getcode' => '');
		if (!is_string($googleurl) || $googleurl === '') {
			return $result;
		}
		if (preg_match('#^(.+\.html)/([0-9]+)(?:,([0-9]+))?/?$#', $googleurl, $match)) {
			$result['googleurl'] = $match[1];
			$result['subpage'] = $match[2];
			if (isset($match[3])) {
				$result['getcode'] = $match[3];
			}
		}
		return $result;
	}
}

if (!function_exists('el_preview_child_links')) {
	function el_preview_child_links($menu_id) {
		$children = menu_select($menu_id, 'down', '1', '1', '1', '1');
		if (!is_array($children) || !isset($children['id']) || count($children['id']) === 0) {
			return '';
		}
		$parts = array();
		$count = count($children['id']);
		for ($i = 0; $i < $count; $i++) {
			if (!isset($children['googleurl'][$i], $children['description'][$i])) {
				continue;
			}
			$parts[] = '<a class="submenu" href="' . htmlspecialchars(el_preview_href($children['googleurl'][$i]), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($children['description'][$i], ENT_QUOTES, 'UTF-8') . '</a>';
		}
		$html = '';
		$last = count($parts) - 1;
		for ($i = 0; $i <= $last; $i++) {
			if ($i < $last) {
				$html .= '<span class="el-subnav-item">' . $parts[$i] . '<span class="el-subnav-sep" aria-hidden="true">|</span></span>';
			} else {
				$html .= $parts[$i];
			}
		}
		return $html;
	}
}

if (!function_exists('el_preview_is_article')) {
	function el_preview_is_article($menu_id) {
		global $site_id;
		$menu_id = (int)$menu_id;
		$site_id = (int)$site_id;
		if ($menu_id <= 0 || $site_id <= 0 || !function_exists('mysql_query')) {
			return false;
		}
		$query = mysql_query("select display from menu_hierarchy where menu_id=$menu_id and site_id=$site_id limit 1");
		if (!$query) {
			return false;
		}
		$row = mysql_fetch_assoc($query);
		// display 0 marks a magazine article. Menu pages, including sections, stay in the trail.
		return $row && isset($row['display']) && (int)$row['display'] === 0;
	}
}

if (!function_exists('el_preview_breadcrumbs')) {
	function el_preview_breadcrumbs($menu_id, $home_menu_id) {
		$ids = array();
		$current = (int)$menu_id;
		$guard = 0;
		while ($current > 0 && $current !== (int)$home_menu_id && $guard < 12) {
			$ids[] = $current;
			$current = (int)find_parent($current);
			$guard++;
		}
		$ids = array_reverse($ids);
		$html = '';
		$hide_article = el_preview_is_article($menu_id);
		foreach ($ids as $id) {
			if ($hide_article && (int)$id === (int)$menu_id) {
				continue;
			}
			$label = find_description($id);
			$href = find_googleurl($id);
			if ($label === '' || $label === null) {
				continue;
			}
			if ($html !== '') {
				$html .= '<span class="el-crumb-sep">|</span>';
			}
			if ((int)$id === (int)$menu_id) {
				$html .= '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
			} else {
				$html .= '<a href="' . htmlspecialchars(el_preview_href($href), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>';
			}
		}
		return $html;
	}
}

if (!function_exists('el_preview_windows1252_bytes')) {
	function el_preview_windows1252_bytes($text) {
		if (function_exists('iconv')) {
			$bytes = @iconv('UTF-8', 'Windows-1252', $text);
			if ($bytes !== false) {
				return $bytes;
			}
		}
		if (function_exists('mb_convert_encoding')) {
			$bytes = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
			if (is_string($bytes) && $bytes !== '') {
				return $bytes;
			}
		}
		return false;
	}
}

if (!function_exists('el_preview_mojibake_bytes')) {
	function el_preview_mojibake_bytes($text) {
		$latin1 = @iconv('UTF-8', 'ISO-8859-1', $text);
		if ($latin1 !== false) {
			return $latin1;
		}
		return el_preview_windows1252_bytes($text);
	}
}

if (!function_exists('el_preview_repair_mojibake')) {
	function el_preview_repair_mojibake($html) {
		if (!is_string($html) || $html === '' || !preg_match('/Ã|Â|â/u', $html)) {
			return $html;
		}
		$length = function_exists('mb_strlen') ? mb_strlen($html, 'UTF-8') : strlen($html);
		$out = '';
		$i = 0;
		while ($i < $length) {
			$ch = function_exists('mb_substr') ? mb_substr($html, $i, 1, 'UTF-8') : $html[$i];
			if ($ch === 'Ã' || $ch === 'Â' || $ch === 'â') {
				$j = $i + 1;
				while ($j < $length) {
					$next = mb_substr($html, $j, 1, 'UTF-8');
					$next_ord = function_exists('mb_ord') ? mb_ord($next, 'UTF-8') : null;
					if ($next_ord !== null && $next_ord < 128) {
						break;
					}
					if (el_preview_mojibake_bytes($next) === false) {
						break;
					}
					$j++;
				}
				$chunk = mb_substr($html, $i, $j - $i, 'UTF-8');
				$bytes = el_preview_mojibake_bytes($chunk);
				if (is_string($bytes) && $bytes !== '' && preg_match('//u', $bytes) && (!function_exists('mb_check_encoding') || mb_check_encoding($bytes, 'UTF-8'))) {
					$out .= $bytes;
					$i = $j;
					continue;
				}
			}
			$out .= $ch;
			$i++;
		}
		return $out;
	}
}

if (!function_exists('el_preview_to_utf8')) {
	function el_preview_to_utf8($html) {
		if (!is_string($html) || $html === '') {
			return $html;
		}
		$is_utf8 = (function_exists('mb_check_encoding') && mb_check_encoding($html, 'UTF-8')) || @preg_match('//u', $html);
		if (!$is_utf8) {
			if (function_exists('mb_convert_encoding')) {
				$html = mb_convert_encoding($html, 'UTF-8', 'ISO-8859-1');
			} elseif (function_exists('iconv')) {
				$converted = @iconv('ISO-8859-1', 'UTF-8//TRANSLIT', $html);
				if ($converted !== false) {
					$html = $converted;
				}
			}
		}
		return el_preview_repair_mojibake($html);
	}
}

if (!function_exists('el_preview_seitencontent_has_content')) {
	function el_preview_seitencontent_has_content($html) {
		if (!is_string($html) || trim($html) === '') {
			return false;
		}
		$probe = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
		$probe = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $probe);
		if (!is_string($probe)) {
			return false;
		}
		if (preg_match('/<(img|iframe|form|input|select|textarea|video|audio|svg|canvas|object|embed)\b/i', $probe)) {
			return true;
		}
		$text = html_entity_decode(strip_tags($probe), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$text = str_replace("\xc2\xa0", '', $text);
		$text = preg_replace('/\s+/u', '', $text);
		return is_string($text) && $text !== '';
	}
}
