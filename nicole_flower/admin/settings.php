<?php
$pageTitle = 'Shop Settings';
$active = 'settings';
require_once __DIR__ . '/../config.php';
requireOwner();

// Folder ng default QR (relative sa root ng site)
$defaultQrDir = 'assets/images/payments/';

// Payment methods: account number + QR image (GCash at MariBank lang)
$paymentMethods = [
  ['account' => 'payment_gcash',    'qr' => 'payment_gcash_qr',    'label' => 'GCash',    'default' => $defaultQrDir . 'gcash-qr.png'],
  ['account' => 'payment_maribank', 'qr' => 'payment_maribank_qr', 'label' => 'MariBank', 'default' => $defaultQrDir . 'maribank-qr.png'],
];
$qrKeys = array_column($paymentMethods, 'label', 'qr');

// ===== POST HANDLING (bago ang header, walang HTML output pa) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
  $shopPhone = preg_replace('/\D+/', '', trim((string)($_POST['shop_phone'] ?? '')));
  if (strlen($shopPhone) > 11) {
    setFlash('error', 'Contact number cannot exceed 11 digits.');
    redirect('settings.php');
  }
  $_POST['shop_phone'] = $shopPhone;

  $save = $pdo->prepare("INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");

  foreach ($_POST as $key => $val) {
    if ($key === 'csrf_token') continue;
    if (is_array($val)) continue;
    $save->execute([$key, trim((string)$val)]);
  }

  // ---- QR code uploads ----
  $allowedImageTypes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
  ];

  $current = [];
  foreach ($pdo->query("SELECT `key`, `value` FROM settings") as $row) {
    $current[$row['key']] = $row['value'];
  }

  foreach ($qrKeys as $key => $label) {
    $file = $_FILES[$key] ?? null;
    if ($file === null || (isset($file['error']) && $file['error'] === UPLOAD_ERR_NO_FILE)) continue;

    if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
      setFlash('error', 'Could not upload the ' . $label . ' QR image.');
      redirect('settings.php');
    }
    if ($file['size'] <= 0 || $file['size'] > 5 * 1024 * 1024) {
      setFlash('error', 'The ' . $label . ' QR image must be 5 MB or less.');
      redirect('settings.php');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!isset($allowedImageTypes[$mimeType])) {
      setFlash('error', 'The ' . $label . ' QR image must be a JPEG, PNG, or WebP image.');
      redirect('settings.php');
    }

    $uploadDir = __DIR__ . '/../assets/images/payment_qr/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
      setFlash('error', 'Could not create the payment QR image folder.');
      redirect('settings.php');
    }

    $filename = 'payment_qr_' . bin2hex(random_bytes(16)) . '.' . $allowedImageTypes[$mimeType];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
      setFlash('error', 'Could not save the ' . $label . ' QR image.');
      redirect('settings.php');
    }

    // Burahin ang lumang UPLOADED QR lang (hindi ginagalaw ang default gcash-qr.png / maribank-qr.png)
    $oldPath = $current[$key] ?? '';
    if ($oldPath && strpos($oldPath, 'assets/images/payment_qr/') === 0) {
      $oldFile = __DIR__ . '/../' . $oldPath;
      if (is_file($oldFile)) { @unlink($oldFile); }
    }

    $save->execute([$key, 'assets/images/payment_qr/' . $filename]);
  }

  setFlash('success', 'Settings saved.');
  redirect('settings.php');
}

require_once 'header.php';

$stmt = $pdo->query("SELECT `key`, `value` FROM settings");
$settings = [];
while ($row = $stmt->fetch()) {
  $settings[$row['key']] = $row['value'];
}
$downpayment = (int)($settings['downpayment_percent'] ?? 50);
?>

<div class="admin-page-head settings-page-head">
  <div class="admin-title-block">
    <span class="eyebrow">Your shop, your rules</span>
    <h1>Shop settings</h1>
    <p class="desc">Set your pickup details, downpayment, and how customers can pay.</p>
  </div>
  <button type="submit" form="settingsForm" class="btn btn-primary save-top">Save changes</button>
</div>

