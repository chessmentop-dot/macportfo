<?php
/**
 * Admin login.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

if (admin_logged_in()) {
    redirect('dashboard.php');
}

$err = '';
$locked = login_is_locked();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$locked) {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $user = Database::one("SELECT * FROM admin_users WHERE username = ?", [$username]);
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$user['id'];
        login_reset_attempts();
        Database::run("UPDATE admin_users SET last_login_at = ? WHERE id = ?", [date('Y-m-d H:i:s'), (int)$user['id']]);
        redirect('dashboard.php');
    }
    login_attempt_failed();
    $err = 'نام کاربری یا رمز عبور اشتباه است.';
} elseif ($locked) {
    $err = 'به دلیل تلاش‌های ناموفق، ورود موقتاً قفل شده است. ۱۰ دقیقه بعد دوباره امتحان کنید.';
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>ورود به پنل مدیریت</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="logo"><span class="dot"></span> <strong>پنل مدیریت پورتفولیو</strong></div>
    <div class="sub">مدیریت محتوای سایت macOS-style</div>
    <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
    <form method="post" action="">
      <?= csrf_field() ?>
      <div class="field">
        <label>نام کاربری</label>
        <input type="text" name="username" required autofocus autocomplete="username">
      </div>
      <div class="field">
        <label>رمز عبور</label>
        <input type="password" name="password" required autocomplete="current-password">
      </div>
      <button class="btn primary" type="submit" style="width:100%; justify-content:center">ورود</button>
    </form>
    <p class="muted" style="margin:14px 0 0; text-align:center">
      <a href="../index.php" target="_blank">مشاهده سایت ↗</a>
    </p>
  </div>
</div>
</body>
</html>
