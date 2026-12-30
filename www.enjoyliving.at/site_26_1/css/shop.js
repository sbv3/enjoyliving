(function () {
	var carousel = document.querySelector("[data-shop-carousel]");
	if (carousel) {
		var slides = carousel.querySelectorAll(".shop-carousel-slide");
		var index = 0;
		function show(next) {
			if (!slides.length) return;
			slides[index].classList.remove("is-active");
			index = (next + slides.length) % slides.length;
			slides[index].classList.add("is-active");
		}
		var prev = carousel.querySelector(".shop-carousel-prev");
		var next = carousel.querySelector(".shop-carousel-next");
		if (prev) prev.addEventListener("click", function () { show(index - 1); });
		if (next) next.addEventListener("click", function () { show(index + 1); });
	}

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
	if (toggle && nav) {
		toggle.addEventListener("click", function () {
			var open = nav.classList.toggle("is-open");
			toggle.setAttribute("aria-expanded", open ? "true" : "false");
		});
	}
})();
