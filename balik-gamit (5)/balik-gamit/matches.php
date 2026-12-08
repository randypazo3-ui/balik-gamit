<?php
// READ: possible lost/found pairs that involve the logged-in user
require_once 'includes/functions.php';
$user = require_role('user');

$pairs = array_filter(
    find_matches(open_items($pdo, 'lost'), open_items($pdo, 'found')),
    function ($pair) use ($user) {
        $lostMine  = (int)$pair['lost']['user_id']  === (int)$user['id'];
        $foundMine = (int)$pair['found']['user_id'] === (int)$user['id'];
        return ($lostMine || $foundMine) && !($lostMine && $foundMine);
    });

$pageTitle = 'Matched Items';
require 'includes/header.php';
?>
<h1>Matched items</h1>
<p class="muted intro">Possible pairs between a lost report and a found report, scored by shared words, category, place and date. Only approved, open reports are matched.</p>
<div class="card table-wrap">
  <table>
    <thead><tr><th>Score</th><th>Lost item</th><th>Found item</th><th>Matched on</th></tr></thead>
    <tbody>
    <?php foreach ($pairs as $pair): ?>
      <tr>
        <td><strong><?= (int)$pair['score'] ?></strong></td>
        <td><?= item_cell($pair['lost']) ?></td>
        <td><?= item_cell($pair['found']) ?></td>
        <td><?= e(implode(', ', $pair['shared'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pairs): ?><tr><td colspan="4">No matches yet. New reports are checked automatically.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'includes/footer.php'; ?>
