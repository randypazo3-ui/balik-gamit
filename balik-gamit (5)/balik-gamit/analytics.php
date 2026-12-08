<?php
// Admin: summary numbers
require_once 'includes/functions.php';
require_role('admin');

$items = $pdo->query("SELECT COUNT(*) AS total,
    COALESCE(SUM(type='lost'),0) AS lost, COALESCE(SUM(type='found'),0) AS found,
    COALESCE(SUM(status='open'),0) AS open_items, COALESCE(SUM(status='claimed'),0) AS returned,
    COALESCE(SUM(status='open' AND item_date <= DATE_SUB(CURDATE(), INTERVAL " . STALE_DAYS . " DAY)),0) AS stale,
    COALESCE(SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)),0) AS last7
    FROM items WHERE verification = 'approved'")->fetch();
$verify = $pdo->query('SELECT verification, COUNT(*) FROM items GROUP BY verification')->fetchAll(PDO::FETCH_KEY_PAIR);
$claims = $pdo->query('SELECT status, COUNT(*) FROM claims GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$users  = $pdo->query("SELECT COUNT(*) AS total, COALESCE(SUM(status='active'),0) AS active,
    COALESCE(SUM(status='disabled'),0) AS disabled FROM users")->fetch();
$cats = $pdo->query("SELECT c.name, COUNT(i.id) AS n FROM categories c
    LEFT JOIN items i ON i.category_id = c.id AND i.verification = 'approved'
    GROUP BY c.id, c.name HAVING n > 0 ORDER BY n DESC, c.name")->fetchAll();
$recent = $pdo->query("SELECT i.*, c.name AS category, u.full_name FROM items i
    JOIN categories c ON c.id = i.category_id JOIN users u ON u.id = i.user_id
    ORDER BY i.created_at DESC, i.id DESC LIMIT 5")->fetchAll();

$pageTitle = 'Analytics';
require 'includes/header.php';
?>
<h1>Analytics</h1>
<p class="muted intro">Totals count approved reports. Reports waiting for review: <?= (int)($verify['pending'] ?? 0) ?>.</p>
<section class="stats">
  <div class="card"><strong><?= (int)$items['total'] ?></strong><span>Approved reports (<?= (int)$items['lost'] ?> lost, <?= (int)$items['found'] ?> found)</span></div>
  <div class="card"><strong><?= (int)$items['open_items'] ?></strong><span>Still open (<?= (int)$items['stale'] ?> older than <?= STALE_DAYS ?> days)</span></div>
  <div class="card mint"><strong><?= (int)$items['returned'] ?></strong><span>Returned to owners</span></div>
  <div class="card"><strong><?= (int)$items['last7'] ?></strong><span>Reports in the last 7 days</span></div>
</section>
<br>
<div class="grid-2 top">
  <div class="card table-wrap">
    <table>
      <thead><tr><th>Claims</th><th>Count</th></tr></thead>
      <tbody>
        <?php foreach (['pending','approved','rejected','withdrawn'] as $s): ?>
          <tr><td><?= claim_badge($s) ?></td><td><?= (int)($claims[$s] ?? 0) ?></td></tr>
        <?php endforeach; ?>
        <tr><td><strong>Total claims</strong></td><td><strong><?= array_sum($claims) ?></strong></td></tr>
      </tbody>
    </table>
  </div>
  <div class="card table-wrap">
    <table>
      <thead><tr><th>Items by category</th><th>Count</th></tr></thead>
      <tbody>
        <?php foreach ($cats as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= (int)$c['n'] ?></td></tr><?php endforeach; ?>
        <?php if (!$cats): ?><tr><td colspan="2">No approved reports yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<br>
<div class="grid-2 top">
  <div class="card table-wrap">
    <table>
      <thead><tr><th>Accounts</th><th>Count</th></tr></thead>
      <tbody>
        <tr><td>Total</td><td><?= (int)$users['total'] ?></td></tr>
        <tr><td>Active</td><td><?= (int)$users['active'] ?></td></tr>
        <tr><td>Disabled</td><td><?= (int)$users['disabled'] ?></td></tr>
      </tbody>
    </table>
  </div>
</div>
<h2>Recent reports</h2>
<div class="card table-wrap">
  <table>
    <thead><tr><th>Item</th><th>Type</th><th>Reported by</th><th>Submitted</th><th>Verification</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $item): ?>
      <tr>
        <td><?= item_cell($item) ?></td>
        <td><span class="badge <?= status_class($item) ?>"><?= status_label($item) ?></span></td>
        <td><?= e($item['full_name']) ?></td>
        <td><?= date('M j, Y', strtotime($item['created_at'])) ?></td>
        <td><?= verification_badge($item) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="5">No reports yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'includes/footer.php'; ?>
