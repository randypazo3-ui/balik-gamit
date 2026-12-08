<?php
// Admin: delete an account and its reports
require_once 'includes/functions.php';
$admin = require_role('admin');
require_post();
$id = (int)post_string('id');
if ($id === (int)$admin['id']) {
    flash('You cannot delete your own account.', 'error');
    redirect('users.php');
}
$stmt = $pdo->prepare('SELECT image FROM items WHERE user_id = ?');
$stmt->execute([$id]);
$images = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->prepare('DELETE FROM users WHERE id = ?'); // reports are removed by the foreign key
$stmt->execute([$id]);
if ($stmt->rowCount()) array_map('delete_image', $images);
flash($stmt->rowCount() ? 'User deleted.' : 'That user no longer exists.', $stmt->rowCount() ? 'success' : 'error');
redirect('users.php');
