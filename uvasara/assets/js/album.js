/* Uvasara — album: QR, hitung mundur, kamera tamu, galeri */
(function () {
	'use strict';

	var A = window.UVASARA_ALBUM;
	if (!A) return;
	var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
	var t = A.i18n || {};

	/* ---------------------------------------------------------------
	 * Resep preset film. `css` untuk pratinjau langsung di <video>,
	 * sisanya diproses per piksel agar hasil sama di semua peramban.
	 * ------------------------------------------------------------ */
	var PRESETS = {
		kamasan: { css: 'sepia(.35) saturate(1.25) contrast(1.05) hue-rotate(-8deg)', sepia: .3, sat: 1.15, con: 1.08, bri: 1.02, tint: [196, 110, 60, .08], fade: .04, vig: .35, grain: 14 },
		prada:   { css: 'sepia(.25) saturate(1.45) brightness(1.06) contrast(1.05)', sepia: .18, sat: 1.3, con: 1.06, bri: 1.06, tint: [230, 180, 90, .12], fade: .02, vig: .3, grain: 10 },
		batuan:  { css: 'grayscale(1) contrast(1.3) brightness(.98)', gray: true, sat: 1, con: 1.3, bri: .98, fade: .05, vig: .45, grain: 22 },
		kelir:   { css: 'sepia(.55) contrast(1.4) saturate(.85) brightness(.88)', sepia: .5, sat: .85, con: 1.35, bri: .92, tint: [120, 50, 20, .1], vig: .6, grain: 16 },
		segara:  { css: 'saturate(1.05) hue-rotate(18deg) contrast(1.05) brightness(1.03)', sat: 1.05, con: 1.05, bri: 1.03, tint: [40, 120, 140, .12], fade: .05, vig: .3, grain: 10 },
		senja:   { css: 'brightness(1.06) contrast(.88) saturate(1.2) hue-rotate(-18deg)', sat: 1.15, con: .9, bri: 1.06, tint: [220, 110, 140, .1], fade: .1, vig: .3, grain: 12 }
	};

	var OUT_W = 1200, OUT_H = 1500;

	function applyPreset(ctx, w, h, p) {
		var img = ctx.getImageData(0, 0, w, h);
		var d = img.data;
		var cx = w / 2, cy = h / 2, maxD = cx * cx + cy * cy;
		var tint = p.tint || [0, 0, 0, 0], ta = tint[3];
		var fade = p.fade || 0, sepia = p.sepia || 0, vig = p.vig || 0, grain = p.grain || 0;
		for (var y = 0; y < h; y++) {
			var dy = (y - cy) * (y - cy);
			for (var x = 0; x < w; x++) {
				var i = (y * w + x) * 4;
				var r = d[i], g = d[i + 1], b = d[i + 2], l;
				if (p.gray) { l = .299 * r + .587 * g + .114 * b; r = g = b = l; }
				if (sepia) {
					var sr = .393 * r + .769 * g + .189 * b, sg = .349 * r + .686 * g + .168 * b, sb = .272 * r + .534 * g + .131 * b;
					r += (sr - r) * sepia; g += (sg - g) * sepia; b += (sb - b) * sepia;
				}
				l = .299 * r + .587 * g + .114 * b;
				r = l + (r - l) * p.sat; g = l + (g - l) * p.sat; b = l + (b - l) * p.sat;
				r = ((r - 128) * p.con + 128) * p.bri;
				g = ((g - 128) * p.con + 128) * p.bri;
				b = ((b - 128) * p.con + 128) * p.bri;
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

	/* Potong sumber (video/gambar) ke rasio 4:5 lalu olah. */
	function develop(source, sw, sh, presetKey, mirror) {
		var p = PRESETS[presetKey] || PRESETS.kamasan;
		var photo = document.createElement('canvas');
		photo.width = OUT_W; photo.height = OUT_H;
		var pc = photo.getContext('2d', { willReadFrequently: true });
		var ratio = OUT_W / OUT_H, cw = sw, ch = sw / ratio;
		if (ch > sh) { ch = sh; cw = sh * ratio; }
		if (mirror) { pc.translate(OUT_W, 0); pc.scale(-1, 1); }
		pc.drawImage(source, (sw - cw) / 2, (sh - ch) / 2, cw, ch, 0, 0, OUT_W, OUT_H);
		pc.setTransform(1, 0, 0, 1, 0, 0);
		applyPreset(pc, OUT_W, OUT_H, p);

		if (!A.frame) return photo;

		// Bingkai polaroid berwarna lontar dengan nama acara.
		var pad = 56, bottom = 230;
		var out = document.createElement('canvas');
		out.width = OUT_W + pad * 2; out.height = OUT_H + pad + bottom;
		var oc = out.getContext('2d');
		oc.fillStyle = '#f4ecdc';
		oc.fillRect(0, 0, out.width, out.height);
		oc.drawImage(photo, pad, pad);
		oc.fillStyle = '#2a1a10';
		oc.textAlign = 'center';
		oc.font = 'italic 600 72px "' + A.fontFamily + '", Georgia, serif';
		oc.fillText(A.frameText || A.title, out.width / 2, OUT_H + pad + 110);
		oc.fillStyle = '#a97b35';
		oc.font = '600 28px "Plus Jakarta Sans", system-ui, sans-serif';
		oc.fillText(('✦  ' + A.dateLabel + '  ·  ' + (A.guest || '')).toUpperCase(), out.width / 2, OUT_H + pad + 170);
		return out;
	}

	/* ---------------------------------------------------------------
	 * Hitung mundur tersingkap
	 * ------------------------------------------------------------ */
	var countdowns = $$('[data-countdown]');
	if (countdowns.length && A.revealAt) {
		var tick = function () {
			var left = Math.max(0, Math.floor((A.revealAt - Date.now()) / 1000));
			if (!left) { location.reload(); return; }
			var dd = Math.floor(left / 86400), hh = Math.floor(left % 86400 / 3600), mm = Math.floor(left % 3600 / 60), ss = left % 60;
			var text = dd ? dd + ' ' + t.days + ' ' + hh + ' ' + t.hours
				: hh ? hh + ' ' + t.hours + ' ' + mm + ' ' + t.minutes
				: mm + ' ' + t.minutes + ' ' + ss + ' ' + t.seconds;
			countdowns.forEach(function (el) { el.textContent = text; });
		};
		tick();
		setInterval(tick, 1000);
	}

	/* ---------------------------------------------------------------
	 * QR & berbagi (penyelenggara)
	 * ------------------------------------------------------------ */
	var qrBox = $('[data-qr]');
	if (qrBox && window.qrcode) {
		var qr = window.qrcode(0, 'M');
		qr.addData(A.shareUrl);
		qr.make();
		var svg = qr.createSvgTag({ cellSize: 8, margin: 0, scalable: true, alt: A.title });
		qrBox.innerHTML = svg;
		var printBox = $('[data-qr-print]');
		if (printBox) printBox.innerHTML = svg;

		var dl = $('[data-qr-download]');
		if (dl) dl.addEventListener('click', function () {
			var n = qr.getModuleCount(), cell = 20, m = 60, size = n * cell + m * 2;
			var c = document.createElement('canvas');
			c.width = size; c.height = size + 120;
			var x = c.getContext('2d');
			x.fillStyle = '#f4ecdc'; x.fillRect(0, 0, c.width, c.height);
			x.fillStyle = '#120e0b';
			for (var r = 0; r < n; r++) for (var col = 0; col < n; col++) if (qr.isDark(r, col)) x.fillRect(m + col * cell, m + r * cell, cell, cell);
			x.fillStyle = '#2a1a10'; x.textAlign = 'center';
			x.font = 'italic 600 48px "' + A.fontFamily + '", Georgia, serif';
			x.fillText(A.title, size / 2, size + 60);
			var a = document.createElement('a');
			a.download = 'qr-' + A.title.toLowerCase().replace(/[^a-z0-9]+/g, '-') + '.png';
			a.href = c.toDataURL('image/png');
			a.click();
		});
	}

	var copyBtn = $('[data-copy]');
	if (copyBtn) copyBtn.addEventListener('click', function () {
		var input = $('[data-share-url]');
		var done = function () { toast(t.copied); };
		if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done);
		else { input.select(); document.execCommand('copy'); done(); }
	});

	var printBtn = $('[data-print]');
	if (printBtn) printBtn.addEventListener('click', function () { window.print(); });

	function toast(msg) {
		var el = document.createElement('div');
		el.className = 'camera__msg';
		el.style.cssText = 'position:fixed;z-index:300;bottom:90px';
		el.textContent = msg;
		document.body.appendChild(el);
		setTimeout(function () { el.remove(); }, 2200);
	}

	/* ---------------------------------------------------------------
	 * Unggah
	 * ------------------------------------------------------------ */
	var remaining = Number(A.remaining) || 0;
	var setRemaining = function (n) {
		remaining = Math.max(0, n);
		$$('[data-remaining]').forEach(function (el) { el.textContent = remaining; });
		var off = remaining < 1;
		$$('[data-camera-open], [data-file-fallback], [data-camera-shutter]').forEach(function (el) { el.disabled = off; });
	};

	function upload(blob, preset, attempt) {
		attempt = attempt || 1;
		var fd = new FormData();
		fd.append('foto', blob, 'jepretan.jpg');
		fd.append('preset', preset);
		var headers = {};
		if (A.loggedIn) headers['X-WP-Nonce'] = A.nonce;
		return fetch(A.rest, { method: 'POST', body: fd, headers: headers, credentials: 'same-origin' })
			.then(function (res) { return res.json().then(function (j) { return { ok: res.ok, status: res.status, body: j }; }); })
			.then(function (r) {
				if (!r.ok) {
					if (r.status >= 500 && attempt < 3) throw new Error('retry');
					showMsg(r.body && r.body.message ? r.body.message : t.failed);
					if (r.status === 429) setRemaining(0);
					return;
				}
				setRemaining(r.body.remaining);
				if (r.body.photo) addToGallery(r.body.photo, true);
			})
			.catch(function () {
				if (attempt >= 3) { showMsg(t.failed); return; }
				showMsg(t.failed);
				return new Promise(function (res) { setTimeout(res, 1500 * attempt); }).then(function () { return upload(blob, preset, attempt + 1); });
			});
	}

	function finishShot(canvas, preset) {
		setRemaining(remaining - 1);
		canvas.toBlob(function (blob) {
			var thumb = $('[data-camera-thumb]');
			if (thumb) thumb.style.backgroundImage = 'url(' + URL.createObjectURL(blob) + ')';
			showMsg(t.saved);
			upload(blob, preset);
		}, 'image/jpeg', 0.9);
	}

	/* ---------------------------------------------------------------
	 * Kamera
	 * ------------------------------------------------------------ */
	var cam = $('[data-camera]');
	var video = $('[data-camera-video]');
	var stream = null, facing = 'environment';
	var preset = PRESETS[A.preset] ? A.preset : 'kamasan';
	var msgTimer;

	function showMsg(text) {
		var el = $('[data-camera-msg]');
		if (!el || cam.hidden) { toast(text); return; }
		el.textContent = text;
		el.hidden = false;
		clearTimeout(msgTimer);
		msgTimer = setTimeout(function () { el.hidden = true; }, 2200);
	}

	function setPreset(key) {
		preset = key;
		if (video) video.style.filter = PRESETS[key].css;
		var name = $('[data-camera-preset-name]');
		if (name) name.textContent = A.presets[key] ? A.presets[key].name : key;
		$$('[data-camera-presets] button').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-key') === key); });
	}

	function stop() {
		if (stream) stream.getTracks().forEach(function (tr) { tr.stop(); });
		stream = null;
	}

	function start() {
		stop();
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { showMsg(t.noCamera); return; }
		navigator.mediaDevices.getUserMedia({
			video: { facingMode: facing, width: { ideal: 2560 }, height: { ideal: 1920 } },
			audio: false
		}).then(function (s) {
			stream = s;
			video.srcObject = s;
			video.classList.toggle('is-mirror', facing === 'user');
			return video.play();
		}).catch(function () { showMsg(t.noCamera); });
	}

	if (cam) {
		var chips = $('[data-camera-presets]');
		if (A.presetFree && chips) {
			Object.keys(PRESETS).forEach(function (key) {
				var b = document.createElement('button');
				b.type = 'button';
				b.setAttribute('data-key', key);
				b.textContent = A.presets[key] ? A.presets[key].name : key;
				b.addEventListener('click', function () { setPreset(key); });
				chips.appendChild(b);
			});
		}
		setPreset(preset);

		$('[data-camera-open]').addEventListener('click', function () {
			cam.hidden = false;
			document.body.style.overflow = 'hidden';
			start();
		});
		$('[data-camera-close]').addEventListener('click', function () {
			stop();
			cam.hidden = true;
			document.body.style.overflow = '';
		});
		$('[data-camera-flip]').addEventListener('click', function () {
			facing = facing === 'environment' ? 'user' : 'environment';
			start();
		});
		$('[data-camera-shutter]').addEventListener('click', function () {
			if (remaining < 1) { showMsg(t.empty); return; }
			if (!video.videoWidth) { showMsg(t.noCamera); return; }
			var flash = $('[data-camera-flash]');
			flash.classList.remove('is-on'); void flash.offsetWidth; flash.classList.add('is-on');
			if (navigator.vibrate) navigator.vibrate(30);
			finishShot(develop(video, video.videoWidth, video.videoHeight, preset, facing === 'user'), preset);
		});
		document.addEventListener('visibilitychange', function () { if (document.hidden && !cam.hidden) stop(); else if (!document.hidden && !cam.hidden) start(); });
	}

	var fileInput = $('[data-file-fallback]');
	if (fileInput) fileInput.addEventListener('change', function () {
		var file = fileInput.files && fileInput.files[0];
		if (!file || remaining < 1) return;
		var img = new Image();
		img.onload = function () {
			finishShot(develop(img, img.naturalWidth, img.naturalHeight, preset, false), preset);
			URL.revokeObjectURL(img.src);
			fileInput.value = '';
		};
		img.src = URL.createObjectURL(file);
	});

	/* ---------------------------------------------------------------
	 * Galeri & lightbox
	 * ------------------------------------------------------------ */
	var gallery = $('[data-gallery]');

	function addToGallery(p, prepend) {
		if (!gallery || $('[data-id="' + p.id + '"]', gallery)) return;
		var fig = document.createElement('figure');
		fig.className = 'gallery__item';
		fig.setAttribute('data-id', p.id);
		var a = document.createElement('a');
		a.href = p.full;
		a.setAttribute('data-lightbox', '');
		a.setAttribute('data-guest', p.guest);
		var img = document.createElement('img');
		img.src = p.thumb; img.alt = p.guest; img.loading = 'lazy';
		a.appendChild(img);
		var cap = document.createElement('figcaption');
		cap.textContent = p.guest + ' ';
		var time = document.createElement('span');
		time.textContent = p.time;
		cap.appendChild(time);
		fig.appendChild(a); fig.appendChild(cap);
		if (prepend) gallery.insertBefore(fig, gallery.firstChild); else gallery.appendChild(fig);
		var empty = $('[data-gallery-empty]');
		if (empty) empty.remove();
	}

	// Mode "langsung": muat gambar baru secara berkala.
	if (gallery && A.live) {
		setInterval(function () {
			if (document.hidden) return;
			fetch(A.rest, { credentials: 'same-origin', headers: A.loggedIn ? { 'X-WP-Nonce': A.nonce } : {} })
				.then(function (r) { return r.json(); })
				.then(function (j) { (j.photos || []).forEach(function (p) { addToGallery(p, true); }); })
				.catch(function () {});
		}, 20000);
	}

	var box = $('[data-lightbox-box]');
	var current = 0;
	var links = function () { return $$('[data-lightbox]', gallery || document); };
	function openBox(i) {
		var list = links();
		if (!list.length) return;
		current = (i + list.length) % list.length;
		var a = list[current];
		$('[data-lightbox-img]', box).src = a.href;
		$('[data-lightbox-guest]', box).textContent = a.getAttribute('data-guest');
		$('[data-lightbox-download]', box).href = a.href;
		box.hidden = false;
		document.body.style.overflow = 'hidden';
	}
	function closeBox() { box.hidden = true; document.body.style.overflow = ''; }
	if (box) {
		document.addEventListener('click', function (e) {
			var a = e.target.closest('[data-lightbox]');
			if (!a) return;
			e.preventDefault();
			openBox(links().indexOf(a));
		});
		$('[data-lightbox-close]', box).addEventListener('click', closeBox);
		$$('[data-lightbox-step]', box).forEach(function (b) {
			b.addEventListener('click', function () { openBox(current + Number(b.getAttribute('data-lightbox-step'))); });
		});
		box.addEventListener('click', function (e) { if (e.target === box) closeBox(); });
		document.addEventListener('keydown', function (e) {
			if (box.hidden) return;
			if (e.key === 'Escape') closeBox();
			if (e.key === 'ArrowRight') openBox(current + 1);
			if (e.key === 'ArrowLeft') openBox(current - 1);
		});
	}
})();
