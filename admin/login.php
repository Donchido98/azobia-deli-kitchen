<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
if (is_admin()) redirect(url('admin/'));
$error = '';
if (is_post()) {
    csrf_check();
    $u = attempt_login(input('email'), (string)($_POST['password'] ?? ''));
    if ($u && in_array($u['role'], ['admin', 'staff'], true)) { login_user($u); redirect(url('admin/')); }
    $error = $u ? 'This account does not have admin access.' : 'Email or password is incorrect.';
}
page_head('Admin sign in', 'dash-page admin-login', ['dashboard' => true]);
?>
<main class="admin-login-wrap">
  <div class="auth-card">
    <div class="center" style="margin-bottom:10px"><?= site_logo() ?></div>
    <h1 class="h2 center">Kitchen admin</h1>
    <p class="muted center">Manage orders, menu and website content.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="stack-form">
      <?= csrf_field() ?>
      <label>Email<input type="email" name="email" value="<?= e(input('email')) ?>" required autofocus autocomplete="username"></label>
      <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn-green btn-lg btn-block">Sign in</button>
    </form>
    <p class="tiny muted center"><a href="<?= e(url('account/forgot.php')) ?>">Forgot password?</a> · <a href="<?= e(url('/')) ?>">Back to website</a></p>
  </div>
</main>
</body></html>
