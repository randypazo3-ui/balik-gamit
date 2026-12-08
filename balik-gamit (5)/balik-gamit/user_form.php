<?php
// Admin: create or update an account
require_once 'includes/functions.php';
$admin = require_role('admin');
$id = (int)($_GET['id'] ?? 0);
if ($id === (int)$admin['id']) redirect('profile.php'); // admins cannot demote or disable themselves

$data = ['full_name'=>'', 'id_number'=>'', 'email'=>'', 'contact'=>'', 'role'=>'user', 'status'=>'active'];
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) { flash('That user no longer exists.', 'error'); redirect('users.php'); }
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$data, $errors] = validate_profile($pdo, $id);
    $data['role']   = post_string('role') === 'admin' ? 'admin' : 'user';
    $data['status'] = post_string('status') === 'disabled' ? 'disabled' : 'active';
    // Password is required for new accounts, optional when editing
    $setPassword = !$id || ($_POST['new_password'] ?? '') !== '';
    $password = $setPassword ? validate_new_password($errors) : '';

    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE users SET full_name=:full_name, id_number=:id_number, email=:email, contact=:contact,
                role=:role, status=:status WHERE id=:id')->execute($data + ['id'=>$id]);
            if ($setPassword) $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        } else {
            $pdo->prepare('INSERT INTO users (full_name, id_number, email, contact, role, status, password_hash)
                VALUES (:full_name, :id_number, :email, :contact, :role, :status, :hash)')
                ->execute($data + ['hash'=>password_hash($password, PASSWORD_DEFAULT)]);
        }
        flash($id ? 'User updated.' : 'User added.');
        redirect('users.php');
    }
}

$pageTitle = $id ? 'Edit User' : 'Add User';
require 'includes/header.php';
?>
<form method="post" class="card form narrow">
  <h1><?= $pageTitle ?></h1>
  <?php error_list($errors); ?>
  <?= csrf_field() ?>
  <?php require 'includes/profile_fields.php'; ?>
  <label>Role
    <select name="role">
      <option value="user">User</option>
      <option value="admin" <?= $data['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
    </select>
  </label>
  <label>Account status
    <select name="status">
      <option value="active">Active</option>
      <option value="disabled" <?= $data['status'] === 'disabled' ? 'selected' : '' ?>>Disabled</option>
    </select>
  </label>
  <label><?= $id ? 'New password (leave blank to keep)' : 'Password' ?>
    <input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" <?= $id ? '' : 'required' ?>></label>
  <label>Confirm password
    <input type="password" name="confirm_password" maxlength="72" autocomplete="new-password" <?= $id ? '' : 'required' ?>></label>
  <div class="actions">
    <a href="users.php" class="btn ghost">Cancel</a>
    <button class="btn">Save user</button>
  </div>
</form>
<?php require 'includes/footer.php'; ?>
