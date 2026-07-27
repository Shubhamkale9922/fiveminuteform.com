<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$stats = getAdminStats();

// Recent orders
$recentOrders = $db->query("SELECT o.*, f.title as form_title, u.name as user_name FROM orders o JOIN forms f ON o.form_id=f.id JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll();

$pageTitle = 'Admin Dashboard — fiveminuteform.in';

if ($_GET['action'] === 'logout') {
    logoutAdmin();
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <h2>Dashboard</h2>
      <div style="display:flex;align-items:center;gap:1rem;font-size:0.85rem">
        <span style="color:var(--color-text-2)"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></span>
        <a href="?action=logout" class="btn btn-outline btn-sm" onclick="return confirm('Logout?')"><i class="fas fa-sign-out-alt"></i></a>
      </div>
    </div>

    <div class="admin-content">
      <div class="stat-cards">
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(108,99,255,0.15);color:var(--color-primary)"><i class="fas fa-file-alt"></i></div>
          <div><div class="stat-card-value"><?= $stats['total_forms'] ?></div><div class="stat-card-label">Active Forms</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(16,185,129,0.15);color:var(--color-success)"><i class="fas fa-users"></i></div>
          <div><div class="stat-card-value"><?= $stats['total_users'] ?></div><div class="stat-card-label">Users</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(245,158,11,0.15);color:var(--color-warning)"><i class="fas fa-shopping-cart"></i></div>
          <div><div class="stat-card-value"><?= $stats['total_orders'] ?></div><div class="stat-card-label">Total Orders</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(255,107,53,0.15);color:var(--color-secondary)"><i class="fas fa-rupee-sign"></i></div>
          <div><div class="stat-card-value">₹<?= number_format($stats['total_revenue'], 0) ?></div><div class="stat-card-label">Revenue</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(239,68,68,0.15);color:var(--color-error)"><i class="fas fa-clock"></i></div>
          <div><div class="stat-card-value"><?= $stats['pending_orders'] ?></div><div class="stat-card-label">Pending Orders</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(59,130,246,0.15);color:var(--color-info)"><i class="fas fa-hard-hat"></i></div>
          <div><div class="stat-card-value"><?= $stats['total_workers'] ?></div><div class="stat-card-label">Workers</div></div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;margin-top:2rem">
        <div class="card">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
            <h3 style="font-size:1rem">Recent Orders</h3>
            <a href="orders.php" class="btn btn-outline btn-sm">View All</a>
          </div>
          <?php if (empty($recentOrders)): ?>
          <p style="color:var(--color-text-2);text-align:center;padding:1rem">No orders yet</p>
          <?php else: ?>
          <div class="table-container" style="border:none;padding:0">
            <table>
              <thead><tr><th>Order #</th><th>Form</th><th>User</th><th>Amount</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($recentOrders as $o): ?>
                <tr>
                  <td style="font-family:monospace;font-size:0.8rem"><?= htmlspecialchars($o['order_number']) ?></td>
                  <td style="font-size:0.85rem"><?= htmlspecialchars(substr($o['form_title'], 0, 25)) ?>..</td>
                  <td style="font-size:0.85rem"><?= htmlspecialchars($o['user_name'] ?? 'N/A') ?></td>
                  <td style="font-weight:600">₹<?= number_format($o['total_amount'], 0) ?></td>
                  <td><span class="status-badge status-<?= $o['order_status'] ?>"><?= getOrderStatusLabel($o['order_status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>

        <div class="card">
          <h3 style="font-size:1rem;margin-bottom:1rem">Quick Actions</h3>
          <div style="display:flex;flex-direction:column;gap:0.75rem">
            <a href="forms.php" class="btn btn-outline w-100" style="justify-content:start;gap:0.5rem"><i class="fas fa-plus" style="color:var(--color-primary)"></i> Add New Form</a>
            <a href="orders.php" class="btn btn-outline w-100" style="justify-content:start;gap:0.5rem"><i class="fas fa-eye" style="color:var(--color-warning)"></i> View Pending Orders</a>
            <a href="workers.php" class="btn btn-outline w-100" style="justify-content:start;gap:0.5rem"><i class="fas fa-user-plus" style="color:var(--color-success)"></i> Manage Workers</a>
            <a href="settings.php" class="btn btn-outline w-100" style="justify-content:start;gap:0.5rem"><i class="fas fa-cog" style="color:var(--color-info)"></i> Site Settings</a>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
