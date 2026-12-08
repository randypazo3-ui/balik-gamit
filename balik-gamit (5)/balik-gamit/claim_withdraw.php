<?php
// UPDATE: the claimant cancels a pending claim of their own
require_once 'includes/functions.php';
$user = require_role('user');
require_post();

$stmt = $pdo->prepare("UPDATE claims SET status = 'withdrawn', seen_by_claimant = 1
                       WHERE id = ? AND claimant_id = ? AND status = 'pending'");
$stmt->execute([(int)post_string('id'), $user['id']]);
if ($stmt->rowCount()) flash('Claim withdrawn.');
else flash('Only your own pending claims can be withdrawn.', 'error');
redirect('my_claims.php');
