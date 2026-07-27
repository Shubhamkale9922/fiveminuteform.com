<?php
// ============================================================
// Shared Header Template
// ============================================================
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$waNumber = getSetting('whatsapp_number') ?: WHATSAPP_NUMBER;
$waMsg = getSetting('whatsapp_message') ?: 'Hello! I need help with a government form.';
$currentUser = getCurrentUser();
$unreadCount = $currentUser ? getUnreadNotificationCount($currentUser['id']) : 0;

// Determine active page
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= $metaDesc ?? 'fiveminuteform.in — Fill government, private and local forms online in minutes. Expert assistance, secure document upload, fast delivery.' ?>">
  <meta name="keywords" content="government form, online form filling, SSC, UPSC, Railway, Bank form, form submission service">
  <meta name="wa-number" content="<?= htmlspecialchars($waNumber) ?>">
  <title><?= $pageTitle ?? 'fiveminuteform.in — Government Forms Made Easy' ?></title>
  <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar" id="navbar">
  <div class="navbar-inner">
    <!-- Brand -->
    <a href="<?= SITE_URL ?>/index.php" class="navbar-brand">
      <div class="navbar-brand-icon"><i class="fas fa-bolt"></i></div>
      <span><span class="brand-5">5</span><span class="brand-min">Minute</span><span class="brand-form">Form</span></span>
    </a>

    <!-- Navigation Links -->
    <ul class="navbar-nav">
      <li><a href="<?= SITE_URL ?>/index.php" class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>">Home</a></li>
      <li><a href="<?= SITE_URL ?>/forms.php" class="nav-link <?= $currentPage === 'forms' ? 'active' : '' ?>">All Forms</a></li>
      <li><a href="<?= SITE_URL ?>/forms.php?category=government" class="nav-link">Government</a></li>
      <li><a href="<?= SITE_URL ?>/forms.php?category=bank" class="nav-link">Banking</a></li>
      <li><a href="<?= SITE_URL ?>/forms.php?category=railway" class="nav-link">Railway</a></li>
      <li><a href="<?= SITE_URL ?>/forms.php?category=defence" class="nav-link">Defence</a></li>
    </ul>

    <!-- Actions -->
    <div class="navbar-actions">
      <a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode($waMsg) ?>" target="_blank" class="btn btn-whatsapp btn-sm">
        <i class="fab fa-whatsapp"></i> <span class="d-none d-sm-inline">WhatsApp</span>
      </a>
      <?php if ($currentUser): ?>
        <a href="<?= SITE_URL ?>/dashboard.php" class="btn btn-outline btn-sm" style="position:relative">
          <i class="fas fa-user"></i>
          <?php if ($unreadCount > 0): ?>
            <span style="position:absolute;top:-6px;right:-6px;background:#EF4444;color:#fff;border-radius:50%;width:16px;height:16px;font-size:0.65rem;display:flex;align-items:center;justify-content:center;font-weight:700"><?= $unreadCount ?></span>
          <?php endif; ?>
        </a>
      <?php else: ?>
        <a href="<?= SITE_URL ?>/login.php" class="btn btn-primary btn-sm"><i class="fas fa-sign-in-alt"></i> Login</a>
      <?php endif; ?>
      <button class="hamburger" id="hamburger" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</nav>

<!-- Toast Container -->
<div id="toast-container"></div>

<?php
// Show session flash messages
if (!empty($_SESSION['flash'])) {
    foreach ($_SESSION['flash'] as $flash) {
        echo "<script>document.addEventListener('DOMContentLoaded',()=>showToast('" . addslashes($flash['msg']) . "','" . $flash['type'] . "'))</script>";
    }
    unset($_SESSION['flash']);
}
?>
