<?php
// Admin: verify claims (approve or reject)
require_once 'includes/functions.php';
require_role('admin');

$tabs = ['pending'=>'Pending', 'approved'=>'Approved', 'rejected'=>'Rejected', 'all'=>'Total claims'];
$tab = is_string($_GET['tab'] ?? null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'pending';
$counts = $pdo->query('SELECT status, COUNT(*) FROM claims GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$counts['all'] = array_sum($counts);

// Oldest pending claims come first so they are reviewed in order
$order = $tab === 'pending' ? 'ASC' : 'DESC';
$where = $tab === 'all' ? '' : 'WHERE cl.status = ' . $pdo->quote($tab);
$claims = $pdo->query("SELECT cl.*, i.title, i.type, i.image, c.name AS category, u.full_name, u.id_number
    FROM claims cl JOIN items i ON i.id = cl.item_id JOIN categories c ON c.id = i.category_id
    JOIN users u ON u.id = cl.claimant_id $where ORDER BY cl.created_at $order, cl.id $order")->fetchAll();

$pageTitle = 'Claim Verification';
require 'includes/header.php';
?>
<h1>Claim Verification</h1>
<nav class="tabs" aria-label="Claim status">
  <?php foreach ($tabs as $key => $label): ?>
    <a href="?tab=<?= $key ?>" class="<?= $tab === $key ? 'active' : '' ?>"><?= $label ?> (<?= (int)($counts[$key] ?? 0) ?>)</a>
  <?php endforeach; ?>
</nav>
<input type="search" id="table-search" placeholder="Filter this table..." aria-label="Filter table">
<div class="card table-wrap">
  <table id="items-table">
    <thead><tr><th>Item</th><th>Claimant</th><th>ID number</th><th>Proof of ownership</th><th>Sent</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($claims as $cl): ?>
      <tr>
        <td><?= item_cell(['id' => $cl['item_id']] + $cl) ?></td>
        <td><?= e($cl['full_name']) ?></td>
        <td><?= e($cl['id_number']) ?></td>
        <td><?= nl2br(e($cl['message'])) ?></td>
        <td><?= date('M j, Y', strtotime($cl['created_at'])) ?></td>
        <td><?= claim_badge($cl['status']) ?><?php if ($cl['admin_note']): ?><br><small><?= e($cl['admin_note']) ?></small><?php endif; ?></td>
        <td>
          <?php if ($cl['status'] === 'pending'): ?>
          <form action="claim_decide.php" method="post" class="mini-form">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $cl['id'] ?>">
            <input type="text" name="note" maxlength="<?= NOTE_MAX_CHARS ?>" placeholder="Note (required to reject)" aria-label="Note">
            <button class="btn small success" name="decision" value="approve">Approve</button>
            <button class="btn small danger" name="decision" value="reject">Reject</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$claims): ?><tr><td colspan="7">No claims here.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'includes/footer.php'; ?>
