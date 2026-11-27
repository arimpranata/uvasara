/* Kamera Tamu — web app kamera di ponsel tamu */
(function () {
	'use strict';

	var D = window.UVK;
	// Kanvas tidak memuat huruf sendiri: siapkan huruf bingkai sebelum memotret.
	if (document.fonts) { document.fonts.load('italic 600 62px "Playfair Display"'); document.fonts.load('600 24px "Plus Jakarta Sans"'); }
	if (!D) return;
	var $ = function (s) { return document.querySelector(s); };
	var $$ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };
	var state = D.state;

	/* ---------------------------------------------------------------
	 * Resep filter: `css` untuk pratinjau, sisanya diolah per piksel
	 * agar hasil sama di semua peramban (Safari belum dukung ctx.filter).
	 * ------------------------------------------------------------ */
	var PRESETS = {
		asli:    { css: 'none', sat: 1, con: 1, bri: 1 },
		kamasan: { css: 'sepia(.35) saturate(1.25) contrast(1.05) hue-rotate(-8deg)', sepia: .3, sat: 1.15, con: 1.08, bri: 1.02, tint: [196, 110, 60, .08], fade: .04, vig: .3, grain: 12 },
		prada:   { css: 'sepia(.25) saturate(1.45) brightness(1.06) contrast(1.05)', sepia: .18, sat: 1.3, con: 1.06, bri: 1.06, tint: [230, 180, 90, .12], fade: .02, vig: .25, grain: 10 },
		batuan:  { css: 'grayscale(1) contrast(1.3) brightness(.98)', gray: true, sat: 1, con: 1.3, bri: .98, fade: .05, vig: .4, grain: 20 },
		kelir:   { css: 'sepia(.55) contrast(1.4) saturate(.85) brightness(.88)', sepia: .5, sat: .85, con: 1.35, bri: .92, tint: [120, 50, 20, .1], vig: .55, grain: 14 },
		segara:  { css: 'saturate(1.05) hue-rotate(18deg) contrast(1.05) brightness(1.03)', sat: 1.05, con: 1.05, bri: 1.03, tint: [40, 120, 140, .12], fade: .05, vig: .25, grain: 10 },
		senja:   { css: 'brightness(1.06) contrast(.88) saturate(1.2) hue-rotate(-18deg)', sat: 1.15, con: .9, bri: 1.06, tint: [220, 110, 140, .1], fade: .1, vig: .25, grain: 10 }
	};
	var OUT_W = 1200, OUT_H = 1500;

	function applyPreset(ctx, w, h, p) {
		if (p === PRESETS.asli) return;
		var img = ctx.getImageData(0, 0, w, h), d = img.data;
		var cx = w / 2, cy = h / 2, maxD = cx * cx + cy * cy;
		var tint = p.tint || [0, 0, 0, 0], ta = tint[3];
		var fade = p.fade || 0, sepia = p.sepia || 0, vig = p.vig || 0, grain = p.grain || 0;
		for (var y = 0; y < h; y++) {
			var dy = (y - cy) * (y - cy);
			for (var x = 0; x < w; x++) {
				var i = (y * w + x) * 4, r = d[i], g = d[i + 1], b = d[i + 2], l;
				if (p.gray) { l = .299 * r + .587 * g + .114 * b; r = g = b = l; }
				if (sepia) {
					var sr = .393 * r + .769 * g + .189 * b, sg = .349 * r + .686 * g + .168 * b, sb = .272 * r + .534 * g + .131 * b;
					r += (sr - r) * sepia; g += (sg - g) * sepia; b += (sb - b) * sepia;
				}
				l = .299 * r + .587 * g + .114 * b;
				r = ((l + (r - l) * p.sat - 128) * p.con + 128) * p.bri;
				g = ((l + (g - l) * p.sat - 128) * p.con + 128) * p.bri;
				b = ((l + (b - l) * p.sat - 128) * p.con + 128) * p.bri;
				if (ta) { r += (tint[0] - r) * ta; g += (tint[1] - g) * ta; b += (tint[2] - b) * ta; }
				if (fade) { r = r * (1 - fade) + 40 * fade; g = g * (1 - fade) + 32 * fade; b = b * (1 - fade) + 26 * fade; }
				if (vig) { var k = 1 - vig * ((x - cx) * (x - cx) + dy) / maxD; r *= k; g *= k; b *= k; }
				if (grain) { var n = (Math.random() - .5) * grain; r += n; g += n; b += n; }
				d[i] = r < 0 ? 0 : r > 255 ? 255 : r;
				d[i + 1] = g < 0 ? 0 : g > 255 ? 255 : g;
				d[i + 2] = b < 0 ? 0 : b > 255 ? 255 : b;
			}
		}
		ctx.putImageData(img, 0, 0);
	}

	/* Potong ke 4:5, olah filter, lalu (opsional) bingkai polaroid. */
	function develop(src, sw, sh, key, mirror) {
		var photo = document.createElement('canvas');
		photo.width = OUT_W; photo.height = OUT_H;
		var pc = photo.getContext('2d', { willReadFrequently: true });
		var ratio = OUT_W / OUT_H, cw = sw, ch = sw / ratio;
		if (ch > sh) { ch = sh; cw = sh * ratio; }
		if (mirror) { pc.translate(OUT_W, 0); pc.scale(-1, 1); }
		pc.drawImage(src, (sw - cw) / 2, (sh - ch) / 2, cw, ch, 0, 0, OUT_W, OUT_H);
		pc.setTransform(1, 0, 0, 1, 0, 0);
		applyPreset(pc, OUT_W, OUT_H, PRESETS[key] || PRESETS.asli);
		if (!D.polaroid) return photo;

		var pad = 56, bottom = 230;
		var out = document.createElement('canvas');
		out.width = OUT_W + pad * 2; out.height = OUT_H + pad + bottom;
		var oc = out.getContext('2d');
		oc.fillStyle = '#fffaf4';
		oc.fillRect(0, 0, out.width, out.height);
		oc.drawImage(photo, pad, pad);
		oc.textAlign = 'center';
		oc.fillStyle = '#2f2620';
		oc.font = 'italic 600 62px "Playfair Display", Georgia, serif';
		oc.fillText(D.bingkai, out.width / 2, OUT_H + pad + 110, out.width - 120);
		oc.fillStyle = '#8e6730';
		oc.font = '600 24px "Plus Jakarta Sans", system-ui, sans-serif';
		oc.fillText(('✦  ' + D.tanggal + '  ·  ' + (state.nama || '')).toUpperCase(), out.width / 2, OUT_H + pad + 168, out.width - 120);
		return out;
	}

	/* ---------------------------------------------------------------
	 * API
	 * ------------------------------------------------------------ */
	function api(path, opts) {
		opts = opts || {};
		var headers = opts.headers || {};
		if (D.nonce) headers['X-WP-Nonce'] = D.nonce;
		var url = D.api + path + (path.indexOf('?') > -1 ? '&' : '?') + 'k=' + encodeURIComponent(D.k);
		return fetch(url, { method: opts.method || 'GET', body: opts.body, headers: headers, credentials: 'same-origin' })
			.then(function (res) {
				return res.json().catch(function () { return {}; }).then(function (j) {
					if (!res.ok) { var e = new Error(j.message || 'Gagal'); e.status = res.status; throw e; }
					return j;
				});
			});
	}

	/* ---------------------------------------------------------------
	 * Layar sambutan
	 * ------------------------------------------------------------ */
	var err = $('[data-error]');
	function showError(msg, ok) { err.textContent = msg; err.hidden = !msg; err.classList.toggle('is-ok', !!ok); }

	function render() {
		var joined = !!state.nama;
		var canShoot = state.status === 'aktif' || state.uji;
		$('[data-join]').hidden = joined;
		$('[data-ready]').hidden = !joined || state.sisa < 1 || !canShoot;
		$('[data-wait]').hidden = state.status !== 'belum' || state.uji;
		$('[data-ended]').hidden = state.status !== 'selesai' || state.uji;
		$('[data-off]').hidden = state.status !== 'nonaktif' || state.uji;
		$('[data-done]').hidden = !joined || state.sisa > 0;
		$('[data-test]').hidden = !(state.uji && state.status !== 'aktif');
		$$('[data-nama]').forEach(function (el) { el.textContent = state.nama; });
		$$('[data-sisa]').forEach(function (el) { el.textContent = state.sisa; });
		$('[data-shutter]').disabled = state.sisa < 1;
	}

	// Nama dari tautan undangan (?to=Nama) bila ada.
	var nameInput = $('#uvk-nama');
	try {
		var fromUrl = new URLSearchParams(location.search).get(D.namaParam || 'to');
		if (fromUrl) nameInput.value = fromUrl.replace(/\+/g, ' ').slice(0, 60);
	} catch (e) {}

	$('[data-join]').addEventListener('submit', function (e) {
		e.preventDefault();
		var btn = e.target.querySelector('button');
		btn.disabled = true; showError('');
		var fd = new FormData(); fd.append('nama', nameInput.value);
		api('kamera/' + D.id + '/gabung', { method: 'POST', body: fd })
			.then(function (s) { state = s; render(); })
			.catch(function (x) { showError(x.message); })
			.then(function () { btn.disabled = false; });
	});

	// Hitung mundur sampai kamera aktif.
	setInterval(function () {
		if (state.status !== 'belum') return;
		var left = Math.max(0, Math.floor((state.mulai - Date.now()) / 1000));
		if (!left) { refresh(); return; }
		var d = Math.floor(left / 86400), h = Math.floor(left % 86400 / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
		$('[data-countdown]').textContent = d ? d + ' hari ' + h + ' jam' : (h ? h + ' jam ' : '') + m + ' menit' + (h ? '' : ' ' + s + ' detik');
	}, 1000);
	function refresh() { api('kamera/' + D.id + '/status').then(function (s) { state = s; render(); }); }

	/* ---------------------------------------------------------------
	 * Kamera
	 * ------------------------------------------------------------ */
	var cam = $('[data-camera]'), video = $('[data-video]');
	var stream = null, facing = 'environment';
	var preset = PRESETS[D.preset] ? D.preset : 'asli';
	var toastTimer;

	function toast(msg, ok) {
		var t = $('[data-toast]');
		t.textContent = msg; t.hidden = false;
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { t.hidden = true; }, 2200);
		if (cam.hidden) showError(msg, ok);
	}

	function setPreset(key) {
		preset = key;
		video.style.filter = PRESETS[key].css;
		$('[data-preset-name]').textContent = D.presets[key] || key;
		$$('[data-presets] button').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-key') === key); });
	}

	if (D.presetBebas) {
		Object.keys(PRESETS).forEach(function (key) {
			var b = document.createElement('button');
			b.type = 'button';
			b.setAttribute('data-key', key);
			b.textContent = D.presets[key] || key;
			b.addEventListener('click', function () { setPreset(key); });
			$('[data-presets]').appendChild(b);
		});
	}
	setPreset(preset);

	function stop() {
		if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
		stream = null;
	}
	function start() {
		stop();
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
			toast('Kamera tidak bisa dibuka di peramban ini. Pakai tombol unggah.');
			return;
		}
		navigator.mediaDevices.getUserMedia({ video: { facingMode: facing, width: { ideal: 2560 }, height: { ideal: 1920 } }, audio: false })
			.then(function (s) {
				stream = s;
				video.srcObject = s;
				video.classList.toggle('is-mirror', facing === 'user');
				return video.play();
			})
			.catch(function () {
				toast('Izin kamera ditolak. Izinkan kamera di pengaturan peramban, atau pakai tombol unggah.');
			});
	}

	$('[data-open]').addEventListener('click', function () { cam.hidden = false; showError(''); start(); });
	$('[data-close]').addEventListener('click', function () { stop(); cam.hidden = true; render(); });
	$('[data-flip]').addEventListener('click', function () { facing = facing === 'environment' ? 'user' : 'environment'; start(); });
	document.addEventListener('visibilitychange', function () {
		if (cam.hidden) return;
		if (document.hidden) stop(); else start();
	});

	/* ---------------------------------------------------------------
	 * Jepret & unggah (dengan antrean + coba ulang)
	 * ------------------------------------------------------------ */
	function upload(blob, key, attempt) {
		attempt = attempt || 1;
		var fd = new FormData();
		fd.append('foto', blob, 'kamera-tamu.jpg');
		fd.append('preset', key);
		return api('kamera/' + D.id + '/foto', { method: 'POST', body: fd })
			.then(function (r) {
				state.sisa = r.sisa;
				render();
				toast(r.tunggu ? 'Tersimpan · tampil setelah disetujui' : (r.terbuka ? 'Tersimpan · tampil di galeri undangan ✦' : 'Tersimpan · terbuka setelah kamera ditutup ✦'), true);
				if (state.sisa < 1) setTimeout(function () { stop(); cam.hidden = true; render(); }, 1800);
			})
			.catch(function (e) {
				if ((!e.status || e.status >= 500) && attempt < 3) {
					toast('Sinyal lemah, mengirim ulang…');
					return new Promise(function (r) { setTimeout(r, 1500 * attempt); }).then(function () { return upload(blob, key, attempt + 1); });
				}
				state.sisa += 1; render();
				toast(e.message);
			});
	}

	function shoot(canvas) {
		state.sisa -= 1; render();
		canvas.toBlob(function (blob) {
			$('[data-thumb]').style.backgroundImage = 'url(' + URL.createObjectURL(blob) + ')';
			upload(blob, preset);
		}, 'image/jpeg', 0.9);
	}

	$('[data-shutter]').addEventListener('click', function () {
		if (state.sisa < 1) return;
		if (!video.videoWidth) { toast('Kamera belum siap.'); return; }
		var flash = $('[data-flash]');
		flash.classList.remove('is-on'); void flash.offsetWidth; flash.classList.add('is-on');
		if (navigator.vibrate) navigator.vibrate(30);
		shoot(develop(video, video.videoWidth, video.videoHeight, preset, facing === 'user'));
	});

	$('[data-file]').addEventListener('change', function (e) {
		var file = e.target.files && e.target.files[0];
		if (!file || state.sisa < 1) return;
		var img = new Image();
		img.onload = function () {
			shoot(develop(img, img.naturalWidth, img.naturalHeight, preset, false));
			URL.revokeObjectURL(img.src);
			e.target.value = '';
		};
		img.src = URL.createObjectURL(file);
	});

	render();
})();
