<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireWorker();

$db = getDB();
$workerId = $_SESSION['worker_id'];

// Get worker info
$stmt = $db->prepare("SELECT * FROM workers WHERE id = ?");
$stmt->execute([$workerId]);
$worker = $stmt->fetch();
if (!$worker) { logoutWorker(); header('Location: login.php'); exit; }

// Get assigned orders
$stmt = $db->prepare("SELECT o.*, f.title as form_title, f.category, u.name as user_name, u.phone as user_phone FROM orders o JOIN forms f ON o.form_id=f.id JOIN users u ON o.user_id=u.id WHERE o.worker_id = ? ORDER BY o.created_at DESC");
$stmt->execute([$workerId]);
$myOrders = $stmt->fetchAll();

// Stats
$totalAssigned = count($myOrders);
$inProgress = count(array_filter($myOrders, fn($o) => $o['order_status'] === 'in_progress'));
$completed = count(array_filter($myOrders, fn($o) => $o['order_status'] === 'completed'));
$pendingAction = count(array_filter($myOrders, fn($o) => in_array($o['order_status'], ['assigned', 'payment_done'])));

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = intval($_POST['order_id'] ?? 0);
    $newStatus = sanitize($_POST['new_status'] ?? '');
    $allowed = ['in_progress', 'submitted', 'completed'];
    $validOrder = false;
    foreach ($myOrders as $mo) {
        if ($mo['id'] === $orderId) { $validOrder = true; break; }
    }
    if ($orderId && $validOrder && in_array($newStatus, $allowed)) {
        $db->prepare("UPDATE orders SET order_status = ? WHERE id = ?")->execute([$newStatus, $orderId]);
        $orderSt = $db->prepare("SELECT user_id, order_number FROM orders WHERE id = ?");
        $orderSt->execute([$orderId]);
        $orderData = $orderSt->fetch();
        if ($orderData) {
            sendNotification($orderData['user_id'], "Order Status Update",
                "Your order {$orderData['order_number']} is now: " . getOrderStatusLabel($newStatus),
                'order', $orderId);
        }
        if ($newStatus === 'submitted' || $newStatus === 'completed') {
            $submissionNumber = strtoupper(substr(md5(uniqid()), 0, 10));
            $db->prepare("INSERT INTO worker_submissions (order_id, worker_id, submission_number, notes) VALUES (?, ?, ?, ?)")
               ->execute([$orderId, $workerId, $submissionNumber, 'Status updated to: ' . $newStatus]);
        }
        if ($newStatus === 'completed') {
            $db->prepare("UPDATE workers SET completed_orders = completed_orders + 1 WHERE id = ?")->execute([$workerId]);
        }
        $_SESSION['flash'][] = ['msg' => 'Order status updated to ' . getOrderStatusLabel($newStatus), 'type' => 'success'];
    }
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Worker Dashboard — fiveminuteform.in';

