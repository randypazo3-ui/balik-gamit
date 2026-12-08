<?php
// READ: single item
require_once 'includes/functions.php';
$user = require_login();
$item = find_item($pdo, (int)($_GET['id'] ?? 0));
$isOwner = (int)$item['user_id'] === (int)$user['id'];
if ($item['verification'] !== 'approved' && !$isOwner && !is_admin()) {
    flash('That item is not available.', 'error');
    redirect('index.php');
}
$back = is_admin() ? ['verification.php', 'Item Verification']
      : ($isOwner ? ['history.php', 'History'] : ['index.php', 'Browse Items']);
$canSeeContact = can_see_contact($pdo, $item, $user);
$myPending = has_pending_claim($pdo, (int)$item['id'], (int)$user['id']);
$claims = [];
if ($isOwner || is_admin()) {
    $stmt = $pdo->prepare('SELECT cl.*, u.full_name, u.id_number FROM claims cl JOIN users u ON u.id = cl.claimant_id
                           WHERE cl.item_id = ? ORDER BY cl.created_at DESC, cl.id DESC');
    $stmt->execute([$item['id']]);
    $claims = $stmt->fetchAll();
}
$pageTitle = $item['title'];
require 'includes/header.php';
?>
<p><a href="<?= $back[0] ?>">&larr; Back to <?= $back[1] ?></a></p>
<article class="card detail">
  <?php if ($item['image']): ?>
    <img src="uploads/<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>">
  <?php else: ?>
    <div class="placeholder">No photo</div>
  <?php endif; ?>
  <div>
    <span class="badge <?= status_class($item) ?>"><?= status_label($item) ?></span>
    <?php if ($isOwner || is_admin()) echo verification_badge($item); ?>
    <h1><?= e($item['title']) ?></h1>
    <p class="description"><?= nl2br(e($item['description'])) ?></p>
    <?php if (($isOwner || is_admin()) && $item['admin_remarks']): ?>
      <div class="alert error"><strong>Admin remarks:</strong> <?= e($item['admin_remarks']) ?></div>
    <?php endif; ?>
    <dl>
      <dt>Category</dt><dd><?= e($item['category']) ?></dd>
      <dt>Location</dt><dd><?= e($item['location']) ?></dd>
      <dt>Date <?= e($item['type']) ?></dt><dd><?= date('F j, Y', strtotime($item['item_date'])) ?></dd>
      <dt>Reported by</dt><dd><?= e($item['full_name']) ?></dd>
      <dt>Contact</dt><dd><?php if ($canSeeContact): ?><?= e($item['contact']) ?><br><?= e($item['email']) ?><?php else: ?><span class="muted"><?= e(contact_hidden_text($item)) ?></span><?php endif; ?></dd>
      <?php if ($item['status'] === 'claimed' && $item['claimer_name'] && ($isOwner || is_admin() || (int)$item['claimed_by'] === (int)$user['id'])): ?>
      <dt>Claimed by</dt><dd><?= e($item['claimer_name']) ?></dd>
      <dt>ID number</dt><dd><?= e($item['claimer_id']) ?></dd>
      <dt>Claimed on</dt><dd><?= date('F j, Y g:i A', strtotime($item['claimed_at'])) ?></dd>
      <?php endif; ?>
    </dl>
    <?php if (is_admin()) require 'includes/verify_form.php'; ?>
    <?php if ($isOwner || is_admin()): ?>
      <div class="actions">
        <?php if ($item['verification'] === 'approved'): ?>
          <form action="toggle_status.php" method="post">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
            <button class="btn ghost"><?= $item['status'] === 'open' ? 'Mark returned' : 'Reopen' ?></button>
          </form>
        <?php endif; ?>
        <a class="btn" href="edit.php?id=<?= $item['id'] ?>">Edit</a>
        <form action="delete.php" method="post" data-confirm="Delete this report permanently?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
          <button class="btn danger">Delete</button>
        </form>
      </div>
    <?php elseif ($item['status'] === 'open' && $item['verification'] === 'approved' && $item['type'] === 'found'): ?>
      <?php if ($myPending): ?>
        <p class="muted">You already sent a claim for this item. An admin is verifying it. See <a href="my_claims.php">My Claims</a>.</p>
      <?php else: ?>
        <form action="claim.php" method="post" class="claim-note" data-confirm="Send your claim as <?= e($user['full_name']) ?> (ID <?= e($user['id_number']) ?>)?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
          <label>What proves this is yours?
            <textarea name="message" rows="3" minlength="<?= CLAIM_MIN_CHARS ?>" maxlength="<?= CLAIM_MAX_CHARS ?>" required></textarea>
            <small>Describe something only the owner would know, such as what is inside or a scratch on the case. An admin verifies your claim before the reporter's contact is shared.</small>
          </label>
          <div><button class="btn">Claim this item</button></div>
        </form>
      <?php endif; ?>
    <?php elseif ($item['status'] === 'open' && $item['verification'] === 'approved'): ?>
      <p class="muted">This is a lost report. If you found it, report it as Found and check <a href="matches.php">Matched Items</a>.</p>
    <?php elseif ($item['status'] === 'claimed'): ?>
      <p class="muted">This item has already been returned.</p>
    <?php endif; ?>
  </div>
</article>
<?php if ($claims): ?>
<h2>Claims on this item</h2>
<div class="card table-wrap">
  <table>
    <thead><tr><th>Claimant</th><th>ID number</th><th>Proof of ownership</th><th>Sent</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($claims as $cl): ?>
      <tr>
        <td><?= e($cl['full_name']) ?></td>
        <td><?= e($cl['id_number']) ?></td>
        <td><?= nl2br(e($cl['message'])) ?><?php if ($cl['admin_note']): ?><br><small>Admin note: <?= e($cl['admin_note']) ?></small><?php endif; ?></td>
        <td><?= date('M j, Y', strtotime($cl['created_at'])) ?></td>
        <td><?= claim_badge($cl['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
