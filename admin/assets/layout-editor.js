/* ============================================================================
   macportfo — layout-editor.js (admin/apps.php)
   Batch editor for the six launcher layouts (dock, desktop icons, mobile
   home pages 1/2, mobile dock, widget order). All edits happen in-memory;
   ONE "save all" click posts every section at once. Rows can be reordered
   with ↑/↓ and dragged — even across sections (dock ⇄ desktop ⇄ mobile).

   NB: admin.js re-executes this script after every fragment swap, so the
   event listeners are bound once (window.__layoutEditor.bound) while the
   data/state is refreshed on every run.
============================================================================ */
(function () {
  "use strict";

  var dataEl = document.getElementById("layout-data");
  if (!dataEl) return;
  var DATA = {};
  try { DATA = JSON.parse(dataEl.textContent || "{}"); } catch (e) { DATA = {}; }
  if (!window.__layoutEditor) window.__layoutEditor = { bound: false };
  var E = window.__layoutEditor;

  E.items = DATA.sections || {};     // sec -> [id, ...]
  E.catalogs = DATA.catalogs || {};  // sec -> {id: label}
  E.dirty = false;

  var form = document.getElementById("layoutForm");
  var saveBtn = document.getElementById("saveAllBtn");
  var hint = document.getElementById("saveHint");
  if (!form || !saveBtn || !hint) return;

  function esc(s) {
    return String(s).replace(/[&<>"]/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c];
    });
  }
  function label(sec, id) {
    return (E.catalogs[sec] || {})[id] || id;
  }
  function allowed(sec, id) {
    return Object.prototype.hasOwnProperty.call(E.catalogs[sec] || {}, id);
  }
  function setHint(msg, cls) {
    hint.textContent = msg;
    hint.classList.remove("dirty", "err");
    if (cls) hint.classList.add(cls);
  }
  function markDirty() {
    E.dirty = true;
    saveBtn.disabled = false;
    setHint("تغییرات ذخیره‌نشده دارید — با «ذخیرهٔ همهٔ تغییرات» اعمال می‌شود.", "dirty");
    var bar = document.getElementById("saveBar");
    if (bar) bar.classList.add("is-dirty");
  }
  function showErr(msg) { setHint(msg, "err"); }

  function updateCounts() {
    document.querySelectorAll(".sec-count").forEach(function (n) {
      var sec = n.dataset.count;
      var arr = E.items[sec] || [];
      n.textContent = arr.length ? "(" + arr.length + " مورد)" : "(خالی)";
    });
  }

  function render(sec) {
    var list = document.querySelector('[data-list="' + sec + '"]');
    if (!list) return;
    list.innerHTML = "";
    var arr = E.items[sec] || [];
    if (!arr.length) {
      var empty = document.createElement("div");
      empty.className = "sec-empty";
      empty.textContent = "خالی است — از انتخابگر پایین اضافه کنید یا موردی را به اینجا بکشید.";
      list.appendChild(empty);
      updateCounts();
      return;
    }
    arr.forEach(function (id, i) {
      var row = document.createElement("div");
      row.className = "sec-row" + (id === "|" ? " is-sep" : "");
      row.draggable = true;
      row.dataset.idx = String(i);
      row.dataset.id = id;
      var name = id === "|"
        ? '<span class="muted">── جداکننده ──</span>'
        : esc(label(sec, id)) + ' <small dir="ltr">(' + esc(id) + ")</small>";
      row.innerHTML =
        '<span class="sec-num">' + (i + 1) + "</span>" +
        '<span class="sec-label">' + name + "</span>" +
        '<span class="sec-ops">' +
        '<button type="button" class="btn small" data-op="up" data-sec="' + sec + '" data-idx="' + i + '" title="جابه‌جایی به بالا">↑</button>' +
        '<button type="button" class="btn small" data-op="down" data-sec="' + sec + '" data-idx="' + i + '" title="جابه‌جایی به پایین">↓</button>' +
        '<button type="button" class="btn small danger" data-op="del" data-sec="' + sec + '" data-idx="' + i + '" title="حذف از این بخش">×</button>' +
        "</span>";
      list.appendChild(row);
    });
    updateCounts();
  }

  function renderAll() {
    Object.keys(E.items).forEach(render);
  }

  /* ── in-memory operations (↑ ↓ ×) ─────────────────────────────────── */
  function op(sec, act, idx) {
    var arr = E.items[sec] || (E.items[sec] = []);
    if (idx < 0 || idx >= arr.length) return;
    if (act === "del") {
      arr.splice(idx, 1);
    } else {
      var j = act === "up" ? idx - 1 : idx + 1;
      if (j < 0 || j >= arr.length) return;
      var t = arr[idx]; arr[idx] = arr[j]; arr[j] = t;
    }
    render(sec);
    markDirty();
  }

  /* ── drag & drop (reorder inside a section or move across sections) ── */
  function clearDropMarks() {
    document.querySelectorAll(".dragging,.drop-before,.drop-after").forEach(function (n) {
      n.classList.remove("dragging", "drop-before", "drop-after");
    });
  }

  function bindOnce() {
    if (E.bound) return;
    E.bound = true;

    document.addEventListener("click", function (e) {
      var b = e.target.closest && e.target.closest("[data-op]");
      if (!b) return;
      op(b.dataset.sec, b.dataset.op, parseInt(b.dataset.idx, 10));
    });

    document.addEventListener("dragstart", function (e) {
      var row = e.target.closest && e.target.closest(".sec-row");
      if (!row) return;
      var list = row.closest(".sec-list");
      E.drag = {
        sec: list ? list.dataset.list : null,
        idx: parseInt(row.dataset.idx, 10),
        id: row.dataset.id,
      };
      row.classList.add("dragging");
      e.dataTransfer.effectAllowed = "move";
      try { e.dataTransfer.setData("text/plain", row.dataset.id); } catch (err) { /* IE */ }
    });

    document.addEventListener("dragover", function (e) {
      if (!E.drag) return;
      var row = e.target.closest && e.target.closest(".sec-row");
      var list = e.target.closest && e.target.closest(".sec-list");
      if (!row && !list) return;
      // only sections whose catalog accepts the dragged item highlight
      var sec = row ? row.closest(".sec-list").dataset.list : list.dataset.list;
      if (!allowed(sec, E.drag.id)) return;
      e.preventDefault();
      e.dataTransfer.dropEffect = "move";
      if (row) {
        var r = row.getBoundingClientRect();
        var before = e.clientY < r.top + r.height / 2;
        row.classList.toggle("drop-before", before);
        row.classList.toggle("drop-after", !before);
      }
    });

    document.addEventListener("drop", function (e) {
      if (!E.drag) return;
      var row = e.target.closest && e.target.closest(".sec-row");
      var list = e.target.closest && e.target.closest(".sec-list");
      var sec = row ? row.closest(".sec-list").dataset.list : (list ? list.dataset.list : null);
      clearDropMarks();
      var d = E.drag;
      E.drag = null;
      if (!sec || !allowed(sec, d.id)) return;
      e.preventDefault();

      var targetIdx;
      if (row) {
        var r = row.getBoundingClientRect();
        targetIdx = parseInt(row.dataset.idx, 10) + (e.clientY < r.top + r.height / 2 ? 0 : 1);
      } else {
        targetIdx = (E.items[sec] || []).length; // dropped on the list body → append
      }

      if ((E.items[sec] || []).indexOf(d.id) !== -1 && sec !== d.sec) {
        showErr("«" + label(sec, d.id) + "» از قبل در این بخش هست.");
        return;
      }

      var src = E.items[d.sec] || [];
      src.splice(d.idx, 1);
      if (sec === d.sec && d.idx < targetIdx) targetIdx--;
      var dst = E.items[sec] || (E.items[sec] = []);
      if (targetIdx > dst.length) targetIdx = dst.length;
      dst.splice(targetIdx, 0, d.id);

      render(d.sec);
      if (sec !== d.sec) render(sec);
      markDirty();
    });

    document.addEventListener("dragend", clearDropMarks);

    window.addEventListener("beforeunload", function (e) {
      if (E.dirty) { e.preventDefault(); e.returnValue = ""; }
    });
  }

  // The form is rebuilt on every fragment swap, so its submit listener is
  // bound per-run (unlike the document-level ones inside bindOnce).
  form.addEventListener("submit", function () {
    // Runs before admin.js intercepts the submit, so the FormData the SPA
    // builds already contains the freshly serialized sections.
    Object.keys(E.items).forEach(function (sec) {
      var inp = document.getElementById("json_" + sec);
      if (inp) inp.value = JSON.stringify(E.items[sec] || []);
    });
    E.dirty = false;
  });

  /* ── per-section add selectors ─────────────────────────────────────── */
  document.querySelectorAll("[data-addbtn]").forEach(function (btn) {
    var sec = btn.dataset.addbtn;
    btn.addEventListener("click", function () {
      var sel = document.querySelector('[data-add="' + sec + '"]');
      if (!sel) return;
      var id = sel.value;
      if (!allowed(sec, id)) { showErr("این مورد برای این بخش مجاز نیست."); return; }
      if ((E.items[sec] || []).indexOf(id) !== -1) {
        showErr("«" + label(sec, id) + "» از قبل در این بخش هست.");
        return;
      }
      (E.items[sec] || (E.items[sec] = [])).push(id);
      render(sec);
      markDirty();
    });
  });

  bindOnce();
  renderAll();
  updateCounts();
  saveBtn.disabled = !E.dirty;
  setHint("تغییری اعمال نشده است.");
})();