<div class="admin-container settings-container">
  <form id="settingsForm" method="post" enctype="multipart/form-data">
    <?php echo csrfField(); ?>

    <div class="settings-grid">
      <section class="settings-card">
        <div class="card-kicker">Shop details</div>
        <div class="setting-row">
          <span>Shop name</span>
          <input type="text" name="shop_name" class="setting-input" value="<?php echo htmlspecialchars($settings['shop_name'] ?? ''); ?>" aria-label="Shop name">
        </div>
        <div class="setting-row">
          <span>Contact email</span>
          <input type="email" name="shop_email" class="setting-input" value="<?php echo htmlspecialchars($settings['shop_email'] ?? ''); ?>" aria-label="Contact email">
        </div>
        <div class="setting-row">
          <span>Pickup address</span>
          <input type="text" name="shop_address" class="setting-input" value="<?php echo htmlspecialchars($settings['shop_address'] ?? ''); ?>" aria-label="Pickup address" placeholder="Add address">
        </div>
        <div class="setting-row">
          <span>Pickup hours</span>
          <input type="text" name="shop_open" class="setting-input" value="<?php echo htmlspecialchars($settings['shop_open'] ?? ''); ?>" aria-label="Pickup hours" placeholder="Add hours">
        </div>
        <div class="setting-row">
          <span>Contact number</span>
          <input type="tel" name="shop_phone" class="setting-input" value="<?php echo htmlspecialchars($settings['shop_phone'] ?? ''); ?>" aria-label="Contact number" inputmode="numeric" maxlength="11" oninput="this.value=this.value.replace(/\D/g,'').slice(0,11)">
        </div>
      </section>

      <section class="settings-card">
        <div class="card-kicker">Downpayment</div>
        <div class="downpayment-row">
          <span>Required to confirm an order</span>
          <div class="select-wrap">
            <select name="downpayment_percent" class="form-control" aria-label="Downpayment percentage">
              <?php foreach ([0,10,20,30,40,50,60,70,80,90,100] as $pct): ?>
                <option value="<?php echo $pct; ?>" <?php echo $downpayment === $pct ? 'selected' : ''; ?>><?php echo $pct; ?>%</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <p class="downpayment-help">The balance is settled at pickup. Customization prices are confirmed through your inbox.</p>
      </section>
    </div>

    <section class="settings-card payment-card">
      <div class="card-kicker">Payment methods</div>

      <div class="payment-methods-grid">
        <?php foreach ($paymentMethods as $method):
          $accountValue = $settings[$method['account']] ?? '';
          if ($accountValue === 'Add account') { $accountValue = ''; }

          // Uploaded QR muna; kung wala o nawawala ang file, gamitin ang default QR
          $uploadedQr = trim($settings[$method['qr']] ?? '');
          $qrPath = '';
          $isDefaultQr = false;
          if ($uploadedQr !== '' && is_file(__DIR__ . '/../' . $uploadedQr)) {
            $qrPath = $uploadedQr;
          } elseif (is_file(__DIR__ . '/../' . $method['default'])) {
            $qrPath = $method['default'];
            $isDefaultQr = true;
          }
          $qrId = htmlspecialchars($method['qr']);
        ?>
        <div class="payment-method-settings">
          <div class="payment-row">
            <span class="payment-name"><?php echo htmlspecialchars($method['label']); ?></span>
            <input type="text" name="<?php echo htmlspecialchars($method['account']); ?>" class="payment-value" value="<?php echo htmlspecialchars($accountValue); ?>" placeholder="Add account" readonly aria-label="<?php echo htmlspecialchars($method['label']); ?> account">
            <button type="button" class="payment-edit">Edit</button>
          </div>

          <div class="payment-qr-setting">
            <label class="form-label" for="<?php echo $qrId; ?>"><?php echo htmlspecialchars($method['label']); ?> QR code image</label>
            <?php if ($qrPath): ?>
              <img class="payment-qr-thumbnail" id="preview_<?php echo $qrId; ?>" src="../<?php echo htmlspecialchars($qrPath); ?>" alt="<?php echo htmlspecialchars($method['label']); ?> payment QR code">
              <?php if ($isDefaultQr): ?>
                <p class="payment-qr-help" id="note_<?php echo $qrId; ?>" style="margin-top:0;margin-bottom:10px;">Default QR in use. Upload a new image below to replace it.</p>
              <?php endif; ?>
            <?php else: ?>
              <div class="payment-qr-empty" id="empty_<?php echo $qrId; ?>">No QR uploaded yet</div>
              <img class="payment-qr-thumbnail" id="preview_<?php echo $qrId; ?>" alt="" style="display:none;">
            <?php endif; ?>
            <input type="file" id="<?php echo $qrId; ?>" name="<?php echo $qrId; ?>" class="form-control qr-input" accept="image/jpeg,image/png,image/webp" data-preview="preview_<?php echo $qrId; ?>" data-empty="empty_<?php echo $qrId; ?>" data-note="note_<?php echo $qrId; ?>">
            <p class="payment-qr-help">JPEG, PNG, or WebP; maximum 5 MB. Customers see this when they choose <?php echo htmlspecialchars($method['label']); ?>.</p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
  </form>
</div>

<script>
// Edit / Done toggle para sa account numbers
document.querySelectorAll('.payment-edit').forEach(function (button) {
  button.addEventListener('click', function () {
    var input = button.parentElement.querySelector('.payment-value');
    if (input.hasAttribute('readonly')) {
      input.removeAttribute('readonly');
      input.focus();
      input.select();
      button.textContent = 'Done';
    } else {
      input.setAttribute('readonly', 'readonly');
      button.textContent = 'Edit';
    }
  });
});

// Live preview ng bagong QR bago i-save + 5MB check
document.querySelectorAll('.qr-input').forEach(function (input) {
  input.addEventListener('change', function () {
    var file = input.files && input.files[0];
    var preview = document.getElementById(input.getAttribute('data-preview'));
    var empty = document.getElementById(input.getAttribute('data-empty'));
    var note = document.getElementById(input.getAttribute('data-note'));
    if (!file) return;
    if (file.size > 5 * 1024 * 1024) {
      alert('QR image must be 5 MB or less.');
      input.value = '';
      return;
    }
    if (preview) {
      preview.src = URL.createObjectURL(file);
      preview.style.display = 'block';
    }
    if (empty) empty.style.display = 'none';
    if (note) note.style.display = 'none';
  });
});
</script>

<?php require_once 'footer.php'; ?>