<?php
require_once __DIR__ . '/../config.php';
requireOwner();

$pageTitle = 'Bouquets';
$active = 'bouquets';

// CHANGED: auto-add ang `deleted_at` column (para sa Trash / soft delete) kung wala pa
try {
  if (!$pdo->query("SHOW COLUMNS FROM bouquets LIKE 'deleted_at'")->fetch()) {
    $pdo->exec("ALTER TABLE bouquets ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL");
  }
} catch (PDOException $e) { /* ignore */ }

// Handle add/edit/delete/restore/purge via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
  $action = $_POST['action'] ?? '';
  $name = trim($_POST['name'] ?? '');
  $desc = trim($_POST['description'] ?? '');
  $price = (float)($_POST['price'] ?? 0);
  $image = trim($_POST['image'] ?? 'default-bouquet.jpg');
  if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../assets/images/';
    if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }
    $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp'];
    if (in_array($ext, $allowed, true)) {
      $filename = uniqid('bouquet_') . '.' . $ext;
      if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . $filename)) {
        $image = $filename;
      }
    }
  }
  $category = trim($_POST['category'] ?? 'bouquet');
  $stock = max(0, (int)($_POST['stock'] ?? 0));
  $featured = isset($_POST['featured']) ? 1 : 0;
  $isNew = isset($_POST['is_new']) ? 1 : 0;

  // Automatic availability based on stock:
  // stock > 0 => Available, stock = 0 => Sold out
  $status = $stock > 0 ? 'active' : 'inactive';

  if ($action === 'add') {
    if ($name && $price >= 0) {
      $pdo->prepare("INSERT INTO bouquets (name,description,price,image,category,stock,featured,is_new,status) VALUES (?,?,?,?,?,?,?,?,?)")
        ->execute([$name, $desc, $price, $image, $category, $stock, $featured, $isNew, $status]);
      setFlash('success', 'Bouquet added.');
    }
  } elseif ($action === 'update') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id && $name && $price >= 0) {
      $pdo->prepare("UPDATE bouquets SET name=?,description=?,price=?,image=?,category=?,stock=?,featured=?,is_new=?,status=? WHERE id=?")
       ->execute([$name, $desc, $price, $image, $category, $stock, $featured, $isNew, $status, $id]);
      setFlash('success', $stock > 0 ? 'Bouquet updated.' : 'Bouquet updated and marked as sold out (no stock).');
    }
  } elseif ($action === 'delete') {
    // CHANGED: soft delete na lang. Nilalagay sa Trash, hindi binubura sa database.
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
      $pdo->prepare("UPDATE bouquets SET deleted_at=NOW(), status='inactive' WHERE id=?")->execute([$id]);
      setFlash('success', 'Bouquet moved to Trash. You can restore it anytime.');
    }
  } elseif ($action === 'restore') {
    // CHANGED: ibalik mula sa Trash. Available kung may stock, Sold out kung wala.
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
      $pdo->prepare("UPDATE bouquets SET deleted_at=NULL, status=IF(stock>0,'active','inactive') WHERE id=?")->execute([$id]);
      setFlash('success', 'Bouquet restored.');
    }
  } elseif ($action === 'purge') {
    // CHANGED: permanent delete (mula lang sa Trash)
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
      // CHANGED: huwag burahin kung may order na gumagamit nito (para hindi mawala ang historical orders)
      $chk = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE bouquet_id=?");
      $chk->execute([$id]);
      if ((int)$chk->fetchColumn() > 0) {
        setFlash('error', 'This bouquet is used in existing orders, so it cannot be deleted forever. Keep it in Trash to preserve order history.');
      } else {
        try {
          $pdo->prepare("DELETE FROM bouquets WHERE id=? AND deleted_at IS NOT NULL")->execute([$id]);
          setFlash('success', 'Bouquet permanently deleted.');
        } catch (PDOException $e) {
          setFlash('error', 'Cannot permanently delete this bouquet. Keep it in Trash instead.');
        }
      }
    }
  }
  // CHANGED: pagkatapos ng restore/purge, manatili sa Trash page
  redirect(in_array($action, ['restore', 'purge'], true) ? 'bouquets.php?view=trash' : 'bouquets.php');
}

