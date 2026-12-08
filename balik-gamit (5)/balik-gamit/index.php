<?php
// READ: browse, search, filter, paginate
require_once 'includes/functions.php';
require_role('user');

$q      = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$type   = in_array($_GET['type'] ?? '', ['lost','found'], true) ? $_GET['type'] : '';
$status = in_array($_GET['status'] ?? '', ['open','claimed'], true) ? $_GET['status'] : '';
$cat    = (int)($_GET['category'] ?? 0);
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;

$where = ["i.verification = 'approved'"]; $params = [];
if ($q !== '') {
    $where[] = '(i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
if ($type)   { $where[] = 'i.type = ?';        $params[] = $type; }
if ($status) { $where[] = 'i.status = ?';      $params[] = $status; }
if ($cat)    { $where[] = 'i.category_id = ?'; $params[] = $cat; }
$whereSql = ' WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM items i $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT i.*, c.name AS category FROM items i
    JOIN categories c ON c.id = i.category_id $whereSql
    ORDER BY i.created_at DESC, i.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$items = $stmt->fetchAll();

$stats = $pdo->query("SELECT
    COALESCE(SUM(type='lost'  AND status='open'),0) AS lost,
    COALESCE(SUM(type='found' AND status='open'),0) AS found,
    COALESCE(SUM(status='claimed'),0) AS claimed FROM items WHERE verification='approved'")->fetch();

$pageTitle = 'Browse Items';
require 'includes/header.php';
?>
<section class="hero">
  <div>
    <span class="eyebrow">Lost and Found</span>
    <h1>Lost something? Let&rsquo;s bring it back.</h1>
    <p>Report lost and found items so they can return to their owners.</p>
    <div class="actions start">
      <a class="btn" href="create.php?type=lost">Report Lost Item</a>
      <a class="btn ghost" href="create.php?type=found">Report Found Item</a>
    </div>
  </div>
  <div class="stats">
    <div class="card"><strong><?= (int)$stats['lost'] ?></strong><span>Still lost</span></div>
    <div class="card"><strong><?= (int)$stats['found'] ?></strong><span>Waiting to be claimed</span></div>
    <div class="card mint"><strong><?= (int)$stats['claimed'] ?></strong><span>Returned to owners</span></div>
  </div>
</section>

<div class="section-head"><span class="eyebrow pink">Reported items</span><h2>Browse Items</h2></div>

<form class="filters card" method="get" id="filter-form">
  <input type="search" name="q" placeholder="Search items or location..." aria-label="Search" value="<?= e($q) ?>">
  <select name="type" aria-label="Type">
    <option value="">Lost &amp; Found</option>
    <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
    <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
  </select>
  <select name="category" aria-label="Category">
    <option value="">All categories</option>
    <?php foreach (categories($pdo) as $c): ?>
      <option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status" aria-label="Status">
    <option value="">Any status</option>
    <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Open</option>
    <option value="claimed" <?= $status === 'claimed' ? 'selected' : '' ?>>Returned</option>
  </select>
  <button class="btn">Search</button>
  <a href="index.php" class="btn ghost">Reset</a>
</form>

<p class="muted"><?= $total ?> item<?= $total === 1 ? '' : 's' ?> found</p>

<?php if (!$items): ?>
  <div class="card empty">No items match your search.</div>
<?php else: ?>
<section class="items">
  <?php foreach ($items as $item): ?>
    <a class="card item" href="view.php?id=<?= $item['id'] ?>">
      <?php if ($item['image']): ?>
        <img src="uploads/<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
      <?php else: ?>
        <div class="placeholder">No photo</div>
      <?php endif; ?>
      <div class="body">
        <div class="tags">
          <span class="badge <?= status_class($item) ?>"><?= status_label($item) ?></span>
          <span class="tag"><?= e($item['category']) ?></span>
        </div>
        <h2><?= e($item['title']) ?></h2>
        <p><?= e($item['location']) ?></p>
        <p class="muted"><?= date('M j, Y', strtotime($item['item_date'])) ?></p>
      </div>
    </a>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($pages > 1): ?>
<nav class="pagination" aria-label="Pages">
  <?php for ($p = 1; $p <= $pages; $p++): ?>
    <a class="<?= $p === $page ? 'active' : '' ?>"
       href="?<?= e(http_build_query(['q'=>$q,'type'=>$type,'category'=>$cat ?: '','status'=>$status,'page'=>$p])) ?>"><?= $p ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
