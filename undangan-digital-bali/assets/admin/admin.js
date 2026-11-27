/* Undangan Digital Bali — editor UI (vanilla JS + wp.media) */
(function () {
  "use strict";

  var editor = document.querySelector(".udb-editor");

  /* ---------------- Copy helper ---------------- */
  function copyText(text, btn) {
    var done = function () {
      if (!btn) return;
      var old = btn.textContent;
      btn.textContent = "Tersalin ✓";
      btn.disabled = true;
      setTimeout(function () {
        btn.textContent = old;
        btn.disabled = false;
      }, 1400);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done, function () { fallback(); });
    } else {
      fallback();
    }
    function fallback() {
      var ta = document.createElement("textarea");
      ta.value = text;
      ta.style.position = "fixed";
      ta.style.opacity = "0";
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand("copy"); } catch (e) {}
      document.body.removeChild(ta);
      done();
    }
  }

  document.addEventListener("click", function (e) {
    var btn = e.target.closest(".udb-copy");
    if (!btn) return;
    var target = document.querySelector(btn.getAttribute("data-target"));
    if (target) copyText(target.value, btn);
  });

  if (!editor) return;

  /* ---------------- Tabs ---------------- */
  var tabs = editor.querySelectorAll(".udb-tab");
  var panels = editor.querySelectorAll(".udb-panel");
  var postId = (document.getElementById("post_ID") || {}).value || "new";
  var storeKey = "udb-tab-" + postId;

  function activate(id) {
    var found = false;
    tabs.forEach(function (t) {
      var on = t.getAttribute("data-tab") === id;
      if (on) found = true;
      t.classList.toggle("is-active", on);
      t.setAttribute("aria-selected", on ? "true" : "false");
    });
    if (!found) return;
    panels.forEach(function (p) {
      p.classList.toggle("is-active", p.getAttribute("data-panel") === id);
    });
    try { sessionStorage.setItem(storeKey, id); } catch (e) {}
    document.dispatchEvent(new CustomEvent("udb:tab", { detail: id }));
    var active = editor.querySelector('.udb-tab[data-tab="' + id + '"]');
    var nav = editor.querySelector(".udb-tabs");
    if (active && nav && nav.scrollWidth > nav.clientWidth + 4) {
      nav.scrollTo({ left: active.offsetLeft - nav.clientWidth / 2 + active.offsetWidth / 2, behavior: "smooth" });
    }
  }

  // Previous / next buttons at the bottom of each panel
  editor.addEventListener("click", function (e) {
    var go = e.target.closest(".udb-go");
    if (!go) return;
    activate(go.getAttribute("data-go"));
    var top = editor.getBoundingClientRect().top + window.scrollY - 80;
    if (window.scrollY > top) window.scrollTo({ top: top, behavior: "smooth" });
  });

  // Music: show the MP3 or the YouTube field depending on the source
  var musicSel = editor.querySelector('select[name$="[musicSource]"]');
  function syncMusic() {
    if (!musicSel) return;
    var v = musicSel.value;
    var a = editor.querySelector('.udb-field[data-key="audio"]');
    var y = editor.querySelector('.udb-field[data-key="youtubeUrl"]');
    if (a) a.hidden = v !== "mp3";
    if (y) y.hidden = v !== "youtube";
  }
  if (musicSel) {
    musicSel.addEventListener("change", syncMusic);
    syncMusic();
  }

  // YouTube link check with thumbnail
  var ytInput = editor.querySelector('input[name$="[youtubeUrl]"]');
  if (ytInput) {
    var info = document.createElement("div");
    info.className = "udb-yt-info";
    ytInput.insertAdjacentElement("afterend", info);
    var checkYt = function () {
      var v = ytInput.value.trim();
      var m = /(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/|v\/))([A-Za-z0-9_-]{11})/.exec(v);
      if (!v) { info.innerHTML = ""; return; }
      if (!m) { info.innerHTML = '<span class="udb-bad">Link YouTube tidak dikenali.</span>'; return; }
      info.innerHTML = '<img alt="" src="https://i.ytimg.com/vi/' + m[1] + '/mqdefault.jpg"><span class="udb-ok">✓ Video ditemukan</span>';
    };
    ytInput.addEventListener("input", checkYt);
    checkYt();
  }

  function changed() {
    editor.dispatchEvent(new CustomEvent("udb:changed", { bubbles: true }));
  }
  tabs.forEach(function (t) {
    t.addEventListener("click", function () { activate(t.getAttribute("data-tab")); });
  });
  var urlTab = (location.search.match(/[?&]tab=([a-z0-9_-]+)/i) || [])[1];
  if (urlTab) {
    activate(urlTab);
  } else {
    try {
      var saved = sessionStorage.getItem(storeKey);
      if (saved) activate(saved);
    } catch (e) {}
  }

  /* ---------------- Media fields ---------------- */
  editor.addEventListener("click", function (e) {
    var sel = e.target.closest(".udb-media__select");
    var rem = e.target.closest(".udb-media__remove");
    if (!sel && !rem) return;
    e.preventDefault();
    var box = (sel || rem).closest(".udb-media");
    var input = box.querySelector("input[type=hidden]");
    var preview = box.querySelector(".udb-media__preview");
    var removeBtn = box.querySelector(".udb-media__remove");
    var type = box.getAttribute("data-type");

    if (rem) {
      input.value = "";
      var fb = box.getAttribute("data-fallback");
      preview.innerHTML = fb ? '<img class="is-fallback" alt="" src="' + fb + '"><em>Bawaan</em>' : "";
      removeBtn.hidden = true;
      changed();
      return;
    }

    if (!window.wp || !wp.media) {
      alert("Pustaka media WordPress tidak tersedia.");
      return;
    }
    var frame = wp.media({
      title: type === "audio" ? "Pilih musik" : "Pilih gambar",
      button: { text: "Gunakan" },
      library: { type: type },
      multiple: false,
    });
    frame.on("select", function () {
      var a = frame.state().get("selection").first().toJSON();
      input.value = a.id;
      if (type === "image") {
        var url = (a.sizes && (a.sizes.medium || a.sizes.thumbnail || a.sizes.full) || {}).url || a.url;
        preview.innerHTML = '<img alt="" src="' + url + '">';
      } else {
        var span = document.createElement("span");
        span.textContent = " " + (a.filename || a.title || "audio");
        preview.innerHTML = '<span class="dashicons dashicons-format-audio"></span>';
        preview.appendChild(span);
      }
      removeBtn.hidden = false;
      changed();
    });
    frame.open();
  });

  /* ---------------- Repeater (participants) ---------------- */
  editor.querySelectorAll(".udb-repeater").forEach(function (rep) {
    var rows = rep.querySelector(".udb-repeater__rows");
    var tpl = rep.querySelector(".udb-repeater__tpl").innerHTML.replace(/<\\\/script/g, "</script");
    var next = parseInt(rep.getAttribute("data-next"), 10) || 0;

    function renumber() {
      rows.querySelectorAll(".udb-row").forEach(function (r, i) {
        r.querySelector(".udb-row__num").textContent = i + 1;
      });
    }

    rep.querySelector(".udb-repeater__add").addEventListener("click", function () {
      var key = "n" + next++ + "_" + Date.now().toString(36);
      var html = tpl.replace(/__KEY__/g, key).replace(/-KEY-/g, "-" + key + "-");
      var wrap = document.createElement("div");
      wrap.innerHTML = html.trim();
      var row = wrap.firstElementChild;
      row.classList.add("is-open");
      rows.appendChild(row);
      renumber();
      changed();
      var first = row.querySelector("input[type=text]");
      if (first) first.focus();
    });

    rows.addEventListener("click", function (e) {
      var row = e.target.closest(".udb-row");
      if (!row) return;
      if (e.target.closest(".udb-row__remove")) {
        var name = row.querySelector(".udb-row__title").textContent;
        if (confirm("Hapus \"" + name + "\"?")) {
          row.remove();
          renumber();
          changed();
        }
      } else if (e.target.closest(".udb-row__up")) {
        if (row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
        renumber();
        changed();
      } else if (e.target.closest(".udb-row__down")) {
        if (row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
        renumber();
        changed();
      } else if (e.target.closest(".udb-row__toggle") || e.target.closest(".udb-row__title")) {
        row.classList.toggle("is-open");
      }
    });

    rows.addEventListener("input", function (e) {
      var row = e.target.closest(".udb-row");
      if (!row) return;
      var tf = row.getAttribute("data-title-field") || "name";
      if (!new RegExp("\\[" + tf + "\\]$").test(e.target.name || "")) return;
      row.querySelector(".udb-row__title").textContent = e.target.value || "Baru";
    });
  });

  /* ---------------- Guests & personal links ---------------- */
  var guests = editor.querySelector(".udb-guests");
  if (guests) {
    var base = guests.getAttribute("data-base") || "";
    var namesEl = guests.querySelector("#udb-guests");
    var waEl = guests.querySelector("#udb-wa");
    var tbody = guests.querySelector("tbody");
    var countEl = guests.querySelector(".udb-guests__count");
    var list = [];

    var linkFor = function (name) {
      var sep = base.indexOf("?") === -1 ? "?" : "&";
      return base + sep + "kepada=" + encodeURIComponent(name).replace(/%20/g, "+");
    };
    var messageFor = function (name, link) {
      return (waEl.value || "{link}").split("{nama}").join(name).split("{link}").join(link);
    };

    var render = function () {
      list = namesEl.value
        .split(/\r?\n/)
        .map(function (s) { return s.trim(); })
        .filter(Boolean);
      countEl.textContent = list.length ? list.length + " tamu" : "Belum ada tamu";
      tbody.innerHTML = "";
      list.forEach(function (name) {
        var link = linkFor(name);
        var tr = document.createElement("tr");

        var tdName = document.createElement("td");
        tdName.textContent = name;

        var tdLink = document.createElement("td");
        var inp = document.createElement("input");
        inp.type = "text";
        inp.readOnly = true;
        inp.value = link;
        inp.className = "udb-guest-link";
        inp.addEventListener("focus", function () { inp.select(); });
        tdLink.appendChild(inp);

        var tdAct = document.createElement("td");
        tdAct.className = "udb-guest-actions";
        var copyBtn = document.createElement("button");
        copyBtn.type = "button";
        copyBtn.className = "button button-small";
        copyBtn.textContent = "Salin pesan";
        copyBtn.addEventListener("click", function () { copyText(messageFor(name, link), copyBtn); });

        var wa = document.createElement("a");
        wa.className = "button button-small udb-wa";
        wa.target = "_blank";
        wa.rel = "noopener";
        wa.href = "https://wa.me/?text=" + encodeURIComponent(messageFor(name, link));
        wa.textContent = "WhatsApp";

        var open = document.createElement("a");
        open.className = "button-link";
        open.target = "_blank";
        open.href = link;
        open.textContent = "Buka ↗";

        tdAct.appendChild(copyBtn);
        tdAct.appendChild(wa);
        tdAct.appendChild(open);

        tr.appendChild(tdName);
        tr.appendChild(tdLink);
        tr.appendChild(tdAct);
        tbody.appendChild(tr);
      });
    };

    namesEl.addEventListener("input", render);
    waEl.addEventListener("input", render);
    guests.querySelector(".udb-guests__copyall").addEventListener("click", function (e) {
      var text = list.map(function (n) { return n + ": " + linkFor(n); }).join("\n");
      copyText(text, e.currentTarget);
    });
    render();
  }
})();
