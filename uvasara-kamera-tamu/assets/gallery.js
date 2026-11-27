/* Kamera Tamu — galeri hidup di halaman undangan + QR */
(function () {
	'use strict';

	var cfg = window.UVK_GALERI || {};

	/* Pindahkan ke slot di dalam undangan (mis. di atas Salam Penutup) setelah aplikasinya dirender. */
	Array.prototype.forEach.call(document.querySelectorAll('[data-udb-slot]'), function (el) {
		var id = 'udb-slot-' + el.getAttribute('data-udb-slot');
		var place = function () {
			var slot = document.getElementById(id);
			if (!slot) return false;
			slot.appendChild(el);
			el.hidden = false;
			return true;
		};
		if (place()) return;
		var obs = new MutationObserver(function () { if (place()) obs.disconnect(); });
		obs.observe(document.body, { childList: true, subtree: true });
		// Versi undangan tanpa slot: tampilkan di tempat setelah 8 detik.
		setTimeout(function () { if (el.hidden) { obs.disconnect(); el.hidden = false; } }, 8000);
	});

	/* Tombol kamera terkunci: buka sendiri saat waktunya tiba (juga bila halaman tersaji dari cache). */
	var openIcon = '<svg class="uvk-cta__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>';
	function unlockCameras() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-uvk-open]'), function (btn) {
			var now = Date.now(), open = Number(btn.getAttribute('data-uvk-open')), close = Number(btn.getAttribute('data-uvk-close'));
			if (!open || now < open || (close && now > close)) return;
			var a = document.createElement('a');
			a.className = 'uvk-cta__btn';
			a.href = btn.getAttribute('data-uvk-href');
			a.innerHTML = openIcon;
			a.appendChild(document.createTextNode(' ' + btn.getAttribute('data-uvk-label')));
			var info = btn.getAttribute('aria-describedby') && document.getElementById(btn.getAttribute('aria-describedby'));
			if (info) info.remove();
			btn.replaceWith(a);
		});
	}
	unlockCameras();
	setInterval(unlockCameras, 15000);

	/* QR */
	Array.prototype.forEach.call(document.querySelectorAll('[data-uvk-qr]'), function (box) {
		if (!window.qrcode) return;
		var qr = window.qrcode(0, 'M');
		qr.addData(box.getAttribute('data-uvk-qr'));
		qr.make();
		box.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 0, scalable: true, alt: 'QR kamera tamu' });
	});

	/* Galeri: tambahkan foto baru tanpa muat ulang */
	Array.prototype.forEach.call(document.querySelectorAll('[data-uvk-galeri]'), function (sec) {
		var id = sec.getAttribute('data-uvk-galeri');
		var grid = sec.querySelector('[data-uvk-grid]');
		var lead = sec.querySelector('[data-uvk-count]');

		function lastId() {
			var max = 0;
			Array.prototype.forEach.call(grid.children, function (f) { max = Math.max(max, Number(f.getAttribute('data-id')) || 0); });
			return max;
		}

		function add(p) {
			var fig = document.createElement('figure');
			fig.className = 'uvk-foto is-new';
			fig.setAttribute('data-id', p.id);
			var a = document.createElement('a');
			a.href = p.full;
			a.setAttribute('data-uvk-lightbox', '');
			a.setAttribute('data-nama', p.nama);
			var img = document.createElement('img');
			img.src = p.thumb; img.alt = 'Foto dari ' + p.nama; img.loading = 'lazy';
			img.width = p.w; img.height = p.h;
			a.appendChild(img);
			var cap = document.createElement('figcaption');
			cap.textContent = p.nama + ' ';
			var t = document.createElement('span'); t.textContent = p.jam;
			cap.appendChild(t);
			fig.appendChild(a); fig.appendChild(cap);
			grid.insertBefore(fig, grid.firstChild);
		}

		function poll() {
			if (document.hidden) return;
			fetch(cfg.api + id + '?setelah=' + lastId(), { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (j) {
					var list = (j.foto || []).slice().reverse();
					if (!list.length) return;
					list.forEach(add);
					var n = grid.children.length;
					lead.innerHTML = '<b>' + n.toLocaleString('id-ID') + '</b> momen diabadikan oleh tamu.';
				})
				.catch(function () {});
		}

		if (sec.getAttribute('data-live') === '1') setInterval(poll, 20000);
	});

	/* Lightbox */
	var box, img, cap, dl, items = [], cur = 0;
	function build() {
		box = document.createElement('div');
		box.className = 'uvk-lightbox';
		box.hidden = true;
		box.innerHTML = '<button type="button" class="uvk-lb-close" aria-label="Tutup">×</button>' +
			'<button type="button" class="uvk-lb-nav uvk-lb-prev" aria-label="Sebelumnya">‹</button>' +
			'<figure><img alt=""><figcaption><span></span> <a download>Unduh</a></figcaption></figure>' +
			'<button type="button" class="uvk-lb-nav uvk-lb-next" aria-label="Berikutnya">›</button>';
		document.body.appendChild(box);
		img = box.querySelector('img'); cap = box.querySelector('figcaption span'); dl = box.querySelector('figcaption a');
		box.querySelector('.uvk-lb-close').onclick = close;
		box.querySelector('.uvk-lb-prev').onclick = function () { show(cur - 1); };
		box.querySelector('.uvk-lb-next').onclick = function () { show(cur + 1); };
		box.addEventListener('click', function (e) { if (e.target === box) close(); });
	}
	function show(i) {
		cur = (i + items.length) % items.length;
		var a = items[cur];
		img.src = a.href; cap.textContent = a.getAttribute('data-nama'); dl.href = a.href;
	}
	function close() { box.hidden = true; document.documentElement.style.overflow = ''; }
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('[data-uvk-lightbox]');
		if (!a) return;
		e.preventDefault();
		if (!box) build();
		items = Array.prototype.slice.call(a.closest('[data-uvk-grid]').querySelectorAll('[data-uvk-lightbox]'));
		show(items.indexOf(a));
		box.hidden = false;
		document.documentElement.style.overflow = 'hidden';
	});
	document.addEventListener('keydown', function (e) {
		if (!box || box.hidden) return;
		if (e.key === 'Escape') close();
		if (e.key === 'ArrowRight') show(cur + 1);
		if (e.key === 'ArrowLeft') show(cur - 1);
	});
})();
