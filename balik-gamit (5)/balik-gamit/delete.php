<?php
// DELETE: the owner or an admin, POST only
require_once 'includes/functions.php';
$user = require_login();
require_post();

$item = find_item($pdo, (int)post_string('id'));
if (!is_admin() && (int)$item['user_id'] !== (int)$user['id']) {
    flash('You can only delete your own reports.', 'error');
    redirect('index.php');
}
if (has_pending_on_item($pdo, (int)$item['id'])) {
    flash('Resolve the pending claims on this item before deleting it.', 'error');
    redirect('view.php?id=' . $item['id']);
}
$pdo->prepare('DELETE FROM items WHERE id = ?')->execute([$item['id']]);
delete_image($item['image']);
flash('Report deleted.');
redirect(is_admin() ? 'verification.php' : 'history.php');
