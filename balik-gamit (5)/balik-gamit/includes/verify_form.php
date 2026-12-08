<?php // Admin approve / reject controls. Expects $item. ?>
<form action="verify.php" method="post" class="verify">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $item['id'] ?>">
  <input type="hidden" name="revision" value="<?= $item['revision'] ?>">
  <label>Remarks (required when rejecting)
    <input type="text" name="remarks" maxlength="255">
  </label>
  <div class="actions">
    <?php if ($item['verification'] !== 'approved'): ?>
      <button class="btn success" name="decision" value="approved">Approve</button>
    <?php endif; ?>
    <?php if ($item['verification'] !== 'rejected'): ?>
      <button class="btn danger" name="decision" value="rejected">Reject</button>
    <?php endif; ?>
  </div>
</form>
