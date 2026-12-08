<?php
// UPDATE: an admin approves or rejects a claim. Approving returns the item.
require_once 'includes/functions.php';
$admin = require_role('admin');
require_post();

$claimId  = (int)post_string('id');
$decision = post_string('decision');
$note     = post_string('note');
$back     = 'claims.php';

if (!in_array($decision, ['approve', 'reject'], true)) redirect($back);
if ($decision === 'reject' && $note === '') {
    flash('Add a note so the claimant knows why the claim was rejected.', 'error');
    redirect($back);
}
if (mb_strlen($note) > NOTE_MAX_CHARS) {
    flash('The note must be ' . NOTE_MAX_CHARS . ' characters or fewer.', 'error');
    redirect($back);
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT * FROM claims WHERE id = ? FOR UPDATE');
    $stmt->execute([$claimId]);
    $claim = $stmt->fetch();
    if (!$claim || $claim['status'] !== 'pending') {
        $pdo->rollBack();
        flash('This claim has already been decided or no longer exists.', 'error');
        redirect($back);
    }
    if ($decision === 'approve') {
        // The WHERE stops approval of an item that was returned or unpublished in the meantime
        $stmt = $pdo->prepare("UPDATE items SET status = 'claimed', claimed_by = ?, claimed_at = NOW()
                               WHERE id = ? AND status = 'open' AND verification = 'approved'");
        $stmt->execute([$claim['claimant_id'], $claim['item_id']]);
        if (!$stmt->rowCount()) {
            $pdo->rollBack();
            flash('This item is already marked as returned or is not available.', 'error');
            redirect($back);
        }
    }
    $pdo->prepare('UPDATE claims SET status = ?, reviewed_by = ?, reviewed_at = NOW(), admin_note = ?, seen_by_claimant = 0
                   WHERE id = ?')
        ->execute([$decision === 'approve' ? 'approved' : 'rejected', $admin['id'], $note ?: null, $claimId]);
    if ($decision === 'approve') {
        $pdo->prepare("UPDATE claims SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), seen_by_claimant = 0,
                       admin_note = 'Another claim for this item was approved.'
                       WHERE item_id = ? AND status = 'pending' AND id <> ?")
            ->execute([$admin['id'], $claim['item_id'], $claimId]);
    }
    $pdo->commit();
} catch (Throwable $err) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $err;
}
flash($decision === 'approve' ? 'Claim approved. The item is marked as returned.' : 'Claim rejected.');
redirect($back);
