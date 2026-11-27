/* Uvasara Studio Tema: perilaku dasar untuk tema mode HTML (buka sampul, musik, hitung mundur, animasi muncul, salin). */
(function () {
	'use strict';
	var d = document, h = d.documentElement;
	function audio() { return d.querySelector('[data-uvs-audio]'); }
	function play(a) { var p = a.play(); if (p && p.catch) { p.catch(function () {}); } h.classList.add('uvs-musik-on'); }

	if (/[?&]skip=1/.test(location.search)) { h.classList.add('uvs-terbuka'); }

	d.addEventListener('click', function (e) {
		var buka = e.target.closest('[data-uvs-buka]');
		if (buka) {
			h.classList.add('uvs-terbuka');
			var a = audio();
			if (a) { play(a); }
			var isi = d.querySelector('[data-uvs-isi]');
			if (isi) { setTimeout(function () { isi.scrollIntoView({ behavior: 'smooth' }); }, 60); }
			return;
		}
		var m = e.target.closest('[data-uvs-musik]');
		if (m) {
			var au = audio();
			if (!au) { return; }
			if (au.paused) { play(au); } else { au.pause(); h.classList.remove('uvs-musik-on'); }
			return;
		}
		var s = e.target.closest('[data-uvs-salin]');
		if (s && navigator.clipboard) {
			navigator.clipboard.writeText(s.getAttribute('data-uvs-salin')).then(function () {
				var old = s.textContent; s.textContent = 'Tersalin'; setTimeout(function () { s.textContent = old; }, 1600);
			});
		}
	});

	Array.prototype.forEach.call(d.querySelectorAll('[data-uvs-countdown]'), function (el) {
		var target = Date.parse(el.getAttribute('data-uvs-countdown'));
		if (isNaN(target)) { return; }
		var units = [['d', 86400], ['h', 3600], ['m', 60], ['s', 1]];
		function tick() {
			var left = Math.max(0, Math.floor((target - Date.now()) / 1000));
			units.forEach(function (u) {
				var v = Math.floor(left / u[1]); left -= v * u[1];
				var n = el.querySelector('[data-' + u[0] + ']');
				if (n) { n.textContent = v < 10 ? '0' + v : String(v); }
			});
			el.classList.toggle('is-lewat', target <= Date.now());
		}
		tick(); setInterval(tick, 1000);
	});

	var items = d.querySelectorAll('[data-uvs-reveal]');
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (es) {
			es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
		}, { threshold: 0.15 });
		Array.prototype.forEach.call(items, function (el) { io.observe(el); });
	} else {
		Array.prototype.forEach.call(items, function (el) { el.classList.add('is-in'); });
	}
})();
