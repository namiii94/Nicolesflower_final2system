<?php
require_once __DIR__ . '/../config.php';
$pageTitle = isset($pageTitle) ? $pageTitle : SITE_NAME;
$bodyClass = isset($bodyClass) ? $bodyClass : '';
$flashError = getFlash('error');
$flashSuccess = getFlash('success');
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
$notifCount = 0;
if (isLoggedIn()) {
  try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->execute([$_SESSION['user_id']]);
    $notifCount = (int)$stmt->fetchColumn();
  } catch (Throwable $e) { $notifCount = 0; }
}
$isOwner = !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'owner';
$headerAuthOnly = isset($headerAuthOnly) ? $headerAuthOnly : false;
$accountHref = isLoggedIn() ? ($isOwner ? 'admin/analytics.php' : 'profile.php') : 'login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle); ?> | <?php echo SITE_NAME; ?></title>
  <script>
    try {
      var t = localStorage.getItem('theme') || localStorage.getItem('nicole-theme');
      document.documentElement.setAttribute('data-theme', t === 'light' ? 'light' : 'dark');
    } catch (e) {
      document.documentElement.setAttribute('data-theme', 'dark');
    }
  </script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&display=swap" rel="stylesheet">
  <link href="assets/css/style.css?v=8" rel="stylesheet">
</head>
<body class="site-body<?php echo $bodyClass !== '' ? ' ' . htmlspecialchars($bodyClass) : ''; ?>">
<a href="#main-content" class="skip-link">Skip to content</a>

<header class="site-header">
  <div class="header-inner">
    <div class="header-left"></div>

    <a class="wordmark" href="index.php" aria-label="<?php echo htmlspecialchars(SITE_NAME); ?> home">
      <span class="line-1">Nicole's</span>
      <span class="line-2">Flowers &amp; Greens</span>
    </a>

    <div class="header-icons">
      <button type="button" class="header-icon theme-toggle" id="themeToggle" aria-label="Switch to light mode" title="Light / dark mode">
        <i class="fa-solid fa-sun"></i>
      </button>
      <?php if (isLoggedIn() && empty($_SESSION['user_role'])): ?>
         <a class="header-icon" href="wishlist.php" aria-label="Wishlist">
           <i class="fa-regular fa-heart"></i>
         </a>
       <?php endif; ?>
       <?php if (isLoggedIn() && empty($_SESSION['user_role'])): ?>
         <a class="header-icon" href="notifications.php" aria-label="Notifications">
           <i class="fa-regular fa-bell"></i>
           <?php if ($notifCount > 0): ?><span class="cart-count" style="margin-left:2px;">(<?php echo $notifCount; ?>)</span><?php endif; ?>
         </a>
       <?php endif; ?>
       <a class="header-icon" href="<?php echo $accountHref; ?>" aria-label="Account">
        <span class="account-orb"><i class="fa-regular fa-user"></i></span>
      </a>
      <?php if (!$headerAuthOnly): ?>
        <a class="header-cart" href="cart.php" aria-label="Cart">
          <i class="fa-solid fa-bag-shopping"></i>
          <span class="cart-count">(<?php echo (int)$cartCount; ?>)</span>
        </a>
        <a class="header-inbox" href="<?php echo isLoggedIn() ? 'messages.php' : 'contact.php'; ?>">
          <i class="fa-regular fa-envelope"></i>
          <span><?php echo isLoggedIn() ? 'Messages' : 'Inbox'; ?></span>
        </a>
      <?php endif; ?>
    </div>
  </div>

  <script>
  (function () {
    var root = document.documentElement;
    var btn = document.getElementById('themeToggle');
    if (!btn) return;
    var icon = btn.querySelector('i');

    function apply(theme) {
      var isLight = theme === 'light';
      root.setAttribute('data-theme', isLight ? 'light' : 'dark');
      if (icon) icon.className = isLight ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
      var label = isLight ? 'Switch to dark mode' : 'Switch to light mode';
      btn.setAttribute('aria-label', label);
      btn.setAttribute('title', label);
    }

    apply(root.getAttribute('data-theme') === 'light' ? 'light' : 'dark');

    // Capture-phase: tumatakbo muna, at pinipigilan ang ibang script na mag-toggle ulit
    document.addEventListener('click', function (e) {
      if (!e.target.closest('#themeToggle')) return;
      e.preventDefault();
      e.stopImmediatePropagation();
      var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
      apply(next);
      try { localStorage.setItem('theme', next); } catch (err) {}
    }, true);
  })();
  </script>
</header>

<?php if ($flashError): ?>
<div class="page-shell" style="padding-top:18px;">
  <div class="alert alert-error"><?php echo htmlspecialchars($flashError); ?></div>
</div>
<?php endif; ?>
<?php if ($flashSuccess): ?>
<div class="page-shell" style="padding-top:18px;">
  <div class="alert alert-success"><?php echo htmlspecialchars($flashSuccess); ?></div>
</div>
<?php endif; ?>

<main id="main-content">