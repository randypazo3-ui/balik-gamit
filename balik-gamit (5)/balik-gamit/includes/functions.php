<?php
date_default_timezone_set('Asia/Manila');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
require_once __DIR__ . '/../config/db.php';

const UPLOAD_DIR = __DIR__ . '/../uploads/';
const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function csrf_field(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function verify_csrf(): void {
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(403);
        exit('Your form expired or the upload was too large. Go back, refresh the page, and try again.');
    }
}

/** The logged-in account, re-read on every request so disabling takes effect at once. */
function current_user(): ?array {
    global $pdo;
    static $user = false;
    if ($user !== false) return $user;
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
        // A changed password ends the account's other sessions
        if ($row && hash_equals(hash('sha256', $row['password_hash']), $_SESSION['auth'] ?? '')) {
            $user = $row;
        } else {
            unset($_SESSION['user_id'], $_SESSION['auth']);
        }
    }
    return $user;
}

function sign_in(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['auth'] = hash('sha256', $user['password_hash']);
}

function is_admin(): bool {
    return (current_user()['role'] ?? '') === 'admin';
}

function home_url(): string {
    return is_admin() ? 'verification.php' : 'index.php';
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        flash('Please log in to continue.', 'error');
        redirect('login.php');
    }
    return $user;
}

function require_role(string $role): array {
    $user = require_login();
    if ($user['role'] !== $role) {
        flash('You do not have access to that page.', 'error');
        redirect(home_url());
    }
    return $user;
}

function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(home_url());
    verify_csrf();
}

function post_string(string $key): string {
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

/** Validates name, email and contact. Returns [data, errors]. */
function validate_profile(PDO $pdo, int $ignoreId = 0): array {
    $data = ['full_name' => post_string('full_name'),
             'id_number' => strtoupper(post_string('id_number')),
             'email'     => strtolower(post_string('email')),
             'contact'   => post_string('contact')];
    $errors = [];
    if ($data['full_name'] === '' || mb_strlen($data['full_name']) > 100) $errors[] = 'Enter a full name (up to 100 characters).';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150) $errors[] = 'Enter a valid email address.';
    else {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$data['email'], $ignoreId]);
        if ($stmt->fetch()) $errors[] = 'That email is already registered.';
    }
    if (!preg_match('/^[A-Z0-9-]{3,30}$/', $data['id_number'])) $errors[] = 'Enter a valid ID number (3 to 30 letters, numbers, or dashes).';
    else {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE id_number = ? AND id <> ?');
        $stmt->execute([$data['id_number'], $ignoreId]);
        if ($stmt->fetch()) $errors[] = 'That ID number is already registered.';
    }
    if (!preg_match('/^[0-9+() -]{7,30}$/', $data['contact'])) $errors[] = 'Enter a valid contact number (7 to 30 characters).';
    return [$data, $errors];
}

/** Passwords are read untrimmed. */
function validate_new_password(array &$errors): string {
    $password = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    if (strlen($password) < 8 || strlen($password) > 72) $errors[] = 'Password must be 8 to 72 characters.';
    elseif ($password !== ($_POST['confirm_password'] ?? '')) $errors[] = 'Passwords do not match.';
    return $password;
}

function error_list(array $errors): void {
    if (!$errors) return;
    echo '<div class="alert error" role="alert"><ul>';
    foreach ($errors as $err) echo '<li>' . e($err) . '</li>';
    echo '</ul></div>';
}

function verification_badge(array $item): string {
    return '<span class="badge ' . e($item['verification']) . '">' . e($item['verification']) . '</span>';
}

