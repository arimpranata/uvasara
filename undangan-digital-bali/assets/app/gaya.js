/* Interaksi gaya desain tambahan. Hanya menambah atribut data-* dan variabel CSS, tidak mengubah isi
   aplikasi undangan, sehingga aman dipakai bersama render React. */
(function () {
	'use strict';
	var h = document.documentElement;
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* Nama tamu dari ?kepada= / ?to= untuk tiket Boarding Pass. */
	try {
		var q = new URLSearchParams(location.search);
		var tamu = (q.get('kepada') || q.get('to') || '').replace(/["\\\n\r]/g, '').slice(0, 40);
		if (tamu) { h.style.setProperty('--udb-tamu', '"' + tamu.toUpperCase() + '"'); }
	} catch (e) {}

	function style() { return h.getAttribute('data-style') || ''; }

	/* Storybook: setiap bagian membuka seperti halaman buku saat digulir.
	   Diperiksa lewat posisi gulir (bukan hanya IntersectionObserver) dan selalu ada cadangan:
	   isi tidak pernah dibiarkan tersembunyi. */
	function check() {
		var vh = window.innerHeight || 800;
		Array.prototype.forEach.call(document.querySelectorAll('[data-gaya-hal="0"]'), function (el) {
			var r = el.getBoundingClientRect();
			if (r.top < vh * 0.9 && r.bottom > 0) { el.setAttribute('data-gaya-hal', '1'); }
		});
	}
	function pages() {
		if (style() !== 'storybook') { return; }
		Array.prototype.forEach.call(document.querySelectorAll('.udb-sec--light:not([data-gaya-hal])'), function (el) {
			el.setAttribute('data-gaya-hal', reduce ? '1' : '0');
			// Huruf awal besar hanya untuk paragraf cerita pertama (cukup panjang) di halaman ini.
			var ps = el.querySelectorAll('p');
			for (var i = 0; i < ps.length; i++) {
				if ((ps[i].textContent || '').trim().length > 70) { ps[i].setAttribute('data-gaya-inisial', ''); break; }
			}
		});
		check();
	}
	document.addEventListener('scroll', check, { passive: true, capture: true }); // Juga gulir di dalam wadah aplikasi.
	window.addEventListener('resize', check);
	function revealAll() { Array.prototype.forEach.call(document.querySelectorAll('[data-gaya-hal="0"]'), function (el) { el.setAttribute('data-gaya-hal', '1'); }); }
	document.addEventListener('visibilitychange', function () { if (document.hidden) { revealAll(); } });

	/* Doodle & Anime: tombol sedikit "meloncat" saat disentuh. */
	document.addEventListener('pointerdown', function (e) {
		var b = e.target.closest && e.target.closest('.udb-btn');
		if (!b || reduce || !/^(doodle|anime)$/.test(style()) || !b.animate) { return; }
		b.animate([{ transform: 'scale(1)' }, { transform: 'scale(.94) rotate(-2deg)' }, { transform: 'scale(1)' }], { duration: 260, easing: 'ease-out' });
	});

	/* Aplikasi undangan dirender setelah skrip ini; amati sampai bagian muncul. */
	var mo = new MutationObserver(function () { pages(); });
	mo.observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-style'] });
	setTimeout(function () { mo.disconnect(); }, 15000);
	setTimeout(check, 400);
	pages();
})();