// CHANGED: Trash view ba o normal list
$view = (($_GET['view'] ?? '') === 'trash') ? 'trash' : 'list';
$inTrash = ($view === 'trash');
$trashCount = (int)$pdo->query("SELECT COUNT(*) FROM bouquets WHERE deleted_at IS NOT NULL")->fetchColumn();

// Auto-sync ng status base sa stock (hindi isinasama ang nasa Trash)
$pdo->exec("UPDATE bouquets SET status='inactive' WHERE deleted_at IS NULL AND stock <= 0 AND status <> 'inactive'");
$pdo->exec("UPDATE bouquets SET status='active' WHERE deleted_at IS NULL AND stock > 0 AND status <> 'active'");

// Edit mode (hindi pwede i-edit ang nasa Trash)
$edit = null;
if (isset($_GET['edit']) && !$inTrash) {
  $stmt = $pdo->prepare("SELECT * FROM bouquets WHERE id=? AND deleted_at IS NULL");
  $stmt->execute([$_GET['edit']]);
  $edit = $stmt->fetch();
}

$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';
$perPage = 12;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

// CHANGED: normal list = hindi deleted, Trash = deleted lang
$where = [$inTrash ? "deleted_at IS NOT NULL" : "deleted_at IS NULL"];
$params = [];
if ($q !== '') {
  $where[] = "(name LIKE ? OR description LIKE ?)";
  $params[] = '%' . $q . '%';
  $params[] = '%' . $q . '%';
}
if (!$inTrash) {
  if ($statusFilter === 'active') {
    $where[] = "stock > 0";
  } elseif ($statusFilter === 'inactive') {
    $where[] = "stock <= 0";
  }
}
$whereSql = 'WHERE ' . implode(' AND ', $where);
$orderSql = $inTrash ? 'ORDER BY deleted_at DESC, id DESC' : 'ORDER BY featured DESC, created_at ASC, id ASC';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM bouquets $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) {
  $page = $totalPages;
  $offset = ($page - 1) * $perPage;
}

