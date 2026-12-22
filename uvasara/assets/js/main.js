/* Uvasara — interaksi situs */
(function () {
	'use strict';

	var cfg = window.UVASARA || {};
	var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
	var store = {
		get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
		set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
	};

	/* Header berlatar saat digulir */
	var header = $('[data-header]');
	var onScroll = function () {
		if (header) header.classList.toggle('is-scrolled', window.scrollY > 8);
		var sticky = $('[data-sticky-cta]');
		if (sticky) sticky.classList.toggle('is-visible', window.scrollY > window.innerHeight * 0.8);
	};
	window.addEventListener('scroll', onScroll, { passive: true });
	onScroll();

	/* Menu ponsel */
	var toggle = $('[data-nav-toggle]');
	var nav = $('[data-nav]');
	if (toggle && nav) {
		var setOpen = function (open) {
			nav.classList.toggle('is-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			document.body.style.overflow = open ? 'hidden' : '';
		};
		toggle.addEventListener('click', function () { setOpen(!nav.classList.contains('is-open')); });
		nav.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
	}

	/* Hitung mundur promo */
	var promo = $('[data-promo]');
	if (promo && Number(cfg.promoEnd)) {
		var end = Number(cfg.promoEnd);
		var timer = $('[data-promo-timer]', promo);
		var pad = function (n) { return (n < 10 ? '0' : '') + n; };
		var tick = function () {
			var left = Math.max(0, Math.floor((end - Date.now()) / 1000));
			if (!left) { promo.hidden = true; return; }
			var d = Math.floor(left / 86400), h = Math.floor(left % 86400 / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
			timer.textContent = (d ? d + ' hari ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s);
		};
		tick();
		setInterval(tick, 1000);
	}

	/* Muncul perlahan saat terlihat */
	var reveals = $$('.reveal');
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
			});
		}, { rootMargin: '0px 0px -8% 0px' });
		reveals.forEach(function (el) { io.observe(el); });
	} else {
		reveals.forEach(function (el) { el.classList.add('is-in'); });
	}

	/* Angka statistik naik */
	var counters = $$('[data-count]');
	var animateCount = function (el) {
		var raw = el.getAttribute('data-count');
		var m = raw.match(/^([\d.,]+)(.*)$/);
		if (!m) return;
		var target = Number(m[1].replace(/\./g, '').replace(',', '.'));
		var suffix = m[2];
		var useDots = m[1].indexOf('.') > -1;
		var start = performance.now(), dur = 1600;
		var step = function (now) {
			var p = Math.min(1, (now - start) / dur);
			var v = Math.round(target * (1 - Math.pow(1 - p, 3)));
			el.textContent = (useDots ? v.toLocaleString('id-ID') : v) + suffix;
			if (p < 1) requestAnimationFrame(step); else el.textContent = raw;
		};
		requestAnimationFrame(step);
	};
	if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		var co = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) { animateCount(en.target); co.unobserve(en.target); }
			});
		}, { threshold: 0.6 });
		counters.forEach(function (el) { co.observe(el); });
	}

	/* Slider geser */
	$$('[data-slide]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var slider = btn.closest('section').querySelector('[data-slider]');
			if (!slider || !slider.firstElementChild) return;
			var w = slider.firstElementChild.getBoundingClientRect().width + 20;
			slider.scrollBy({ left: w * Number(btn.getAttribute('data-slide')), behavior: 'smooth' });
		});
	});

	/* Modal video */
	$$('[data-video]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var modal = document.createElement('div');
			modal.className = 'modal';
			modal.setAttribute('role', 'dialog');
			modal.setAttribute('aria-modal', 'true');
			modal.innerHTML = '<button class="icon-btn icon-btn--glass" type="button" aria-label="Tutup"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button><div class="modal__frame"><iframe allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen title="Video"></iframe></div>';
			$('iframe', modal).src = btn.getAttribute('data-video');
			var close = function () { modal.remove(); document.removeEventListener('keydown', onKey); btn.focus(); };
			var onKey = function (e) { if (e.key === 'Escape') close(); };
			modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('button')) close(); });
			document.addEventListener('keydown', onKey);
			document.body.appendChild(modal);
			$('button', modal).focus();
		});
	});

	/* Persetujuan cookie + analitik */
	var KEY = 'uvasara_consent';
	var loadAnalytics = function () {
		if (!cfg.gaId || window.gtag) return;
		var s = document.createElement('script');
		s.async = true;
		s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.gaId);
		document.head.appendChild(s);
		window.dataLayer = window.dataLayer || [];
		window.gtag = function () { window.dataLayer.push(arguments); };
		window.gtag('js', new Date());
		window.gtag('config', cfg.gaId, { anonymize_ip: true });
	};
	var banner = $('[data-cookie]');
	var consent = store.get(KEY);
	if (consent === 'all') loadAnalytics();
	if (banner) {
		if (!consent) {
			// Di ponsel, beranda: tampilkan setelah pengunjung menggulir atau 8 detik, agar judul dan
			// tombol hero tetap terlihat di layar pertama. Analitik tetap tidak dimuat sebelum ada persetujuan.
			var small = window.matchMedia && window.matchMedia('(max-width: 520px)').matches;
			if (small && document.querySelector('[data-hero]')) {
				var shown = false, show = function () {
					if (shown) return; shown = true; banner.hidden = false;
					window.removeEventListener('scroll', onScroll);
				}, onScroll = function () { if (window.scrollY > 80) show(); };
				window.addEventListener('scroll', onScroll, { passive: true });
				setTimeout(show, 8000);
			} else {
				banner.hidden = false;
			}
		}
		$$('[data-cookie-choice]', banner).forEach(function (b) {
			b.addEventListener('click', function () {
				var v = b.getAttribute('data-cookie-choice');
				store.set(KEY, v);
				banner.hidden = true;
				if (v === 'all') loadAnalytics();
				document.dispatchEvent(new CustomEvent('uvasara:consent', { detail: v }));
			});
		});
		$$('[data-cookie-open], a[href$="#cookie"]').forEach(function (a) {
			a.addEventListener('click', function (e) { e.preventDefault(); banner.hidden = false; });
		});
	}
})();