/** Small line icons for the menu. */
function icon(string $name): string {
    $paths = [
        'grid'   => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 15-5 16 0"/>',
        'users'  => '<circle cx="9" cy="8" r="4"/><path d="M2 21c1-5 13-5 14 0M16 4a4 4 0 010 8M18 16c2 1 3 2 4 5"/>',
        'check'  => '<path d="M4 4h16v16H4zM8 12l3 3 5-6"/>',
        'logout' => '<path d="M10 4H4v16h6M15 8l4 4-4 4M19 12H9"/>',
        'chart'  => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'link'   => '<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>',
        'inbox'  => '<path d="M3 13l3-8h12l3 8v6H3zM3 13h5l1 3h6l1-3h5"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper(mb_substr($parts[0], 0, 1) . $last);
}

/** Thumbnail, title and subtitle for table rows. */
function item_cell(array $item): string {
    $thumb = $item['image']
        ? '<img class="thumb" src="uploads/' . e($item['image']) . '" alt="">'
        : '<span class="thumb">' . e(initials($item['title'])) . '</span>';
    return '<div class="cell">' . $thumb . '<div><a href="view.php?id=' . (int)$item['id'] . '">' . e($item['title'])
         . '</a><small>' . e($item['category']) . '</small></div></div>';
}

function categories(PDO $pdo): array {
    return $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
}

function find_item(PDO $pdo, int $id): array {
    $stmt = $pdo->prepare('SELECT i.*, c.name AS category, u.full_name, u.email, u.contact,
                                  cl.full_name AS claimer_name, cl.id_number AS claimer_id
                           FROM items i JOIN categories c ON c.id = i.category_id
                           JOIN users u ON u.id = i.user_id
                           LEFT JOIN users cl ON cl.id = i.claimed_by WHERE i.id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) {
        flash('That item no longer exists.', 'error');
        redirect(home_url());
    }
    return $item;
}

function status_label(array $item): string {
    if ($item['status'] === 'claimed') return 'Returned';
    return $item['type'] === 'lost' ? 'Lost' : 'Found';
}

function status_class(array $item): string {
    return $item['status'] === 'claimed' ? 'claimed' : $item['type'];
}

/** Reads and validates the item form. Returns [data, errors]. */
function validate_item(PDO $pdo, array $post): array {
    $fields = ['type','title','category_id','description','location','item_date'];
    $data = [];
    foreach ($fields as $f) {
        $data[$f] = is_string($post[$f] ?? null) ? trim($post[$f]) : '';
    }
    $data['share_contact'] = ($data['type'] === 'lost' && isset($post['share_contact'])) ? 1 : 0;
    $errors = [];
    if (!in_array($data['type'], ['lost','found'], true)) $errors[] = 'Choose Lost or Found.';

    $limits = ['title'=>['Item name',100], 'description'=>['Description',2000], 'location'=>['Location',150]];
    foreach ($limits as $f => [$label, $max]) {
        if ($data[$f] === '') $errors[] = "$label is required.";
        elseif (mb_strlen($data[$f]) > $max) $errors[] = "$label must be $max characters or fewer.";
    }

    $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE id = ?');
    $stmt->execute([(int)$data['category_id']]);
    if (!$stmt->fetch()) $errors[] = 'Choose a category.';

    $date = DateTime::createFromFormat('!Y-m-d', $data['item_date']);
    if (!$date || $date->format('Y-m-d') !== $data['item_date']) $errors[] = 'Enter a valid date.';
    elseif ($data['item_date'] > date('Y-m-d')) $errors[] = 'The date cannot be in the future.';

    return [$data, $errors];
}

/** Saves an uploaded photo. Returns the new file name, or null if none/invalid. */
function save_image(array &$errors): ?string {
    $file = $_FILES['image'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_IMAGE_BYTES) {
        $errors[] = 'The photo must be 2 MB or smaller.';
        return null;
    }
    $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        $errors[] = 'The photo must be a JPG, PNG, or WEBP image.';
        return null;
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        $errors[] = 'Could not save the photo. Check that the uploads folder is writable.';
        return null;
    }
    return $name;
}

function delete_image(?string $name): void {
    if ($name && is_file(UPLOAD_DIR . basename($name))) unlink(UPLOAD_DIR . basename($name));
}

// ---------------------------------------------------------------------------
// Claims, matching and contact privacy (ported from the Lost and Found app)
// ---------------------------------------------------------------------------

const CLAIM_MIN_CHARS = 10;
const CLAIM_MAX_CHARS = 500;
const NOTE_MAX_CHARS  = 300;
const STALE_DAYS      = 30;
const MATCH_DAYS      = 7;

function claim_badge(string $status): string {
    return '<span class="badge ' . e($status) . '">' . e($status) . '</span>';
}

/** Decided claims the claimant has not looked at yet (menu badge). */
function unseen_claims(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE claimant_id = ? AND seen_by_claimant = 0 AND status <> 'pending'");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function pending_claims(PDO $pdo): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM claims WHERE status = 'pending'")->fetchColumn();
}

function has_pending_claim(PDO $pdo, int $itemId, int $userId): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM claims WHERE item_id = ? AND claimant_id = ? AND status = 'pending'");
    $stmt->execute([$itemId, $userId]);
    return (bool)$stmt->fetchColumn();
}

