<?php
/**
 * Admin — Files & Folders: create the notes and folders that appear inside
 * Finder → Documents on the visitor's desktop (table: desk_files).
 * Folders can be nested one entry at a time; notes have bilingual bodies.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

function desk_folders(): array
{
    return Database::all("SELECT id, title_fa, title_en, parent_id FROM desk_files WHERE kind = 'folder' ORDER BY sort_order ASC, id ASC");
}

function desk_folder_options(array $folders, ?int $exclude = null): array
{
    $out = [0 => '— ریشه (Documents) —'];
    foreach ($folders as $f) {
        if ($exclude !== null && (int)$f['id'] === $exclude) {
            continue;
        }
        $label = ($f['title_fa'] ?: $f['title_en']) . ' (#' . (int)$f['id'] . ')';
        $out[(int)$f['id']] = $label;
    }
    return $out;
}

/** Collect a folder id and all descendant folder ids (for cascade delete). */
function desk_folder_tree_ids(int $root): array
{
    $ids = [$root];
    $children = Database::all("SELECT id, parent_id FROM desk_files WHERE kind = 'folder'");
    $map = [];
    foreach ($children as $c) {
        $map[(int)$c['parent_id']][] = (int)$c['id'];
    }
    $stack = [$root];
    while ($stack) {
        $cur = array_pop($stack);
        foreach ($map[$cur] ?? [] as $childId) {
            if (!in_array($childId, $ids, true)) {
                $ids[] = $childId;
                $stack[] = $childId;
            }
        }
    }
    return $ids;
}

