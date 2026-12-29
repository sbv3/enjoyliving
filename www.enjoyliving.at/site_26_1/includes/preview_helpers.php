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
		$html = '<a href="' . htmlspecialchars(el_preview_href('/home.html'), ENT_QUOTES, 'UTF-8') . '">Magazin</a>';
		foreach ($ids as $id) {
			$label = find_description($id);
			$href = find_googleurl($id);
			if ($label === '' || $label === null) {
				continue;
			}
			$html .= '<span class="el-crumb-sep">/</span>';
			if ((int)$id === (int)$menu_id) {
				$html .= '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
			} else {
				$html .= '<a href="' . htmlspecialchars(el_preview_href($href), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>';
			}
		}
		return $html;
	}
}
