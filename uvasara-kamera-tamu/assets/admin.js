/* Kamera Tamu — QR & moderasi foto di layar ubah undangan */
(function () {
	'use strict';

	var cfg = window.UVK_ADMIN || {};
	var box = document.querySelector('[data-uvk-admin-qr]');
	var qr;

	if (box && window.qrcode) {
		qr = window.qrcode(0, 'M');
		qr.addData(box.getAttribute('data-uvk-admin-qr'));
		qr.make();
		box.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 0, scalable: true, alt: 'QR kamera tamu' });
	}

	var png = document.querySelector('[data-uvk-qr-png]');
	if (png && qr) png.addEventListener('click', function () {
		var n = qr.getModuleCount(), cell = 20, m = 80, size = n * cell + m * 2;
		var c = document.createElement('canvas');
		c.width = size; c.height = size + 150;
		var x = c.getContext('2d');
		x.fillStyle = '#fffaf4'; x.fillRect(0, 0, c.width, c.height);
		x.fillStyle = '#2f2620';
		for (var r = 0; r < n; r++) for (var col = 0; col < n; col++) if (qr.isDark(r, col)) x.fillRect(m + col * cell, m + r * cell, cell, cell);
		x.textAlign = 'center';
		x.font = 'italic 48px Georgia, serif';
		x.fillText(box.getAttribute('data-title'), size / 2, size + 50, size - 40);
		x.fillStyle = '#b38a55';
		x.font = '600 26px system-ui, sans-serif';
		x.fillText('PINDAI UNTUK IKUT MEMOTRET', size / 2, size + 100);
		var a = document.createElement('a');
		a.download = 'qr-kamera-tamu.png';
		a.href = c.toDataURL('image/png');
		a.click();
	});

	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('[data-foto] [data-status]');
		if (!btn) return;
		var fig = btn.closest('[data-foto]');
		var status = btn.getAttribute('data-status');
		if (status === 'hapus' && !window.confirm(cfg.confirm)) return;
		var fd = new FormData(); fd.append('status', status);
		btn.disabled = true;
		fetch(cfg.api + fig.getAttribute('data-foto'), { method: 'POST', body: fd, headers: { 'X-WP-Nonce': cfg.nonce }, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (!j.ok) return;
				if (j.status === 'hapus') { fig.remove(); return; }
				fig.className = 'uvk-adm-foto is-' + j.status;
			})
			.then(function () { btn.disabled = false; });
	});
})();
