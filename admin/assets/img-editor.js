/* ============================================================================
   macportfo — img-editor.js
   Image-optimizer + crop dialog for the admin panel. When the owner picks an
   image in any upload field marked with `data-imgedit`, a modal opens with:

     • an interactive crop stage — drag to reposition the picture inside the
       final frame, zoom with the slider / mouse wheel / pinch, so the framing
       seen in the stage is exactly the framing that gets saved;
     • a TRUE final preview (rendered from the encoded output, compression
       included) plus the final pixel dimensions and file size;
     • width/height with aspect lock, ratio chips, output format and a
       JPEG/WebP quality slider.

   The browser-side canvas does all the work: the cropped & optimized file —
   not the original — gets uploaded. The crop rectangle is stored in relative
   coordinates so multi-file uploads (photo galleries) crop consistently.
   SVG / GIF / PDF files are skipped (canvas would break their features).
============================================================================ */
(function () {
  "use strict";

  var EDITABLE = /^image\/(jpeg|png|webp)$/i;
  var MAX_PIXELS = 40e6; // refuse to decode absurdly large pictures

  /* ── styles (injected once) ─────────────────────────────────────────── */
  var css =
    ".ime-overlay{position:fixed;inset:0;z-index:99999;background:rgba(15,17,24,.55);display:grid;place-items:center;padding:18px}" +
    ".ime-dialog{background:#fff;border-radius:16px;max-width:980px;width:100%;max-height:94vh;overflow:auto;box-shadow:0 30px 80px rgba(0,0,0,.35);direction:rtl}" +
    ".ime-head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e9ebf0}" +
    ".ime-head h3{margin:0;font-size:15.5px}.ime-x{border:0;background:#f1f2f6;border-radius:8px;padding:6px 10px;cursor:pointer;font-size:14px}" +
    ".ime-body{display:grid;grid-template-columns:1.2fr .8fr;gap:18px;padding:18px 20px}" +
    "@media(max-width:760px){.ime-body{grid-template-columns:1fr}}" +
    /* crop stage: the visible box IS the final frame */
    ".ime-stage-wrap{min-width:0}" +
    ".ime-stage{position:relative;overflow:hidden;border:1px solid #e3e6ec;border-radius:12px;background:repeating-conic-gradient(#eef0f4 0 25%,#fff 0 50%) 0 0/18px 18px;touch-action:none;cursor:grab;user-select:none}" +
    ".ime-stage:active{cursor:grabbing}" +
    ".ime-stage img{position:absolute;pointer-events:none;max-width:none!important;max-height:none!important;-webkit-user-drag:none}" +
    ".ime-thirds{position:absolute;inset:0;pointer-events:none;opacity:.35;background-image:linear-gradient(to right,transparent calc(33.33% - .5px),#fff calc(33.33% - .5px),#fff calc(33.33% + .5px),transparent calc(33.33% + .5px),transparent calc(66.66% - .5px),#fff calc(66.66% - .5px),#fff calc(66.66% + .5px),transparent calc(66.66% + .5px)),linear-gradient(to bottom,transparent calc(33.33% - .5px),#fff calc(33.33% - .5px),#fff calc(33.33% + .5px),transparent calc(33.33% + .5px),transparent calc(66.66% - .5px),#fff calc(66.66% - .5px),#fff calc(66.66% + .5px),transparent calc(66.66% + .5px))}" +
    ".ime-stagebar{display:flex;gap:12px;align-items:center;margin-top:10px;flex-wrap:wrap}" +
    ".ime-stagebar label{font-size:12px;color:#5c606c;display:flex;gap:8px;align-items:center;flex:1;min-width:170px}" +
    ".ime-stagebar input[type=range]{flex:1}" +
    ".ime-chips{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}" +
    ".ime-chip{border:1px solid #d9dce3;border-radius:999px;padding:5px 12px;font:inherit;font-size:12px;cursor:pointer;background:#fff;color:#444}" +
    ".ime-chip.on{background:#2f6bff;color:#fff;border-color:#2f6bff}" +
    ".ime-rows{display:grid;grid-template-columns:1fr 1fr;gap:12px}" +
    ".ime-f{display:flex;flex-direction:column;gap:5px;font-size:12.5px;color:#5c606c}" +
    ".ime-f input,.ime-f select{border:1px solid #d9dce3;border-radius:9px;padding:8px 10px;font:inherit;font-size:13.5px;direction:ltr;text-align:left;background:#fff}" +
    ".ime-final{grid-column:1/-1;display:flex;gap:14px;align-items:center;background:#f4f7ff;border:1px solid #dbe6ff;border-radius:12px;padding:10px 14px}" +
    ".ime-final img{width:84px;height:84px;object-fit:contain;border-radius:10px;border:1px solid #cfdcff;background:repeating-conic-gradient(#e8edf7 0 25%,#f6f8fd 0 50%) 0 0/12px 12px}" +
    ".ime-finfo{font-size:12.5px;color:#42537a;line-height:2;min-width:0}" +
    ".ime-finfo b{color:#1d3d8f;unicode-bidi:isolate;direction:ltr}" +
    ".ime-note{grid-column:1/-1;background:#fffbea;border:1px solid #f3e3ae;border-radius:10px;padding:9px 12px;font-size:12px;color:#6e5c1e;line-height:1.9}" +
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
  function clamp(v, lo, hi) { return Math.min(hi, Math.max(lo, v)); }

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

  /**
   * Render one image into an output canvas and encode it.
   * opts: { width, height, stretch, mime, quality, name, rel }
   *   rel — crop rect in relative image coords {x,y,w,h}; null = full image.
   *   When rel is present the crop region fills the output exactly (cover);
   *   without rel the image is fit inside the box (never upscaled).
   */
  function encode(img, opts) {
    return new Promise(function (resolve) {
      var ow = img.naturalWidth, oh = img.naturalHeight;
      var tw = Math.max(1, Math.round(opts.width || ow));
      var th = Math.max(1, Math.round(opts.height || oh));
      var c = document.createElement("canvas");
      c.width = tw; c.height = th;
      var ctx = c.getContext("2d");
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = "high";
      if (opts.stretch) {
        ctx.drawImage(img, 0, 0, ow, oh, 0, 0, tw, th);
      } else if (opts.rel) {
        var sx = clamp(opts.rel.x, 0, 1) * ow, sy = clamp(opts.rel.y, 0, 1) * oh;
        var sw = clamp(opts.rel.w, .01, 1) * ow, sh = clamp(opts.rel.h, .01, 1) * oh;
        ctx.drawImage(img, sx, sy, Math.min(sw, ow - sx), Math.min(sh, oh - sy), 0, 0, tw, th);
      } else {
        var s = Math.min(tw / ow, th / oh, 1); // fit inside the box, never upscale
        ctx.drawImage(img, 0, 0, Math.max(1, Math.round(ow * s)), Math.max(1, Math.round(oh * s)), 0, 0, Math.max(1, Math.round(ow * s)), Math.max(1, Math.round(oh * s)));
      }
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

    var presetIcon = input.dataset.imgeditPreset === "icon";

    var overlay = document.createElement("div");
    overlay.className = "ime-overlay";
    overlay.innerHTML =
      '<div class="ime-dialog" role="dialog" aria-modal="true">' +
      '<div class="ime-head"><h3>برش و بهینه‌سازی تصویر قبل از آپلود</h3><button type="button" class="ime-x" aria-label="بستن">✕</button></div>' +
      '<div class="ime-body">' +
      /* ── crop stage ── */
      '<div class="ime-stage-wrap">' +
      '<div class="ime-stage"><img class="ime-img" alt=""><div class="ime-thirds"></div></div>' +
      '<div class="ime-stagebar"><label>زوم <input type="range" class="ime-zoom" min="100" max="500" step="1" value="100"></label>' +
      '<button type="button" class="ime-btn ghost ime-reset">بازنشانی کادر</button></div>' +
      '<div class="ime-chips">' +
      '<button type="button" class="ime-chip" data-r="src">اصلی</button>' +
      '<button type="button" class="ime-chip" data-r="1">۱:۱ مربع</button>' +
      '<button type="button" class="ime-chip" data-r="1.3333">۴:۳</button>' +
      '<button type="button" class="ime-chip" data-r="1.7778">۱۶:۹</button>' +
      '<button type="button" class="ime-chip" data-r="1.5">۳:۲</button>' +
      '</div></div>' +
      /* ── fields ── */
      '<div class="ime-rows" style="align-content:start">' +
      '<div class="ime-f"><label>عرض نهایی (px)</label><input type="number" class="ime-w" min="16" max="12000"></div>' +
      '<div class="ime-f"><label>ارتفاع نهایی (px)</label><input type="number" class="ime-h" min="16" max="12000"></div>' +
      '<div class="ime-f"><label>نسبت ابعاد</label><select class="ime-lock"><option value="1" selected>حفظ نسبت (توصیه‌شده)</option><option value="0">دقیقاً همین ابعاد (کشیدگی)</option></select></div>' +
      '<div class="ime-f"><label>فرمت خروجی</label><select class="ime-mime">' +
      '<option value="auto" selected>مطابق فایل اصلی</option><option value="image/jpeg">JPG</option><option value="image/png">PNG</option><option value="image/webp">WebP</option></select></div>' +
      '<div class="ime-f" style="grid-column:1/-1"><label>کیفیت (فقط JPG / WebP): <b class="ime-qv">85%</b></label><input type="range" class="ime-q" min="40" max="100" step="1" value="85"></div>' +
      /* ── true final preview + final size ── */
      '<div class="ime-final"><img class="ime-finalimg" alt="پیش‌نمایش نهایی">' +
      '<div class="ime-finfo">پیش‌نمایش نهایی خروجی<br>ابعاد: <b class="ime-dims">—</b><br>حجم نهایی: <b class="ime-size">—</b></div></div>' +
      '<div class="ime-note">در کادر بالا، تصویر را با موس یا انگشت جابه‌جا کنید و با اسلایدر/چرخ موس/دو انگشت زوم کنید — همان چیزی که در کادر می‌بینید ذخیره می‌شود. فایل‌های SVG، GIF و PDF بدون تغییر آپلود می‌شوند؛ فایل اصلی روی دستگاه شما دست‌نخورده می‌ماند.</div>' +
      '</div></div>' +
      '<div class="ime-foot">' +
      '<button type="button" class="ime-btn primary ime-apply"></button>' +
      '<button type="button" class="ime-btn ghost ime-cancel">انصراف</button>' +
      '<span class="ime-est">…</span>' +
      '</div></div>';
    document.body.appendChild(overlay);
    modal = { overlay: overlay, input: input, originals: originals };

    var $ = function (s) { return overlay.querySelector(s); };
    var stage = $(".ime-stage"), img = $(".ime-img"), zoomIn = $(".ime-zoom");
    var wIn = $(".ime-w"), hIn = $(".ime-h"), lockSel = $(".ime-lock"), mimeSel = $(".ime-mime"),
        qIn = $(".ime-q"), qv = $(".ime-qv"), est = $(".ime-est"), applyBtn = $(".ime-apply"),
        finImg = $(".ime-finalimg"), finDims = $(".ime-dims"), finSize = $(".ime-size");

    /* crop rect in relative image coords: {x, y, w, h} — always keeps
       rel.w*iw : rel.h*ih == frameAspect so the stage maps 1:1 to output */
    var src = null;        // first decoded image (drives stage + preview)
    var srcSize = 0;
    var rel = null;        // current crop rect (relative)
    var AR = 1;            // frame aspect = tw/th

    (function init() {
      var editable = originals.filter(function (f) { return EDITABLE.test(f.type); });
      src = editable[0] || originals[0];
      srcSize = src.size;
      applyBtn.textContent = editable.length > 1
        ? ("اعمال و بهینه‌سازی " + editable.length + " تصویر")
        : "اعمال و آمادهٔ آپلود";
      decode(src).then(function (im) {
        img.onload = function () { layout(); }; // size the img once decoded
        img.src = URL.createObjectURL(src);
        var mimeSel0 = $(".ime-mime");
        if (presetIcon) {
          wIn.value = 512; hIn.value = 512;
          mimeSel0.value = "image/png";
        } else {
          wIn.value = im.naturalWidth; hIn.value = im.naturalHeight;
        }
        wIn.dataset.ow = im.naturalWidth;
        wIn.dataset.oh = im.naturalHeight;
        srcAspect = im.naturalWidth / im.naturalHeight;
        AR = (parseInt(wIn.value, 10) || im.naturalWidth) / (parseInt(hIn.value, 10) || im.naturalHeight);
        rel = fitRect(im.naturalWidth, im.naturalHeight, AR);
        syncChip();
        layout();
        estimate();
      }).catch(function () {
        est.textContent = "پیش‌نمایش ممکن نشد";
      });
    })();

    /** Largest rect of aspect AR that fits inside the image (cover base).
        Invariant: rel.w*iw : rel.h*ih == AR (the stage maps 1:1 to output). */
    function fitRect(iw, ih, ar) {
      var qh = ar * ih / iw;            // rel.h per unit of rel.w
      var q = Math.min(1, 1 / qh);      // keep rel.h ≤ 1 and rel.w ≤ 1
      return { x: 0, y: 0, w: q, h: q * qh };
    }

    /* ── stage geometry ── */
    function layout() {
      // aspect-ratio only needs the output dims — set it even before the
      // source image finishes decoding, so the stage never collapses
      var tw = parseInt(wIn.value, 10) || 1, th = parseInt(hIn.value, 10) || 1;
      AR = tw / th;
      stage.style.aspectRatio = AR;
      if (!img.naturalWidth) return;
      render();
    }

    function render() {
      if (!rel || !img.naturalWidth) return;
      var iw = img.naturalWidth, ih = img.naturalHeight;
      var sw = stage.clientWidth || 1, sh = stage.clientHeight || 1;
      var s = sw / (rel.w * iw); // stage px per image px
      img.style.width = (iw * s) + "px";
      img.style.height = (ih * s) + "px";
      img.style.left = (-rel.x * iw * s) + "px";
      img.style.top = (-rel.y * ih * s) + "px";
      zoomIn.value = Math.round(100 * relBase() / (rel.w)); // zoom% vs base fit
    }

    /** base fit rect width (relative) — zoom 100% == base fit */
    function relBase() {
      if (!img.naturalWidth) return 1;
      return fitRect(img.naturalWidth, img.naturalHeight, AR).w;
    }

    function refit() {
      if (!img.naturalWidth) return;
      rel = fitRect(img.naturalWidth, img.naturalHeight, AR);
      render();
      scheduleFinal();
    }

    /** keep the aspect invariant + centered clamping after any mutation */
    function normalizeRel() {
      if (!rel || !img.naturalWidth) return;
      var qh = AR * (img.naturalHeight / img.naturalWidth); // rel.h per unit rel.w
      rel.w = clamp(rel.w, .05, Math.min(1, 1 / qh));
      rel.h = rel.w * qh;
      rel.x = clamp(rel.x, 0, 1 - rel.w);
      rel.y = clamp(rel.y, 0, 1 - rel.h);
    }

    /* ── pointer interactions: drag / pinch / wheel ── */
    var pts = new Map(), pinchD = 0;

    stage.addEventListener("pointerdown", function (e) {
      e.preventDefault();
      stage.setPointerCapture(e.pointerId);
      pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
      if (pts.size === 2) {
        var a = Array.from(pts.values());
        pinchD = Math.hypot(a[0].x - a[1].x, a[0].y - a[1].y) || 1;
      }
    });
    stage.addEventListener("pointermove", function (e) {
      if (!pts.has(e.pointerId) || !rel) return;
      var p = pts.get(e.pointerId);
      var dx = e.clientX - p.x, dy = e.clientY - p.y;
      p.x = e.clientX; p.y = e.clientY;
      if (pts.size === 1) {
        var sw = stage.clientWidth || 1, sh = stage.clientHeight || 1;
        rel.x -= (dx / sw) * rel.w;
        rel.y -= (dy / sh) * rel.h;
        normalizeRel(); render(); scheduleFinal();
      } else if (pts.size === 2) {
        var a = Array.from(pts.values());
        var d = Math.hypot(a[0].x - a[1].x, a[0].y - a[1].y) || 1;
        // fingers apart (d grows) → region shrinks → zoom in
        var f = clamp(pinchD / d, .9, 1.1);
        pinchD = d;
        zoomAt(.5, .5, f);
      }
    });
    function endPt(e) { pts.delete(e.pointerId); }
    stage.addEventListener("pointerup", endPt);
    stage.addEventListener("pointercancel", endPt);
    stage.addEventListener("wheel", function (e) {
      e.preventDefault();
      if (!rel) return;
      var r = stage.getBoundingClientRect();
      zoomAt(clamp((e.clientX - r.left) / r.width, 0, 1), clamp((e.clientY - r.top) / r.height, 0, 1), Math.exp(e.deltaY * 0.0015));
    }, { passive: false });

    /** zoom: the crop region is multiplied by f — f<1 zooms IN, f>1 out.
        Keeps the stage-relative point (u,v) fixed while zooming. */
    function zoomAt(u, v, f) {
      if (!rel) return;
      var qh = AR * (img.naturalHeight / img.naturalWidth);
      var uc = rel.x + u * rel.w, vc = rel.y + v * rel.h;
      rel.w = clamp(rel.w * f, .05, 1);
      rel.h = rel.w * qh;
      if (rel.h > 1) { rel.h = 1; rel.w = rel.h / qh; }
      rel.x = uc - u * rel.w;
      rel.y = vc - v * rel.h;
      normalizeRel(); render(); scheduleFinal();
    }

    zoomIn.addEventListener("input", function () {
      if (!rel) return;
      var target = clamp(parseInt(zoomIn.value, 10) / 100, 1, 5);
      var base = relBase();
      var f = (base / target) / rel.w; // region = base/target
      if (isFinite(f) && f > 0) zoomAt(.5, .5, f);
    });
    $(".ime-reset").addEventListener("click", function () { zoomIn.value = 100; refit(); });

    /* ── ratio chips ── */
    var srcAspect = 1;
    function syncChip() {
      Array.prototype.slice.call(overlay.querySelectorAll(".ime-chip")).forEach(function (c) {
        var r = c.dataset.r === "src" ? srcAspect : parseFloat(c.dataset.r);
        c.classList.toggle("on", r ? Math.abs(AR - r) < .02 : false);
      });
    }
    Array.prototype.slice.call(overlay.querySelectorAll(".ime-chip")).forEach(function (chip) {
      chip.addEventListener("click", function () {
        var r = chip.dataset.r === "src" ? srcAspect : parseFloat(chip.dataset.r);
        if (!r) { // source aspect
          var ow = parseInt(wIn.dataset.ow, 10) || 1, oh = parseInt(wIn.dataset.oh, 10) || 1;
          r = ow / oh;
        }
        var w = parseInt(wIn.value, 10) || 800;
        wIn.value = w;
        hIn.value = Math.round(w / r);
        lockSel.value = "1";
        onDimsChanged(true);
      });
    });

    /* ── size / quality fields ── */
    var lockTimer = null;
    function bindRatio(watch) {
      watch.addEventListener("input", function () {
        var ow = parseInt(wIn.dataset.ow, 10), oh = parseInt(wIn.dataset.oh, 10);
        if (!ow || !oh || lockSel.value !== "1") return;
        clearTimeout(lockTimer);
        lockTimer = setTimeout(function () {
          if (watch === wIn && wIn.value > 0) hIn.value = Math.round((parseInt(wIn.value, 10) * oh) / ow);
          if (watch === hIn && hIn.value > 0) wIn.value = Math.round((parseInt(hIn.value, 10) * ow) / oh);
          onDimsChanged(true);
        }, 250);
      });
    }
    bindRatio(wIn); bindRatio(hIn);
    qIn.addEventListener("input", function () { qv.textContent = qIn.value + "%"; scheduleFinal(); });
    mimeSel.addEventListener("change", scheduleFinal);
    lockSel.addEventListener("change", function () {
      stage.style.opacity = lockSel.value === "0" ? ".55" : "1";
      scheduleFinal();
    });

    /** W/H changed → new frame aspect → refit crop (or schedule if stretched) */
    function onDimsChanged(refitCrop) {
      clearTimeout(lockTimer);
      lockTimer = setTimeout(function () {
        var tw = parseInt(wIn.value, 10), th = parseInt(hIn.value, 10);
        if (!tw || !th) return;
        if (lockSel.value === "1" && refitCrop) { AR = tw / th; layout(); refit(); }
        else scheduleFinal();
      }, 120);
    }

    function currentOpts() {
      var mime = mimeSel.value === "auto" ? null : mimeSel.value;
      return {
        width: parseInt(wIn.value, 10) || 0,
        height: parseInt(hIn.value, 10) || 0,
        stretch: lockSel.value === "0",
        mime: mime,
        quality: parseInt(qIn.value, 10) / 100,
        name: src ? src.name : "image",
        rel: lockSel.value === "0" ? null : rel,
      };
    }

    var estTimer = null, finalTimer = null, lastPreviewUrl = null;

    function scheduleFinal() {
      clearTimeout(finalTimer);
      finalTimer = setTimeout(finalPreview, 220);
    }

    /** true output preview: re-encode the first image and show the result */
    function finalPreview() {
      if (!src) return;
      var o = currentOpts();
      decode(src).then(function (im) {
        return encode(im, Object.assign({}, o, {
          name: "preview",
          mime: o.mime || (EDITABLE.test(src.type) ? src.type : "image/png"),
        }));
      }).then(function (f) {
        if (!f) return;
        if (lastPreviewUrl) URL.revokeObjectURL(lastPreviewUrl);
        lastPreviewUrl = URL.createObjectURL(f);
        finImg.src = lastPreviewUrl;
        finDims.textContent = (o.width || "?") + "×" + (o.height || "?") + " px · " + (f.type === "image/png" ? "PNG" : f.type === "image/webp" ? "WebP" : "JPG");
        finSize.textContent = kb(f.size) + " (از " + kb(srcSize) + ")";
        est.innerHTML = "حجم پس از بهینه‌سازی ≈ <bdi>" + kb(f.size) + "</bdi> (از <bdi>" + kb(srcSize) + "</bdi>)";
      }).catch(function () {});
    }

    function estimate() { scheduleFinal(); }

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
          ? (processed.length + " تصویر برش و بهینه‌سازی شد — حالا دکمهٔ آپلود را بزنید")
          : ("تصویر آمادهٔ آپلود شد (<bdi>" + kb(processed[0].size) + "</bdi>) — دکمهٔ آپلود را بزنید"));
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
