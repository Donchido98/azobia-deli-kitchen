<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
require dirname(__DIR__) . '/inc/order_view.php';

$next = safe_next(get('next', input('next')), url('account/'));
if (current_user()) redirect($next);
$errors = [];
if (is_post()) {
    csrf_check();
    $name = mb_substr(input('name'), 0, 120); $email = mb_substr(input('email'), 0, 190); $phone = mb_substr(input('phone'), 0, 40);
    $pw = (string)($_POST['password'] ?? '');
    if ($name === '') $errors[] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if (strlen($pw) < 8) $errors[] = 'Your password must be at least 8 characters.';
    if (!$errors && val('SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?)', [$email])) $errors[] = 'That email already has an account. Try signing in.';
    if (input('website') !== '') $errors[] = 'Could not create the account.';
    if (!$errors) {
        $id = insert('users', ['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'customer', 'active' => 1, 'created_at' => now()]);
        login_user(row('SELECT * FROM users WHERE id = ?', [$id]));
        foreach ($_SESSION['my_orders'] ?? [] as $no => $tok) q('UPDATE orders SET user_id = ? WHERE order_no = ? AND token = ? AND user_id IS NULL', [$id, $no, $tok]);
        // Also link earlier guest orders placed with this email.
        q('UPDATE orders SET user_id = ? WHERE user_id IS NULL AND LOWER(email) = LOWER(?)', [$id, $email]);
        flash('Welcome to the family, ' . strtok($name, ' ') . '!');
        redirect($next);
    }
}
page_head('Create account', 'dash-page', ['dashboard' => true]);
customer_header(null);
?>
<main class="wrap page">
  <div class="auth-card">
    <span class="eyebrow dark">Join us</span>
    <h1 class="h2">Create your account</h1>
    <p class="muted">Save your details, track every order and re-order in one tap.</p>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="stack-form">
      <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <label>Full name<input name="name" value="<?= e(input('name')) ?>" required autocomplete="name"></label>
      <label>Email<input type="email" name="email" value="<?= e(input('email')) ?>" required autocomplete="email"></label>
      <label>Phone<input type="tel" name="phone" value="<?= e(input('phone')) ?>" autocomplete="tel"></label>
      <label>Password <small>(8+ characters)</small><input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
      <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
      <button class="btn btn-green btn-lg btn-block">Create account</button>
    </form>
    <p class="tiny muted center">Already have an account? <a href="login.php">Sign in</a></p>
  </div>
</main>
<?php customer_footer(); ?>
