<?php
/**
 * Admin — Widgets manager.
 *
 * Full control over the desktop widget cards:
 *   - which widgets exist (add / remove from the catalogue)
 *   - each card's size (sm / md / lg → adjustable dimensions)
 *   - their order (drag & drop or ↑/↓ = position on screen)
 *   - where the whole zone sits (side + vertical alignment)
 *
 * Stored as JSON in the settings table:
 *   layout_widgets     → [{"type":"hello","size":"md"}, …]
 *   layout_widgets_pos → {"side":"end","valign":"top"}
 * Consumed by the front-end through Content::siteData() (Schema::normalizeWidgets).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

$sizes = ['sm' => 'کوچک', 'md' => 'متوسط', 'lg' => 'بزرگ'];
$sides = ['end' => 'سمت چپ صفحه', 'start' => 'سمت راست صفحه'];
// NB: side values are logical (inline-end / inline-start) so they follow the
// site language direction automatically.
$valigns = ['top' => 'بالا', 'middle' => 'وسط', 'bottom' => 'پایین'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? 'save');

    if ($act === 'save') {
        $arr = json_decode((string)($_POST['layout_widgets'] ?? ''), true);
        $widgets = is_array($arr) ? Schema::normalizeWidgets($arr) : Schema::DEFAULT_WIDGETS;
        if (!$widgets) {
            $widgets = Schema::DEFAULT_WIDGETS;
        }
        setting_set('layout_widgets', json_encode($widgets, JSON_UNESCAPED_UNICODE));

        $posRaw = json_decode((string)($_POST['layout_widgets_pos'] ?? ''), true);
        $pos = Schema::DEFAULT_WIDGETS_POS;
        if (is_array($posRaw)) {
            if (in_array($posRaw['side'] ?? '', ['start', 'end'], true)) {
                $pos['side'] = $posRaw['side'];
            }
            if (in_array($posRaw['valign'] ?? '', ['top', 'middle', 'bottom'], true)) {
                $pos['valign'] = $posRaw['valign'];
            }
        }
        setting_set('layout_widgets_pos', json_encode($pos, JSON_UNESCAPED_UNICODE));
        admin_flash('ویجت‌ها ذخیره شد — دسکتاپ بلافاصله با چیدمان جدید نمایش داده می‌شود.');
    } elseif ($act === 'reset') {
        setting_set('layout_widgets', json_encode(Schema::DEFAULT_WIDGETS, JSON_UNESCAPED_UNICODE));
        setting_set('layout_widgets_pos', json_encode(Schema::DEFAULT_WIDGETS_POS, JSON_UNESCAPED_UNICODE));
        admin_flash('ویجت‌ها به چیدمان پیش‌فرض برگشتند.');
    }
    redirect('widgets');
}

$widgets = Schema::normalizeWidgets(settings('layout_widgets', null));
if (!$widgets) {
    $widgets = Schema::normalizeWidgets(json_encode(Schema::DEFAULT_WIDGETS));
}
$pos = Schema::widgetsPos();
$catalogFa = array_map(fn($x) => $x['fa'], Schema::WIDGET_CATALOG);
$activeTypes = array_column($widgets, 'type');
$available = array_filter(
    $catalogFa,
    fn($label, $type) => !in_array($type, $activeTypes, true),
    ARRAY_FILTER_USE_BOTH
);

admin_head('مدیریت ویجت‌ها', 'widgets');
?>
<div class="main-head">
  <h1>مدیریت ویجت‌ها</h1>
</div>

<form method="post" action="<?= e(url('admin/widgets')) ?>" id="widgetsForm" style="display:contents">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="save">
  <input type="hidden" name="layout_widgets" id="widgetsJson" value="">
  <input type="hidden" name="layout_widgets_pos" id="posJson" value="">

  <div class="card save-bar" id="widgetsSaveBar">
    <button class="btn primary" type="submit" id="widgetsSaveBtn">ذخیره ویجت‌ها</button>
    <button class="btn" type="submit" name="act" value="reset" onclick="return confirm('همهٔ ویجت‌ها به حالت پیش‌فرض برگردند؟')">بازنشانی به پیش‌فرض</button>
    <span class="muted" id="widgetsHint">هر ویجت یک کارت مستقل روی دسکتاپ است؛ ترتیب، اندازه و جای ستون ویجت‌ها از همین‌جا تنظیم می‌شود.</span>
  </div>

  <div class="card">
    <h2>جای ستون ویجت‌ها</h2>
    <p class="muted" style="margin:-6px 0 14px">
      ستون ویجت‌ها می‌تواند روی هر طرف دسکتاپ باشد؛ اگر روی همان سمتِ آیکن‌های دسکتاپ بگذارید،
      آیکن‌ها خودکار به سمت دیگر می‌روند تا چیزی روی هم نیفتد.
    </p>
    <div class="grid3">
      <div class="field"><label>سمت صفحه</label>
        <select id="posSide">
          <?php foreach ($sides as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $pos['side'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>تراز عمودی</label>
        <select id="posValign">
          <?php foreach ($valigns as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $pos['valign'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <div class="card">
    <h2>ویجت‌های فعال <span class="muted" id="widgetsCount"></span></h2>
    <p class="muted" style="margin:-6px 0 12px">
      ردیف‌ها را با ↑ ↓ یا <b>کشیدن و رها کردن</b> جابه‌جا کنید تا جای کارت‌ها روی دسکتاپ عوض شود؛
      «اندازه» همان ابعاد کارت است (کوچک / متوسط / بزرگ) و اگر کارت‌ها جا نشوند، سایت خودش آن‌ها را
      جمع‌وجور می‌کند تا داک و آیکن‌ها به‌هم نریزند.
    </p>
    <div id="widgetsList"></div>
    <div class="toolbar-row" style="margin-top:14px; gap:8px">
      <select id="addWidgetSel" style="max-width:280px">
        <?php if (!$available): ?>
        <option value="">همهٔ ویجت‌ها فعال‌اند</option>
        <?php endif; ?>
        <?php foreach ($available as $type => $label): ?>
        <option value="<?= e($type) ?>"><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn small primary" type="button" id="addWidgetBtn" <?= !$available ? 'disabled' : '' ?>>افزودن ویجت</button>
    </div>
  </div>
</form>

<div class="card">
  <h2>پیش‌نمایش ترتیب</h2>
  <div id="widgetsPreview" style="display:flex; gap:10px; flex-wrap:wrap"></div>
  <p class="muted" style="margin-top:10px">
    پیش‌نمایش فقط ترتیب و نسبت اندازه‌ها را نشان می‌دهد؛ ظاهر واقعی را در
    <a href="<?= e(url()) ?>" target="_blank" data-no-nav>صفحهٔ اصلی سایت ↗</a> ببینید.
  </p>
</div>

<script id="widgets-data" type="application/json"><?= jembed([
    'widgets' => $widgets,
    'catalog' => $catalogFa,
    'sizes' => $sizes,
]) ?></script>
<script>
/* Widgets manager (admin/widgets.php). Guarded so the SPA fragment swap
   can re-run it safely (same pattern as layout-editor.js). */