if ($_GET['action'] === 'logout') {
    logoutWorker();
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
  <style>
    .admin-sidebar { border-right-color: rgba(20,184,166,0.3); }
    .admin-sidebar-brand .navbar-brand-icon { background: linear-gradient(135deg,#14B8A6,#0D9488) !important; }
    .admin-nav-link.active { color: #14B8A6 !important; border-left-color: #14B8A6 !important; }
  </style>
</head>
<body>
<div class="admin-layout">
  <aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
      <a href="dashboard.php" class="navbar-brand" style="display:inline-flex;gap:0.5rem;font-family:var(--font-display);font-weight:800;font-size:1.1rem">
        <div class="navbar-brand-icon" style="width:34px;height:34px;font-size:0.9rem"><i class="fas fa-bolt"></i></div>
        <span><span class="brand-5">5</span><span class="brand-min">Minute</span><span class="brand-form">Form</span></span>
      </a>
      <div style="font-size:0.7rem;color:var(--color-text-3);margin-top:0.2rem">Worker Panel</div>
    </div>
    <nav class="admin-nav">
      <a href="dashboard.php" class="admin-nav-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
      <hr style="border-color:var(--color-border);margin:1rem 0">
      <a href="<?= SITE_URL ?>/index.php" class="admin-nav-link" style="color:var(--color-text-3)"><i class="fas fa-globe"></i> View Site</a>
      <a href="?action=logout" class="admin-nav-link" style="color:var(--color-error)"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
  </aside>
  <main class="admin-main">
    <div class="admin-topbar">
      <h2>Worker Dashboard</h2>
      <div style="display:flex;align-items:center;gap:1rem;font-size:0.85rem">
        <span style="color:var(--color-text-2)">👤 <?= htmlspecialchars($worker['name']) ?></span>
        <a href="?action=logout" class="btn btn-outline btn-sm"><i class="fas fa-sign-out-alt"></i></a>
      </div>
    </div>
    <div class="admin-content">
      <div class="stat-cards">
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(59,130,246,0.15);color:var(--color-info)"><i class="fas fa-tasks"></i></div>
          <div><div class="stat-card-value"><?= $totalAssigned ?></div><div class="stat-card-label">Assigned</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(245,158,11,0.15);color:var(--color-warning)"><i class="fas fa-clock"></i></div>
          <div><div class="stat-card-value"><?= $pendingAction ?></div><div class="stat-card-label">Pending Action</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(108,99,255,0.15);color:var(--color-primary)"><i class="fas fa-spinner"></i></div>
          <div><div class="stat-card-value"><?= $inProgress ?></div><div class="stat-card-label">In Progress</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:rgba(16,185,129,0.15);color:var(--color-success)"><i class="fas fa-check-circle"></i></div>
          <div><div class="stat-card-value"><?= $completed ?></div><div class="stat-card-label">Completed</div></div>
        </div>
      </div>

      <div class="card" style="margin-top:2rem">
        <h3 style="font-size:1rem;margin-bottom:1.25rem">My Assigned Orders</h3>
        <?php if (empty($myOrders)): ?>
        <p style="color:var(--color-text-2);text-align:center;padding:2rem">No orders assigned to you yet.</p>
        <?php else: ?>
        <div class="table-container" style="border:none;padding:0">
          <table>
            <thead><tr><th>Order #</th><th>Form</th><th>User</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($myOrders as $o): ?>
              <tr>
                <td style="font-family:monospace;font-size:0.8rem;font-weight:600"><?= htmlspecialchars($o['order_number']) ?></td>
                <td style="font-size:0.85rem"><?= htmlspecialchars(substr($o['form_title'], 0, 30)) ?>..</td>
                <td style="font-size:0.85rem"><?= htmlspecialchars($o['user_name'] ?? '') ?><br><small style="color:var(--color-text-3)"><?= htmlspecialchars($o['user_phone'] ?? '') ?></small></td>
                <td style="font-weight:600">₹<?= number_format($o['total_amount'], 0) ?></td>
                <td><span class="status-badge status-<?= $o['order_status'] ?>"><?= getOrderStatusLabel($o['order_status']) ?></span></td>
                <td>
                  <?php if (in_array($o['order_status'], ['assigned', 'payment_done'])): ?>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <input type="hidden" name="new_status" value="in_progress">
                    <button type="submit" name="update_status" class="btn btn-primary btn-sm">Start Work</button>
                  </form>
                  <?php endif; ?>
                  <?php if ($o['order_status'] === 'in_progress'): ?>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <input type="hidden" name="new_status" value="submitted">
                    <button type="submit" name="update_status" class="btn btn-warning btn-sm" style="background:var(--color-warning);color:#fff">Mark Submitted</button>
                  </form>
                  <?php endif; ?>
                  <?php if ($o['order_status'] === 'submitted'): ?>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <input type="hidden" name="new_status" value="completed">
                    <button type="submit" name="update_status" class="btn btn-success btn-sm" style="background:var(--color-success);color:#fff" onclick="return confirm('Mark as completed?')">Complete</button>
                  </form>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
