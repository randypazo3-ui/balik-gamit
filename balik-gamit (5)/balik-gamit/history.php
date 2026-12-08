<?php
// READ: the logged-in user's own reports
require_once 'includes/functions.php';
$user = require_role('user');

$tabs = ['all'=>'All', 'pending'=>'Pending', 'approved'=>'Approved', 'rejected'=>'Rejected'];
$tab = is_string($_GET['tab'] ?? null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'all';

$stmt = $pdo->prepare('SELECT i.*, c.name AS category FROM items i
    JOIN categories c ON c.id = i.category_id WHERE i.user_id = ? ORDER BY i.created_at DESC, i.id DESC');
$stmt->execute([$user['id']]);
$all = $stmt->fetchAll();
$items = $tab === 'all' ? $all : array_filter($all, fn($i) => $i['verification'] === $tab);
$counts = array_count_values(array_column($all, 'verification')) + ['all' => count($all)];

$pageTitle = 'History';
require 'includes/header.php';
?>
<div class="page-head">
  <h1>My report history</h1>
  <div class="actions"><a class="btn" href="create.php">+ New report</a></div>
</div>
<nav class="tabs" aria-label="Filter by verification">
  <?php foreach ($tabs as $key => $label): ?>
    <a href="?tab=<?= $key ?>" class="<?= $tab === $key ? 'active' : '' ?>"><?= $label ?> (<?= $counts[$key] ?? 0 ?>)</a>
  <?php endforeach; ?>
</nav>
<div class="card table-wrap">
  <table>
    <thead><tr><th>Item</th><th>Type</th><th>Submitted</th><th>Verification</th><th>Item status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $item): ?>
      <tr>
        <td><?= item_cell($item) ?></td>
        <td><?= ucfirst(e($item['type'])) ?></td>
        <td><?= date('M j, Y', strtotime($item['created_at'])) ?></td>
        <td><?= verification_badge($item) ?>
          <?php if ($item['admin_remarks']): ?><br><small><?= e($item['admin_remarks']) ?></small><?php endif; ?></td>
        <td><?= $item['status'] === 'claimed' ? 'Returned' : 'Open' ?></td>
        <td><div class="row-actions">
          <?php if ($item['verification'] === 'approved'): ?>
            <form action="toggle_status.php" method="post">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
              <button class="btn small ghost"><?= $item['status'] === 'open' ? 'Mark returned' : 'Reopen' ?></button>
            </form>
          <?php endif; ?>
          <a class="btn small" href="edit.php?id=<?= $item['id'] ?>">Edit</a>
          <form action="delete.php" method="post" data-confirm="Delete &quot;<?= e($item['title']) ?>&quot; permanently?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
            <button class="btn small danger">Delete</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="6">No reports here yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'includes/footer.php'; ?>
