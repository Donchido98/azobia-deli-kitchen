<?php
/** Password reset by email link (token valid for 1 hour). */
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
require dirname(__DIR__) . '/inc/order_view.php';

$key = WDK_CONFIG['app_key'] ?? 'wdk';
$sign = fn(array $u, int $exp) => hash_hmac('sha256', $u['id'] . '|' . $u['password'] . '|' . $exp, $key);
$mode = 'request'; $msg = ''; $err = '';

$uid = (int)get('u'); $exp = (int)get('e'); $sig = get('s');
if ($uid && $exp && $sig) {
    $u = row('SELECT * FROM users WHERE id = ? AND active = 1', [$uid]);
    if ($u && $exp > time() && hash_equals($sign($u, $exp), $sig)) {
        $mode = 'reset';
        if (is_post()) {
            csrf_check();
            $pw = (string)($_POST['password'] ?? '');
            if (strlen($pw) < 8) $err = 'Your password must be at least 8 characters.';
            else {
                q('UPDATE users SET password = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
                flash('Password updated. Please sign in.');
                redirect(url('account/login.php'));
            }
        }
    } else { $err = 'This reset link has expired. Request a new one below.'; }
} elseif (is_post()) {
    csrf_check();
    $u = row('SELECT * FROM users WHERE LOWER(email) = LOWER(?) AND active = 1', [input('email')]);
    if ($u) {
        $e = time() + 3600;
        $abs = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $link = $abs . url('account/forgot.php?u=' . $u['id'] . '&e=' . $e . '&s=' . $sign($u, $e));
        notify_mail($u['email'], 'Reset your ' . setting('site_name') . ' password', "Hi {$u['name']},\n\nUse this link within 1 hour to choose a new password:\n$link\n\nIf you did not ask for this, you can ignore this email.");
    }
    $msg = 'If that email has an account, we have sent a reset link. Check your inbox (and spam folder).';
}
page_head('Reset password', 'dash-page', ['dashboard' => true]);
customer_header(null);
?>
<main class="wrap page">
  <div class="auth-card">
    <h1 class="h2"><?= $mode === 'reset' ? 'Choose a new password' : 'Forgot your password?' ?></h1>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
    <form method="post" class="stack-form">
      <?= csrf_field() ?>
      <?php if ($mode === 'reset'): ?>
        <label>New password<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
        <button class="btn btn-green btn-lg btn-block">Save password</button>
      <?php else: ?>
        <p class="muted">Enter your email and we'll send you a link to reset it.</p>
        <label>Email<input type="email" name="email" required autocomplete="email"></label>
        <button class="btn btn-green btn-lg btn-block">Send reset link</button>
      <?php endif; ?>
    </form>
    <p class="tiny muted center"><a href="login.php">Back to sign in</a></p>
  </div>
</main>
<?php customer_footer(); ?>
