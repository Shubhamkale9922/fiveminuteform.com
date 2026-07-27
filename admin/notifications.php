<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$success = $error = '';

// Handle send notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send'])) {
    $userId   = intval($_POST['user_id'] ?? 0);
    $title    = sanitize($_POST['title'] ?? '');
    $message  = sanitize($_POST['message'] ?? '');
    $type     = sanitize($_POST['type'] ?? 'general');
    if (!$title || !$message) {
        $error = 'Title and message are required.';
    } elseif ($userId <= 0) {
        $error = 'Please select a user.';
    } else {
        sendNotification($userId, $title, $message, $type);
        $_SESSION['flash'][] = ['msg' => 'Notification sent to user.', 'type' => 'success'];
        header('Location: notifications.php');
        exit;
    }
}

// Handle send to all
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_all'])) {
    $title    = sanitize($_POST['title'] ?? '');
    $message  = sanitize($_POST['message'] ?? '');
    $type     = sanitize($_POST['type'] ?? 'general');
    if (!$title || !$message) {
        $error = 'Title and message are required.';
    } else {
        $users = $db->query("SELECT id FROM users WHERE is_active = 1")->fetchAll();
        foreach ($users as $u) {
            sendNotification($u['id'], $title, $message, $type);
        }
        $_SESSION['flash'][] = ['msg' => 'Notification sent to ' . count($users) . ' users.', 'type' => 'success'];
        header('Location: notifications.php');
        exit;
    }
}

// Get recent notifications
$recentNotifs = $db->query("SELECT n.*, u.name as user_name, u.phone FROM notifications n LEFT JOIN users u ON n.user_id = u.id ORDER BY n.created_at DESC LIMIT 50")->fetchAll();
$users = $db->query("SELECT id, name, phone FROM users WHERE is_active = 1 ORDER BY name ASC")->fetchAll();

$pageTitle = 'Notifications — Admin';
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
      <h2>Notifications</h2>
    </div>
    <div class="admin-content">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start">
        <!-- Send to Specific User -->
        <div class="card">
          <h3 style="font-size:1rem;margin-bottom:1.25rem">Send to Specific User</h3>
          <?php if ($error): ?>
          <div class="alert alert-error"><?= $error ?></div>
          <?php endif; ?>
          <form method="POST">
            <div class="form-group">
              <label class="form-label">User</label>
              <select name="user_id" class="form-control" required>
                <option value="">-- Select User --</option>
                <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name'] ?: 'User') ?> (<?= htmlspecialchars($u['phone']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Title</label>
              <input type="text" name="title" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Message</label>
              <textarea name="message" class="form-control" rows="3" required></textarea>
            </div>
            <div class="form-group">
              <label class="form-label">Type</label>
              <select name="type" class="form-control">
                <option value="general">General</option>
                <option value="order">Order</option>
                <option value="form">Form</option>
                <option value="alert">Alert</option>
              </select>
            </div>
            <button type="submit" name="send" class="btn btn-primary w-100"><i class="fas fa-paper-plane"></i> Send Notification</button>
          </form>
        </div>

        <!-- Send to All Users -->
        <div>
          <div class="card" style="margin-bottom:1rem">
            <h3 style="font-size:1rem;margin-bottom:1.25rem">Broadcast to All Users</h3>
            <form method="POST">
              <div class="form-group">
                <label class="form-label">Title</label>
                <input type="text" name="title" class="form-control" required>
              </div>
              <div class="form-group">
                <label class="form-label">Message</label>
                <textarea name="message" class="form-control" rows="3" required></textarea>
              </div>
              <div class="form-group">
                <label class="form-label">Type</label>
                <select name="type" class="form-control">
                  <option value="general">General</option>
                  <option value="alert">Alert</option>
                  <option value="form">Form Update</option>
                </select>
              </div>
              <button type="submit" name="send_all" class="btn btn-warning w-100" style="background:var(--color-secondary);color:#fff" onclick="return confirm('Send notification to ALL active users?')"><i class="fas fa-broadcast-tower"></i> Broadcast to All</button>
            </form>
          </div>
        </div>
      </div>

      <!-- Recent Notifications -->
      <div class="card" style="margin-top:1.5rem">
        <h3 style="font-size:1rem;margin-bottom:1.25rem">Recent Notifications</h3>
        <div class="table-container" style="border:none;padding:0">
          <table>
            <thead><tr><th>User</th><th>Title</th><th>Message</th><th>Type</th><th>Read</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($recentNotifs as $n): ?>
              <tr>
                <td style="font-size:0.85rem"><?= htmlspecialchars($n['user_name'] ?? 'All Users') ?><br><small style="color:var(--color-text-3)"><?= htmlspecialchars($n['phone'] ?? '') ?></small></td>
                <td style="font-weight:600;font-size:0.85rem"><?= htmlspecialchars($n['title']) ?></td>
                <td style="font-size:0.82rem;color:var(--color-text-2);max-width:250px"><?= htmlspecialchars(substr($n['message'], 0, 80)) ?>...</td>
                <td><span class="badge" style="background:rgba(108,99,255,0.15);color:var(--color-primary)"><?= $n['type'] ?></span></td>
                <td><?= $n['is_read'] ? '<span style="color:var(--color-success)">✓</span>' : '<span style="color:var(--color-text-3)">—</span>' ?></td>
                <td style="font-size:0.8rem;color:var(--color-text-2)"><?= date('d M Y H:i', strtotime($n['created_at'])) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($recentNotifs)): ?>
              <tr><td colspan="6" style="text-align:center;color:var(--color-text-2)">No notifications sent yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