/* Slider sederhana: geser dengan sentuhan/scroll, atau tombol ‹ › */
(function () {
	document.querySelectorAll('[data-slider]').forEach(function (box) {
		var track = box.querySelector('.uv-slider__track');
		if (!track) return;
		function step() { var it = track.querySelector('.uv-slider__item'); return it ? it.getBoundingClientRect().width + 18 : track.clientWidth * 0.8; }
		function update() {
			var max = track.scrollWidth - track.clientWidth - 2;
			var p = box.querySelector('[data-prev]'), n = box.querySelector('[data-next]');
			if (p) p.disabled = track.scrollLeft <= 2;
			if (n) n.disabled = track.scrollLeft >= max;
		}
		box.addEventListener('click', function (e) {
			if (e.target.closest('[data-prev]')) track.scrollBy({ left: -step(), behavior: 'smooth' });
			if (e.target.closest('[data-next]')) track.scrollBy({ left: step(), behavior: 'smooth' });
		});
		track.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', update);
		update();
	});
})();


/* Hero: paralaks lembut mengikuti kursor (hanya perangkat dengan mouse) */
(function () {
	var hero = document.querySelector('[data-hero]');
	var vis = hero && hero.querySelector('.hero__visual');
	if (!vis || !window.matchMedia('(hover: hover) and (pointer: fine)').matches || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
	var raf = 0;
	hero.addEventListener('pointermove', function (e) {
		var r = hero.getBoundingClientRect();
		var x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
		cancelAnimationFrame(raf);
		raf = requestAnimationFrame(function () { vis.style.setProperty('--px', x.toFixed(3)); vis.style.setProperty('--py', y.toFixed(3)); });
	});
	hero.addEventListener('pointerleave', function () { vis.style.setProperty('--px', 0); vis.style.setProperty('--py', 0); });
})();
