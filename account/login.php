<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
require dirname(__DIR__) . '/inc/order_view.php';

$next = safe_next(get('next', input('next')), url('account/'));
if (current_user()) redirect($next);
$error = '';
if (is_post()) {
    csrf_check();
    $u = attempt_login(input('email'), (string)($_POST['password'] ?? ''));
    if ($u) {
        login_user($u);
        // Attach this browser's guest orders to the account.
        foreach ($_SESSION['my_orders'] ?? [] as $no => $tok) {
            q('UPDATE orders SET user_id = ? WHERE order_no = ? AND token = ? AND user_id IS NULL', [$u['id'], $no, $tok]);
        }
        redirect(in_array($u['role'], ['admin', 'staff'], true) && $next === url('account/') ? url('admin/') : $next);
    }
    $error = 'That email and password do not match. Please try again.';
}
page_head('Sign in', 'dash-page', ['dashboard' => true]);
customer_header(null);
?>
<main class="wrap page">
  <div class="auth-card">
    <span class="eyebrow dark">Welcome back</span>
    <h1 class="h2">Sign in</h1>
    <p class="muted">Track orders, re-order favourites and check out faster.</p>
    <?= flashes() ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="stack-form">
      <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <label>Email<input type="email" name="email" value="<?= e(input('email')) ?>" required autocomplete="email" autofocus></label>
      <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn-green btn-lg btn-block">Sign in</button>
    </form>
    <p class="tiny muted center"><a href="forgot.php">Forgot password?</a> · New here? <a href="register.php<?= get('next') ? '?next=' . rawurlencode($next) : '' ?>">Create an account</a> · <a href="<?= e(url('track.php')) ?>">Track a guest order</a></p>
  </div>
</main>
<?php customer_footer(); ?>
