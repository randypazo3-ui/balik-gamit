<?php // Shared account fields. Expects $data. ?>
<label>Full name <input type="text" name="full_name" maxlength="100" required value="<?= e($data['full_name']) ?>"></label>
<label>ID number <input type="text" name="id_number" minlength="3" maxlength="30" pattern="[A-Za-z0-9\-]+" required value="<?= e($data['id_number']) ?>"></label>
<label>Email <input type="email" name="email" maxlength="150" required value="<?= e($data['email']) ?>"></label>
<label>Contact number <input type="tel" name="contact" minlength="7" maxlength="30" pattern="[0-9+\(\) \-]+" required value="<?= e($data['contact']) ?>"></label>
