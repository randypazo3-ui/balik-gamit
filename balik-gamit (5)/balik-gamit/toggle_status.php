<?php
// UPDATE: mark an approved report as returned, or reopen it (owner or admin)
require_once 'includes/functions.php';
$user = require_login();
require_post();

$item = find_item($pdo, (int)post_string('id'));
if (!is_admin() && (int)$item['user_id'] !== (int)$user['id']) {
    flash('You can only update your own reports.', 'error');
    redirect('index.php');
}
if ($item['verification'] === 'approved') {
    $new = $item['status'] === 'open' ? 'claimed' : 'open';
    if ($new === 'open' && has_approved_claim($pdo, (int)$item['id'])) {
        flash('This item was returned through an approved claim, so it cannot be reopened.', 'error');
        redirect('view.php?id=' . $item['id']);
    }
    $pdo->prepare('UPDATE items SET status = ?, claimed_by = NULL, claimed_at = NULL WHERE id = ?')
        ->execute([$new, $item['id']]);
    if ($new === 'claimed') {
        $pdo->prepare("UPDATE claims SET status = 'rejected', reviewed_at = NOW(), seen_by_claimant = 0,
                       admin_note = 'The reporter marked this item as returned.' WHERE item_id = ? AND status = 'pending'")
            ->execute([$item['id']]);
    }
    flash($new === 'claimed' ? 'Marked as returned.' : 'Report reopened.');
} else {
    flash('Only approved reports can be marked as returned.', 'error');
}
redirect('view.php?id=' . $item['id']);
