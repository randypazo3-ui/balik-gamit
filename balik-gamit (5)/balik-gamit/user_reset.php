<?php
// Admin: reset a forgotten password. The temporary password is shown once.
require_once 'includes/functions.php';
$admin = require_role('admin');
require_post();

$id = (int)post_string('id');
$stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE id = ?');
$stmt->execute([$id]);
$target = $stmt->fetch();

if (!$target) {
    flash('That user no longer exists.', 'error');
} elseif ($id === (int)$admin['id']) {
    flash('Change your own password in Profile.', 'error');
} else {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $temporary = '';
    for ($i = 0; $i < 10; $i++) $temporary .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    // A changed password hash also ends the account's other sessions
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($temporary, PASSWORD_DEFAULT), $id]);
    flash('Temporary password for ' . $target['full_name'] . ': ' . $temporary
        . ' (shown once, so write it down and ask them to change it in Profile).', 'notice');
}
redirect('users.php');
