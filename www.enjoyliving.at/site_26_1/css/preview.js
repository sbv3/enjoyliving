(function () {
	var toggle = document.getElementById("el-menu-toggle");
	var nav = document.getElementById("menu");
	var channelList = document.getElementById("el-channel-list");
	var toggleHome = toggle ? toggle.parentNode : null;
	var toggleNext = toggle ? toggle.nextSibling : null;
	var toggleSlot = null;
	function placeWideToggle(open) {
		if (!toggle || !channelList || !toggleHome) return;
		var wide = window.innerWidth > 1350;
		if (open && wide) {
			if (!toggleSlot) {
				toggleSlot = document.createElement("span");
				toggleSlot.className = "el-menu-toggle-slot";
				toggleSlot.setAttribute("aria-hidden", "true");
			}
			if (toggleSlot.parentNode !== toggleHome) toggleHome.insertBefore(toggleSlot, toggleNext);
			if (toggle.parentNode !== channelList) channelList.insertBefore(toggle, channelList.firstChild);
			return;
		}
		if (toggleSlot && toggleSlot.parentNode) toggleSlot.parentNode.removeChild(toggleSlot);
		if (toggle.parentNode !== toggleHome) toggleHome.insertBefore(toggle, toggleNext);
	}
	function setMenuOpen(open) {
		if (!toggle || !nav) return;
		nav.classList.toggle("is-open", open);
		document.body.classList.toggle("el-menu-open", open);
		toggle.setAttribute("aria-expanded", open ? "true" : "false");
		placeWideToggle(open);
		updateHeaderRadius();
	}
	function placeMenu() {
		if (!nav || !channelList) return;
		var actions = document.querySelector(".el-header-actions");
		if (channelList.parentNode !== document.body) document.body.appendChild(channelList);
		if (actions && actions.parentNode !== channelList) channelList.insertBefore(actions, channelList.firstChild);
	}
	if (toggle && nav) {
		placeMenu();
		toggle.addEventListener("click", function () {
			setMenuOpen(!nav.classList.contains("is-open"));
		});
		window.addEventListener("resize", function () {
			placeMenu();
			placeWideToggle(document.body.classList.contains("el-menu-open"));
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

	document.querySelectorAll(".el-main a.teasertext").forEach(function (link) {
		if (link.textContent.replace(/\s+/g, " ").trim().indexOf("Artikel lesen") !== -1) {
			link.classList.add("el-readmore");
		}
	});

	var paragraphs = document.querySelectorAll(".el-main .content_v1 p");
	for (var i = 0; i < paragraphs.length; i++) {
		var paragraph = paragraphs[i];
		var text = paragraph.textContent.trim();
		var strong = paragraph.querySelector("strong");
		var headingLike = text.length < 90 || (strong && strong.textContent.trim().length >= text.length * 0.7);
		if (!headingLike && text.length > 40) {
			paragraph.classList.add("el-dropcap");
			break;
		}
	}

	document.querySelectorAll(".el-preview form").forEach(function (form) {
		form.addEventListener("submit", function (event) {
			if (form.id === "el-search" && form.getAttribute("method") === "get") return;
			event.preventDefault();
		});
	});

	var searchForm = document.getElementById("el-search");
	var searchToggle = document.getElementById("el-search-toggle");
	var searchField = document.getElementById("el-search-field");
	var header = document.querySelector(".el-header");
	function syncWideMenu() {
		if (!header) return;
		if (window.innerWidth <= 1350) {
			document.documentElement.style.removeProperty("--el-bar-left");
			document.documentElement.style.removeProperty("--el-bar-bottom");
			return;
		}
		var rect = header.getBoundingClientRect();
		document.documentElement.style.setProperty("--el-bar-left", rect.left + "px");
		document.documentElement.style.setProperty("--el-bar-bottom", rect.bottom + "px");
	}
	function updateHeaderRadius() {
		if (!header) return;
		var menuOpen = document.body.classList.contains("el-menu-open");
		if (menuOpen && window.innerWidth <= 1350) {
			header.style.borderRadius = "0 0 7px 0";
			return;
		}
		header.style.borderRadius = "0 0 7px 7px";
		syncWideMenu();
	}
	updateHeaderRadius();
	window.addEventListener("scroll", updateHeaderRadius, { passive: true });
	window.addEventListener("resize", updateHeaderRadius);
	function setSearchOpen(open) {
		searchForm.classList.toggle("is-open", open);
		searchToggle.setAttribute("aria-expanded", open ? "true" : "false");
		if (header) header.classList.toggle("is-search-open", open);
		if (!open) {
			searchField.style.width = "";
			var closedActions = document.querySelector(".el-header-actions");
			if (closedActions) closedActions.classList.remove("is-search-tight");
		}
		if (open) {
			fitSearchField();
			searchField.focus();
		}
	}
	function fitPhoneSearch() {
		var actions = document.querySelector(".el-header-actions");
		if (!actions) return;
		actions.classList.remove("is-search-tight");
		searchField.style.width = "";
		var rowWidth = actions.clientWidth;
		var toggleWidth = searchToggle.getBoundingClientRect().width;
		var iconWidth = 0;
		actions.querySelectorAll(".el-icon-btn").forEach(function (icon) {
			iconWidth += icon.getBoundingClientRect().width;
		});
		var desired = Math.min(148, Math.round(window.innerWidth * 0.38));
		var needed = toggleWidth + desired + iconWidth + 18;
		if (needed > rowWidth) {
			actions.classList.add("is-search-tight");
			searchField.style.width = Math.max(72, Math.floor(rowWidth - toggleWidth - 12)) + "px";
			return;
		}
		searchField.style.width = desired + "px";
	}
	function fitSearchField() {
		if (!searchForm.classList.contains("is-open")) {
			var idleActions = document.querySelector(".el-header-actions");
			if (idleActions) idleActions.classList.remove("is-search-tight");
			return;
		}
		fitPhoneSearch();
	}
	if (searchForm && searchToggle && searchField) {
		searchToggle.addEventListener("click", function () {
			setSearchOpen(!searchForm.classList.contains("is-open"));
		});
		searchForm.addEventListener("submit", function (event) {
			if (!searchForm.classList.contains("is-open") || !searchField.value.trim()) {
				event.preventDefault();
				setSearchOpen(true);
			}
		});
		window.addEventListener("resize", fitSearchField);
	}

	var shareBtn = document.getElementById("el-share-btn");
	var shareStatus = document.getElementById("el-share-status");
	if (shareBtn) {
		shareBtn.addEventListener("click", function () {
			var shareUrl = window.location.href;
			var shareData = { title: document.title, url: shareUrl };
			function fallbackShare() {
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(shareUrl).then(function () {
						if (shareStatus) {
							shareStatus.hidden = false;
							setTimeout(function () { shareStatus.hidden = true; }, 1800);
						}
					}).catch(function () {
						window.prompt("Link zum Teilen", shareUrl);
					});
					return;
				}
				window.prompt("Link zum Teilen", shareUrl);
			}
			if (navigator.share) {
				navigator.share(shareData).catch(function (error) {
					if (error && error.name === "AbortError") return;
					fallbackShare();
				});
				return;
			}
			fallbackShare();
		});
	}

	document.querySelectorAll(".el-main .content_v1_elements").forEach(function (block) {
		if (!block.querySelector('img[src*="footer_img"]')) return;
		block.querySelectorAll("br").forEach(function (br) {
			br.style.display = "none";
		});
	});

	document.querySelectorAll(".el-main .titel").forEach(function (title) {
		var block = title.closest(".content_v1") || title.parentElement;
		if (!block) return;
		block.querySelectorAll("h1").forEach(function (heading) {
			heading.hidden = true;
		});
	});
})();
