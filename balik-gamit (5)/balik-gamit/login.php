<?php
require_once 'includes/functions.php';
if (current_user()) redirect(home_url());
$error = ''; $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(post_string('email'));
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $account = $stmt->fetch();
    if ($account && password_verify((string)($_POST['password'] ?? ''), $account['password_hash'])) {
        if ($account['status'] !== 'active') {
            $error = 'This account is disabled. Please contact the admin.';
        } else {
            sign_in($account);
            flash('Welcome, ' . $account['full_name'] . '!');
            redirect($account['role'] === 'admin' ? 'verification.php' : 'index.php');
        }
    } else {
        sleep(1); // slows down password guessing
        $error = 'Wrong email or password.';
    }
}

$pageTitle = 'Log in';
require 'includes/header.php';
?>
<div class="auth">
<section class="intro-panel">
  <span class="eyebrow">Lost and Found System</span>
  <p class="display">Helping lost things find their way home.</p>
  <p>Balik-Gamit is where you report lost and found items, check verified listings, and reach the person who reported them.</p>
</section>
<form method="post" class="card form narrow">
  <h1>Log in</h1>
  <?php if ($error) error_list([$error]); ?>
  <?= csrf_field() ?>
  <label>Email <input type="email" name="email" required autocomplete="username" value="<?= e($email) ?>"></label>
  <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn">Log in</button>
  <p class="muted">No account yet? <a href="register.php">Register here</a></p>
</form>
</div>
<?php require 'includes/footer.php'; ?>
