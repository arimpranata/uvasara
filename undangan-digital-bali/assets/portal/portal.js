/* Undangan Digital Bali — portal behaviour */
(function () {
  "use strict";

  function copy(text, btn) {
    var done = function () {
      if (!btn) return;
      var old = btn.textContent;
      btn.textContent = "Tersalin ✓";
      setTimeout(function () { btn.textContent = old; }, 1400);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done, fallback);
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
    var btn = e.target.closest("[data-copy]");
    if (btn) {
      e.preventDefault();
      copy(btn.getAttribute("data-copy"), btn);
    }
  });

  document.addEventListener("submit", function (e) {
    var form = e.target;
    var msg = form.getAttribute("data-confirm");
    if (msg && !confirm(msg)) e.preventDefault();
  });

  /* ---------------- Editor ---------------- */
  var form = document.getElementById("udb-edit-form");
  if (!form) return;

  var iframe = form.querySelector('iframe[name="udb-preview"]');
  var skip = form.querySelector(".ed__skip");
  var loading = form.querySelector(".ed__loading");
  var tabInput = form.querySelector('input[name="udb_tab"]');
  var previewUrl = form.getAttribute("data-preview");
  var dirty = false;
  var submitting = false;
  var timer = null;

  function previewVisible() {
    var aside = form.querySelector(".ed__preview");
    return aside && aside.offsetParent !== null;
  }

  function refresh() {
    if (!iframe) return;
    var action = form.getAttribute("action");
    var target = form.getAttribute("target");
    var sep = previewUrl.indexOf("?") === -1 ? "?" : "&";
    form.setAttribute("action", previewUrl + (skip && skip.checked ? sep + "skip=1" : ""));
    form.setAttribute("target", "udb-preview");
    if (loading) loading.hidden = false;
    HTMLFormElement.prototype.submit.call(form);
    form.setAttribute("action", action);
    if (target) form.setAttribute("target", target); else form.removeAttribute("target");
  }

  function schedule() {
    dirty = true;
    clearTimeout(timer);
    timer = setTimeout(function () { if (previewVisible()) refresh(); }, 900);
  }

  if (iframe) {
    iframe.addEventListener("load", function () { if (loading) loading.hidden = true; });
  }

  form.addEventListener("input", function (e) {
    if (e.target.closest(".udb-guests") || e.target.id === "udb-import") { dirty = true; return; }
    schedule();
  });
  form.addEventListener("change", function (e) {
    if (e.target === skip) { refresh(); return; }
    if (e.target.closest(".udb-guests")) { dirty = true; return; }
    schedule();
  });
  form.addEventListener("udb:changed", schedule);

  form.querySelector(".ed__refresh").addEventListener("click", refresh);

  var closeBtn = form.querySelector(".ed__preview-close");
  form.querySelectorAll(".ed__preview-open").forEach(function (openBtn) {
    openBtn.addEventListener("click", function () {
      form.classList.add("is-previewing");
      document.body.style.overflow = "hidden";
      refresh();
    });
  });
  if (closeBtn) closeBtn.addEventListener("click", function () {
    form.classList.remove("is-previewing");
    document.body.style.overflow = "";
  });

  document.addEventListener("udb:tab", function (e) {
    if (tabInput) tabInput.value = e.detail || "";
  });

  form.addEventListener("submit", function () { submitting = true; });
  window.addEventListener("beforeunload", function (e) {
    if (dirty && !submitting) {
      e.preventDefault();
      e.returnValue = "";
    }
  });
})();
