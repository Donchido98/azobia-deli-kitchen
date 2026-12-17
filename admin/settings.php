<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
$me = require_owner();

$fields = [
    'ordering_mode' => ['How customers order', 'select', 'options' => ['quote' => 'Request a quote on WhatsApp', 'checkout' => 'Online checkout with prices'], 'help' => 'Quote mode turns the basket into a WhatsApp quote request instead of an online order.'],
    'show_prices' => ['Show prices in quote mode', 'select', 'options' => ['1' => 'Yes, show dish and size prices', '0' => 'No, hide all prices'], 'help' => 'Customers still send a quote request on WhatsApp. You confirm the final price.'],
    'ordering_open' => ['Accept online orders', 'checkbox'],
    'closed_message' => ['Message when orders are closed', 'text', 'full' => true],
    'currency_symbol' => ['Currency symbol', 'text'],
    'order_email' => ['Send new orders to (email)', 'email'],
    'notify_email_enabled' => ['Send order emails (to you and customers)', 'checkbox'],
    'smtp_host' => ['SMTP server', 'text', 'placeholder' => 'smtp.gmail.com', 'help' => 'Recommended so emails reach Gmail reliably. Leave empty to use your host\'s mail().'],
    'smtp_port' => ['SMTP port', 'text', 'placeholder' => '465'],
    'smtp_secure' => ['Encryption', 'select', 'options' => ['ssl' => 'SSL (port 465)', 'tls' => 'STARTTLS (port 587)', 'none' => 'None']],
    'smtp_user' => ['SMTP username (your Gmail address)', 'text'],
    'smtp_pass' => ['SMTP password (Gmail App password)', 'text', 'help' => 'In your Google Account: Security → 2-Step Verification → App passwords. Paste the 16-letter password here.'],
];

if (is_post()) {
    csrf_check();
    $a = input('action');
    if ($a === 'settings') {
        $d = collect_fields($fields);
        if ($d['smtp_pass'] === '********') unset($d['smtp_pass']);
        foreach ($d as $k => $v) save_setting($k, (string)$v);
        flash('Settings saved.');
    } elseif ($a === 'test_mail') {
        settings(true);
        $ok = notify_mail(setting('order_email'), 'Test email from your website', "It works! New orders from your website will arrive at this address.\n\n" . setting('site_name'));
        flash($ok ? 'Test email sent to ' . setting('order_email') . '. Check your inbox (and spam).' : 'The email could not be sent. Check the SMTP details.', $ok ? 'success' : 'error');
    } elseif ($a === 'add_user') {
        $email = input('email'); $pw = (string)($_POST['password'] ?? '');
        $role = input('role') === 'admin' ? 'admin' : 'staff';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8 || input('name') === '') flash('Enter a name, valid email and a password of 8+ characters.', 'error');
        elseif ($ex = row('SELECT * FROM users WHERE LOWER(email) = LOWER(?)', [$email])) {
            q('UPDATE users SET role = ?, password = ?, active = 1 WHERE id = ?', [$role, password_hash($pw, PASSWORD_DEFAULT), $ex['id']]);
            flash('That account now has ' . $role . ' access.');
        } else {
            insert('users', ['name' => input('name'), 'email' => $email, 'password' => password_hash($pw, PASSWORD_DEFAULT), 'role' => $role, 'active' => 1, 'created_at' => now()]);
            flash('Team member added.');
        }
    } elseif ($a === 'remove_user') {
        $uid = (int)input('id');
        if ($uid === (int)$me['id']) flash('You cannot remove yourself.', 'error');
        else { q("UPDATE users SET role = 'customer' WHERE id = ?", [$uid]); flash('Admin access removed.'); }
    } elseif ($a === 'password') {
        if (!password_verify((string)($_POST['current'] ?? ''), row('SELECT password FROM users WHERE id = ?', [$me['id']])['password'])) flash('Current password is wrong.', 'error');
        elseif (strlen((string)($_POST['new'] ?? '')) < 8) flash('New password must be 8+ characters.', 'error');
        else { q('UPDATE users SET password = ? WHERE id = ?', [password_hash((string)$_POST['new'], PASSWORD_DEFAULT), $me['id']]); flash('Password changed.'); }
    }
    redirect(url('admin/settings.php'));
}
$s = settings();
if (!empty($s['smtp_pass'])) $s['smtp_pass'] = '********';
$team = rows("SELECT * FROM users WHERE role IN ('admin','staff') ORDER BY id");
admin_head('Settings & team', 'settings.php');
?>
<div class="grid-2 top">
  <form method="post" class="card form-card">
    <?= csrf_field() ?><input type="hidden" name="action" value="settings">
    <h3>Ordering & email</h3>
    <div class="form-grid"><?php foreach ($fields as $n => $f) echo field($n, $f, $s[$n] ?? ''); ?></div>
    <div class="form-actions"><button class="btn btn-green">Save settings</button></div>
  </form>
  <div>
    <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="test_mail">
      <h3>Test your order emails</h3><p class="muted">Sends a test message to <?= e($s['order_email'] ?? '') ?>.</p><button class="btn btn-outline">Send test email</button></form>
    <section class="card">
      <h3>Team</h3>
      <p class="muted tiny"><b>Owner</b> can change everything. <b>Staff</b> can manage orders, menu and content, but not these settings.</p>
      <table class="tbl"><?php foreach ($team as $t): ?><tr><td><strong><?= e($t['name']) ?></strong><small><?= e($t['email']) ?></small></td><td><span class="badge"><?= $t['role'] === 'admin' ? 'Owner' : 'Staff' ?></span></td>
        <td class="r"><?php if ((int)$t['id'] !== (int)$me['id']): ?><form method="post" class="inline" data-confirm="Remove admin access for <?= e($t['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="remove_user"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-ghost btn-sm danger">Remove</button></form><?php else: ?><small class="muted">You</small><?php endif; ?></td></tr><?php endforeach; ?></table>
      <form method="post" class="stack-form"><?= csrf_field() ?><input type="hidden" name="action" value="add_user">
        <div class="form-grid"><label>Name<input name="name" required></label><label>Email<input type="email" name="email" required></label>
        <label>Password<input type="password" name="password" minlength="8" required></label><label>Role<select name="role"><option value="staff">Staff</option><option value="admin">Owner</option></select></label></div>
        <button class="btn btn-outline btn-sm">Add team member</button></form>
    </section>
    <form method="post" class="card stack-form"><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <h3>Your password</h3>
      <label>Current password<input type="password" name="current" required></label>
      <label>New password<input type="password" name="new" minlength="8" required></label>
      <button class="btn btn-outline btn-sm">Change password</button></form>
  </div>
</div>
<?php admin_foot(); ?>
