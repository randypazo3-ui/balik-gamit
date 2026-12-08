<?php
// UPDATE: approve or reject a report (admin only)
require_once 'includes/functions.php';
$admin = require_role('admin');
require_post();

$item = find_item($pdo, (int)post_string('id'));
$decision = post_string('decision');
$remarks = post_string('remarks');
$back = 'view.php?id=' . $item['id'];

if (!in_array($decision, ['approved','rejected'], true)) redirect($back);
if ($decision === 'rejected' && $remarks === '') {
    flash('Add remarks so the user knows why the report was rejected.', 'error');
    redirect($back);
}
if (mb_strlen($remarks) > 255) {
    flash('Remarks must be 255 characters or fewer.', 'error');
    redirect($back);
}

// The revision check stops approval of a report that was edited after the admin opened it
$stmt = $pdo->prepare('UPDATE items SET verification = ?, admin_remarks = ?, verified_by = ?,
                       verified_at = NOW() WHERE id = ? AND revision = ?');
$stmt->execute([$decision, $remarks ?: null, $admin['id'], $item['id'], (int)post_string('revision')]);

if (!$stmt->rowCount()) {
    flash('This report changed while you were reviewing it. Please check it again.', 'error');
    redirect($back);
}
flash('Report ' . $decision . '.');
redirect('verification.php');
