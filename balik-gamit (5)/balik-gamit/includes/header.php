<?php
$me = current_user();
$current = basename($_SERVER['SCRIPT_NAME']);
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Home') ?> | Balik-Gamit</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/app.js" defer></script>
</head>
<body class="<?= $me ? 'app' : 'guest' ?>">
<?php if ($me): ?>
<header class="sidebar">
  <a href="<?= home_url() ?>" class="brand"><span class="logo">&#8634;</span> Balik-Gamit</a>
  <button class="menu-btn" type="button" aria-label="Open menu" aria-expanded="false">&#9776;</button>
  <div class="menu">
    <nav aria-label="Main">
      <?php
      $links = is_admin()
        ? ['analytics.php'=>['Analytics','chart'], 'verification.php'=>['Item Verification','check'],
           'claims.php'=>['Claim Verification','inbox'], 'users.php'=>['Users','users'], 'profile.php'=>['Profile','user']]
        : ['index.php'=>['Browse Items','grid'], 'create.php'=>['Report Lost/Found Item','plus'],
           'matches.php'=>['Matched Items','link'], 'my_claims.php'=>['My Claims','inbox'],
           'history.php'=>['History','clock'], 'profile.php'=>['Profile','user']];
      $badges = is_admin() ? ['claims.php' => pending_claims($pdo)] : ['my_claims.php' => unseen_claims($pdo, (int)$me['id'])];
      foreach ($links as $url => [$label, $icon]): ?>
        <a href="<?= $url ?>" <?= $current === $url ? 'class="active" aria-current="page"' : '' ?>><?= icon($icon) ?><span><?= $label ?></span><?php if (!empty($badges[$url])): ?><span class="menu-badge"><?= (int)$badges[$url] ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="account">
      <span class="avatar"><?= e(initials($me['full_name'])) ?></span>
      <span class="who"><strong><?= e($me['full_name']) ?></strong><small><?= ucfirst($me['role']) ?></small></span>
      <form action="logout.php" method="post"><?= csrf_field() ?>
        <button class="logout" title="Log out" aria-label="Log out"><?= icon('logout') ?></button></form>
    </div>
  </div>
</header>
<?php else: ?>
<header class="topbar">
  <div class="container bar">
    <a href="login.php" class="brand"><span class="logo">&#8634;</span> Balik-Gamit</a>
    <div class="actions">
      <a class="btn ghost small" href="login.php">Log in</a>
      <a class="btn small" href="register.php">Register</a>
    </div>
  </div>
</header>
<?php endif; ?>
<div class="shell">
<main class="container">
<?php if ($flash): ?>
  <div class="alert <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
