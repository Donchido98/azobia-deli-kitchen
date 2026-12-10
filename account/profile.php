<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
require dirname(__DIR__) . '/inc/order_view.php';
$user = require_customer();

if (is_post()) {
    csrf_check();
    if (input('action') === 'profile') {
        $name = mb_substr(input('name'), 0, 120);
        if ($name === '') flash('Please enter your name.', 'error');
        else {
            update('users', ['name' => $name, 'phone' => mb_substr(input('phone'), 0, 40), 'address' => mb_substr(input('address'), 0, 500)], 'id = :id', ['id' => $user['id']]);
            flash('Your details are saved.');
        }
    } elseif (input('action') === 'password') {
        $full = row('SELECT password FROM users WHERE id = ?', [$user['id']]);
        if (!password_verify((string)($_POST['current'] ?? ''), $full['password'])) flash('Your current password is not right.', 'error');
        elseif (strlen((string)($_POST['new'] ?? '')) < 8) flash('Your new password must be at least 8 characters.', 'error');
        else { q('UPDATE users SET password = ? WHERE id = ?', [password_hash((string)$_POST['new'], PASSWORD_DEFAULT), $user['id']]); flash('Password changed.'); }
    }
    redirect(url('account/profile.php'));
}

page_head('Profile', 'dash-page', ['dashboard' => true]);
customer_header($user);
?>
<main class="wrap page narrow">
  <?= flashes() ?>
  <span class="eyebrow dark">Profile</span>
  <h1 class="h2">Your details</h1>
  <p class="muted">These fill in automatically when you check out.</p>
  <section class="card">
    <form method="post" class="stack-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <label>Full name<input name="name" value="<?= e($user['name']) ?>" required></label>
      <label>Email<input value="<?= e($user['email']) ?>" disabled></label>
      <label>Phone<input name="phone" type="tel" value="<?= e($user['phone']) ?>"></label>
      <label>Delivery address<textarea name="address" rows="3"><?= e($user['address']) ?></textarea></label>
      <button class="btn btn-green">Save details</button>
    </form>
  </section>
  <section class="card">
    <h3>Change password</h3>
    <form method="post" class="stack-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <label>Current password<input type="password" name="current" required autocomplete="current-password"></label>
      <label>New password <small>(8+ characters)</small><input type="password" name="new" minlength="8" required autocomplete="new-password"></label>
      <button class="btn btn-outline">Update password</button>
    </form>
  </section>
</main>
<?php customer_footer(); ?>
