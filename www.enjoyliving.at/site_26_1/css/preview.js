(function () {
	var toggle = document.getElementById("el-menu-toggle");
	var nav = document.getElementById("menu");
	if (toggle && nav) {
		toggle.addEventListener("click", function () {
			var open = nav.classList.toggle("is-open");
			toggle.setAttribute("aria-expanded", open ? "true" : "false");
		});
	}

	function previewHref(href) {
		if (!href) return href;
		if (href.charAt(0) === "#" || href.indexOf("mailto:") === 0 || href.indexOf("javascript:") === 0) return href;
		var url;
		try { url = new URL(href, window.location.origin); } catch (e) { return href; }
		if (url.origin !== window.location.origin) return href;
		if (url.pathname.indexOf("/vorschau/") === 0 || url.pathname === "/vorschau") return href;
		if (url.pathname.indexOf("/site_") === 0 || url.pathname.indexOf("/Connections/") === 0) return href;
		url.pathname = "/vorschau" + (url.pathname.charAt(0) === "/" ? url.pathname : "/" + url.pathname);
		return url.pathname + url.search + url.hash;
	}

	document.querySelectorAll("a[href]").forEach(function (link) {
		link.setAttribute("href", previewHref(link.getAttribute("href")));
	});

	var body = document.querySelector(".el-main .artikeltext, .el-main .content_v1_elements p, .el-main .content_v1 p");
	if (body && body.textContent.trim().length > 40) {
		body.classList.add("el-dropcap");
	}

	document.querySelectorAll(".el-preview form").forEach(function (form) {
		form.addEventListener("submit", function (event) {
			event.preventDefault();
		});
	});
})();
