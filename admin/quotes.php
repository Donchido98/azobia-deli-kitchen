<?php
/** Quote requests: baskets customers sent on WhatsApp. */
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

$id = (int)get('id');
if (is_post()) {
    csrf_check();
    $qid = (int)input('id');
    if (input('action') === 'delete') {
        q('DELETE FROM quote_items WHERE quote_id = ?', [$qid]);
        q('DELETE FROM quotes WHERE id = ?', [$qid]);
        flash('Quote request deleted.');
        redirect(url('admin/quotes.php'));
    }
    $data = ['updated_at' => now(), 'admin_note' => mb_substr(input('admin_note'), 0, 2000)];
    if (isset(quote_statuses()[input('status')])) $data['status'] = input('status');
    $amt = trim(input('quoted_amount'));
    $data['quoted_amount'] = $amt === '' ? null : round((float)$amt, 2);
    update('quotes', $data, 'id = :id', ['id' => $qid]);
    flash('Quote request updated.');
    redirect(url('admin/quotes.php?id=' . $qid));
}

/* ---------- One request ---------- */
if ($id) {
    $qt = row('SELECT * FROM quotes WHERE id = ?', [$id]);
    if (!$qt) { flash('Quote request not found.', 'error'); redirect(url('admin/quotes.php')); }
    if ($qt['status'] === 'new' && !is_post()) { /* leave as new until you change it */ }
    $items = rows('SELECT * FROM quote_items WHERE quote_id = ? ORDER BY id', [$id]);
    $digits = preg_replace('/\D+/', '', $qt['phone']);
    if (strlen($digits) === 10) $digits = '1' . $digits;
    $list = implode("\n", array_map(fn($l) => "• {$l['qty']} × {$l['name']}" . ($l['options_text'] ? " ({$l['options_text']})" : ''), $items));
    $reply = "Hello {$qt['customer_name']}, thank you for your request {$qt['quote_no']} with " . setting('site_name') . ".\n\n$list\n\nYour total is: ";
    $wa = $digits ? 'https://wa.me/' . $digits . '?text=' . rawurlencode($reply) : '';

    admin_head('Quote ' . $qt['quote_no'], 'quotes.php');
    ?>
    <p class="no-print"><a class="back" href="quotes.php">← All quote requests</a></p>
    <div class="order-head">
      <div><h2 class="h2" style="margin:0"><?= e($qt['quote_no']) ?></h2>
        <p class="muted">Sent <?= e(date('l, M j, Y · g:i A', strtotime($qt['created_at']))) ?> · <?= $qt['user_id'] ? 'Customer account' : 'Guest' ?></p></div>
      <div class="badges"><span class="badge qs-<?= e($qt['status']) ?>"><?= e(quote_statuses()[$qt['status']] ?? $qt['status']) ?></span>
        <?php if ($wa): ?><a class="btn btn-wa btn-sm no-print" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> Reply on WhatsApp</a><?php endif; ?>
        <button class="btn btn-outline btn-sm no-print" onclick="print()">Print</button></div>
    </div>
    <div class="order-grid">
      <div>
        <section class="card">
          <h3>Requested items (<?= (int)$qt['item_count'] ?>)</h3>
          <table class="tbl"><?php foreach ($items as $it): ?><tr><td><strong><?= (int)$it['qty'] ?> × <?= e($it['name']) ?></strong><?php if ($it['options_text']): ?><small><?= e($it['options_text']) ?></small><?php endif; ?></td></tr><?php endforeach; ?></table>
        </section>
        <section class="card">
          <h3>Customer</h3>
          <dl class="dl">
            <dt>Name</dt><dd><?= e($qt['customer_name']) ?></dd>
            <dt>Phone</dt><dd><a href="<?= e(phone_href($qt['phone'])) ?>"><?= e($qt['phone']) ?></a></dd>
            <?php if ($qt['email']): ?><dt>Email</dt><dd><a href="mailto:<?= e($qt['email']) ?>"><?= e($qt['email']) ?></a></dd><?php endif; ?>
            <dt><?= $qt['fulfillment'] === 'delivery' ? 'Delivery' : 'Pickup' ?></dt><dd><?= $qt['fulfillment'] === 'delivery' ? e(trim(($qt['zone_name'] ? $qt['zone_name'] . ' · ' : '') . $qt['address'])) : 'Collects from the kitchen' ?></dd>
            <?php if ($qt['wanted_for']): ?><dt>Wanted for</dt><dd><strong><?= e($qt['wanted_for']) ?></strong></dd><?php endif; ?>
            <?php if ($qt['guests']): ?><dt>People</dt><dd><?= e($qt['guests']) ?></dd><?php endif; ?>
            <?php if ($qt['notes']): ?><dt>Notes</dt><dd><?= nl2br(e($qt['notes'])) ?></dd><?php endif; ?>
          </dl>
        </section>
      </div>
      <form method="post" class="card no-print">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$qt['id'] ?>">
        <h3>Track this request</h3>
        <div class="stack-form" style="margin:0">
          <label>Status<select name="status"><?php foreach (quote_statuses() as $k => $l): ?><option value="<?= e($k) ?>" <?= $qt['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
          <label>Price you quoted <small>(starts as the menu estimate; for your records)</small><span class="money-in"><i><?= e(setting('currency_symbol', '$')) ?></i><input type="number" step="0.01" min="0" name="quoted_amount" value="<?= $qt['quoted_amount'] !== null ? e(number_format((float)$qt['quoted_amount'], 2, '.', '')) : '' ?>"></span></label>
          <label>Private note<textarea name="admin_note" rows="4"><?= e($qt['admin_note']) ?></textarea></label>
          <button class="btn btn-green">Save</button>
        </div>
      </form>
    </div>
    <form method="post" class="inline no-print" data-confirm="Delete this quote request?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$qt['id'] ?>"><button class="btn btn-ghost btn-sm danger">Delete request</button></form>
    <?php
    admin_foot();
    exit;
}

/* ---------- List ---------- */
$status = get('status'); $s = get('q');
$where = []; $p = [];
if (isset(quote_statuses()[$status])) { $where[] = 'status = ?'; $p[] = $status; }
if ($s !== '') { $where[] = '(quote_no LIKE ? OR customer_name LIKE ? OR phone LIKE ? OR email LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%"); }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int)val("SELECT COUNT(*) FROM quotes $w", $p);
[$page, $pages, $off] = paginate($total, 25, (int)get('page', '1'));
$list = rows("SELECT * FROM quotes $w ORDER BY id DESC LIMIT 25 OFFSET $off", $p);
$counts = [];
foreach (rows('SELECT status, COUNT(*) n FROM quotes GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
$qs = fn(array $over) => '?' . http_build_query(array_filter(array_merge(['status' => $status, 'q' => $s], $over), fn($v) => $v !== '' && $v !== null));

admin_head('Quote requests', 'quotes.php');
?>
<div class="tabs">
  <a href="<?= e($qs(['status' => '', 'page' => ''])) ?>" class="<?= !$status ? 'on' : '' ?>">All (<?= array_sum($counts) ?>)</a>
  <?php foreach (quote_statuses() as $k => $l): ?><a href="<?= e($qs(['status' => $k, 'page' => ''])) ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= e($l) ?><?= !empty($counts[$k]) ? ' (' . $counts[$k] . ')' : '' ?></a><?php endforeach; ?>
</div>
<form class="filters card" method="get"><input type="hidden" name="status" value="<?= e($status) ?>"><input name="q" value="<?= e($s) ?>" placeholder="Search request no., name, phone, email"><button class="btn btn-green btn-sm">Search</button></form>
<div class="card">
  <?php if (!$list): ?><div class="empty"><p>No quote requests yet. When a customer taps “Request a quote”, it appears here and opens on your WhatsApp.</p></div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl list">
    <thead><tr><th>Request</th><th>Customer</th><th>Items</th><th>Type</th><th>Wanted for</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($list as $qt):
      $first = rows('SELECT qty, name FROM quote_items WHERE quote_id = ? ORDER BY id LIMIT 3', [$qt['id']]); ?>
      <tr onclick="location.href='quotes.php?id=<?= (int)$qt['id'] ?>'">
        <td><a href="quotes.php?id=<?= (int)$qt['id'] ?>"><strong><?= e($qt['quote_no']) ?></strong></a><small><?= e(date('M j, g:i A', strtotime($qt['created_at']))) ?></small></td>
        <td><?= e($qt['customer_name']) ?><small><?= e($qt['phone']) ?></small></td>
        <td><?= e(implode(', ', array_map(fn($f) => $f['qty'] . '× ' . $f['name'], $first))) ?><?= (int)$qt['item_count'] > 3 ? '…' : '' ?></td>
        <td><?= $qt['fulfillment'] === 'delivery' ? 'Delivery<small>' . e($qt['zone_name']) . '</small>' : 'Pickup' ?></td>
        <td><?= e($qt['wanted_for'] ?: '—') ?></td>
        <td><span class="badge qs-<?= e($qt['status']) ?>"><?= e(quote_statuses()[$qt['status']] ?? $qt['status']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?><nav class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><a href="<?= e($qs(['page' => $i])) ?>" class="<?= $i === $page ? 'on' : '' ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
  <?php endif; ?>
</div>
<?php admin_foot(); ?>
