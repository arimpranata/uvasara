/* Interaksi tamu di halaman undangan: slot, galeri slide, RSVP, buku tamu, salin rekening, catat kunjungan. */
(function () {
	'use strict';

	/* Pindahkan bagian ke slot di atas Salam Penutup setelah aplikasi undangan dirender. */
	function place(el) {
		var slot = document.getElementById('udb-slot-' + el.getAttribute('data-udb-slot'));
		if (!slot) return false;
		slot.appendChild(el);
		el.hidden = false;
		return true;
	}
	var pending = Array.prototype.slice.call(document.querySelectorAll('.udb-x[data-udb-slot]'));
	pending = pending.filter(function (el) { return !place(el); });
	if (pending.length) {
		var obs = new MutationObserver(function () { pending = pending.filter(function (el) { return !place(el); }); if (!pending.length) obs.disconnect(); });
		obs.observe(document.body, { childList: true, subtree: true });
		setTimeout(function () { obs.disconnect(); pending.forEach(function (el) { el.hidden = false; }); }, 8000);
	}

	/* Galeri slide */
	Array.prototype.forEach.call(document.querySelectorAll('[data-udb-slide]'), function (box) {
		var track = box.querySelector('.udb-slide__track'), dots = box.querySelectorAll('.udb-slide__dots span'), n = track.children.length;
		function idx() { return Math.round(track.scrollLeft / track.clientWidth); }
		function go(i) { track.scrollTo({ left: ((i + n) % n) * track.clientWidth, behavior: 'smooth' }); }
		track.addEventListener('scroll', function () { var i = idx(); Array.prototype.forEach.call(dots, function (d, k) { d.classList.toggle('is-on', k === i); }); }, { passive: true });
		var prev = box.querySelector('.udb-slide__nav--prev'), next = box.querySelector('.udb-slide__nav--next');
		if (prev) prev.addEventListener('click', function () { go(idx() - 1); });
		if (next) next.addEventListener('click', function () { go(idx() + 1); });
		if (n > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			var t = setInterval(function () { if (!document.hidden) go(idx() + 1); }, 5000);
			box.addEventListener('pointerdown', function () { clearInterval(t); }, { once: true });
		}
	});

	var root = document.querySelector('[data-udb-tamu-page]');
	if (!root) return;
	var id = root.getAttribute('data-udb-tamu-page'), api = root.getAttribute('data-api'), demo = root.getAttribute('data-demo') === '1';
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function post(path, body) {
		return fetch(api + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body), keepalive: true })
			.then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); });
	}

	/* Catat siapa yang membuka (dari tautan personal ?kepada=Nama). */
	var params = new URLSearchParams(location.search);
	if (!demo && id !== '0') post('kunjungan/' + id, { nama: params.get('kepada') || params.get('to') || '' }).catch(function () {});

	/* Salin nomor rekening */
	root.addEventListener('click', function (e) {
		var b = e.target.closest('[data-udb-copy]');
		if (!b) return;
		var v = b.getAttribute('data-udb-copy'), label = b.textContent;
		var done = function () { b.textContent = 'Tersalin ✓'; setTimeout(function () { b.textContent = label; }, 1800); };
		if (navigator.clipboard) navigator.clipboard.writeText(v).then(done, function () { window.prompt('Salin nomor:', v); });
		else window.prompt('Salin nomor:', v);
	});

	/* RSVP */
	var form = root.querySelector('[data-udb-rsvp]');
	if (!form) return;
	var msg = form.querySelector('[data-udb-msg]'), list = root.querySelector('[data-udb-wishes]'), empty = root.querySelector('[data-udb-wishes-empty]');
	function say(text, err) { msg.hidden = false; msg.textContent = text; msg.classList.toggle('is-error', !!err); }
	var count = form.querySelector('.udb-f--count');
	function syncCount() { var h = form.querySelector('input[name="hadir"]:checked'); if (count) count.hidden = !(h && h.value === 'hadir'); }
	form.addEventListener('change', syncCount);
	syncCount();
	try { if (localStorage.getItem('udb_rsvp_' + id)) say('Anda sudah mengirim konfirmasi dari perangkat ini. Kirim lagi bila ingin memperbarui.'); } catch (x) {}
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var f = form, hadir = f.querySelector('input[name="hadir"]:checked');
		if (!f.nama.value.trim()) { say('Tuliskan nama Anda.', true); f.nama.focus(); return; }
		if (!hadir) { say('Pilih konfirmasi kehadiran.', true); return; }
		if (demo) { say('Ini contoh undangan. Di undangan asli, konfirmasi Anda langsung diterima pengundang.'); return; }
		var btn = f.querySelector('button[type="submit"]');
		btn.disabled = true;
		post('rsvp/' + id, {
			nama: f.nama.value, hadir: hadir.value, jumlah: f.jumlah ? f.jumlah.value : 1, ucapan: f.ucapan.value,
			tampil: f.tampil ? f.tampil.checked : false, website: f.website.value,
			pdp_context: f.pdp_context.value, pdp_notice_version: f.pdp_notice_version.value
		}).then(function (r) {
			btn.disabled = false;
			say(hadir.value === 'hadir' ? 'Terima kasih! Konfirmasi kehadiran Anda sudah kami terima.' : 'Terima kasih atas kabar dan doanya.');
			try { localStorage.setItem('udb_rsvp_' + id, '1'); } catch (x) {}
			f.ucapan.value = '';
			if (r.ucapan && list) {
				var li = document.createElement('li');
				li.innerHTML = '<b>' + esc(r.ucapan.nama) + '</b>' + (r.ucapan.hadir === 'hadir' ? '<span class="udb-tag">Hadir</span>' : '') + '<p>' + esc(r.ucapan.ucapan) + '</p><small>' + esc(r.ucapan.waktu) + '</small>';
				list.insertBefore(li, list.firstChild);
				if (empty) empty.hidden = true;
			}
		}).catch(function (err) {
			btn.disabled = false;
			say((err && err.message) || 'Gagal mengirim. Periksa koneksi lalu coba lagi.', true);
		});
	});

	/* Muat ulang buku tamu (halaman bisa tersaji dari cache). */
	if (list && !demo) {
		fetch(api + 'ucapan/' + id).then(function (r) { return r.ok ? r.json() : []; }).then(function (rows) {
			if (!Array.isArray(rows) || !rows.length) return;
			list.innerHTML = rows.slice(0, 50).map(function (w) {
				return '<li><b>' + esc(w.nama) + '</b>' + (w.hadir === 'hadir' ? '<span class="udb-tag">Hadir</span>' : '') + '<p>' + esc(w.ucapan) + '</p><small>' + esc(w.waktu) + '</small></li>';
			}).join('');
			if (empty) empty.hidden = true;
		}).catch(function () {});
	}
})();
