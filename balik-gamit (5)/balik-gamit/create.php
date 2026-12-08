<?php
// CREATE
require_once 'includes/functions.php';
$user = require_role('user');

$data = ['type'=>in_array($_GET['type'] ?? '', ['lost','found'], true) ? $_GET['type'] : '',
         'title'=>'', 'category_id'=>'', 'description'=>'', 'location'=>'',
         'item_date'=>date('Y-m-d'), 'share_contact'=>0];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$data, $errors] = validate_item($pdo, $_POST);
    $image = $errors ? null : save_image($errors);

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO items
            (user_id, type, title, category_id, description, location, item_date, image, share_contact)
            VALUES (:user_id, :type, :title, :category_id, :description, :location, :item_date, :image, :share_contact)');
        $stmt->execute($data + ['image' => $image, 'user_id' => $user['id']]);
        flash('Report submitted. It will appear in Browse Items after an admin approves it.');
        redirect('view.php?id=' . $pdo->lastInsertId());
    }
}

$cats = categories($pdo);
$pageTitle = 'Report an Item';
require 'includes/header.php';
echo '<h1>Report Lost/Found Item</h1>';
echo '<p class="muted intro">Your name, email and contact number from your profile are shown with the report.</p>';
require 'includes/item_form.php';
require 'includes/footer.php';
