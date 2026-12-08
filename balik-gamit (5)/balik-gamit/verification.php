<?php
// Admin: review user reports
require_once 'includes/functions.php';
require_role('admin');

$tabs = ['pending'=>'Pending', 'approved'=>'Approved', 'rejected'=>'Rejected'];
$tab = is_string($_GET['tab'] ?? null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'pending';
$counts = $pdo->query('SELECT verification, COUNT(*) FROM items GROUP BY verification')->fetchAll(PDO::FETCH_KEY_PAIR);

// Oldest pending reports come first so they are reviewed in order
$order = $tab === 'pending' ? 'ASC' : 'DESC';
$stmt = $pdo->prepare("SELECT i.*, c.name AS category, u.full_name FROM items i
    JOIN categories c ON c.id = i.category_id JOIN users u ON u.id = i.user_id
    WHERE i.verification = ? ORDER BY i.created_at $order, i.id $order");
$stmt->execute([$tab]);
$items = $stmt->fetchAll();

$pageTitle = 'Item Verification';
require 'includes/header.php';
?>
<h1>Item Verification</h1>
<nav class="tabs" aria-label="Verification status">
  <?php foreach ($tabs as $key => $label): ?>
    <a href="?tab=<?= $key ?>" class="<?= $tab === $key ? 'active' : '' ?>"><?= $label ?> (<?= (int)($counts[$key] ?? 0) ?>)</a>
  <?php endforeach; ?>
</nav>
<input type="search" id="table-search" placeholder="Filter this table..." aria-label="Filter table">
<div class="card table-wrap">
  <table id="items-table">
    <thead><tr><th>Item</th><th>Type</th><th>Reported by</th><th>Location</th><th>Submitted</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $item): ?>
      <tr>
        <td><?= item_cell($item) ?></td>
        <td><span class="badge <?= status_class($item) ?>"><?= status_label($item) ?></span></td>
        <td><?= e($item['full_name']) ?></td>
        <td><?= e($item['location']) ?></td>
        <td><?= date('M j, Y', strtotime($item['created_at'])) ?></td>
        <td><div class="row-actions">
          <a class="btn small" href="view.php?id=<?= $item['id'] ?>">Review</a>
          <a class="btn small ghost" href="edit.php?id=<?= $item['id'] ?>">Edit</a>
          <form action="delete.php" method="post" data-confirm="Delete &quot;<?= e($item['title']) ?>&quot; permanently?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
            <button class="btn small danger">Delete</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="6">No <?= $tab ?> reports.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'includes/footer.php'; ?>
