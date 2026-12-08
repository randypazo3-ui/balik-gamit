<?php
// CREATE: new user account (always the "user" role)
require_once 'includes/functions.php';
if (current_user()) redirect(home_url());
$data = ['full_name'=>'', 'id_number'=>'', 'email'=>'', 'contact'=>''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$data, $errors] = validate_profile($pdo);
    $password = validate_new_password($errors);
    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO users (full_name, id_number, email, contact, password_hash)
                               VALUES (:full_name, :id_number, :email, :contact, :hash)');
        $stmt->execute($data + ['hash' => password_hash($password, PASSWORD_DEFAULT)]);
        flash('Account created. You can now log in.');
        redirect('login.php');
    }
}

$pageTitle = 'Register';
require 'includes/header.php';
?>
<div class="auth">
<section class="intro-panel">
  <span class="eyebrow">Lost and Found System</span>
  <p class="display">Helping lost things find their way home.</p>
  <p>Balik-Gamit is where you report lost and found items, check verified listings, and reach the person who reported them.</p>
</section>
<form method="post" class="card form narrow">
  <h1>Create an account</h1>
  <?php error_list($errors); ?>
  <?= csrf_field() ?>
  <?php require 'includes/profile_fields.php'; ?>
  <label>Password <input type="password" name="new_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
  <label>Confirm password <input type="password" name="confirm_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
  <button class="btn">Register</button>
  <p class="muted">Already registered? <a href="login.php">Log in</a></p>
</form>
</div>
<?php require 'includes/footer.php'; ?>