(function () {
  "use strict";
  var dataEl = document.getElementById("widgets-data");
  if (!dataEl) return;
  if (!window.__widgetsEditor) window.__widgetsEditor = {};
  if (window.__widgetsEditor.bound) return;
  window.__widgetsEditor.bound = true;

  var DATA = {};
  try { DATA = JSON.parse(dataEl.textContent || "{}"); } catch (e) { DATA = {}; }
  var W = DATA.widgets || [];
  var CATALOG = DATA.catalog || {};
  var SIZES = DATA.sizes || {};

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"]/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c];
    });
  }
  function label(type) { return CATALOG[type] || type; }
  function save() {
    document.getElementById("widgetsJson").value = JSON.stringify(W);
    document.getElementById("posJson").value = JSON.stringify({
      side: document.getElementById("posSide").value,
      valign: document.getElementById("posValign").value,
    });
    return true;
  }

  var list = document.getElementById("widgetsList");
  var count = document.getElementById("widgetsCount");
  var preview = document.getElementById("widgetsPreview");

  function render() {
    list.innerHTML = "";
    count.textContent = "(" + W.length + " ویجت)";
    if (!W.length) {
      list.innerHTML = '<p class="muted">هیچ ویجتی فعال نیست — از انتخابگر پایین اضافه کنید.</p>';
    }
    W.forEach(function (w, i) {
      var row = document.createElement("div");
      row.className = "sec-row";
      row.draggable = true;
      row.dataset.idx = i;
      row.innerHTML =
        '<span class="wgt-grip">⠿</span>' +
        '<span class="wgt-name">' + esc(label(w.type)) + ' <span class="pill tag">' + esc(w.type) + '</span></span>' +
        '<span style="flex:1"></span>' +
        '<select class="wgt-size" data-idx="' + i + '" title="اندازهٔ کارت">' +
          Object.keys(SIZES).map(function (s) {
            return '<option value="' + s + '"' + (w.size === s ? ' selected' : '') + '>' + esc(SIZES[s]) + '</option>';
          }).join("") +
        '</select>' +
        '<button type="button" class="btn small" data-up="' + i + '" title="بالا">↑</button>' +
        '<button type="button" class="btn small" data-down="' + i + '" title="پایین">↓</button>' +
        '<button type="button" class="btn small danger" data-del="' + i + '">حذف</button>';
      list.appendChild(row);
    });
    // preview strip
    preview.innerHTML = "";
    W.forEach(function (w) {
      var c = document.createElement("div");
      c.style.cssText = "border:1px solid #e3e6ec;border-radius:12px;padding:8px 12px;font-size:12px;font-weight:600;background:#f8f9fc";
      c.style.width = (w.size === "sm" ? 90 : w.size === "lg" ? 190 : 130) + "px";
      c.textContent = label(w.type);
      c.title = "اندازه: " + (SIZES[w.size] || w.size);
      preview.appendChild(c);
    });
    bindRows();
  }

  function bindRows() {
    list.querySelectorAll(".wgt-size").forEach(function (s) {
      s.onchange = function () { W[+s.dataset.idx].size = s.value; render(); };
    });
    list.querySelectorAll("[data-up]").forEach(function (b) {
      b.onclick = function () { var i = +b.dataset.up; if (i > 0) { var t = W[i - 1]; W[i - 1] = W[i]; W[i] = t; render(); } };
    });
    list.querySelectorAll("[data-down]").forEach(function (b) {
      b.onclick = function () { var i = +b.dataset.down; if (i < W.length - 1) { var t = W[i + 1]; W[i + 1] = W[i]; W[i] = t; render(); } };
    });
    list.querySelectorAll("[data-del]").forEach(function (b) {
      b.onclick = function () { W.splice(+b.dataset.del, 1); refreshAddSel(); render(); };
    });
    // drag & drop reorder
    var dragIdx = null;
    list.querySelectorAll(".sec-row").forEach(function (row) {
      row.addEventListener("dragstart", function () { dragIdx = +row.dataset.idx; row.classList.add("dragging"); });
      row.addEventListener("dragend", function () { row.classList.remove("dragging"); });
      row.addEventListener("dragover", function (e) { e.preventDefault(); });
      row.addEventListener("drop", function (e) {
        e.preventDefault();
        var to = +row.dataset.idx;
        if (dragIdx === null || dragIdx === to) return;
        var moved = W.splice(dragIdx, 1)[0];
        W.splice(to, 0, moved);
        dragIdx = null;
        render();
      });
    });
  }

  var addSel = document.getElementById("addWidgetSel");
  var addBtn = document.getElementById("addWidgetBtn");
  function refreshAddSel() {
    var active = {};
    W.forEach(function (w) { active[w.type] = true; });
    var opts = "";
    Object.keys(CATALOG).forEach(function (t) {
      if (!active[t]) opts += '<option value="' + esc(t) + '">' + esc(CATALOG[t]) + '</option>';
    });
    addSel.innerHTML = opts || '<option value="">همهٔ ویجت‌ها فعال‌اند</option>';
    addBtn.disabled = !opts;
  }
  addBtn.addEventListener("click", function () {
    var t = addSel.value;
    if (!t) return;
    W.push({ type: t, size: "md" });
    refreshAddSel();
    render();
  });

  var form = document.getElementById("widgetsForm");
  form.addEventListener("submit", function (e) {
    if (!W.length) {
      if (!confirm("هیچ ویجتی فعال نیست؛ ستون ویجت‌ها روی دسکتاپ مخفی می‌شود. ادامه می‌دهید؟")) {
        e.preventDefault();
        return;
      }
    }
    save();
  });

  render();
  refreshAddSel();
})();
</script>
<?php admin_foot(); ?>