function has_approved_claim(PDO $pdo, int $itemId, ?int $userId = null): bool {
    $sql = "SELECT 1 FROM claims WHERE item_id = ? AND status = 'approved'" . ($userId ? ' AND claimant_id = ?' : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($userId ? [$itemId, $userId] : [$itemId]);
    return (bool)$stmt->fetchColumn();
}

function has_pending_on_item(PDO $pdo, int $itemId): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM claims WHERE item_id = ? AND status = 'pending'");
    $stmt->execute([$itemId]);
    return (bool)$stmt->fetchColumn();
}

/** Lower-case words of 3+ characters, with common alternative names folded together. */
function meaningful_words(string ...$texts): array {
    static $stop = ['the','and','with','for','near','has','have','its','his','her','was','not','one','also','inside'];
    static $syn = ['backpack'=>'bag','purse'=>'bag','handbag'=>'bag','sling'=>'bag','billfold'=>'wallet',
        'cellphone'=>'phone','mobile'=>'phone','smartphone'=>'phone','earphones'=>'earbuds','earpods'=>'earbuds',
        'headphones'=>'earbuds','headset'=>'earbuds','keychain'=>'keys','keyring'=>'keys','shades'=>'sunglasses',
        'eyeglasses'=>'glasses'];
    $words = [];
    foreach ($texts as $text) {
        preg_match_all('/[a-z0-9]+/', mb_strtolower($text), $m);
        foreach ($m[0] as $w) {
            $w = $syn[$w] ?? $w;
            if (strlen($w) > 2 && !in_array($w, $stop, true)) $words[(string)$w] = true;
        }
    }
    return array_map('strval', array_keys($words));
}

/** Score for one lost and one found report: shared words (max 3) + category (2) + place (1) + dates within a week (1). */
function match_score(array $lost, array $found): array {
    $shared = array_values(array_intersect(
        meaningful_words($lost['title'], $lost['description']),
        meaningful_words($found['title'], $found['description'])));
    $sameCategory = $lost['category'] === $found['category'] && $lost['category'] !== 'Other';
    $samePlace = (bool)array_intersect(meaningful_words($lost['location']), meaningful_words($found['location']));
    $days = abs(strtotime($lost['item_date']) - strtotime($found['item_date'])) / 86400;
    $score = min(count($shared), 3) + ($sameCategory ? 2 : 0) + ($samePlace ? 1 : 0) + ($days <= MATCH_DAYS ? 1 : 0);
    return [$score, $shared];
}

/** Every open, approved lost/found pair that probably describes the same item, best first. */
function find_matches(array $lostItems, array $foundItems, int $minimum = 3): array {
    $pairs = [];
    foreach ($lostItems as $lost) {
        foreach ($foundItems as $found) {
            [$score, $shared] = match_score($lost, $found);
            if ($shared && $score >= $minimum) $pairs[] = ['score'=>$score, 'shared'=>$shared, 'lost'=>$lost, 'found'=>$found];
        }
    }
    usort($pairs, fn($a, $b) => [$b['score'], $a['lost']['id'], $a['found']['id']] <=> [$a['score'], $b['lost']['id'], $b['found']['id']]);
    return $pairs;
}

/** Open items that an admin approved, of one type. */
function open_items(PDO $pdo, string $type): array {
    $stmt = $pdo->prepare("SELECT i.*, c.name AS category, u.full_name, u.email, u.contact
        FROM items i JOIN categories c ON c.id = i.category_id JOIN users u ON u.id = i.user_id
        WHERE i.verification = 'approved' AND i.status = 'open' AND i.type = ?");
    $stmt->execute([$type]);
    return $stmt->fetchAll();
}

/** A lost owner who opted in shares contact with a finder whose open found item matches. */
function finder_can_see(PDO $pdo, array $item, array $viewer): bool {
    if ($item['type'] !== 'lost' || !(int)$item['share_contact']) return false;
    $mine = array_filter(open_items($pdo, 'found'), fn($f) => (int)$f['user_id'] === (int)$viewer['id']);
    return $mine && find_matches([$item], $mine);
}

/** Contact details are shown only to the owner, admins, an approved claimant, or a matching finder. */
function can_see_contact(PDO $pdo, array $item, array $viewer): bool {
    return ($viewer['role'] === 'admin')
        || (int)$item['user_id'] === (int)$viewer['id']
        || has_approved_claim($pdo, (int)$item['id'], (int)$viewer['id'])
        || finder_can_see($pdo, $item, $viewer);
}

function contact_hidden_text(array $item): string {
    return $item['type'] === 'lost' ? 'Shared with a finder whose item matches' : 'Shared once a claim is approved';
}
