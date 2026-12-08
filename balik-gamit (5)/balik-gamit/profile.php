<?php
// Both roles: view and update own account
require_once 'includes/functions.php';
$user = require_login();
$data = $user;
$errors = []; $pwErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (post_string('action') === 'password') {
        if (!password_verify((string)($_POST['current_password'] ?? ''), $user['password_hash'])) $pwErrors[] = 'Current password is wrong.';
        $password = validate_new_password($pwErrors);
        if (!$pwErrors) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $user['id']]);
            sign_in(['id' => $user['id'], 'password_hash' => $hash]);
            flash('Password changed.');
            redirect('profile.php');
        }
    } else {
        [$data, $errors] = validate_profile($pdo, (int)$user['id']);
        if (!$errors) {
            $pdo->prepare('UPDATE users SET full_name=:full_name, id_number=:id_number, email=:email, contact=:contact WHERE id=:id')
                ->execute($data + ['id' => $user['id']]);
            flash('Profile updated.');
            redirect('profile.php');
        }
    }
}

$pageTitle = 'Profile';
require 'includes/header.php';
?>
<h1>My profile</h1>
<p class="muted intro"><?= ucfirst($user['role']) ?> account &middot; Member since <?= date('F j, Y', strtotime($user['created_at'])) ?></p>
<div class="grid-2 top">
  <form method="post" class="card form">
    <h2>Account details</h2>
    <?php error_list($errors); ?>
    <?= csrf_field() ?><input type="hidden" name="action" value="details">
    <?php require 'includes/profile_fields.php'; ?>
    <button class="btn">Save changes</button>
  </form>
  <form method="post" class="card form">
    <h2>Change password</h2>
    <?php error_list($pwErrors); ?>
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label>Current password <input type="password" name="current_password" required autocomplete="current-password"></label>
    <label>New password <input type="password" name="new_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
    <label>Confirm new password <input type="password" name="confirm_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
    <button class="btn">Update password</button>
  </form>
</div>
<?php require 'includes/footer.php'; ?>
