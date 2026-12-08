<?php
// READ: the logged-in user's own claims
require_once 'includes/functions.php';
$user = require_role('user');

$stmt = $pdo->prepare('SELECT cl.*, i.title, i.type, i.image, c.name AS category FROM claims cl
    JOIN items i ON i.id = cl.item_id JOIN categories c ON c.id = i.category_id
    WHERE cl.claimant_id = ? ORDER BY cl.created_at DESC, cl.id DESC');
$stmt->execute([$user['id']]);
$claims = $stmt->fetchAll();

// Opening this page counts as seeing the decisions (done before the menu badge is drawn)
$pdo->prepare("UPDATE claims SET seen_by_claimant = 1 WHERE claimant_id = ? AND seen_by_claimant = 0 AND status <> 'pending'")
    ->execute([$user['id']]);

$pageTitle = 'My Claims';
require 'includes/header.php';
?>
<div class="page-head">
  <h1>My claims</h1>
  <div class="actions"><a class="btn" href="index.php">Browse items</a></div>
</div>
<div class="card table-wrap">
  <table>
    <thead><tr><th>Item</th><th>Sent</th><th>Status</th><th>Admin note</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($claims as $cl): ?>
      <tr>
        <td><?= item_cell(['id' => $cl['item_id']] + $cl) ?></td>
        <td><?= date('M j, Y', strtotime($cl['created_at'])) ?></td>
        <td><?= claim_badge($cl['status']) ?></td>
        <td><?= $cl['admin_note'] ? e($cl['admin_note']) : '&mdash;' ?></td>
        <td><div class="row-actions">
          <?php if ($cl['status'] === 'pending'): ?>
            <form action="claim_withdraw.php" method="post" data-confirm="Withdraw your claim on &quot;<?= e($cl['title']) ?>&quot;?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= $cl['id'] ?>">
              <button class="btn small ghost">Withdraw</button>
            </form>
          <?php elseif ($cl['status'] === 'approved'): ?>
            <a class="btn small" href="view.php?id=<?= $cl['item_id'] ?>">See contact</a>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$claims): ?><tr><td colspan="5">You have not sent any claims yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'includes/footer.php'; ?>
