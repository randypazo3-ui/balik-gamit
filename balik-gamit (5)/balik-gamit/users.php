<?php
// Admin: list accounts
require_once 'includes/functions.php';
$admin = require_role('admin');
$users = $pdo->query('SELECT u.*, (SELECT COUNT(*) FROM items i WHERE i.user_id = u.id) AS reports,
    (SELECT COUNT(*) FROM claims cl WHERE cl.claimant_id = u.id) AS claims FROM users u ORDER BY u.id')->fetchAll();
$pageTitle = 'Users';
require 'includes/header.php';
?>
<div class="page-head">
  <h1>Users</h1>
  <div class="actions"><a class="btn" href="user_form.php">+ Add user</a></div>
</div>
<input type="search" id="table-search" placeholder="Filter this table..." aria-label="Filter table">
<div class="card table-wrap">
  <table id="items-table">
    <thead><tr><th>Name</th><th>ID number</th><th>Email</th><th>Contact</th><th>Role</th><th>Status</th><th>Reports</th><th>Claims</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><div class="cell"><span class="thumb round"><?= e(initials($u['full_name'])) ?></span><strong><?= e($u['full_name']) ?></strong></div></td>
        <td><?= e($u['id_number']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e($u['contact']) ?></td>
        <td><?= ucfirst($u['role']) ?></td>
        <td><span class="badge <?= $u['status'] ?>"><?= $u['status'] ?></span></td>
        <td><?= (int)$u['reports'] ?></td>
        <td><?= (int)$u['claims'] ?></td>
        <td><div class="row-actions">
          <?php if ((int)$u['id'] === (int)$admin['id']): ?>
            <a class="btn small ghost" href="profile.php">My profile</a>
          <?php else: ?>
            <a class="btn small" href="user_form.php?id=<?= $u['id'] ?>">Edit</a>
            <form action="user_reset.php" method="post" data-confirm="Reset the password of <?= e($u['full_name']) ?>? A temporary password will be shown once.">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="btn small ghost">Reset password</button>
            </form>
            <form action="user_delete.php" method="post" data-confirm="Delete <?= e($u['full_name']) ?> and all of their reports permanently?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="btn small danger">Delete</button>
            </form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require 'includes/footer.php'; ?>
