<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="admin-sidebar">
  <div class="admin-sidebar-brand">
    <a href="index.php" class="navbar-brand" style="display:inline-flex;gap:0.5rem;font-family:var(--font-display);font-weight:800;font-size:1.1rem">
      <div class="navbar-brand-icon" style="width:34px;height:34px;font-size:0.9rem"><i class="fas fa-bolt"></i></div>
      <span><span class="brand-5">5</span><span class="brand-min">Minute</span><span class="brand-form">Form</span></span>
    </a>
    <div style="font-size:0.7rem;color:var(--color-text-3);margin-top:0.2rem">Admin Panel</div>
  </div>
  <nav class="admin-nav">
    <a href="index.php" class="admin-nav-link <?= $currentPage === 'index' ? 'active' : '' ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="forms.php" class="admin-nav-link <?= $currentPage === 'forms' ? 'active' : '' ?>"><i class="fas fa-file-alt"></i> Forms</a>
    <a href="orders.php" class="admin-nav-link <?= $currentPage === 'orders' ? 'active' : '' ?>"><i class="fas fa-shopping-cart"></i> Orders</a>
    <a href="workers.php" class="admin-nav-link <?= $currentPage === 'workers' ? 'active' : '' ?>"><i class="fas fa-hard-hat"></i> Workers</a>
    <a href="slots.php" class="admin-nav-link <?= $currentPage === 'slots' ? 'active' : '' ?>"><i class="fas fa-calendar-alt"></i> Slots</a>
    <a href="documents.php" class="admin-nav-link <?= $currentPage === 'documents' ? 'active' : '' ?>"><i class="fas fa-file"></i> Documents</a>
    <a href="notifications.php" class="admin-nav-link <?= $currentPage === 'notifications' ? 'active' : '' ?>"><i class="fas fa-bell"></i> Notifications</a>
    <a href="settings.php" class="admin-nav-link <?= $currentPage === 'settings' ? 'active' : '' ?>"><i class="fas fa-cog"></i> Settings</a>
    <hr style="border-color:var(--color-border);margin:1rem 0">
    <a href="<?= SITE_URL ?>/index.php" class="admin-nav-link" style="color:var(--color-text-3)"><i class="fas fa-globe"></i> View Site</a>
    <a href="?action=logout" class="admin-nav-link" style="color:var(--color-error)"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </nav>
</aside>