$stmt = $pdo->prepare("SELECT * FROM bouquets $whereSql $orderSql LIMIT ? OFFSET ?");
$bindIndex = 1;
foreach ($params as $param) {
  $stmt->bindValue($bindIndex++, $param, PDO::PARAM_STR);
}
$stmt->bindValue($bindIndex++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($bindIndex, $offset, PDO::PARAM_INT);
$stmt->execute();
$bouquets = $stmt->fetchAll();

$queryBase = ['q' => $q, 'status' => $statusFilter, 'view' => $inTrash ? 'trash' : ''];
$pageUrl = function (int $target) use ($queryBase): string {
  $query = array_filter($queryBase, fn($v) => $v !== '' && $v !== 'all');
  $query['page'] = $target;
  return 'bouquets.php?' . http_build_query($query);
};

require_once 'header.php';
?>

<style>
  /* Sold-out (gray) state */
  .admin-card { position: relative; transition: opacity .2s, filter .2s; }
  .admin-card-media { position: relative; }
  .admin-card.sold-out .admin-card-media img {
    filter: grayscale(1);
    opacity: .55;
  }
  .admin-card.sold-out { background: #f1f0ee; }
  .admin-card.sold-out h3,
  .admin-card.sold-out .admin-card-price,
  .admin-card.sold-out .admin-card-price span,
  .admin-card.sold-out .admin-card-note { color: #8d8d8d !important; }
  .sold-badge {
    position: absolute; top: 12px; left: 12px; z-index: 2;
    background: rgba(60,60,60,.85); color: #fff;
    font-size: 11px; font-weight: 700; letter-spacing: .08em;
    padding: 5px 10px; border-radius: 999px; text-transform: uppercase;
  }
  .stock-note { font-size: 11px; color: #6b6b6b; margin-top: 2px; }
  .admin-card.sold-out .stock-note { color: #a33; font-weight: 600; }

  .status-text { font-size: 12px; font-weight: 600; }
  .status-text.available { color: #15803d; }
  .status-text.soldout { color: #dc2626; }
  .status-text.trashed { color: #6b6b6b; }
  .card-actions { display: flex; flex-direction: column; align-items: stretch; gap: 6px; }
  .card-actions form { margin: 0; }
  .btn-delete {
    width: 100%;
    background: transparent;
    border: 1px solid #e0a8a8;
    color: #b42318;
    font-size: 12px;
    padding: 4px 12px;
    border-radius: 6px;
    cursor: pointer;
    transition: background .15s;
  }
  .btn-delete:hover { background: #fdecec; }
  .availability-row { align-items: flex-start; }

  /* CHANGED: styles para sa Trash button, Restore button, at deleted note */
  .btn-trash {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 14px; border-radius: 8px;
    border: 1px solid #d6d2c8; background: #fff; color: #3d3d3d;
    font-size: 13px; text-decoration: none; white-space: nowrap;
  }
  .btn-trash:hover { background: #f1f0ee; color: #3d3d3d; }
  .btn-trash .trash-count {
    background: #b42318; color: #fff; font-size: 11px; font-weight: 700;
    min-width: 18px; height: 18px; line-height: 18px; text-align: center;
    border-radius: 999px; padding: 0 5px;
  }
  .btn-restore {
    width: 100%;
    background: transparent;
    border: 1px solid #86c79b;
    color: #15803d;
    font-size: 12px;
    padding: 4px 12px;
    border-radius: 6px;
    cursor: pointer;
    transition: background .15s;
  }
  .btn-restore:hover { background: #e8f6ed; }
  .deleted-note { font-size: 11px; color: #6b6b6b; margin-top: 2px; }
  .trash-info {
    background: #fff; border: 1px solid #e3dfd5; border-radius: 8px;
    padding: 10px 14px; font-size: 13px; color: #555; margin-bottom: 16px;
  }
</style>

<div class="admin-page-head">
  <div class="admin-title-block">
    <?php if ($inTrash): ?>
      <span class="eyebrow">Recently deleted</span>
      <h1>Trash</h1>
      <p class="desc">Deleted bouquets stay here until you restore them or delete them forever.</p>
    <?php else: ?>
      <span class="eyebrow">Your catalog, your way</span>
      <h1>Bouquets</h1>
      <p class="desc">Set what you sell, what it starts at, and what is available today.</p>
    <?php endif; ?>
  </div>
</div>

<div class="admin-container">
  <form class="admin-toolbar" method="get" action="bouquets.php">
    <?php if ($inTrash): ?><input type="hidden" name="view" value="trash"><?php endif; ?>
    <div class="admin-search">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input type="search" name="q" placeholder="Search bouquet name" value="<?php echo htmlspecialchars($q); ?>">
    </div>

    <?php if (!$inTrash): ?>
    <div class="select-wrap">
      <select name="status" class="form-control" onchange="this.form.submit()" aria-label="Filter bouquets">
        <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All bouquets</option>
        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Available</option>
        <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Sold out</option>
      </select>
    </div>
    <?php endif; ?>

    <!-- CHANGED: Trash button nasa toolbar, katabi ng + Add bouquet -->
    <?php if ($inTrash): ?>
      <a href="bouquets.php" class="btn-trash">← Back to bouquets</a>
    <?php else: ?>
      <a href="bouquets.php?view=trash" class="btn-trash">
        <i class="fa-solid fa-trash-can"></i> Trash
        <?php if ($trashCount > 0): ?><span class="trash-count"><?php echo $trashCount; ?></span><?php endif; ?>
      </a>
      <button type="button" class="btn-add" data-bs-toggle="modal" data-bs-target="#bouquetModal">+ Add bouquet</button>
    <?php endif; ?>
  </form>

  <?php if ($inTrash && !empty($bouquets)): ?>
    <div class="trash-info">Bouquets in Trash are hidden from your shop. Restore them anytime.</div>
  <?php endif; ?>

  <div class="admin-grid">
    <?php foreach ($bouquets as $b):
      $stockQty = (int)$b['stock'];
      // CHANGED: sa Trash, laging gray ang card
      $isSold = $inTrash ? true : ($stockQty <= 0);
    ?>
    <article class="admin-card <?php echo $isSold ? 'sold-out' : ''; ?>">
      <div class="admin-card-media">
        <?php if ($inTrash): ?><span class="sold-badge">Deleted</span>
        <?php elseif ($isSold): ?><span class="sold-badge">Sold out</span><?php endif; ?>
        <img src="../assets/images/<?php echo htmlspecialchars($b['image']); ?>" alt="<?php echo htmlspecialchars($b['name']); ?>">
      </div>
      <div class="admin-card-body">
        <h3><?php echo htmlspecialchars($b['name']); ?></h3>
        <div class="admin-card-price">Starting at <span>₱<?php echo number_format((float)$b['price']); ?></span></div>
        <div class="admin-card-note">Made to order</div>
        <?php if ($inTrash): ?>
          <div class="deleted-note">Deleted <?php echo date('j M Y', strtotime($b['deleted_at'])); ?></div>
        <?php else: ?>
          <div class="stock-note"><?php echo $stockQty > 0 ? $stockQty . ' in stock' : 'Out of stock'; ?></div>
        <?php endif; ?>
        <hr class="admin-card-divider">

        <div class="availability-row">
          <div class="availability-left">
            <?php if ($inTrash): ?>
              <span class="status-text trashed">In Trash</span>
            <?php elseif ($isSold): ?>
              <span class="status-text soldout">Sold out</span>
            <?php else: ?>
              <span class="status-text available">Available</span>
            <?php endif; ?>
          </div>

          <div class="card-actions">
            <?php if ($inTrash): ?>
              <!-- CHANGED: Restore at Delete forever (sa Trash view) -->
              <form method="post">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="restore">
                <input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>">
                <button type="submit" class="btn-restore">Restore</button>
              </form>
              <button type="button" class="btn-delete"
                data-bs-toggle="modal" data-bs-target="#confirmModal"
                data-action="purge"
                data-id="<?php echo (int)$b['id']; ?>"
                data-name="<?php echo htmlspecialchars($b['name'], ENT_QUOTES); ?>"
                data-title="Delete forever?"
                data-message="This will permanently delete this bouquet. Hindi na ito mababawi."
                data-confirm="Delete forever">Delete forever</button>
            <?php else: ?>
              <a href="bouquets.php?edit=<?php echo (int)$b['id']; ?><?php echo $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="btn-edit">Edit</a>
              <!-- CHANGED: Delete = ilalagay lang sa Trash -->
              <button type="button" class="btn-delete"
                data-bs-toggle="modal" data-bs-target="#confirmModal"
                data-action="delete"
                data-id="<?php echo (int)$b['id']; ?>"
                data-name="<?php echo htmlspecialchars($b['name'], ENT_QUOTES); ?>"
                data-title="Delete bouquet?"
                data-message="Do you want to delete this bouquet? It will be moved to Trash and you can restore it anytime."
                data-confirm="Yes, delete">Delete</button>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </article>
    <?php endforeach; ?>

    <?php if (empty($bouquets)): ?>
    <div class="admin-empty">
      <?php if ($inTrash): ?>
        <p>Trash is empty.</p>
      <?php else: ?>
        <p>No bouquets found.</p>
        <button class="btn-add" data-bs-toggle="modal" data-bs-target="#bouquetModal">+ Add bouquet</button>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($totalPages > 1): ?>
  <div class="admin-pagination">
    <a class="page-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>" href="<?php echo $page <= 1 ? '#' : htmlspecialchars($pageUrl($page - 1)); ?>" aria-label="Previous page">‹</a>
    <div class="page-info"><?php echo $page; ?> / <?php echo $totalPages; ?></div>
    <a class="page-btn <?php echo $page >= $totalPages ? 'disabled' : ''; ?>" href="<?php echo $page >= $totalPages ? '#' : htmlspecialchars($pageUrl($page + 1)); ?>" aria-label="Next page">›</a>
  </div>
  <?php endif; ?>
</div>

<!-- Add/Edit Bouquet Modal -->
<div class="modal fade" id="bouquetModal" tabindex="-1" aria-labelledby="bouquetModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="bouquetForm" method="post" enctype="multipart/form-data">
        <?php echo csrfField(); ?>
        <div class="modal-header">
          <h5 class="modal-title" id="bouquetModalTitle"><?php echo $edit ? 'Edit bouquet' : 'Add bouquet'; ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="<?php echo $edit ? 'update' : 'add'; ?>">
          <?php if ($edit): ?><input type="hidden" name="id" value="<?php echo (int)$edit['id']; ?>"><?php endif; ?>

          <div class="form-group">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($edit['name'] ?? ''); ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($edit['description'] ?? ''); ?></textarea>
          </div>
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label">Price (₱)</label>
              <input type="number" name="price" step="0.01" min="0" class="form-control" value="<?php echo htmlspecialchars($edit['price'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Image filename</label>
              <input type="text" name="image" class="form-control" value="<?php echo htmlspecialchars($edit['image'] ?? 'default-bouquet.jpg'); ?>" placeholder="lilac-rose-ribbon.jpg">
            </div>
            <div class="form-group">
              <label class="form-label">Or upload image</label>
              <input type="file" name="image_file" class="form-control" accept="image/*">
            </div>
            <div class="form-group">
              <label class="form-label">Category</label>
              <input type="text" name="category" class="form-control" value="<?php echo htmlspecialchars($edit['category'] ?? 'bouquet'); ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Stock</label>
              <input type="number" name="stock" min="0" class="form-control" value="<?php echo htmlspecialchars($edit['stock'] ?? '0'); ?>">
              <small style="color:#6b6b6b;">0 = automatically Sold out. Add stock to make it Available again.</small>
            </div>
          </div>

          <div class="form-check-row">
            <label><input type="checkbox" name="featured" <?php echo !empty($edit['featured']) ? 'checked' : ''; ?>> Bestseller</label>
            <label><input type="checkbox" name="is_new" <?php echo !empty($edit['is_new']) ? 'checked' : ''; ?>> New arrival</label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-save"><?php echo $edit ? 'Save changes' : 'Add bouquet'; ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- CHANGED: isang confirmation modal para sa Delete (to Trash) at Delete forever -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" id="confirmAction" value="delete">
        <input type="hidden" name="id" id="confirmId" value="">
        <div class="modal-header">
          <h5 class="modal-title" id="confirmTitle">Delete bouquet?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p id="confirmMessage" style="margin:0 0 8px;"></p>
          <p style="margin:0;"><strong id="confirmName"></strong></p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="confirmBtn" class="btn-delete" style="width:auto;padding:8px 18px;background:#b42318;color:#fff;border-color:#b42318;">Yes, delete</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// CHANGED: punan ang confirm modal base sa pinindot na button (delete o purge)
document.getElementById('confirmModal').addEventListener('show.bs.modal', function (e) {
  var b = e.relatedTarget;
  if (!b) return;
  document.getElementById('confirmAction').value = b.getAttribute('data-action');
  document.getElementById('confirmId').value = b.getAttribute('data-id');
  document.getElementById('confirmName').textContent = b.getAttribute('data-name');
  document.getElementById('confirmTitle').textContent = b.getAttribute('data-title');
  document.getElementById('confirmMessage').textContent = b.getAttribute('data-message');
  document.getElementById('confirmBtn').textContent = b.getAttribute('data-confirm');
});
<?php if ($edit): ?>
document.addEventListener('DOMContentLoaded', function () {
  new bootstrap.Modal(document.getElementById('bouquetModal')).show();
});
<?php endif; ?>
</script>

<?php require_once 'footer.php'; ?>