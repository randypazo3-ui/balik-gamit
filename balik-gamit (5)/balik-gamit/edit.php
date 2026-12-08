<?php
// UPDATE: the owner or an admin
require_once 'includes/functions.php';
$user = require_login();

$id = (int)($_GET['id'] ?? 0);
$data = find_item($pdo, $id);
if (!is_admin() && (int)$data['user_id'] !== (int)$user['id']) {
    flash('You can only edit your own reports.', 'error');
    redirect('index.php');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $oldImage = $data['image'];
    [$input, $errors] = validate_item($pdo, $_POST);
    $newImage = $errors ? null : save_image($errors);

    if (!$errors) {
        $image = $newImage ?? (isset($_POST['remove_image']) ? null : $oldImage);
        // A user's changes must be verified again
        $reset = is_admin() ? '' : ", verification='pending', admin_remarks=NULL, verified_by=NULL, verified_at=NULL";
        $stmt = $pdo->prepare("UPDATE items SET type=:type, title=:title, category_id=:category_id,
            description=:description, location=:location, item_date=:item_date, image=:image,
            share_contact=:share_contact, revision=revision+1 $reset WHERE id=:id");
        $stmt->execute($input + ['image'=>$image, 'id'=>$id]);
        if ($image !== $oldImage) delete_image($oldImage);
        flash(is_admin() ? 'Report updated.' : 'Report updated and sent for verification.');
        redirect('view.php?id=' . $id);
    }
    $data = $input + ['image'=>$oldImage];
}

$cats = categories($pdo);
$pageTitle = 'Edit Report';
require 'includes/header.php';
echo '<h1>Edit report</h1>';
if (!is_admin()) echo '<p class="muted intro">Saving changes sends the report back for admin verification.</p>';
require 'includes/item_form.php';
require 'includes/footer.php';
