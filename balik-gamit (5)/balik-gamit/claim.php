<?php
// CREATE: a user sends a claim, with proof, on an approved, open found item that someone else reported
require_once 'includes/functions.php';
$user = require_role('user');
require_post();

$item = find_item($pdo, (int)post_string('id'));
$back = 'view.php?id=' . $item['id'];
$message = post_string('message');

if ((int)$item['user_id'] === (int)$user['id']) {
    flash('You cannot claim your own report.', 'error');
} elseif ($item['verification'] !== 'approved') {
    flash('That item is not available.', 'error');
} elseif ($item['type'] !== 'found') {
    flash('Only found items can be claimed. Lost reports are matched with found items.', 'error');
} elseif ($item['status'] !== 'open') {
    flash('This item has already been returned.', 'error');
} elseif (has_pending_claim($pdo, (int)$item['id'], (int)$user['id'])) {
    flash('You already have a pending claim on this item.', 'error');
} elseif (mb_strlen($message) < CLAIM_MIN_CHARS || mb_strlen($message) > CLAIM_MAX_CHARS) {
    flash('Describe what proves the item is yours (' . CLAIM_MIN_CHARS . ' to ' . CLAIM_MAX_CHARS . ' characters).', 'error');
} else {
    $pdo->prepare('INSERT INTO claims (item_id, claimant_id, message) VALUES (?, ?, ?)')
        ->execute([$item['id'], $user['id'], $message]);
    flash('Claim sent. An admin will verify it. Check My Claims for the decision.');
}
redirect($back);
