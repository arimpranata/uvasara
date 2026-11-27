/* Uvasara RAB Pernikahan — aplikasi RAB pernikahan pawiwahan */
(function () {
	'use strict';

	var U = window.UVC;
	var root = document.querySelector('[data-uvc-app]');
	if (!U || !root) return;

	var S = { view: 'list', plan: null, tab: 'dashboard', filter: 'semua', q: '', cek: '', dirty: false, saving: false, timer: 0 };

	/* ---------------------------------------------------------------
	 * Alat bantu
	 * ------------------------------------------------------------ */
	var BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
	var BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
	var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
	var TONES = ['gold', 'sage', 'rose', 'sky', 'blush'];

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function num(n) { return Math.round(Number(n) || 0).toLocaleString('id-ID'); }
	function rp(n) { return 'Rp ' + num(n); }
	function dec(n) { return (Math.round(n * 10) / 10).toLocaleString('id-ID'); }
	function rpShort(n) {
		n = Number(n) || 0;
		var a = Math.abs(n);
		if (a >= 1e9) return 'Rp ' + dec(n / 1e9) + 'M';
		if (a >= 1e6) return 'Rp ' + dec(n / 1e6) + 'jt';
		if (a >= 1e3) return 'Rp ' + Math.round(n / 1e3) + 'rb';
		return 'Rp ' + num(n);
	}
	function rpBig(n) {
		n = Number(n) || 0;
		if (n >= 1e9) return { v: 'Rp ' + dec(n / 1e9), u: 'miliar' };
		if (n >= 1e6) return { v: 'Rp ' + dec(n / 1e6), u: 'juta' };
		return { v: rp(n), u: '' };
	}
	function parseYmd(ymd) {
		var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(ymd || '');
		return m ? { y: +m[1], m: +m[2], d: +m[3] } : null;
	}
	function fmtDate(ymd, long) {
		var p = parseYmd(ymd);
		if (!p) return '';
		return p.d + ' ' + (long ? BULAN : BLN)[p.m - 1] + ' ' + p.y;
	}
	function weekday(ymd) {
		var p = parseYmd(ymd);
		return p ? HARI[new Date(Date.UTC(p.y, p.m - 1, p.d)).getUTCDay()] : '';
	}
	function todayYmd() {
		var d = new Date();
		return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
	}
	function daysUntil(ymd) {
		var p = parseYmd(ymd), t = parseYmd(todayYmd());
		if (!p) return null;
		return Math.round((Date.UTC(p.y, p.m - 1, p.d) - Date.UTC(t.y, t.m - 1, t.d)) / 864e5);
	}
	function greeting() {
		var h = new Date().getHours();
		return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 19 ? 'Selamat sore' : 'Selamat malam';
	}
	function uid() { return 'v' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6); }

	/* Kalender Bali (pawukon) — sama dengan includes/pawukon.php.
	   Jangkar: Galungan, Buda Kliwon Dungulan, 28 Feb 2024 = hari ke-73 siklus 210 hari. */
	var WUKU = 'Sinta Landep Ukir Kulantir Tolu Gumbreg Wariga Warigadean Julungwangi Sungsang Dungulan Kuningan Langkir Medangsia Pujut Pahang Krulut Merakih Tambir Medangkungan Matal Uye Menail Prangbakat Bala Ugu Wayang Klawu Dukut Watugunung'.split(' ');
	var SAPTA = 'Redite Soma Anggara Buda Wraspati Sukra Saniscara'.split(' ');
	var PANCA = 'Umanis Paing Pon Wage Kliwon'.split(' ');
	function pawukon(ymd) {
		var p = parseYmd(ymd);
		if (!p) return null;
		var diff = Math.round((Date.UTC(p.y, p.m - 1, p.d) - Date.UTC(2024, 1, 28)) / 864e5);
		var i = (((73 + diff) % 210) + 210) % 210;
		return { saptawara: SAPTA[i % 7], pancawara: PANCA[(i + 1) % 5], wuku: WUKU[Math.floor(i / 7)] };
	}

	/* Wariga lengkap — sama dengan uvc_wariga() di includes/pawukon.php (lihat penjelasan di sana). */
	function dayNum(ymd) { var p = parseYmd(ymd); return Date.UTC(p.y, p.m - 1, p.d) / 864e5; }
	function ymdOf(n) { var d = new Date(n * 864e5); return d.getUTCFullYear() + '-' + String(d.getUTCMonth() + 1).padStart(2, '0') + '-' + String(d.getUTCDate()).padStart(2, '0'); }
	var LUNAR0 = Date.UTC(2026, 3, 7) / 864e5;
	function lunar(n) { var t = n - LUNAR0; return { e: (((20 + t + Math.floor(t / 63)) % 30) + 30) % 30, ng: ((t % 63) + 63) % 63 === 0 }; }
	function isTilem(n) { var l = lunar(n); return l.e === 29 || (l.ng && l.e === 0); }
	var kesCache = {};
	function kesanga(y) {
		if (kesCache[y]) return kesCache[y];
		var mid = Date.UTC(y, 2, 17) / 864e5, best = null;
		for (var dd = -20; dd <= 20; dd++) if (isTilem(mid + dd) && (best === null || Math.abs(dd) < Math.abs(best))) best = dd;
		return (kesCache[y] = mid + best);
	}
	var SASIH = 'Kedasa Jiyestha Sadha Kasa Karo Ketiga Kapat Kelima Kenam Kepitu Kewulu Kesanga'.split(' ');
	function sasih(n) {
		var y = new Date(n * 864e5).getUTCFullYear(), k0 = kesanga(y), k1;
		if (n <= k0) { k1 = k0; k0 = kesanga(y - 1); } else k1 = kesanga(y + 1);
		var ends = [];
		for (var x = k0 + 1; x <= k1; x++) if (isTilem(x)) ends.push(x);
		var names = SASIH.slice();
		if (ends.length === 13) names.splice(2, 0, 'Mala Jiyestha');
		for (var i = 0; i < ends.length; i++) if (n <= ends[i]) return names[i];
		return '';
	}
	var PSUDA = ["Sumur Sinaba", "Wisesa Segara", "Bumi Kepetak", "Satria Wibawa", "Lebu Katiup Angin", "Tunggak Semi", "Bumi Kepetak", "Sumur Sinaba", "Wisesa Segara", "Satria Wirang", "Wisesa Segara", "Satria Wirang", "Satria Wibawa", "Lebu Katiup Angin", "Sumur Sinaba", "Sumur Sinaba", "Wisesa Segara", "Bumi Kepetak", "Satria Wibawa", "Lebu Katiup Angin", "Satria Wibawa", "Lebu Katiup Angin", "Satria Wirang", "Tunggak Semi", "Bumi Kepetak", "Satria Wirang", "Tunggak Semi", "Lebu Katiup Angin", "Sumur Sinaba", "Wisesa Segara", "Bumi Kepetak", "Satria Wibawa", "Wisesa Segara", "Satria Wirang", "Tunggak Semi"];
	var LINTANG = ["Kala Sungsang", "Gajah", "Patrem", "Uluku", "Lawean", "Kelapa", "Dupa", "Kiriman", "Lembu", "Pedati", "Kuda", "Yuyu", "Asu", "Perahu Sarat", "Depat", "Tangis", "Gajah Mina", "Lumbung", "Kartika", "Tiwa-tiwa", "Sangkatikel", "Salah Ukur", "Bade", "Kumba", "Naga", "Angsa Angrem", "Bubu Bolong", "Perahu Pegat", "Mengelut", "Udang", "Begoong", "Panah", "Sungenge", "Puwuh Atarung", "Rarung Pagelangan"];
	var PARARASAN = ["Laku Bumi", "Laku Api", "Laku Angin", "Laku Pandita Sakti", "Aras Tuding", "Aras Kembang", "Laku Bintang", "Laku Bulan", "Laku Surya", "Laku Air", "Laku Bumi", "Laku Api"];
	function wariga(ymd) {
		if (!parseYmd(ymd)) return null;
		var n = dayNum(ymd), i = (((73 + n - Date.UTC(2024, 1, 28) / 864e5) % 210) + 210) % 210, s = i % 7, p = (i + 1) % 5;
		var us = [5, 4, 3, 7, 8, 6, 9][s], up = [5, 9, 7, 4, 8][p], u = us + up;
		var cw = i < 71 ? i % 4 : (i > 72 ? (i - 2) % 4 : 2), aw = i < 71 ? i % 8 : (i > 72 ? (i - 2) % 8 : 6), sw = i < 4 ? 0 : (i - 3) % 9;
		var l = lunar(n), lab = function (x) { return x < 15 ? 'Penanggal ' + (x + 1) : 'Pangelong ' + (x - 14); };
		return {
			saptawara: SAPTA[s], pancawara: PANCA[p], wuku: WUKU[Math.floor(i / 7)],
			rows: [
				['Eka wara', u % 2 ? 'Luang' : '–'], ['Dwi wara', u % 2 ? 'Pepet' : 'Menga'], ['Tri wara', ['Pasah', 'Beteng', 'Kajeng'][i % 3]],
				['Catur wara', ['Sri', 'Laba', 'Jaya', 'Menala'][cw]], ['Panca wara', PANCA[p]], ['Sad wara', ['Tungleh', 'Aryang', 'Urukung', 'Paniron', 'Was', 'Maulu'][i % 6]],
				['Sapta wara', SAPTA[s]], ['Asta wara', ['Sri', 'Indra', 'Guru', 'Yama', 'Ludra', 'Brahma', 'Kala', 'Uma'][aw]],
				['Sanga wara', ['Dangu', 'Jangur', 'Gigis', 'Nohan', 'Ogan', 'Erangan', 'Urungan', 'Tulus', 'Dadi'][sw]],
				['Dasa wara', ['Pandita', 'Pati', 'Suka', 'Duka', 'Sri', 'Manuh', 'Manusa', 'Raja', 'Dewa', 'Raksasa'][u % 10]],
				['Urip', us + ' + ' + up + ' = ' + u], ['Ingkel jejepan', ['Mina', 'Taru', 'Sato', 'Patra', 'Wong', 'Paksi'][i % 6]],
				['Watek madya', ['Wong', 'Gajah', 'Watu', 'Buta', 'Suku'][u % 5]], ['Watek alit', ['Lintah', 'Uler', 'Gajah', 'Lembu'][u % 4]],
				['Panca suda', PSUDA[s * 5 + p]], ['Pararasan', PARARASAN[u - 7]], ['Lintang', LINTANG[s * 5 + p]]
			],
			sasih: sasih(n),
			penanggal: l.ng ? lab((l.e + 29) % 30) + ' / ' + lab(l.e).replace(/^\D+/, '') : lab(l.e),
			purnama: l.e === 14 || (l.ng && l.e === 15), tilem: l.e === 29 || (l.ng && l.e === 0)
		};
	}
	function kalenderBaliUrl(ymd) { var p = parseYmd(ymd); return 'https://kalenderbali.com/ala-ayuning-dewasa/?tg=' + p.d + '&bl=' + p.m + '&th=' + p.y; }
	function dewasaBulanUrl(ymd) { var p = parseYmd(ymd); return 'https://kalenderbali.com/dewasa-ayu/?bl=' + p.m + '&th=' + p.y + '&jenis=1&macam=' + encodeURIComponent('Manusa Yadnya'); }
	function warigaChips(w) {
		return '<span class="uvc-chip-row"><span class="uvc-badge">Sasih ' + esc(w.sasih) + '</span><span class="uvc-badge uvc-badge--muted">' + esc(w.penanggal) + '</span>' +
			(w.purnama ? '<span class="uvc-badge">Purnama</span>' : '') + (w.tilem ? '<span class="uvc-badge uvc-badge--muted">Tilem</span>' : '') + '</span>';
	}
	function warigaDetail(ymd, w) {
		return '<details class="uvc-wariga"><summary>Wariga lengkap</summary><dl>' + w.rows.map(function (r) { return '<div><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>'; }).join('') +
			'<div><dt>Sasih</dt><dd>' + esc(w.sasih) + '</dd></div><div><dt>Penanggal/pangelong</dt><dd>' + esc(w.penanggal) + '</dd></div></dl></details>' +
			'<p class="uvc-small"><a href="' + esc(kalenderBaliUrl(ymd)) + '" target="_blank" rel="noopener">Lihat ala ayuning dewasa tanggal ini di kalenderbali.com ↗</a></p>';
	}

	var I = {
		banten: '<path d="M4 15h16l-2 4H6z"/><path d="M12 5c1.6 1.6 1.6 3.8 0 5.4-1.6-1.6-1.6-3.8 0-5.4z"/><path d="M7.5 9.5c2 .4 3.4 1.8 4.5 3.8M16.5 9.5c-2 .4-3.4 1.8-4.5 3.8"/>',
		pemuput: '<path d="M12 3v2"/><path d="M6.5 16c0-6 2.2-9 5.5-9s5.5 3 5.5 9"/><path d="M5 16h14"/><path d="M10 19a2 2 0 0 0 4 0"/>',
		catering: '<path d="M4 12h16a8 8 0 0 1-16 0z"/><path d="M12 4v3M8.5 5v2M15.5 5v2"/>',
		dekorasi: '<circle cx="12" cy="12" r="2"/><path d="M12 4c2 2 2 4 0 6-2-2-2-4 0-6zM12 14c2 2 2 4 0 6-2-2-2-4 0-6zM4 12c2-2 4-2 6 0-2 2-4 2-6 0zM14 12c2-2 4-2 6 0-2 2-4 2-6 0z"/>',
		mua: '<path d="M14 4l6 6-8 8-6-6z"/><path d="M6 12l-2 8 8-2"/>',
		busana: '<path d="M12 7a2 2 0 1 1 2-2"/><path d="M12 7v2"/><path d="M3 18l9-6 9 6z"/>',
		foto: '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
		hiburan: '<path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/>',
		venue: '<path d="M3 20h18M5 20V10M19 20V10M3 10l9-6 9 6M9 20v-5h6v5"/>',
		undangan: '<path d="M3 6h18v12H3z"/><path d="M3 7l9 6 9-6"/>',
		lain: '<path d="M6 12h.01M12 12h.01M18 12h.01" stroke-width="3"/>',
		gear: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
		check: '<path d="M5 12l5 5 9-10"/>',
		close: '<path d="M6 6l12 12M18 6L6 18"/>',
		back: '<path d="M15 6l-6 6 6 6"/>',
		chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
		store: '<path d="M4 9l1.5-5h13L20 9"/><path d="M4 9v11h16V9"/><path d="M4 9a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0"/>',
		cal: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		wallet: '<path d="M3 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H3z"/><path d="M3 7l12-4v4"/><circle cx="16.5" cy="13.5" r="1.2"/>',
		list: '<path d="M9 6h12M9 12h12M9 18h12"/><path d="M3.5 6l1 1 2-2M3.5 12l1 1 2-2M3.5 18l1 1 2-2"/>',
		spark: '<path d="M12 3l1.6 5.4L19 10l-5.4 1.6L12 17l-1.6-5.4L5 10l5.4-1.6z"/>',
		heart: '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
		search: '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
		camera: '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
		sliders: '<path d="M4 6h9M17 6h3M4 12h3M11 12h9M4 18h11M19 18h1"/><circle cx="15" cy="6" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="18" r="2"/>'
	};
	function icon(name) {
		return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' + (I[name] || I.lain) + '</svg>';
	}
	function catInfo(id) {
		var keys = Object.keys(U.kategori);
		var k = U.kategori[id] ? id : 'lain';
		var planCat = S.plan && (S.plan.data.kategori || []).filter(function (c) { return c.id === id; })[0];
		return {
			nama: planCat ? planCat.nama : (U.kategori[k] ? U.kategori[k].nama : id),
			ikon: U.kategori[k] ? U.kategori[k].ikon : 'lain',
			tone: TONES[Math.max(0, keys.indexOf(k)) % TONES.length]
		};
	}
	function catIcon(id, foto) {
		var c = catInfo(id);
		return '<span class="uvc-ic uvc-tone-' + c.tone + '">' + (foto ? '<img src="' + esc(foto) + '" alt="">' : icon(c.ikon)) + '</span>';
	}
	/* Nomor HP/WA → tautan wa.me; selain itu tidak ditautkan. */
	function waLink(kontak) {
		var n = String(kontak || '').replace(/\D/g, '');
		if (n.charAt(0) === '0') n = '62' + n.slice(1);
		return n.length >= 9 && n.length <= 15 ? 'https://wa.me/' + n : '';
	}
	var dirById = {};
	(U.direktori || []).forEach(function (v) { dirById[v.id] = v; });

	function toast(msg) {
		var t = document.createElement('div');
		t.className = 'uvc-toast';
		t.setAttribute('role', 'status');
		t.textContent = msg;
		document.body.appendChild(t);
		setTimeout(function () { t.remove(); }, 2400);
	}

	function api(path, method, body) {
		return fetch(U.api + path, {
			method: method || 'GET',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': U.nonce, 'Content-Type': 'application/json' },
			body: body ? JSON.stringify(body) : undefined
		}).then(function (r) {
			return r.json().catch(function () { return {}; }).then(function (j) {
				if (!r.ok) throw new Error(j.message || 'Gagal menghubungi server.');
				return j;
			});
		});
	}

	function planUrl(id) {
		if (U.context === 'portal') return U.appUrl.replace(/\/?$/, '/') + (id ? id + '/' : '');
		var u = new URL(location.href);
		if (id) u.searchParams.set('rencana', id); else u.searchParams.delete('rencana');
		return u.toString();
	}

	/* ---------------------------------------------------------------
	 * Perhitungan
	 * ------------------------------------------------------------ */
	function booked(v) { return v.status === 'dp' || v.status === 'lunas'; }
	function calc() {
		var d = S.plan.data, ctx = S.plan.ctx || {};
		var used = 0, paid = 0, perCat = {}, cash = 0, cashN = 0;
		d.vendor.forEach(function (v) {
			if (!booked(v)) return;
			used += +v.harga || 0;
			paid += +v.dibayar || 0;
			perCat[v.kategori] = (perCat[v.kategori] || 0) + (+v.harga || 0);
			var dv = v.dir && dirById[v.dir];
			if (dv && dv.cashback) { cash += dv.cashback; cashN++; }
		});
		var auto = ctx.auto || {};
		var done = d.checklist.filter(function (c) { return c.done || (c.auto && auto[c.auto]); }).length;
		var tanggal = (ctx.undangan && ctx.undangan.tanggal) || d.tanggal || d.dewasa || '';
		return {
			used: used, paid: paid, perCat: perCat, cash: cash, cashN: cashN,
			lunas: d.vendor.filter(function (v) { return v.status === 'lunas'; }).length,
			done: done, total: d.checklist.length, tanggal: tanggal, sisaHari: daysUntil(tanggal)
		};
	}

	/* ---------------------------------------------------------------
	 * Simpan otomatis
	 * ------------------------------------------------------------ */
	function changed() {
		S.dirty = true;
		setSaveState('Menyimpan…');
		clearTimeout(S.timer);
		S.timer = setTimeout(save, 700);
	}
	function save() {
		if (!S.plan || S.saving) return;
		S.saving = true;
		S.dirty = false;
		api('rencana/' + S.plan.id, 'POST', { data: S.plan.data })
			.then(function (r) {
				S.plan.ctx = r.ctx;
				if (!S.dirty) {
					S.plan.data = r.data;
					setSaveState('Tersimpan');
				}
			})
			.catch(function (e) { setSaveState('Gagal menyimpan'); toast(e.message); })
			.then(function () {
				S.saving = false;
				if (S.dirty) { clearTimeout(S.timer); S.timer = setTimeout(save, 300); }
			});
	}
	function setSaveState(t) {
		var el = root.querySelector('[data-save]');
		if (el) el.textContent = t;
	}
	window.addEventListener('beforeunload', function (e) {
		if (S.dirty || S.saving) { e.preventDefault(); e.returnValue = ''; }
	});

	/* ---------------------------------------------------------------
	 * Tampilan: daftar rencana
	 * ------------------------------------------------------------ */
	function head(kicker, title, extra) {
		return '<header class="uvc-head"><div><p class="uvc-kicker">' + esc(kicker) + ' ' + icon('spark').replace('<svg', '<svg width="12" height="12"') + '</p>' +
			'<h1 class="uvc-h1">' + esc(title) + '</h1></div><div class="uvc-head__right">' + (extra || '') +
			'<span class="uvc-avatar" aria-hidden="true">' + esc(U.inisial || 'U') + '</span></div></header>';
	}

	function viewList() {
		var pre = new URLSearchParams(location.search).get('undangan');
		var h = head(greeting() + ', ' + U.nama, 'RAB Pernikahan');
		if (U.rencana.length) {
			h += '<div class="uvc-plans">' + U.rencana.map(function (p) {
				var pct = p.anggaran ? Math.round(p.terpakai / p.anggaran * 100) : 0;
				return '<button type="button" class="uvc-card uvc-plan" data-act="open" data-id="' + p.id + '">' +
					'<span class="uvc-plan__top"><strong>' + esc(p.nama) + '</strong><span class="uvc-muted uvc-small">' + esc(p.tanggal ? fmtDate(p.tanggal) : 'Tanggal belum ditentukan') + '</span></span>' +
					'<span class="uvc-bar' + (pct > 100 ? ' is-over' : '') + '"><i style="width:' + Math.min(100, pct) + '%"></i></span>' +
					'<span class="uvc-bar-meta"><span><b>' + rpShort(p.terpakai) + '</b> dari ' + rpShort(p.anggaran) + '</span><span class="uvc-muted">' + (p.undangan ? esc(p.undangan) : 'Belum terhubung undangan') + '</span></span>' +
					'</button>';
			}).join('') + '</div>';
		} else {
			h += '<div class="uvc-empty">Belum ada rencana. Mulai dari templat biaya pernikahan Bali di bawah ini.</div>';
		}
		h += '<section class="uvc-sec"><div class="uvc-sec__head"><p class="uvc-eyebrow">Buat rencana baru</p></div><form class="uvc-card uvc-form" data-form="create">' +
			'<fieldset style="border:0;padding:0;margin:0"><legend class="uvc-small uvc-muted" style="margin-bottom:8px">Pilih templat anggaran (bisa diubah kapan saja)</legend><div class="uvc-packs">' +
			Object.keys(U.paket).map(function (k) {
				var p = U.paket[k];
				return '<label class="uvc-pack"><input type="radio" name="paket" value="' + k + '"' + (k === 'menengah' ? ' checked' : '') + '><b>' + esc(rpBig(p.anggaran).v + ' ' + rpBig(p.anggaran).u) + '</b><span><strong>' + esc(p.nama) + '</strong> · ' + esc(p.ket) + '</span></label>';
			}).join('') + '</div></fieldset>';
		if (U.undangan.length) {
			h += '<label class="uvc-field"><span>Hubungkan dengan undangan</span><select name="undangan"><option value="0">Tanpa undangan</option>' +
				U.undangan.map(function (u) { return '<option value="' + u.id + '"' + (String(u.id) === pre ? ' selected' : '') + '>' + esc(u.judul) + (u.tanggal ? ' · ' + fmtDate(u.tanggal) : '') + '</option>'; }).join('') +
				'</select><small>Nama, tanggal acara, status undangan & Kamera Tamu ikut tampil di dashboard.</small></label>';
		} else if (U.buatUndangan) {
			h += '<p class="uvc-small uvc-muted">Belum punya undangan? <a href="' + esc(U.buatUndangan) + '">Buat undangan digital</a> lalu hubungkan dari pengaturan rencana.</p>';
		}
		h += '<div><button class="uvc-btn" type="submit">Buat dari templat</button></div></form></section>';
		return h;
	}

	/* ---------------------------------------------------------------
	 * Tampilan: rencana
	 * ------------------------------------------------------------ */
	var TABS = [
		['dashboard', 'Dashboard', 'chart'],
		['vendor', 'Vendor', 'store'],
		['dewasa', 'Dewasa Ayu', 'cal'],
		['cashback', 'Cashback', 'wallet'],
		['checklist', 'Checklist', 'list']
	];

	function viewPlan() {
		var d = S.plan.data, c = calc();
		var heads = {
			dashboard: [greeting(), d.nama],
			vendor: [(U.direktori.length || 0) + ' vendor partner', 'Database Vendor'],
			dewasa: ['Hari baik', 'Kalender Dewasa Ayu'],
			cashback: ['Balik modal', 'Cashback Vendor'],
			checklist: ['Tinggal centang', 'Checklist 12 Bulan']
		};
		var extra = '<button type="button" class="uvc-icon-btn" data-act="list" aria-label="Semua rencana">' + icon('back') + '</button>' +
			'<button type="button" class="uvc-icon-btn" data-act="settings" aria-label="Atur rencana">' + icon('gear') + '</button>';
		var h = head(heads[S.tab][0], heads[S.tab][1], extra);
		h += '<p class="uvc-save-state" data-save aria-live="polite"></p>';
		h += '<nav class="uvc-tabs" aria-label="Bagian rencana">' + TABS.map(function (t) {
			return '<button type="button" class="uvc-tab' + (S.tab === t[0] ? ' is-active' : '') + '" data-act="tab" data-tab="' + t[0] + '"' + (S.tab === t[0] ? ' aria-current="page"' : '') + '>' + icon(t[2]) + esc(t[1]) + '</button>';
		}).join('') + '</nav>';
		h += ({ dashboard: tabDashboard, vendor: tabVendor, dewasa: tabDewasa, cashback: tabCashback, checklist: tabChecklist })[S.tab](d, c);
		return h;
	}

	function tabDashboard(d, c) {
		var big = rpBig(d.anggaran), pct = d.anggaran ? Math.round(c.used / d.anggaran * 100) : 0, over = c.used > d.anggaran;
		var h = '<section class="uvc-card uvc-card--hero"><p class="uvc-eyebrow">Total anggaran</p><p class="uvc-big">' + esc(big.v) + (big.u ? '<small>' + big.u + '</small>' : '') + '</p>' +
			'<div class="uvc-bar' + (over ? ' is-over' : '') + '" role="progressbar" aria-valuenow="' + pct + '" aria-valuemin="0" aria-valuemax="100" aria-label="Anggaran terpakai"><i style="width:' + Math.min(100, pct) + '%"></i></div>' +
			'<div class="uvc-bar-meta"><span><b' + (over ? ' class="is-over"' : '') + '>' + rpShort(c.used) + ' terpakai (' + pct + '%)</b></span><span class="uvc-muted' + (over ? ' is-over' : '') + '">' + (over ? 'Lebih ' + rpShort(c.used - d.anggaran) : 'Sisa ' + rpShort(d.anggaran - c.used)) + '</span></div>' +
			'<p class="uvc-small uvc-muted" style="margin-top:6px">Sudah dibayar ' + rpShort(c.paid) + ' · ' + esc(d.tamu ? num(d.tamu) + ' tamu' : '') + '</p></section>';

		var hari = c.sisaHari == null ? '—' : c.sisaHari > 0 ? c.sisaHari : c.sisaHari === 0 ? 'Hari H' : 'Usai';
		var hariLbl = c.sisaHari == null ? 'Tentukan tanggal' : c.sisaHari > 0 ? 'Hari lagi · ' + fmtDate(c.tanggal) : fmtDate(c.tanggal);
		h += '<div class="uvc-grid">' +
			stat('spark', 'gold', d.vendor.length, 'Total vendor', 'vendor') +
			stat('check', 'sage', c.lunas, 'Vendor lunas', 'vendor') +
			stat('heart', 'rose', hari, hariLbl, 'dewasa') +
			stat('list', 'sky', c.done + '/' + c.total, 'Checklist', 'checklist') +
			'</div>';

		var cats = (d.kategori || []).slice().sort(function (a, b) { return b.porsi - a.porsi; });
		var porsiTotal = cats.reduce(function (s, k) { return s + (+k.porsi || 0); }, 0), porsiOk = Math.abs(porsiTotal - 100) <= 0.5;
		h += '<section class="uvc-sec"><div class="uvc-sec__head uvc-sec__head--porsi"><p class="uvc-eyebrow">Distribusi anggaran</p>' +
			'<button type="button" class="uvc-porsi-btn' + (porsiOk ? '' : ' is-warn') + '" data-act="porsi">' + icon('sliders') + '<span>Atur porsi anggaran</span><small>' + (porsiOk ? 'Total 100%' : 'Total ' + dec(porsiTotal) + '% · perlu 100%') + '</small></button></div><div class="uvc-card uvc-dist">' +
			cats.map(function (k) {
				var alok = d.anggaran * (k.porsi / 100), real = c.perCat[k.id] || 0;
				var w = alok ? Math.round(real / alok * 100) : (real ? 100 : 0);
				return '<div class="uvc-dist__row"><span>' + esc(k.nama) + '</span><span class="uvc-bar' + (real > alok ? ' is-over' : '') + '" title="' + esc(rp(real) + ' dari ' + rp(alok)) + '"><i style="width:' + Math.min(100, w) + '%"></i></span>' +
					'<span class="uvc-dist__val"><b>' + dec(k.porsi) + '%</b> · ' + rpShort(real) + '/' + rpShort(alok) + '</span></div>';
			}).join('') + '</div><p class="uvc-note">Persen = porsi anggaran tiap kategori. Batang = biaya vendor yang sudah DP/lunas dibanding porsinya.</p></section>';

		h += sectionIntegrasi();
		return h;
	}
	function stat(ic, tone, value, label, tab) {
		return '<button type="button" class="uvc-card uvc-stat" data-act="tab" data-tab="' + tab + '" style="text-align:left;cursor:pointer"><span class="uvc-stat__ic uvc-tone-' + tone + '">' + icon(ic) + '</span><b>' + esc(value) + '</b><span>' + esc(label) + '</span></button>';
	}

	function sectionIntegrasi() {
		var ctx = S.plan.ctx || {}, u = ctx.undangan, k = ctx.kamera;
		var h = '<section class="uvc-sec"><div class="uvc-sec__head"><p class="uvc-eyebrow">Undangan & Kamera Tamu</p></div><div class="uvc-card">';
		if (u) {
			h += '<div class="uvc-link-card">' + catIcon('undangan') + '<div class="uvc-item__body"><span class="uvc-item__title">' + esc(u.judul) + '</span><span class="uvc-item__sub">' +
				(u.status === 'publish' ? '<span class="uvc-badge">Terbit</span>' : '<span class="uvc-badge uvc-badge--muted">Draf</span>') + (u.tanggal ? ' · ' + fmtDate(u.tanggal, true) : '') + '</span></div>' +
				'<div class="uvc-actions">' + (u.lihat ? '<a class="uvc-btn uvc-btn--ghost uvc-btn--sm" href="' + esc(u.lihat) + '" target="_blank" rel="noopener">Lihat</a>' : '') + (u.edit ? '<a class="uvc-btn uvc-btn--ghost uvc-btn--sm" href="' + esc(u.edit) + '">Edit</a>' : '') + '</div></div>';
			if (k) {
				var st = { aktif: 'Kamera terbuka', belum: 'Belum dibuka', selesai: 'Sudah ditutup', nonaktif: 'Nonaktif' }[k.status] || k.status;
				h += '<div class="uvc-link-card"><span class="uvc-ic uvc-tone-sage">' + icon('camera') + '</span><div class="uvc-item__body"><span class="uvc-item__title">Kamera Tamu · ' + esc(st) + '</span><span class="uvc-item__sub">' + num(k.foto) + ' foto dari ' + num(k.tamu) + ' tamu</span></div>' +
					(k.galeri ? '<a class="uvc-btn uvc-btn--ghost uvc-btn--sm" href="' + esc(k.galeri) + '">Galeri</a>' : '') + '</div>';
			}
		} else {
			h += '<p class="uvc-muted" style="margin-bottom:12px">Hubungkan rencana ini dengan undangan digital agar tanggal acara, status undangan, dan foto Kamera Tamu tampil di sini serta checklist tercentang otomatis.</p><div class="uvc-actions">' +
				(U.undangan.length ? '<button type="button" class="uvc-btn uvc-btn--sm" data-act="settings">Hubungkan undangan</button>' : '') +
				(U.buatUndangan ? '<a class="uvc-btn uvc-btn--ghost uvc-btn--sm" href="' + esc(U.buatUndangan) + '">Buat undangan</a>' : '') + '</div>';
		}
		return h + '</div></section>';
	}

	function tabVendor(d) {
		var h = '<section><div class="uvc-sec__head"><p class="uvc-eyebrow">Vendor tersimpan</p><button type="button" class="uvc-link" data-act="vendor-new">+ Tambah</button></div>';
		if (d.vendor.length) {
			h += '<ul class="uvc-list uvc-card" style="padding:4px 16px">' + d.vendor.map(function (v, i) {
				var dv = v.dir && dirById[v.dir];
				return '<li><button type="button" class="uvc-item uvc-item--btn" data-act="vendor-edit" data-i="' + i + '">' + catIcon(v.kategori, dv && dv.foto) +
					'<span class="uvc-item__body"><span class="uvc-item__title">' + esc(v.nama) + (v.dir ? '' : ' <span class="uvc-badge uvc-badge--muted">Vendor sendiri</span>') + '</span><span class="uvc-item__sub">' + esc(v.catatan || catInfo(v.kategori).nama) + '</span>' +
					(!v.dir && (v.wilayah || v.kontak) ? '<span class="uvc-item__sub">' + esc([v.wilayah, v.kontak].filter(Boolean).join(' · ')) + '</span>' : '') + '</span>' +
					'<span class="uvc-item__end"><span class="uvc-price">' + rpShort(v.harga) + '</span><span class="uvc-dot uvc-dot--' + v.status + '" title="' + esc(U.status[v.status]) + '"></span></span></button></li>';
			}).join('') + '</ul><div class="uvc-legend"><span><i class="uvc-dot uvc-dot--lunas"></i>Lunas</span><span><i class="uvc-dot uvc-dot--dp"></i>DP</span><span><i class="uvc-dot"></i>Disimpan</span></div>';
		} else {
			h += '<div class="uvc-empty">Belum ada vendor. Simpan dari direktori partner di bawah, atau tambahkan vendor sendiri.</div>';
		}
		h += '</section>';

		var cats = ['semua'].concat(Object.keys(U.kategori).filter(function (k) { return U.direktori.some(function (v) { return v.kategori === k; }); }));
		var q = S.q.trim().toLowerCase();
		var list = U.direktori.filter(function (v) {
			return (S.filter === 'semua' || v.kategori === S.filter) &&
				(!q || [v.nama, v.deskripsi, v.wilayah].join(' ').toLowerCase().indexOf(q) !== -1);
		});
		var saved = {};
		d.vendor.forEach(function (v) { if (v.dir) saved[v.dir] = true; });
		h += '<section class="uvc-sec"><div class="uvc-sec__head"><p class="uvc-eyebrow">Direktori vendor partner</p></div>' +
			'<label class="uvc-search">' + icon('search') + '<input type="search" data-bind="q" value="' + esc(S.q) + '" placeholder="Cari nama vendor, layanan, atau wilayah" aria-label="Cari vendor partner"></label>' +
			'<div class="uvc-chips" role="group" aria-label="Saring kategori">' +
			cats.map(function (k) { return '<button type="button" class="uvc-chip' + (S.filter === k ? ' is-active' : '') + '" data-act="filter" data-k="' + k + '" aria-pressed="' + (S.filter === k) + '">' + esc(k === 'semua' ? 'Semua' : catInfo(k).nama) + '</button>'; }).join('') + '</div>';
		h += list.length ? '<ul class="uvc-list uvc-card" style="padding:4px 16px">' + list.map(function (v) {
			return '<li class="uvc-item">' + catIcon(v.kategori, v.foto) + '<span class="uvc-item__body"><span class="uvc-item__title">' + esc(v.nama) + '</span><span class="uvc-item__sub">' + esc([v.deskripsi, v.wilayah].filter(Boolean).join(' · ')) + '</span>' +
				'<span class="uvc-item__sub">mulai <b class="uvc-price">' + rpShort(v.harga) + '</b>' + (v.cashback ? ' · <span class="uvc-plus">cashback ' + rpShort(v.cashback) + '</span>' : '') + '</span></span>' +
				'<span class="uvc-item__end">' + (saved[v.id] ? '<span class="uvc-badge">Tersimpan</span>' : '<button type="button" class="uvc-pill-btn" data-act="dir-save" data-id="' + v.id + '">Simpan</button>') +
				(v.wa ? '<a class="uvc-small" href="' + esc(v.wa) + '" target="_blank" rel="noopener">WhatsApp</a>' : '') + '</span></li>';
		}).join('') + '</ul>' : '<div class="uvc-empty">' + (q ? 'Tidak ada vendor partner untuk “' + esc(S.q.trim()) + '”.' : 'Belum ada vendor partner di kategori ini.') + '</div>';
		var kat = S.filter === 'semua' ? '' : S.filter;
		h += '<div class="uvc-add-own">' + icon('store') + '<div class="uvc-add-own__body"><b>Vendor Anda tidak ada di daftar?</b><span>Tambahkan sendiri: harga, pembayaran, dan kontaknya ikut tercatat di rencana.</span></div>' +
			'<button type="button" class="uvc-pill-btn" data-act="vendor-new" data-k="' + esc(kat) + '" data-nama="' + esc(list.length ? '' : S.q.trim()) + '">' +
			(q && !list.length ? 'Tambahkan “' + esc(S.q.trim()) + '”' : '+ Vendor sendiri') + '</button></div>';
		return h + '</section>';
	}

	function tabDewasa(d, c) {
		var ctx = S.plan.ctx || {}, chosen = d.dewasa, today = todayYmd();
		var list = (U.dewasa || []).filter(function (x) { return x.tanggal >= today; });
		var hero = chosen || (list[0] && list[0].tanggal), hp = pawukon(hero);
		var h = '';
		if (hp) {
			h += '<section class="uvc-card uvc-card--hero"><p class="uvc-eyebrow">' + (chosen ? 'Hari baik pilihan' : 'Hari baik terdekat') + '</p><p class="uvc-hero-title">' + esc(hp.saptawara + ' ' + hp.pancawara) + '</p>' +
				'<div class="uvc-hero-meta"><b>Wuku ' + esc(hp.wuku) + ' · ' + esc(weekday(hero) + ', ' + fmtDate(hero, true)) + '</b>' + warigaChips(wariga(hero)) +
				(chosen ? '<button type="button" class="uvc-link" data-act="dewasa-clear">Batalkan pilihan</button>' : '') + '</div>' +
				(ctx.undangan && ctx.undangan.tanggal && chosen && ctx.undangan.tanggal !== chosen ? '<p class="uvc-small uvc-muted" style="margin-top:10px">Tanggal di undangan: ' + esc(fmtDate(ctx.undangan.tanggal, true)) + '. Ubah di editor undangan bila perlu.</p>' : '') + '</section>';
		}
		h += '<section class="uvc-sec"><div class="uvc-sec__head"><p class="uvc-eyebrow">Daftar hari baik</p></div>';
		h += list.length ? '<ul class="uvc-list uvc-card" style="padding:4px 16px">' + list.map(function (x) {
			var p = parseYmd(x.tanggal), on = chosen === x.tanggal;
			return '<li class="uvc-item"><span class="uvc-date"><b>' + String(p.d).padStart(2, '0') + '</b><span>' + BLN[p.m - 1] + ' ' + String(p.y).slice(2) + '</span></span>' +
				'<span class="uvc-item__body"><span class="uvc-item__title">' + esc(x.saptawara + ' ' + x.pancawara) + '</span><span class="uvc-item__sub">Wuku ' + esc(x.wuku) + (x.catatan ? ' · ' + esc(x.catatan) : '') + '</span></span>' +
				'<button type="button" class="uvc-pill-btn' + (on ? ' is-on' : '') + '" data-act="dewasa-pick" data-d="' + x.tanggal + '" aria-pressed="' + on + '">' + (on ? 'Dipilih' : 'Pilih') + '</button></li>';
		}).join('') + '</ul>' : '<div class="uvc-empty">Belum ada daftar hari baik mendatang. Cek tanggal sendiri di bawah.</div>';
		var bulan = S.cek || hero || today;
		h += '<p class="uvc-note"><a href="' + esc(dewasaBulanUrl(bulan)) + '" target="_blank" rel="noopener">Lihat dewasa ayu Manusa Yadnya bulan ' + esc(BULAN[parseYmd(bulan).m - 1] + ' ' + parseYmd(bulan).y) + ' di kalenderbali.com ↗</a></p></section>';

		var cp = pawukon(S.cek), cw = cp && wariga(S.cek);
		h += '<section class="uvc-sec"><div class="uvc-sec__head"><p class="uvc-eyebrow">Cek wewaran tanggal</p></div><div class="uvc-card"><div class="uvc-check-date"><label class="uvc-field"><span>Tanggal</span><input type="date" data-bind="cek" value="' + esc(S.cek) + '"></label></div>' +
			(cp ? '<div class="uvc-result"><div><b style="font:400 22px/1.2 var(--uvc-serif)">' + esc(cp.saptawara + ' ' + cp.pancawara) + '</b><p class="uvc-small uvc-muted">Wuku ' + esc(cp.wuku) + ' · ' + esc(weekday(S.cek) + ', ' + fmtDate(S.cek, true)) + '</p>' + warigaChips(cw) + '</div>' +
				'<button type="button" class="uvc-pill-btn' + (chosen === S.cek ? ' is-on' : '') + '" data-act="dewasa-pick" data-d="' + esc(S.cek) + '">' + (chosen === S.cek ? 'Dipilih' : 'Pilih tanggal ini') + '</button></div>' : '') +
			(cw ? warigaDetail(S.cek, cw) : '') + '</div><p class="uvc-note">Wewaran, wuku, sasih, dan penanggal/pangelong dihitung otomatis dan sudah dicocokkan dengan kalenderbali.com. Hari baik (Dewasa Ayu) tetap konfirmasikan ke sulinggih atau griya keluarga.</p></section>';
		return h;
	}

	function tabCashback(d, c) {
		var big = rpBig(c.cash);
		var mine = d.vendor.filter(function (v) { var dv = v.dir && dirById[v.dir]; return dv && dv.cashback; });
		var h = '<section class="uvc-card uvc-card--hero"><p class="uvc-eyebrow">Total cashback terkumpul</p><p class="uvc-big">' + (c.cash >= 1e6 ? esc(big.v) + '<small>' + big.u + '</small>' : esc('Rp ' + Math.round(c.cash / 1e3)) + '<small>rb</small>') + '</p>' +
			'<div class="uvc-bar-meta"><span class="uvc-plus">▲ dari ' + c.cashN + ' vendor partner</span><span class="uvc-muted">sesuai ketentuan partner</span></div></section>';
		h += '<section class="uvc-sec"><div class="uvc-sec__head"><p class="uvc-eyebrow">Cashback per vendor</p></div>';
		h += mine.length ? '<ul class="uvc-list uvc-card" style="padding:4px 16px">' + mine.map(function (v) {
			var dv = dirById[v.dir];
			return '<li class="uvc-item">' + catIcon(v.kategori, dv.foto) + '<span class="uvc-item__body"><span class="uvc-item__title">' + esc(v.nama) + '</span><span class="uvc-item__sub">' + (booked(v) ? 'sudah dibooking' : 'belum dibooking') + '</span></span>' +
				'<span class="' + (booked(v) ? 'uvc-plus' : 'uvc-muted') + '">+' + rpShort(dv.cashback) + '</span></li>';
		}).join('') + '</ul>' : '<div class="uvc-empty">Simpan vendor partner bertanda cashback dari tab Vendor, lalu ubah statusnya menjadi DP atau Lunas.</div>';
		var more = U.direktori.filter(function (v) { return v.cashback && !d.vendor.some(function (x) { return x.dir === v.id; }); });
		if (more.length) {
			h += '<p class="uvc-group-title">Peluang cashback lain</p><ul class="uvc-list uvc-card" style="padding:4px 16px">' + more.map(function (v) {
				return '<li class="uvc-item">' + catIcon(v.kategori, v.foto) + '<span class="uvc-item__body"><span class="uvc-item__title">' + esc(v.nama) + '</span><span class="uvc-item__sub">' + esc(v.deskripsi) + '</span></span><span class="uvc-item__end"><span class="uvc-plus">+' + rpShort(v.cashback) + '</span><button type="button" class="uvc-pill-btn" data-act="dir-save" data-id="' + v.id + '">Simpan</button></span></li>';
			}).join('') + '</ul>';
		}
		h += '<p class="uvc-note">✦ Booking pakai kode voucher <b>' + esc(U.voucher) + '</b> untuk klaim cashback. <button type="button" class="uvc-link" data-act="copy-voucher" style="letter-spacing:.08em">Salin kode</button></p></section>';
		return h;
	}

	function tabChecklist(d, c) {
		var auto = (S.plan.ctx || {}).auto || {}, pct = c.total ? Math.round(c.done / c.total * 100) : 0;
		var h = '<section class="uvc-card uvc-card--hero"><p class="uvc-eyebrow">Progress persiapan</p><p class="uvc-big" style="font-size:40px">' + c.done + '<small>/ ' + c.total + ' selesai</small></p>' +
			'<div class="uvc-bar" role="progressbar" aria-valuenow="' + pct + '" aria-valuemin="0" aria-valuemax="100" aria-label="Checklist selesai"><i style="width:' + pct + '%"></i></div></section>';
		var groups = [];
		d.checklist.forEach(function (it, i) {
			var g = groups.filter(function (x) { return x.name === it.bulan; })[0];
			if (!g) { g = { name: it.bulan, items: [] }; groups.push(g); }
			g.items.push({ it: it, i: i });
		});
		groups.forEach(function (g) {
			h += '<p class="uvc-group-title">' + esc(g.name || 'Lainnya') + '</p><div class="uvc-card" style="padding:2px 16px">' + g.items.map(function (x) {
				var isAuto = x.it.auto && auto[x.it.auto], on = x.it.done || isAuto;
				return '<label class="uvc-check"><input type="checkbox" data-bind="check" data-i="' + x.i + '"' + (on ? ' checked' : '') + (isAuto ? ' disabled' : '') + '><span class="uvc-box">' + icon('check') + '</span><span class="uvc-check__text">' + esc(x.it.teks) + '</span>' +
					(isAuto ? '<span class="uvc-auto">otomatis</span>' : '') + '</label>';
			}).join('') + '</div>';
		});
		h += '<form class="uvc-sec uvc-check-date" data-form="add-task"><label class="uvc-field"><span>Tambah tugas</span><input name="teks" maxlength="120" placeholder="mis. Pesan tenda untuk keluarga" required></label><button class="uvc-btn uvc-btn--sm" type="submit">Tambah</button></form>';
		h += '<p class="uvc-note">Butir bertanda "otomatis" tercentang sendiri dari undangan digital, Kamera Tamu, dan hari baik yang dipilih.</p>';
		return h;
	}

	/* ---------------------------------------------------------------
	 * Lembar: vendor & pengaturan
	 * ------------------------------------------------------------ */
	var sheet = null;
	function openSheet(title, body, onReady) {
		closeSheet();
		sheet = document.createElement('div');
		sheet.className = 'uvc-sheet';
		sheet.innerHTML = '<div class="uvc-sheet__panel" role="dialog" aria-modal="true" aria-label="' + esc(title) + '"><div class="uvc-sheet__head"><h3>' + esc(title) + '</h3><button type="button" class="uvc-icon-btn" data-close aria-label="Tutup">' + icon('close') + '</button></div>' + body + '</div>';
		// Lembar berada di luar root, jadi warnai lewat kelas aplikasi.
		sheet.classList.add('uvc-app');
		sheet.style.maxWidth = 'none'; sheet.style.margin = '0'; sheet.style.padding = '0';
		document.body.appendChild(sheet);
		sheet.addEventListener('click', function (e) { if (e.target === sheet || e.target.closest('[data-close]')) closeSheet(); });
		document.addEventListener('keydown', escClose);
		var first = sheet.querySelector('input,select,button:not([data-close])');
		if (first) first.focus();
		if (onReady) onReady(sheet);
	}
	function escClose(e) { if (e.key === 'Escape') closeSheet(); }
	function closeSheet() {
		if (sheet) { sheet.remove(); sheet = null; document.removeEventListener('keydown', escClose); }
	}

	function vendorSheet(i, preset) {
		var d = S.plan.data, isNew = i == null, p = preset || {};
		var kat = (d.kategori || []).some(function (k) { return k.id === p.kategori; }) ? p.kategori : 'catering';
		var v = isNew ? { nama: p.nama || '', kategori: kat, harga: 0, dibayar: 0, status: 'simpan', catatan: '', kontak: '', wilayah: '', dir: 0 } : d.vendor[i];
		var dv = v.dir && dirById[v.dir];
		var body = '<form class="uvc-form" data-sheet-form>' +
			'<label class="uvc-field"><span>Nama vendor</span><input name="nama" required maxlength="80" value="' + esc(v.nama) + '"></label>' +
			'<div class="uvc-row2"><label class="uvc-field"><span>Kategori</span><select name="kategori">' + (d.kategori || []).map(function (k) { return '<option value="' + esc(k.id) + '"' + (k.id === v.kategori ? ' selected' : '') + '>' + esc(k.nama) + '</option>'; }).join('') + '</select></label>' +
			'<label class="uvc-field"><span>Status</span><select name="status">' + Object.keys(U.status).map(function (s) { return '<option value="' + s + '"' + (s === v.status ? ' selected' : '') + '>' + esc(U.status[s]) + '</option>'; }).join('') + '</select></label></div>' +
			'<div class="uvc-row2"><label class="uvc-field"><span>Harga kesepakatan (Rp)</span><input name="harga" inputmode="numeric" value="' + esc(v.harga ? num(v.harga) : '') + '" data-money></label>' +
			'<label class="uvc-field"><span>Sudah dibayar (Rp)</span><input name="dibayar" inputmode="numeric" value="' + esc(v.dibayar ? num(v.dibayar) : '') + '" data-money></label></div>' +
			'<label class="uvc-field"><span>Catatan</span><input name="catatan" maxlength="160" value="' + esc(v.catatan) + '" placeholder="mis. Catering 300 pax, DP 30%"></label>' +
			(dv ? '' : '<div class="uvc-row2"><label class="uvc-field"><span>Kontak / WhatsApp</span><input name="kontak" maxlength="40" inputmode="tel" value="' + esc(v.kontak) + '" placeholder="mis. 0812 3456 7890"></label>' +
				'<label class="uvc-field"><span>Wilayah</span><input name="wilayah" maxlength="60" value="' + esc(v.wilayah) + '" placeholder="mis. Gianyar"></label></div>' +
				(waLink(v.kontak) ? '<p class="uvc-small"><a href="' + esc(waLink(v.kontak)) + '" target="_blank" rel="noopener">Hubungi lewat WhatsApp</a></p>' : '')) +
			(dv ? '<p class="uvc-small uvc-muted">Vendor partner' + (dv.cashback ? ' · cashback ' + rpShort(dv.cashback) + ' dengan kode ' + esc(U.voucher) : '') + (dv.wa ? ' · <a href="' + esc(dv.wa) + '" target="_blank" rel="noopener">WhatsApp</a>' : '') + '</p>' : '') +
			'<div class="uvc-sheet__actions">' + (isNew ? '<span></span>' : '<button type="button" class="uvc-btn uvc-btn--danger uvc-btn--sm" data-del>Hapus vendor</button>') + '<button class="uvc-btn" type="submit">Simpan</button></div></form>';
		openSheet(isNew ? 'Tambah vendor' : 'Ubah vendor', body, function (el) {
			moneyInputs(el);
			el.querySelector('form').addEventListener('submit', function (e) {
				e.preventDefault();
				var f = e.target, val = {
					id: v.id || uid(), nama: f.nama.value.trim(), kategori: f.kategori.value, status: f.status.value,
					harga: money(f.harga.value), dibayar: money(f.dibayar.value), catatan: f.catatan.value.trim(), dir: v.dir || 0,
					kontak: f.kontak ? f.kontak.value.trim() : (v.kontak || ''), wilayah: f.wilayah ? f.wilayah.value.trim() : (v.wilayah || '')
				};
				if (isNew) d.vendor.push(val); else d.vendor[i] = val;
				closeSheet(); render(); changed();
				if (isNew) toast(val.nama + ' ditambahkan ke rencana');
			});
			var del = el.querySelector('[data-del]');
			if (del) del.addEventListener('click', function () {
				if (!window.confirm('Hapus ' + v.nama + ' dari rencana?')) return;
				d.vendor.splice(i, 1); closeSheet(); render(); changed();
			});
		});
	}

	function settingsSheet(focus) {
		var d = S.plan.data, ctx = S.plan.ctx || {};
		var total = (d.kategori || []).reduce(function (s, k) { return s + (+k.porsi || 0); }, 0);
		var body = '<form class="uvc-form" data-sheet-form>' +
			'<label class="uvc-field"><span>Nama rencana</span><input name="nama" maxlength="120" required value="' + esc(d.nama) + '"></label>' +
			'<div class="uvc-row2"><label class="uvc-field"><span>Total anggaran (Rp)</span><input name="anggaran" inputmode="numeric" data-money value="' + esc(num(d.anggaran)) + '"></label>' +
			'<label class="uvc-field"><span>Perkiraan tamu</span><input name="tamu" type="number" min="0" value="' + esc(d.tamu) + '"></label></div>' +
			(U.undangan.length ? '<label class="uvc-field"><span>Undangan terhubung</span><select name="undangan"><option value="0">Tanpa undangan</option>' + U.undangan.map(function (u) { return '<option value="' + u.id + '"' + (u.id === d.undangan ? ' selected' : '') + '>' + esc(u.judul) + '</option>'; }).join('') + '</select></label>' : '') +
			'<label class="uvc-field"><span>Tanggal acara</span><input name="tanggal" type="date" value="' + esc(d.tanggal) + '"' + (ctx.undangan && ctx.undangan.tanggal ? ' disabled' : '') + '>' +
			(ctx.undangan && ctx.undangan.tanggal ? '<small>Mengikuti undangan: ' + esc(fmtDate(ctx.undangan.tanggal, true)) + '</small>' : '<small>Kosongkan untuk memakai hari baik yang dipilih.</small>') + '</label>' +
			'<fieldset class="uvc-field uvc-porsi-set" data-porsi style="border:0;padding:0;margin:0"><span>Porsi anggaran per kategori (%)</span><small class="uvc-porsi-hint">Bagi total anggaran ke tiap kategori. Jumlah semua porsi sebaiknya 100%.</small><div class="uvc-card" style="padding:8px 14px">' + (d.kategori || []).map(function (k, i) {
				return '<label class="uvc-dist__row" style="grid-template-columns:1fr 88px;padding:6px 0"><input name="kat-nama-' + i + '" value="' + esc(k.nama) + '" aria-label="Nama kategori" style="border:0;padding:4px 0;font:inherit;background:none">' +
					'<input name="kat-porsi-' + i + '" type="number" min="0" max="100" step="0.5" value="' + esc(k.porsi) + '" aria-label="Porsi ' + esc(k.nama) + ' persen" style="padding:8px 10px;border:1px solid var(--uvc-line);border-radius:10px;text-align:right"></label>';
			}).join('') + '</div><small data-porsi-total>Total ' + dec(total) + '%' + (Math.abs(total - 100) > 0.5 ? ' — sebaiknya 100%' : '') + '</small></fieldset>' +
			'<div class="uvc-sheet__actions"><span class="uvc-actions"><button type="button" class="uvc-btn uvc-btn--ghost uvc-btn--sm" data-csv>Ekspor CSV</button><button type="button" class="uvc-btn uvc-btn--danger uvc-btn--sm" data-del>Hapus rencana</button></span><button class="uvc-btn" type="submit">Simpan</button></div></form>';
		openSheet(focus === 'porsi' ? 'Atur porsi anggaran' : 'Atur rencana', body, function (el) {
			moneyInputs(el);
			if (focus === 'porsi') {
				var fs = el.querySelector('[data-porsi]');
				if (fs) {
					fs.classList.add('is-focus');
					setTimeout(function () {
						fs.scrollIntoView({ block: 'start', behavior: 'smooth' });
						var first = fs.querySelector('input[type=number]');
						if (first) { first.focus({ preventScroll: true }); }
					}, 80);
				}
			}
			var form = el.querySelector('form');
			form.addEventListener('input', function () {
				var t = 0;
				(d.kategori || []).forEach(function (k, i) { t += parseFloat(form['kat-porsi-' + i].value) || 0; });
				el.querySelector('[data-porsi-total]').textContent = 'Total ' + dec(t) + '%' + (Math.abs(t - 100) > 0.5 ? ' — sebaiknya 100%' : '');
			});
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				d.nama = form.nama.value.trim() || d.nama;
				d.anggaran = money(form.anggaran.value);
				d.tamu = parseInt(form.tamu.value, 10) || 0;
				if (form.undangan) d.undangan = parseInt(form.undangan.value, 10) || 0;
				if (!form.tanggal.disabled) d.tanggal = form.tanggal.value;
				(d.kategori || []).forEach(function (k, i) {
					k.nama = form['kat-nama-' + i].value.trim() || k.nama;
					k.porsi = parseFloat(form['kat-porsi-' + i].value) || 0;
				});
				closeSheet(); render(); changed();
			});
			el.querySelector('[data-csv]').addEventListener('click', exportCsv);
			el.querySelector('[data-del]').addEventListener('click', function () {
				if (!window.confirm('Hapus rencana "' + d.nama + '" secara permanen?')) return;
				api('rencana/' + S.plan.id, 'DELETE').then(function () {
					U.rencana = U.rencana.filter(function (p) { return p.id !== S.plan.id; });
					S.plan = null; S.view = 'list'; S.dirty = false; closeSheet(); history.replaceState(null, '', planUrl(0)); render(); toast('Rencana dihapus');
				}).catch(function (er) { toast(er.message); });
			});
		});
	}

	function money(s) { return parseInt(String(s).replace(/\D/g, ''), 10) || 0; }
	function moneyInputs(el) {
		Array.prototype.forEach.call(el.querySelectorAll('[data-money]'), function (inp) {
			inp.addEventListener('input', function () {
				var n = money(inp.value);
				inp.value = n ? num(n) : '';
			});
		});
	}

	function exportCsv() {
		var d = S.plan.data, c = calc(), rows = [['Bagian', 'Nama', 'Kategori', 'Status', 'Harga', 'Dibayar', 'Catatan', 'Kontak', 'Wilayah']];
		d.vendor.forEach(function (v) {
			var dv = v.dir && dirById[v.dir];
			rows.push(['Vendor', v.nama, catInfo(v.kategori).nama, U.status[v.status], v.harga, v.dibayar, v.catatan, dv ? dv.wa || '' : v.kontak || '', dv ? dv.wilayah || '' : v.wilayah || '']);
		});
		(d.kategori || []).forEach(function (k) { rows.push(['Porsi anggaran', k.nama, '', k.porsi + '%', Math.round(d.anggaran * k.porsi / 100), c.perCat[k.id] || 0, '']); });
		d.checklist.forEach(function (t) { rows.push(['Checklist', t.teks, t.bulan, t.done ? 'Selesai' : 'Belum', '', '', '']); });
		rows.push(['Ringkasan', 'Total anggaran', '', '', d.anggaran, c.used, 'Terpakai (DP/Lunas)']);
		var csv = '﻿' + rows.map(function (r) { return r.map(function (x) { return '"' + String(x == null ? '' : x).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
		var a = document.createElement('a');
		a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
		a.download = (d.nama || 'rencana-biaya').toLowerCase().replace(/[^a-z0-9]+/g, '-') + '.csv';
		document.body.appendChild(a); a.click(); a.remove();
	}

	/* ---------------------------------------------------------------
	 * Render & aksi
	 * ------------------------------------------------------------ */
	function render() {
		var y = window.scrollY;
		root.innerHTML = S.view === 'plan' && S.plan ? viewPlan() : viewList();
		window.scrollTo(0, y);
	}

	function openPlan(id, quiet) {
		root.innerHTML = '<p class="uvc-loading">Memuat rencana…</p>';
		return api('rencana/' + id).then(function (r) {
			S.plan = r; S.view = 'plan'; S.tab = S.tab || 'dashboard';
			if (!quiet) history.replaceState(null, '', planUrl(id));
			render();
		}).catch(function (e) { toast(e.message); S.view = 'list'; render(); });
	}

	root.addEventListener('click', function (e) {
		var a = e.target.closest('[data-act]');
		if (!a) return;
		var act = a.getAttribute('data-act'), d = S.plan && S.plan.data;
		if (act === 'open') openPlan(+a.getAttribute('data-id'));
		else if (act === 'list') {
			if (S.dirty) save();
			S.view = 'list'; S.plan = null; history.replaceState(null, '', planUrl(0));
			api('rencana').then(function (l) { U.rencana = l; render(); });
			render();
		}
		else if (act === 'tab') { S.tab = a.getAttribute('data-tab'); render(); window.scrollTo(0, Math.max(0, root.offsetTop - 20)); }
		else if (act === 'settings') settingsSheet();
		else if (act === 'porsi') settingsSheet('porsi');
		else if (act === 'vendor-new') vendorSheet(null, { kategori: a.getAttribute('data-k') || '', nama: a.getAttribute('data-nama') || '' });
		else if (act === 'vendor-edit') vendorSheet(+a.getAttribute('data-i'));
		else if (act === 'filter') { S.filter = a.getAttribute('data-k'); render(); }
		else if (act === 'dir-save') {
			var dv = dirById[+a.getAttribute('data-id')];
			if (!dv || d.vendor.some(function (v) { return v.dir === dv.id; })) return;
			d.vendor.push({ id: uid(), nama: dv.nama, kategori: dv.kategori, harga: dv.harga, dibayar: 0, status: 'simpan', catatan: dv.deskripsi, dir: dv.id });
			render(); changed(); toast(dv.nama + ' disimpan ke rencana');
		}
		else if (act === 'dewasa-pick') {
			var t = a.getAttribute('data-d');
			d.dewasa = d.dewasa === t ? '' : t;
			render(); changed();
		}
		else if (act === 'dewasa-clear') { d.dewasa = ''; render(); changed(); }
		else if (act === 'copy-voucher') {
			var done = function () { toast('Kode ' + U.voucher + ' disalin'); };
			if (navigator.clipboard) navigator.clipboard.writeText(U.voucher).then(done, function () { toast('Kode voucher: ' + U.voucher); });
			else toast('Kode voucher: ' + U.voucher);
		}
	});

	root.addEventListener('input', function (e) {
		if (e.target.getAttribute('data-bind') !== 'q') return;
		S.q = e.target.value;
		var pos = e.target.selectionStart;
		render();
		var inp = root.querySelector('[data-bind="q"]');
		if (inp) { inp.focus(); try { inp.setSelectionRange(pos, pos); } catch (er) {} }
	});

	root.addEventListener('change', function (e) {
		var b = e.target.getAttribute('data-bind');
		if (b === 'check') {
			var it = S.plan.data.checklist[+e.target.getAttribute('data-i')];
			it.done = e.target.checked;
			render(); changed();
		} else if (b === 'cek') {
			S.cek = e.target.value; render();
		}
	});

	root.addEventListener('submit', function (e) {
		var f = e.target.getAttribute('data-form');
		if (!f) return;
		e.preventDefault();
		if (f === 'create') {
			var btn = e.target.querySelector('[type=submit]');
			btn.disabled = true;
			var und = e.target.undangan ? +e.target.undangan.value : 0;
			api('rencana', 'POST', { paket: e.target.paket.value, undangan: und }).then(function (r) {
				S.plan = r; S.view = 'plan'; S.tab = 'dashboard';
				U.rencana.unshift({ id: r.id, nama: r.data.nama, tanggal: r.data.tanggal, anggaran: r.data.anggaran, terpakai: 0, undangan: r.ctx.undangan ? r.ctx.undangan.judul : '' });
				history.replaceState(null, '', planUrl(r.id)); render(); toast('Rencana dibuat dari templat');
			}).catch(function (er) { toast(er.message); btn.disabled = false; });
		} else if (f === 'add-task') {
			var teks = e.target.teks.value.trim();
			if (!teks) return;
			S.plan.data.checklist.push({ id: uid(), teks: teks, bulan: 'Lainnya', done: false, auto: '' });
			render(); changed();
		}
	});

	/* Mulai: buka rencana yang diminta, atau satu-satunya rencana; ?undangan= menampilkan formulir buat. */
	var pre = new URLSearchParams(location.search).get('undangan');
	if (U.buka) openPlan(U.buka, true);
	else if (U.rencana.length === 1 && !pre) openPlan(U.rencana[0].id);
	else render();
})();
