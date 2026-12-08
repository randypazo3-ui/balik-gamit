<?php // Shared by create.php and edit.php. Expects $data, $errors, $cats. ?>
<?php error_list($errors); ?>
<form method="post" enctype="multipart/form-data" class="card form" id="item-form">
  <?= csrf_field() ?>
  <fieldset class="toggle">
    <legend>Report type</legend>
    <?php foreach (['lost'=>'I lost an item', 'found'=>'I found an item'] as $value => $label): ?>
      <label><input type="radio" name="type" value="<?= $value ?>" required <?= $data['type'] === $value ? 'checked' : '' ?>> <span><?= $label ?></span></label>
    <?php endforeach; ?>
  </fieldset>
  <div class="grid-2">
    <label>Item name
      <input type="text" name="title" maxlength="100" required value="<?= e($data['title']) ?>">
    </label>
    <label>Category
      <select name="category_id" required>
        <option value="">Select a category</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?= $c['id'] ?>" <?= (int)$data['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Location lost / found
      <input type="text" name="location" maxlength="150" required value="<?= e($data['location']) ?>">
    </label>
    <label>Date lost / found
      <input type="date" name="item_date" max="<?= date('Y-m-d') ?>" required value="<?= e($data['item_date']) ?>">
    </label>
  </div>
  <label>Description
    <textarea name="description" rows="4" maxlength="2000" required><?= e($data['description']) ?></textarea>
    <small><span id="char-count">0</span>/2000</small>
  </label>
  <label class="check"><input type="checkbox" name="share_contact" value="1" <?= !empty($data['share_contact']) ? 'checked' : '' ?>>
    Lost reports only: let a finder with a matching found item see my contact</label>
  <label>Photo (optional, JPG/PNG/WEBP, max 2 MB)
    <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp">
  </label>
  <img id="preview" class="preview" alt="Photo preview"
    <?= !empty($data['image']) ? 'src="uploads/' . e($data['image']) . '"' : 'hidden' ?>>
  <?php if (!empty($data['image'])): ?>
    <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove current photo</label>
  <?php endif; ?>
  <div class="actions">
    <a href="<?= is_admin() ? 'verification.php' : 'history.php' ?>" class="btn ghost">Cancel</a>
    <button type="submit" class="btn">Save report</button>
  </div>
</form>