/** True if $target is a descendant of (or equal to) $ancestor. */
function desk_is_descendant(int $ancestor, int $target): bool
{
    if ($ancestor === $target) {
        return true;
    }
    $seen = [];
    $cur = $target;
    while ($cur > 0 && !isset($seen[$cur])) {
        $seen[$cur] = true;
        if ($cur === $ancestor) {
            return true;
        }
        $row = Database::one("SELECT parent_id FROM desk_files WHERE id = ?", [$cur]);
        if (!$row) {
            return false;
        }
        $cur = $row['parent_id'] !== null ? (int)$row['parent_id'] : 0;
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');

    if ($act === 'create') {
        $kind = ($_POST['kind'] ?? 'note') === 'folder' ? 'folder' : 'note';
        $titleFa = trim((string)$_POST['title_fa']);
        $titleEn = trim((string)$_POST['title_en']);
        $parent  = (int)($_POST['parent_id'] ?? 0);
        if ($titleFa === '' && $titleEn === '') {
            admin_flash('حداقل یک عنوان (فارسی یا انگلیسی) لازم است.', 'err');
        } else {
            if ($kind === 'note') {
                // notes require a title to be openable; fall back gracefully
                if ($titleEn === '') {
                    $titleEn = $titleFa;
                }
                if ($titleFa === '') {
                    $titleFa = $titleEn;
                }
            }
            Database::run(
                "INSERT INTO desk_files (parent_id, kind, title_fa, title_en, body_fa, body_en, sort_order, created_at)
                 VALUES (?,?,?,?,?,?,?,?)",
                [
                    $parent > 0 ? $parent : null, $kind,
                    $titleFa !== '' ? $titleFa : ($titleEn ?: 'بدون عنوان'),
                    $titleEn !== '' ? $titleEn : ($titleFa ?: 'Untitled'),
                    $kind === 'note' ? (string)$_POST['body_fa'] : '',
                    $kind === 'note' ? (string)$_POST['body_en'] : '',
                    (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM desk_files") + 1,
                    date('Y-m-d H:i:s'),
                ]
            );
            admin_flash($kind === 'folder' ? 'پوشه ساخته شد.' : 'یادداشت ساخته شد.');
        }
        redirect('files');
    }

    if ($act === 'update') {
        $id = (int)$_POST['id'];
        $row = Database::one("SELECT * FROM desk_files WHERE id = ?", [$id]);
        if ($row) {
            $titleFa = trim((string)$_POST['title_fa']);
            $titleEn = trim((string)$_POST['title_en']);
            $parent  = (int)($_POST['parent_id'] ?? 0);
            if ($parent < 0 || desk_is_descendant($id, $parent)) {
                $parent = 0; // never allow a folder inside itself/descendants
            }
            Database::run(
                "UPDATE desk_files SET title_fa = ?, title_en = ?, body_fa = ?, body_en = ?, parent_id = ? WHERE id = ?",
                [
                    $titleFa !== '' ? $titleFa : (string)$row['title_fa'],
                    $titleEn !== '' ? $titleEn : (string)$row['title_en'],
                    (string)$_POST['body_fa'],
                    (string)$_POST['body_en'],
                    $parent > 0 ? $parent : null,
                    $id,
                ]
            );
            admin_flash('تغییرات ذخیره شد.');
        }
        redirect('files');
    }

    if ($act === 'delete') {
        $id = (int)$_POST['id'];
        $row = Database::one("SELECT * FROM desk_files WHERE id = ?", [$id]);
        if ($row) {
            $tree = desk_folder_tree_ids($id);
            foreach ($tree as $folderId) {
                Database::run("DELETE FROM desk_files WHERE parent_id = ?", [$folderId]);
            }
            Database::run("DELETE FROM desk_files WHERE id IN (" . implode(',', array_fill(0, count($tree), '?')) . ")", $tree);
            admin_flash('حذف شد (محتویات پوشه‌ها هم حذف شدند).');
        }
        redirect('files');
    }
}

$rows = Database::all("SELECT * FROM desk_files ORDER BY parent_id IS NOT NULL ASC, sort_order ASC, id ASC");
$folders = desk_folders();
admin_head('فایل‌ها و پوشه‌ها', 'files');
?>
<div class="main-head"><h1>فایل‌ها و پوشه‌ها (<?= count($rows) ?>)</h1></div>

<div class="card">
  <div class="alert warn">
    هر پوشه و یادداشتی که اینجا می‌سازید داخل برنامهٔ <b>Finder → Documents</b> روی دسکتاپ بازدیدکننده نشان داده می‌شود.
    بدنهٔ یادداشت‌ها متن ساده است (خط خالی = پاراگراف جدید).
  </div>
</div>

<div class="card">
  <h2>ساخت مورد جدید</h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="create">
    <div class="grid3">
      <div class="field"><label>نوع</label>
        <select name="kind">
          <option value="note">یادداشت (فایل متنی)</option>
          <option value="folder">پوشه</option>
        </select>
      </div>
      <div class="field"><label>داخل پوشه</label>
        <select name="parent_id">
          <?php foreach (desk_folder_options($folders) as $fid => $flabel): ?>
          <option value="<?= $fid ?>"><?= e($flabel) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>عنوان (فارسی)</label><input type="text" name="title_fa"></div>
      <div class="field"><label>Title (English)</label><input type="text" name="title_en" dir="ltr"></div>
    </div>
    <div class="grid2">
      <div class="field"><label>بدنه (فارسی) — فقط برای یادداشت</label><textarea name="body_fa" rows="5"></textarea></div>
      <div class="field"><label>Body (English) — note only</label><textarea name="body_en" rows="5" dir="ltr"></textarea></div>
    </div>
    <button class="btn primary" type="submit">ساختن</button>
  </form>
</div>

<div class="card">
  <h2>موارد فعلی</h2>
  <?php if (!$rows): ?><p class="muted">هنوز پوشه یا یادداشتی ساخته نشده است.</p><?php endif; ?>
  <?php foreach ($rows as $r):
      $fid = (int)$r['id'];
      $kind = $r['kind'] === 'folder' ? 'folder' : 'note';
      $fOpts = desk_folder_options($folders, $fid);
      ?>
  <details class="file-item" style="border:1px solid var(--line); border-radius:12px; padding:12px 16px; margin-bottom:12px">
    <summary style="cursor:pointer; display:flex; align-items:center; gap:10px">
      <span style="font-size:17px"><?= $kind === 'folder' ? '📁' : '📄' ?></span>
      <b><?= e($r['title_fa'] ?: $r['title_en']) ?></b>
      <span class="muted" dir="ltr"><?= e($r['title_en'] ?: $r['title_fa']) ?></span>
      <span class="muted">(<?= $kind === 'folder' ? 'پوشه' : 'یادداشت' ?>)</span>
    </summary>
    <form method="post" style="margin-top:12px">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="update">
      <input type="hidden" name="id" value="<?= $fid ?>">
      <div class="grid3">
        <div class="field"><label>عنوان (فارسی)</label><input type="text" name="title_fa" value="<?= e($r['title_fa']) ?>"></div>
        <div class="field"><label>Title (EN)</label><input type="text" name="title_en" value="<?= e($r['title_en']) ?>" dir="ltr"></div>
        <div class="field"><label>داخل پوشه</label>
          <select name="parent_id">
            <?php foreach ($fOpts as $oid => $olabel): ?>
            <option value="<?= $oid ?>" <?= (int)($r['parent_id'] ?? 0) === $oid ? 'selected' : '' ?>><?= e($olabel) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <?php if ($kind === 'note'): ?>
      <div class="grid2">
        <div class="field"><label>بدنه (فارسی)</label><textarea name="body_fa" rows="5"><?= e($r['body_fa']) ?></textarea></div>
        <div class="field"><label>Body (EN)</label><textarea name="body_en" rows="5" dir="ltr"><?= e($r['body_en']) ?></textarea></div>
      </div>
      <?php endif; ?>
      <div class="toolbar-row" style="gap:8px">
        <button class="btn primary small" type="submit">ذخیره تغییرات</button>
        <button class="btn small danger" name="act" value="delete" onclick="return confirm('حذف شود؟ (محتویات پوشه هم حذف می‌شود)')">حذف</button>
      </div>
    </form>
  </details>
  <?php endforeach; ?>
</div>
<?php admin_foot(); ?>
