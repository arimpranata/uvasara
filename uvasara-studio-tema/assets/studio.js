/* Uvasara Studio Tema: editor kode, sisip isian, pratinjau langsung. */
(function ($) {
	'use strict';
	var form = document.getElementById('uvs-form');
	if (!form) { return; }
	var cfg = window.UVS_STUDIO || {};
	var cms = {};
	var active = 'css';
	var timer = null;

	['css', 'html', 'js'].forEach(function (k) {
		var ta = document.getElementById('uvs-' + k);
		if (!ta) { return; }
		if (window.wp && wp.codeEditor && cfg.editors && cfg.editors[k]) {
			var ed = wp.codeEditor.initialize(ta, cfg.editors[k]);
			cms[k] = ed.codemirror;
			cms[k].on('change', schedule);
			cms[k].on('focus', function () { active = k; });
		} else {
			ta.addEventListener('input', schedule);
			ta.addEventListener('focus', function () { active = k; });
		}
	});

	function sync() { Object.keys(cms).forEach(function (k) { cms[k].save(); }); }

	/* Tab kode */
	var tabInput = form.querySelector('input[name="tab"]');
	function showTab(k) {
		active = k;
		form.querySelectorAll('.uvs-tabs [data-tab]').forEach(function (b) { b.classList.toggle('is-on', b.getAttribute('data-tab') === k); });
		form.querySelectorAll('.uvs-pane').forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== k; });
		if (tabInput) { tabInput.value = k; }
		if (cms[k]) { setTimeout(function () { cms[k].refresh(); cms[k].focus(); }, 10); }
	}
	form.querySelectorAll('.uvs-tabs [data-tab]').forEach(function (b) {
		b.addEventListener('click', function () { showTab(b.getAttribute('data-tab')); });
	});
	var on = form.querySelector('.uvs-tabs .is-on');
	if (on) { active = on.getAttribute('data-tab'); }

	/* Sisipkan teks ke editor aktif */
	function insert(text) {
		var cm = cms[active];
		if (cm) { cm.replaceSelection(text); cm.focus(); return; }
		var ta = document.getElementById('uvs-' + active);
		if (!ta) { return; }
		var s = ta.selectionStart, e = ta.selectionEnd;
		ta.value = ta.value.slice(0, s) + text + ta.value.slice(e);
		ta.selectionStart = ta.selectionEnd = s + text.length;
		ta.focus();
		schedule();
	}
	/* Tiap sisipan punya editor tujuan: @tema ke CSS, placeholder & atribut data-uvs ke templat HTML. */
	var hint = null;
	function say(msg) {
		var ref = form.querySelector('.uvs-ref');
		if (!ref) { window.alert(msg); return; }
		if (!hint) {
			hint = document.createElement('p');
			hint.className = 'uvs-hint';
			hint.setAttribute('role', 'status');
			ref.insertBefore(hint, ref.children[1] || null);
		}
		hint.textContent = msg;
	}
	function mode() { var m = form.querySelector('[name="mode"]'); return m ? m.value : 'skin'; }
	form.addEventListener('click', function (e) {
		var b = e.target.closest('[data-insert]');
		if (!b) { return; }
		var t = b.getAttribute('data-insert');
		var target = /^@tema/.test(t) ? 'css' : 'html';
		if ('html' === target && 'html' !== mode()) {
			say('Placeholder {{ }} dan atribut data-uvs hanya berlaku di mode Templat HTML. Untuk memakainya, ganti Mode ke "Templat HTML" lalu simpan. Di mode Skin, gunakan @tema di CSS.');
			return;
		}
		if (hint) { hint.textContent = ''; }
		if (active !== target) { showTab(target); }
		insert(t);
	});

	/* Media: sisipkan URL gambar */
	var media = form.querySelector('.uvs-media');
	if (media && window.wp && wp.media) {
		var frame;
		media.addEventListener('click', function () {
			frame = frame || wp.media({ title: 'Pilih gambar untuk tema', library: { type: 'image' }, multiple: false });
			frame.off('select').on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				insert(active === 'html' ? '<img src="' + a.url + '" alt="">' : 'url("' + a.url + '")');
			});
			frame.open();
		});
	}

	/* Pratinjau: kirim isi formulir ke iframe tanpa menyimpan */
	var iframe = document.getElementById('uvs-frame');
	function preview() {
		sync();
		var action = form.querySelector('input[name="action"]');
		var oldAction = action.value, oldUrl = form.getAttribute('action');
		action.value = 'uvs_pratinjau';
		form.setAttribute('target', 'uvs-frame');
		form.setAttribute('action', form.getAttribute('data-preview'));
		form.submit();
		action.value = oldAction;
		form.removeAttribute('target');
		form.setAttribute('action', oldUrl);
	}
	function schedule() { clearTimeout(timer); timer = setTimeout(preview, 1200); }
	form.querySelector('.uvs-refresh').addEventListener('click', preview);
	['jenis', 'sumber', 'sampul', 'mode', 'colors_use'].forEach(function (n) {
		var el = form.querySelector('[name="' + n + '"]');
		if (el) { el.addEventListener('change', preview); }
	});
	form.querySelectorAll('input[type="color"], input[name="fonts"], input[name="types[]"]').forEach(function (el) { el.addEventListener('change', schedule); });

	/* Lebar pratinjau */
	form.querySelectorAll('.uvs-devices [data-w]').forEach(function (b) {
		b.addEventListener('click', function () {
			form.querySelectorAll('.uvs-devices [data-w]').forEach(function (x) { x.classList.toggle('is-on', x === b); });
			var w = b.getAttribute('data-w');
			iframe.style.width = /%$/.test(w) ? w : w + 'px';
		});
	});

	/* Simpan: Ctrl/Cmd + S */
	form.addEventListener('submit', sync);
	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
			e.preventDefault();
			sync();
			var btn = form.querySelector('button[name="op"][value="simpan"]');
			if (btn) { btn.click(); }
		}
	});
})(jQuery);
