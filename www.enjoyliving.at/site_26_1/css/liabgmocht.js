(function () {
	document.querySelectorAll("[data-shop-thumb]").forEach(function (thumb) {
		thumb.addEventListener("click", function () {
			var main = document.getElementById("shop-gallery-main");
			if (main) main.src = thumb.getAttribute("data-shop-thumb");
			document.querySelectorAll("[data-shop-thumb]").forEach(function (other) {
				other.classList.toggle("is-active", other === thumb);
			});
		});
	});

	var toggle = document.getElementById("el-menu-toggle");
	var nav = document.getElementById("menu");
	var closeBtn = document.getElementById("liab-menu-close");
	var backdrop = document.getElementById("liab-backdrop");
	function setMenu(open) {
		if (!nav) return;
		nav.classList.toggle("is-open", open);
		document.body.classList.toggle("liab-menu-open", open);
		if (toggle) toggle.setAttribute("aria-expanded", open ? "true" : "false");
		if (backdrop) backdrop.hidden = !open;
	}
	if (toggle) toggle.addEventListener("click", function () { setMenu(!nav.classList.contains("is-open")); });
	if (closeBtn) closeBtn.addEventListener("click", function () { setMenu(false); });
	if (backdrop) backdrop.addEventListener("click", function () { setMenu(false); });

	var searchToggle = document.getElementById("liab-search-toggle");
	var searchDesktop = document.getElementById("liab-search-desktop");
	if (searchToggle && searchDesktop) {
		searchToggle.addEventListener("click", function () {
			searchDesktop.hidden = !searchDesktop.hidden;
			if (!searchDesktop.hidden) {
				var input = searchDesktop.querySelector("input");
				if (input) input.focus();
			}
		});
	}

	document.querySelectorAll(".liab-foot-toggle").forEach(function (button) {
		button.addEventListener("click", function () {
			var col = button.parentNode;
			var open = col.classList.toggle("is-open");
			var mark = button.querySelector("span");
			if (mark) mark.textContent = open ? "−" : "+";
		});
	});

	document.querySelectorAll(".shop-table select").forEach(function (select) {
		select.addEventListener("change", function () {
			if (select.form) select.form.submit();
		});
	});

	var checkoutSwitch = document.getElementById("liab-checkout-switch");
	if (checkoutSwitch) {
		checkoutSwitch.addEventListener("change", function () {
			document.body.classList.toggle("liab-show-guest", checkoutSwitch.value === "guest");
			document.body.classList.toggle("liab-show-login", checkoutSwitch.value === "login");
		});
	}
})();
