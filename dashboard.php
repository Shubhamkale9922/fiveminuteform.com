<?php
// ============================================================
// fiveminuteform.in — User Dashboard
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$user   = getCurrentUser();
$orders = getUserOrders($_SESSION['user_id']);
$notifications = getUserNotifications($_SESSION['user_id']);

// Mark notifications as read
$db = getDB();
$db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$_SESSION['user_id']]);

// Stats
$totalOrders    = count($orders);
$completedOrders= count(array_filter($orders, fn($o) => $o['order_status'] === 'completed'));
$pendingOrders  = count(array_filter($orders, fn($o) => in_array($o['order_status'], ['pending','payment_done','assigned','in_progress'])));

$pageTitle = 'My Dashboard — fiveminuteform.in';

// Handle logout
if ($_GET['action'] ?? '' === 'logout') {
    logoutUser();
    header('Location: index.php');
    exit;
}
?>
<?php include 'includes/header.php'; ?>

<div style="padding-top:80px"></div>

<div class="container" style="padding-top:2rem;padding-bottom:3rem">
  <!-- Welcome Bar -->
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:2rem">
    <div>
      <div style="display:flex;align-items:center;gap:1rem">
        <?php if (!empty($user['profile_photo'])): ?>
        <img src="<?= SITE_URL . '/' . htmlspecialchars($user['profile_photo']) ?>" style="width:52px;height:52px;border-radius:50%;object-fit:cover;border:2px solid var(--color-primary)">
        <?php else: ?>
        <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--color-primary),var(--color-secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.2rem;flex-shrink:0"><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></div>
        <?php endif; ?>
        <div>
          <h1 style="font-size:1.5rem;margin-bottom:0.25rem">
            Welcome back, <?= htmlspecialchars($user['name'] ?? 'User') ?>!
          </h1>
        </div>
      </div>
      <p style="color:var(--color-text-2);font-size:0.88rem">
        <i class="fas fa-phone" style="color:var(--color-primary);margin-right:0.3rem"></i>+91 <?= htmlspecialchars($user['phone']) ?>
        <?php if ($user['email']): ?>
        · <i class="fas fa-envelope" style="color:var(--color-primary);margin-right:0.3rem"></i><?= htmlspecialchars($user['email']) ?>
        <?php endif; ?>
      </p>
    </div>
    <div style="display:flex;gap:0.75rem;flex-wrap:wrap">
      <a href="forms.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Application</a>
      <a href="complete-profile.php" class="btn btn-outline btn-sm"><i class="fas fa-user-edit"></i> Edit Profile</a>
      <a href="?action=logout" class="btn btn-outline btn-sm" onclick="return confirm('Logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>

  <!-- Stat Cards -->
  <div class="stat-cards">
    <div class="stat-card">
      <div class="stat-card-icon" style="background:rgba(108,99,255,0.15);color:var(--color-primary)">
        <i class="fas fa-file-alt"></i>
      </div>
      <div>
        <div class="stat-card-value"><?= $totalOrders ?></div>
        <div class="stat-card-label">Total Applications</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-card-icon" style="background:rgba(16,185,129,0.15);color:var(--color-success)">
        <i class="fas fa-check-circle"></i>
      </div>
      <div>
        <div class="stat-card-value"><?= $completedOrders ?></div>
        <div class="stat-card-label">Completed</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-card-icon" style="background:rgba(245,158,11,0.15);color:var(--color-warning)">
        <i class="fas fa-clock"></i>
      </div>
      <div>
        <div class="stat-card-value"><?= $pendingOrders ?></div>
        <div class="stat-card-label">In Progress</div>
      </div>
    </div>
    <div class="stat-card" style="cursor:pointer" onclick="window.location='forms.php'">
      <div class="stat-card-icon" style="background:rgba(255,107,53,0.15);color:var(--color-secondary)">
        <i class="fas fa-search"></i>
      </div>
      <div>
        <div class="stat-card-value"><?= getTotalFormsCount() ?>+</div>
        <div class="stat-card-label">Forms Available</div>
      </div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:2rem">
    <a href="forms.php" class="card" style="text-align:center;padding:1.25rem;text-decoration:none">
      <i class="fas fa-file-alt" style="font-size:1.5rem;color:var(--color-primary);display:block;margin-bottom:0.5rem"></i>
      <div style="font-size:0.85rem;font-weight:600">Browse Forms</div>
    </a>
    <a href="upload-documents.php" class="card" style="text-align:center;padding:1.25rem;text-decoration:none">
      <i class="fas fa-cloud-upload-alt" style="font-size:1.5rem;color:var(--color-accent);display:block;margin-bottom:0.5rem"></i>
      <div style="font-size:0.85rem;font-weight:600">Upload Docs</div>
    </a>
    <a href="booking.php" class="card" style="text-align:center;padding:1.25rem;text-decoration:none">
      <i class="fas fa-calendar-check" style="font-size:1.5rem;color:var(--color-secondary);display:block;margin-bottom:0.5rem"></i>
      <div style="font-size:0.85rem;font-weight:600">Book Slot</div>
    </a>
    <a href="track-order.php" class="card" style="text-align:center;padding:1.25rem;text-decoration:none">
      <i class="fas fa-map-marker-alt" style="font-size:1.5rem;color:var(--color-warning);display:block;margin-bottom:0.5rem"></i>
      <div style="font-size:0.85rem;font-weight:600">Track Order</div>
    </a>
  </div>

  <div style="display:grid;grid-template-columns:2fr 1fr;gap:2rem;align-items:start">
    <!-- My Orders -->
    <div>
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
        <h2 style="font-size:1.1rem">📋 My Applications</h2>
        <a href="forms.php" class="btn btn-outline btn-sm">+ New</a>
      </div>

      <?php if (empty($orders)): ?>
      <div class="card" style="text-align:center;padding:3rem">
        <i class="fas fa-file-alt" style="font-size:3rem;color:var(--color-primary);opacity:0.5;display:block;margin-bottom:1rem"></i>
        <h3 style="font-size:1rem;margin-bottom:0.5rem">No applications yet</h3>
        <p style="color:var(--color-text-2);font-size:0.85rem;margin-bottom:1.25rem">Start by searching for a form to fill</p>
        <a href="forms.php" class="btn btn-primary btn-sm">Browse Forms</a>
      </div>
      <?php else: ?>
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>Order</th>
              <th>Form</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $order): ?>
            <tr>
              <td>
                <div style="font-weight:600;font-size:0.85rem"><?= htmlspecialchars($order['order_number']) ?></div>
                <div style="font-size:0.75rem;color:var(--color-text-2)"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
              </td>
              <td>
                <div style="font-size:0.85rem;font-weight:500"><?= htmlspecialchars(substr($order['form_title'], 0, 35)) ?>...</div>
                <span class="badge badge-<?= $order['category'] ?>" style="margin-top:0.25rem"><?= getCategoryLabel($order['category']) ?></span>
              </td>
              <td style="font-weight:700">₹<?= number_format($order['total_amount'], 0) ?></td>
              <td><span class="status-badge status-<?= $order['order_status'] ?>"><?= getOrderStatusLabel($order['order_status']) ?></span></td>
              <td>
                <a href="track-order.php?order=<?= $order['order_number'] ?>" class="btn btn-outline btn-sm">
                  <i class="fas fa-eye"></i>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <!-- Notifications -->
    <div>
      <h2 style="font-size:1.1rem;margin-bottom:1rem">🔔 Notifications</h2>
      <?php if (empty($notifications)): ?>
      <div class="card" style="text-align:center;padding:2rem">
        <i class="fas fa-bell-slash" style="font-size:2rem;color:var(--color-text-3);display:block;margin-bottom:0.75rem"></i>
        <p style="color:var(--color-text-2);font-size:0.85rem">No notifications yet</p>
      </div>
      <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:0.75rem">
        <?php foreach (array_slice($notifications, 0, 5) as $notif): ?>
        <div class="card" style="padding:1rem">
          <div style="font-size:0.85rem;font-weight:600;margin-bottom:0.25rem"><?= htmlspecialchars($notif['title']) ?></div>
          <div style="font-size:0.8rem;color:var(--color-text-2)"><?= htmlspecialchars($notif['message']) ?></div>
          <div style="font-size:0.72rem;color:var(--color-text-3);margin-top:0.4rem"><?= date('d M Y H:i', strtotime($notif['created_at'])) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<style>
@media (max-width: 900px) {
  .container > div[style*="grid-template-columns:2fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php include 'includes/footer.php'; ?>
