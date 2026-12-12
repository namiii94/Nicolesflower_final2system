<?php
require_once 'config.php';
requireLogin();

$cart = !empty($_SESSION['cart']) ? $_SESSION['cart'] : [];
if (empty($cart)) {
  setFlash('error', 'Your cart is empty.');
  redirect('cart.php');
}

$subtotal = 0;
$itemDetails = [];
foreach ($cart as $key => $item) {
  $subtotal += $item['price'] * $item['quantity'];
  $stmt = $pdo->prepare("SELECT description, stock, status FROM bouquets WHERE id=?");
  $stmt->execute([$key]);
  $row = $stmt->fetch();
  // Sold out / not enough stock: send the customer back to the cart
  if (!$row || $row['status'] !== 'active' || (int)$row['stock'] < (int)$item['quantity']) {
    setFlash('error', '"' . $item['name'] . '" is sold out or has limited stock. Please update your cart.');
    redirect('cart.php');
  }
  $itemDetails[$key] = $row;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$stmt = $pdo->query("SELECT `key`, `value` FROM settings");
$settings = [];
while ($row = $stmt->fetch()) {
  $settings[$row['key']] = $row['value'];
}
$downpaymentPercent = max(0, min(100, (int)($settings['downpayment_percent'] ?? 50)));
$downpaymentAmount = round($subtotal * $downpaymentPercent / 100, 2);
$shopAddress = $settings['shop_address'] ?? "Nicole's Flowers & Greens shop";

$notes = $_SESSION['cart_notes'] ?? ['gift_note' => '', 'florist_note' => ''];
$pickupSlots = [
  '10 am – 12 pm',
  '1 pm – 3 pm',
  '3 pm – 5 pm',
];

// Payment methods: each one shows its own QR + backup number
$paymentMethods = [
  'GCash' => [
    'qr'     => 'assets/images/payments/gcash-qr.png',
    'number' => '09277937342',
  ],
  'MariBank' => [
    'qr'     => 'assets/images/payments/maribank-qr.png',
    'number' => '09277937342',
  ],
];

$error = '';
$form = [
  'full_name' => $user['full_name'] ?? '',
  'email' => $user['email'] ?? '',
  'phone' => $user['phone'] ?? '',
  'pickup_date' => '',
  'pickup_time' => $pickupSlots[0],
  'payment_method' => 'GCash',
  'reference_number' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $form = [
    'full_name' => trim($_POST['full_name'] ?? ''),
    'email' => trim($_POST['email'] ?? ''),
    'phone' => trim($_POST['phone'] ?? ''),
    'pickup_date' => trim($_POST['pickup_date'] ?? ''),
    'pickup_time' => trim($_POST['pickup_time'] ?? ''),
    'payment_method' => trim($_POST['payment_method'] ?? 'GCash'),
    'reference_number' => preg_replace('/\s+/', '', trim($_POST['reference_number'] ?? '')),
  ];
  $terms = isset($_POST['terms']);
  $allowedPayments = array_keys($paymentMethods);

  // ---- Payment proof (REQUIRED): validate only, save later ----
  $maxProofSize = 5 * 1024 * 1024; // 5MB
  $allowedExt   = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
  $allowedMime  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
  $proofFile    = $_FILES['payment_proof'] ?? null;
  $proofExt     = '';
  $proofError   = '';
  $paymentProof = null;

  if (!$proofFile || empty($proofFile['name']) || $proofFile['error'] === UPLOAD_ERR_NO_FILE) {
    $proofError = 'Please upload your proof of payment before placing your order.';
  } elseif ($proofFile['error'] !== UPLOAD_ERR_OK) {
    $proofError = 'We could not upload your proof of payment. Please try again with a smaller file.';
  } else {
    $proofExt = strtolower(pathinfo($proofFile['name'], PATHINFO_EXTENSION));
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mime     = $finfo->file($proofFile['tmp_name']);

    if (!in_array($proofExt, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
      $proofError = 'Proof of payment must be an image (JPG, PNG, GIF, WEBP) or a PDF file.';
    } elseif ($proofFile['size'] > $maxProofSize) {
      $proofError = 'Proof of payment must be 5MB or smaller.';
    }
  }

  // Kapag lumampas sa post_max_size, walang laman ang $_POST at $_FILES
  $postTooLarge = empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;

  if ($postTooLarge) {
    $error = 'Your proof of payment is too large. Please upload a file that is 5MB or smaller.';
  } elseif (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    $error = 'Invalid security token.';
  } elseif (!$form['full_name'] || !$form['phone'] || !$form['pickup_date'] || !$form['pickup_time']) {
    $error = 'Please complete your details and pickup schedule.';
  } elseif (!in_array($form['payment_method'], $allowedPayments, true)) {
    $error = 'Please choose a valid payment method.';
  } elseif ($proofError !== '') {
    $error = $proofError; // walang proof of payment, walang checkout
  } elseif (!$form['reference_number']) {
    $error = 'Please enter your payment reference number.';
  } elseif (!preg_match('/^\d{1,13}$/', $form['reference_number'])) {
    $error = 'Reference number must contain digits only and be at most 13 digits.';
  } elseif (!$terms) {
    $error = 'Please confirm that you understand the final price will be confirmed by the seller.';
  } elseif (strtotime($form['pickup_date']) === false || strtotime($form['pickup_date']) < strtotime(date('Y-m-d'))) {
    $error = 'Please choose a valid future pickup date.';
  } elseif (!preg_match('/^09\d{9}$/', preg_replace('/\s+/', '', $form['phone']))) {
    $error = 'Please enter a valid mobile number (09XXXXXXXXX).';
  } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
    $error = 'Please enter a valid email address.';
  } else {
    $savedProofPath = null;
    try {
      // Save the file only after EVERYTHING else is valid
      $uploadDir = __DIR__ . '/assets/images/payment_proofs/';
      if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('UPLOAD');
      }
      $paymentProof   = uniqid('proof_') . '.' . $proofExt;
      $savedProofPath = $uploadDir . $paymentProof;
      if (!move_uploaded_file($proofFile['tmp_name'], $savedProofPath)) {
        $savedProofPath = null;
        throw new RuntimeException('UPLOAD');
      }

      $pdo->beginTransaction();

      $upd = $pdo->prepare("UPDATE users SET full_name=?, phone=? WHERE id=?");
      $upd->execute([$form['full_name'], $form['phone'], $_SESSION['user_id']]);

      $nextNumber = (int)$pdo->query("SELECT COALESCE(MAX(CAST(order_number AS UNSIGNED)), 1040) + 1 FROM orders")->fetchColumn();
      $orderNumber = (string)$nextNumber;
      $paymentStatus = $form['reference_number'] !== '' ? 'paid' : 'pending';

      $ins = $pdo->prepare("INSERT INTO orders
        (user_id, order_number, subtotal, customization, total, downpayment, payment_status, fulfillment_status, status,
         payment_method, reference_number, payment_proof, pickup_date, pickup_time, recipient_name, gift_note, florist_note,
         shipping_address, phone, notes)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
      $ins->execute([
        $_SESSION['user_id'], $orderNumber, $subtotal, 0, $subtotal, $downpaymentAmount,
        $paymentStatus, 'pending', 'pending', $form['payment_method'], $form['reference_number'] ?: null, $paymentProof,
        $form['pickup_date'], $form['pickup_time'], $form['full_name'],
        $notes['gift_note'] ?? '', $notes['florist_note'] ?? '', $shopAddress, $form['phone'], $notes['florist_note'] ?? ''
      ]);
      $orderId = (int)$pdo->lastInsertId();

      $itemIns = $pdo->prepare("INSERT INTO order_items (order_id, bouquet_id, quantity, price) VALUES (?,?,?,?)");
      $stockCheck = $pdo->prepare("SELECT stock FROM bouquets WHERE id=? FOR UPDATE");
      $stockDeduct = $pdo->prepare("UPDATE bouquets SET stock = stock - ? WHERE id=?");
      $markSold = $pdo->prepare("UPDATE bouquets SET status='inactive' WHERE id=? AND stock <= 0");

      foreach ($cart as $key => $item) {
        $qty = (int)$item['quantity'];

        // Lock the row and make sure there is still enough stock
        $stockCheck->execute([$key]);
        $available = (int)$stockCheck->fetchColumn();
        if ($available < $qty) {
          throw new RuntimeException('STOCK:' . $item['name']);
        }

        $itemIns->execute([$orderId, $key, $qty, $item['price']]);
        $stockDeduct->execute([$qty, $key]);
        $markSold->execute([$key]); // stock reached 0 => automatic Sold out
      }

      $pdo->commit();
      createNotification($pdo, (int)$_SESSION['user_id'], 'Your order #' . $orderNumber . ' has been placed.', 'order_complete.php?id=' . $orderId);
      $_SESSION['cart'] = [];
      unset($_SESSION['cart_notes']);
      redirect('order_complete.php?id=' . $orderId);
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      // Burahin ang na-upload na proof kung bigo ang order
      if ($savedProofPath && is_file($savedProofPath)) {
        @unlink($savedProofPath);
      }
      if ($e instanceof RuntimeException && $e->getMessage() === 'UPLOAD') {
        $error = 'We could not save your proof of payment. Please try again.';
      } elseif ($e instanceof RuntimeException && strpos($e->getMessage(), 'STOCK:') === 0) {
        $error = '"' . substr($e->getMessage(), 6) . '" just ran out of stock. Please update your cart.';
      } else {
        $error = 'We could not place your order just now. Please try again.';
      }
    }
  }
}

$pageTitle = 'Checkout';
require_once 'includes/header.php';
?>

<style>
  .pay-panel { display: none; }
  .pay-panel.active { display: block; }
  .pay-box {
    border: 1px solid var(--border, #e3ddd0);
    border-radius: 16px;
    background: #fff;
    padding: 22px 16px;
    text-align: center;
    margin-bottom: 16px;
  }
  .pay-box h3 { margin: 0 0 14px; font-size: 1.3rem; }
  .pay-qr {
    display: inline-block;
    padding: 10px;
    border: 1px solid var(--border, #e3ddd0);
    border-radius: 14px;
    background: #fff;
  }
  .pay-qr img { display: block; width: 100%; max-width: 230px; height: auto; }
  .pay-number { margin: 14px 0 4px; font-size: .9rem; }
  .pay-number strong { font-size: 1.05rem; letter-spacing: .03em; }
  .pay-hint { font-size: .78rem; color: #6b6b6b; margin: 6px 0 0; }
  .pay-box, .pay-box h3, .pay-number, .pay-number strong { color: #1C2A20; }
  #proofGroup.has-error .form-control, #referenceGroup.has-error .form-control { border-color: var(--danger); }
</style>

<div class="page-shell">
  <div class="page-topline">
    <a href="cart.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to cart</a>
    <div class="progress-steps" aria-label="Checkout progress">
      <span class="progress-step">01 Cart</span>
      <span class="progress-line"></span>
      <span class="progress-step active">02 Payment</span>
      <span class="progress-line"></span>
      <span class="progress-step">03 Pickup</span>
    </div>
  </div>

  <div class="page-intro">
    <h1>Checkout</h1>
    <p>Confirm your details and send your down payment so we can start your bouquet.</p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error" id="checkoutError" data-persist="1" role="alert"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <form method="post" class="checkout-layout" id="checkoutForm" enctype="multipart/form-data" novalidate>
    <?php echo csrfField(); ?>

    <div class="checkout-main">
      <section class="checkout-card">
        <h2>Your details</h2>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label" for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($form['full_name']); ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="phone">Mobile Number</label>
            <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($form['phone']); ?>" placeholder="09XX XXX XXXX" required>
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label" for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($form['email']); ?>" readonly>
          </div>
        </div>
      </section>

      <section class="checkout-card">
        <div class="checkout-card-head">
          <h2>Pickup Schedule</h2>
          <span>Pickup only</span>
        </div>
        <div class="pickup-field">
          <i class="fa-regular fa-calendar"></i>
          <input type="date" name="pickup_date" class="form-control" value="<?php echo htmlspecialchars($form['pickup_date']); ?>" min="<?php echo date('Y-m-d'); ?>" required aria-label="Pickup date">
          <span class="pickup-sep">at</span>
          <select name="pickup_time" class="form-control" aria-label="Pickup time">
            <?php foreach ($pickupSlots as $slot): ?>
              <option value="<?php echo htmlspecialchars($slot); ?>" <?php echo $form['pickup_time'] === $slot ? 'selected' : ''; ?>><?php echo htmlspecialchars($slot); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <p class="checkout-help">The seller will confirm your pickup date, time and address after checking your down payment.</p>
      </section>

      <section class="checkout-card">
        <div class="checkout-card-head">
          <h2>Down payment</h2>
          <span class="downpayment-required">Required · <?php echo $downpaymentPercent; ?>%</span>
        </div>
        <p class="checkout-help" style="margin-top:0;margin-bottom:16px;">Choose a payment method, scan the QR code, then upload your proof of payment and enter your reference number.</p>

        <div class="radio-cards" style="margin-bottom:16px;">
          <?php foreach ($paymentMethods as $method => $info): ?>
          <label class="radio-card <?php echo $form['payment_method'] === $method ? 'selected' : ''; ?>">
            <input type="radio" name="payment_method" value="<?php echo htmlspecialchars($method); ?>" <?php echo $form['payment_method'] === $method ? 'checked' : ''; ?>>
            <span><?php echo htmlspecialchars($method); ?></span>
          </label>
          <?php endforeach; ?>
        </div>

        <?php foreach ($paymentMethods as $method => $info): ?>
        <div class="pay-panel <?php echo $form['payment_method'] === $method ? 'active' : ''; ?>" data-method="<?php echo htmlspecialchars($method); ?>">
          <div class="pay-box">
            <h3><?php echo htmlspecialchars($method); ?></h3>
            <div class="pay-qr">
              <img src="<?php echo htmlspecialchars($info['qr']); ?>" alt="<?php echo htmlspecialchars($method); ?> QR code">
            </div>
            <p class="pay-number">Account number: <strong><?php echo htmlspecialchars($info['number']); ?></strong></p>
            <p class="pay-hint">Can't scan the QR? Send your payment to the number above. Never share your PIN or OTP.</p>
          </div>
        </div>
        <?php endforeach; ?>

        <div class="form-group" id="proofGroup" style="margin-bottom:12px;max-width:330px;">
          <label class="form-label" for="payment_proof">Payment proof <span class="text-danger">*</span></label>
          <input type="file" id="payment_proof" name="payment_proof" class="form-control" accept="image/*,.pdf" required>
          <p class="checkout-help" style="margin-top:6px;">Required. Upload a screenshot or receipt of your payment (JPG, PNG, WEBP or PDF, max 5MB).</p>
          <p class="form-error" id="proofError" role="alert" style="display:none;"></p>
        </div>

        <div class="form-group" id="referenceGroup" style="margin-bottom:0;max-width:330px;">
          <label class="form-label" for="reference_number">Reference number <span class="text-danger">*</span></label>
          <input type="text" id="reference_number" name="reference_number" class="form-control"
          value="<?php echo htmlspecialchars($form['reference_number']); ?>"
          placeholder="Enter reference no. (max 13 digits)"
          inputmode="numeric" pattern="\d{1,13}" maxlength="13" autocomplete="off" required>
          <p class="form-error" id="referenceError" role="alert" style="display:none;"></p>
      </div>
        <p class="checkout-help">Downpayment due today: <span class="text-green">₱<?php echo number_format($downpaymentAmount); ?></span> · Balance settled at pickup.</p>
      </section>
    </div>

    <aside class="checkout-aside">
      <div class="summary-card">
        <h2>Order summary</h2>

        <?php foreach ($cart as $key => $item): ?>
        <div class="summary-item">
          <img src="assets/images/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
          <div>
            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
            <p><?php echo htmlspecialchars($itemDetails[$key]['description']); ?></p>
            <p class="qty">Qty <?php echo (int)$item['quantity']; ?></p>
          </div>
        </div>
        <?php endforeach; ?>

        <div class="summary-line"><span>Bouquet price</span><strong>₱<?php echo number_format($subtotal); ?></strong></div>
        <div class="summary-line"><span>Customization</span><span>To be confirmed</span></div>
        <div class="summary-line"><span>Gift note</span><span><?php echo !empty($notes['gift_note']) ? 'Gift note' : '—'; ?></span></div>
        <div class="summary-line"><span>Pickup schedule</span><span>Set by seller</span></div>
        <div class="summary-total-line"><span>Total Order</span><strong>₱<?php echo number_format($subtotal); ?></strong></div>

        <p class="summary-note"><strong>Please Note:</strong>Price shown is an estimate.</p>

        <label class="terms-line">
          <input type="checkbox" name="terms" value="1" <?php echo isset($_POST['terms']) ? 'checked' : ''; ?> required>
          <span>I understand the final price will be confirmed by the seller.</span>
        </label>

        <div class="summary-actions">
          <button type="submit" class="btn btn-primary btn-block">Place order <i class="fa-solid fa-arrow-right"></i></button>
          <a href="cart.php" class="btn btn-outline-green btn-block">Back to cart</a>
        </div>
        <p class="secure-note"><i class="fa-solid fa-lock"></i> Secure checkout</p>
      </div>

      <div class="info-card">
        <h3>Fresh, made for you.</h3>
        <p>The seller sets your pickup date and time after confirming your downpayment, then your bouquet is prepared with the freshest stems in season.</p>
      </div>
    </aside>
  </form>
</div>

<script>
// Payment method QR toggle
// (ang proof of payment validation ay nasa main.js)
(function () {
  var radios = document.querySelectorAll('input[name="payment_method"]');
  var panels = document.querySelectorAll('.pay-panel');
  function update() {
    var checked = document.querySelector('input[name="payment_method"]:checked');
    var method = checked ? checked.value : '';
    panels.forEach(function (p) {
      p.classList.toggle('active', p.getAttribute('data-method') === method);
    });
    radios.forEach(function (r) {
      var label = r.closest('.radio-card');
      if (label) label.classList.toggle('selected', r.checked);
    });
  }
  radios.forEach(function (r) { r.addEventListener('change', update); });
  update();
})();
</script>

<?php require_once 'includes/footer.php'; ?>