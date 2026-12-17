/* ============================================================================
   macportfo — img-editor.js
   Image-optimizer dialog for the admin panel. When the owner picks an image
   in any upload field marked with `data-imgedit`, a modal opens where the
   final size (width/height, aspect-ratio lock), format and JPEG/WebP quality
   can be adjusted. The browser-side canvas does the work, so the optimized
   file — not the original — gets uploaded.
   SVG / GIF / PDF files are skipped (canvas would break their features).
============================================================================ */
(function () {
  "use strict";

  var EDITABLE = /^image\/(jpeg|png|webp)$/i;
  var MAX_PIXELS = 40e6; // refuse to decode absurdly large pictures

  /* ── styles (injected once) ─────────────────────────────────────────── */
  var css =
    ".ime-overlay{position:fixed;inset:0;z-index:99999;background:rgba(15,17,24,.55);display:grid;place-items:center;padding:18px}" +
    ".ime-dialog{background:#fff;border-radius:16px;max-width:860px;width:100%;max-height:92vh;overflow:auto;box-shadow:0 30px 80px rgba(0,0,0,.35);direction:rtl}" +
    ".ime-head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e9ebf0}" +
    ".ime-head h3{margin:0;font-size:15.5px}.ime-x{border:0;background:#f1f2f6;border-radius:8px;padding:6px 10px;cursor:pointer;font-size:14px}" +
    ".ime-body{display:grid;grid-template-columns:1.15fr .85fr;gap:18px;padding:18px 20px}" +
    "@media(max-width:720px){.ime-body{grid-template-columns:1fr}}" +
    ".ime-prev{background:repeating-conic-gradient(#eef0f4 0 25%,#fff 0 50%) 0 0/18px 18px;border:1px solid #e3e6ec;border-radius:12px;display:grid;place-items:center;min-height:250px;overflow:hidden}" +
    ".ime-prev img{max-width:100%;max-height:330px;object-fit:contain}" +
    ".ime-rows{display:grid;grid-template-columns:1fr 1fr;gap:12px}" +
    ".ime-f{display:flex;flex-direction:column;gap:5px;font-size:12.5px;color:#5c606c}" +
    ".ime-f input,.ime-f select{border:1px solid #d9dce3;border-radius:9px;padding:8px 10px;font:inherit;font-size:13.5px;direction:ltr;text-align:left;background:#fff}" +
    ".ime-note{grid-column:1/-1;background:#f4f7ff;border:1px solid #dbe6ff;border-radius:10px;padding:9px 12px;font-size:12px;color:#42537a;line-height:1.9}" +
    ".ime-foot{display:flex;gap:10px;align-items:center;justify-content:flex-start;padding:14px 20px 18px;border-top:1px solid #e9ebf0;flex-wrap:wrap}" +
    ".ime-btn{border:0;border-radius:10px;padding:10px 18px;font:inherit;font-size:13.5px;cursor:pointer}" +
    ".ime-btn.primary{background:#2f6bff;color:#fff}.ime-btn.primary:hover{background:#1d51d8}" +
    ".ime-btn.ghost{background:#f1f2f6;color:#333}" +
    ".ime-est{font-size:12.5px;color:#5c606c;margin-inline-start:auto;direction:ltr}" +
    ".ime-toast{position:fixed;bottom:22px;left:50%;transform:translateX(-50%);background:#1d1f26;color:#fff;padding:11px 20px;border-radius:12px;font-size:13.5px;z-index:100000;box-shadow:0 12px 30px rgba(0,0,0,.3)}";

  /* ── helpers ────────────────────────────────────────────────────────── */
  function extOf(mime) { return mime === "image/png" ? "png" : mime === "image/webp" ? "webp" : "jpg"; }
  function baseName(name) { return name.replace(/\.[^.]+$/, ""); }
  function kb(bytes) { return bytes < 1024 * 1024 ? Math.round(bytes / 1024) + " KB" : (bytes / 1048576).toFixed(2) + " MB"; }

  function decode(file) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(file);
      var img = new Image();
      img.onload = function () {
        URL.revokeObjectURL(url);
        if (img.naturalWidth * img.naturalHeight > MAX_PIXELS) reject(new Error("too large"));
        else resolve(img);
      };
      img.onerror = function () { URL.revokeObjectURL(url); reject(new Error("decode failed")); };
      img.src = url;
    });
  }

  function encode(img, opts) {
    return new Promise(function (resolve) {
      var ow = img.naturalWidth, oh = img.naturalHeight;
      var tw = Math.max(1, Math.round(opts.width || ow));
      var th = Math.max(1, Math.round(opts.height || oh));
      var sw, sh;
      if (opts.stretch) { sw = tw; sh = th; }
      else {
        var s = Math.min(tw / ow, th / oh, 1); // fit inside the box, never upscale
        sw = Math.max(1, Math.round(ow * s));
        sh = Math.max(1, Math.round(oh * s));
      }
      var c = document.createElement("canvas");
      c.width = sw; c.height = sh;
      var ctx = c.getContext("2d");
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = "high";
      ctx.drawImage(img, 0, 0, sw, sh);
      c.toBlob(function (blob) {
        if (!blob) resolve(null);
        else resolve(new File([blob], baseName(opts.name) + "." + extOf(blob.type), { type: blob.type }));
      }, opts.mime, opts.quality);
    }, "image/png");
  }

  /* ── modal ──────────────────────────────────────────────────────────── */
  var modal = null;

  function close() {
    if (modal) { modal.overlay.remove(); modal = null; }
  }

  function toast(msg) {
    var t = document.createElement("div");
    t.className = "ime-toast";
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 2600);
  }

  function openEditor(input, files) {
    var originals = Array.prototype.slice.call(files);
    close();

    var overlay = document.createElement("div");
    overlay.className = "ime-overlay";
    overlay.innerHTML =
      '<div class="ime-dialog" role="dialog" aria-modal="true">' +
      '<div class="ime-head"><h3>بهینه‌سازی تصویر قبل از آپلود</h3><button type="button" class="ime-x" aria-label="بستن">✕</button></div>' +
      '<div class="ime-body">' +
      '<div class="ime-prev"><img alt="preview"></div>' +
      '<div class="ime-rows">' +
      '<div class="ime-f"><label>عرض نهایی (px)</label><input type="number" class="ime-w" min="16" max="12000"></div>' +
      '<div class="ime-f"><label>ارتفاع نهایی (px)</label><input type="number" class="ime-h" min="16" max="12000"></div>' +
      '<div class="ime-f"><label>نسبت ابعاد</label><select class="ime-lock"><option value="1" selected>حفظ نسبت (توصیه‌شده)</option><option value="0">دقیقاً همین ابعاد (کشیدگی)</option></select></div>' +
      '<div class="ime-f"><label>فرمت خروجی</label><select class="ime-mime">' +
      '<option value="auto" selected>مطابق فایل اصلی</option><option value="image/jpeg">JPG</option><option value="image/png">PNG</option><option value="image/webp">WebP</option></select></div>' +
      '<div class="ime-f" style="grid-column:1/-1"><label>کیفیت (فقط JPG / WebP): <b class="ime-qv">85%</b></label><input type="range" class="ime-q" min="40" max="100" step="1" value="85"></div>' +
      '<div class="ime-note">فایل‌های SVG، GIF و PDF بدون تغییر آپلود می‌شوند. این تغییرات فقط روی نسخهٔ آپلودشده اعمال می‌شود؛ فایل اصلی روی دستگاه شما دست‌نخورده می‌ماند.</div>' +
      '</div></div>' +
      '<div class="ime-foot">' +
      '<button type="button" class="ime-btn primary ime-apply"></button>' +
      '<button type="button" class="ime-btn ghost ime-cancel">انصراف</button>' +
      '<span class="ime-est">…</span>' +
      '</div></div>';
    document.body.appendChild(overlay);
    modal = { overlay: overlay, input: input, originals: originals };

    var $ = function (s) { return overlay.querySelector(s); };
    var prevImg = $(".ime-prev img");
    var wIn = $(".ime-w"), hIn = $(".ime-h"), lockSel = $(".ime-lock"), mimeSel = $(".ime-mime"),
        qIn = $(".ime-q"), qv = $(".ime-qv"), est = $(".ime-est"), applyBtn = $(".ime-apply");

    var first = null, firstSize = 0;
    (function init() {
      var editable = originals.filter(function (f) { return EDITABLE.test(f.type); });
      first = editable[0] || originals[0];
      firstSize = first.size;
      applyBtn.textContent = editable.length > 1
        ? ("اعمال و بهینه‌سازی " + editable.length + " تصویر")
        : "اعمال و آمادهٔ آپلود";
      decode(first).then(function (img) {
        prevImg.src = "";
        prevImg.src = URL.createObjectURL(first);
        wIn.value = img.naturalWidth;
        hIn.value = img.naturalHeight;
        wIn.dataset.ow = img.naturalWidth;
        wIn.dataset.oh = img.naturalHeight;
        estimate();
      }).catch(function () {
        est.textContent = "پیش‌نمایش ممکن نشد";
      });
    })();

    function currentOpts() {
      var mime = mimeSel.value === "auto" ? null : mimeSel.value;
      return {
        width: parseInt(wIn.value, 10) || 0,
        height: parseInt(hIn.value, 10) || 0,
        stretch: lockSel.value === "0",
        mime: mime,
        quality: parseInt(qIn.value, 10) / 100,
        name: first ? first.name : "image",
      };
    }

    var estTimer = null;
    function estimate() {
      qv.textContent = qIn.value + "%";
      clearTimeout(estTimer);
      estTimer = setTimeout(function () {
        if (!first) return;
        decode(first).then(function (img) {
          var o = currentOpts();
          o.name = "estimate";
          o.mime = o.mime || first.type; // auto → source type (toBlob default is PNG)
          return encode(img, o);
        }).then(function (f) {
          if (f) est.textContent = "حجم پس از بهینه‌سازی ≈ " + kb(f.size) + " (از " + kb(firstSize) + ")";
        }).catch(function () {});
      }, 300);
    }

    // aspect-ratio lock
    var lockTimer = null;
    function bindRatio(watch, other) {
      watch.addEventListener("input", function () {
        var ow = parseInt(wIn.dataset.ow, 10), oh = parseInt(wIn.dataset.oh, 10);
        if (!ow || !oh || lockSel.value !== "1") return;
        clearTimeout(lockTimer);
        lockTimer = setTimeout(function () {
          if (watch === wIn && wIn.value > 0) hIn.value = Math.round((parseInt(wIn.value, 10) * oh) / ow);
          if (watch === hIn && hIn.value > 0) wIn.value = Math.round((parseInt(hIn.value, 10) * ow) / oh);
          estimate();
        }, 250);
      });
    }
    bindRatio(wIn, hIn);
    bindRatio(hIn, wIn);
    qIn.addEventListener("input", estimate);
    mimeSel.addEventListener("change", estimate);
    lockSel.addEventListener("change", estimate);

    $(".ime-x").addEventListener("click", close);
    $(".ime-cancel").addEventListener("click", close);
    overlay.addEventListener("pointerdown", function (e) { if (e.target === overlay) close(); });
    document.addEventListener("keydown", function esc(e) {
      if (e.key === "Escape") { close(); document.removeEventListener("keydown", esc); }
    });

    applyBtn.addEventListener("click", function () {
      applyBtn.disabled = true;
      applyBtn.textContent = "در حال پردازش…";
      var opts = currentOpts();
      var editable = originals.filter(function (f) { return EDITABLE.test(f.type); });
      var passthrough = originals.filter(function (f) { return !EDITABLE.test(f.type); });

      var chain = Promise.resolve();
      var processed = [];
      editable.forEach(function (f) {
        chain = chain.then(function () {
          return decode(f)
            .then(function (img) {
              var o = Object.assign({}, opts, { name: f.name, mime: o2mime(opts.mime, f.type) });
              return encode(img, o);
            })
            .then(function (nf) { processed.push(nf || f); })
            .catch(function () { processed.push(f); });
        });
      });
      chain.then(function () {
        var dt = new DataTransfer();
        processed.concat(passthrough).forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
        close();
        toast(processed.length > 1
          ? (processed.length + " تصویر بهینه‌سازی شد — حالا دکمهٔ آپلود را بزنید")
          : ("تصویر بهینه‌سازی شد (" + kb(processed[0].size) + ") — دکمهٔ آپلود را بزنید"));
      });
    });

    function o2mime(sel, srcMime) {
      if (sel) return sel;
      return srcMime; // "auto" → keep original type
    }
  }

  /* ── delegated listener (survives SPA fragment swaps) ───────────────── */
  document.addEventListener("change", function (e) {
    var input = e.target;
    if (!(input instanceof HTMLInputElement) || input.type !== "file") return;
    if (!input.hasAttribute("data-imgedit") || !input.files || !input.files.length) return;
    var files = Array.prototype.slice.call(input.files);
    var editable = files.filter(function (f) { return EDITABLE.test(f.type); });
    if (!editable.length) return; // svg / gif / pdf → straight upload
    openEditor(input, files);
  });

  var st = document.createElement("style");
  st.textContent = css;
  document.head.appendChild(st);
})();
