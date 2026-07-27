<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$statusFilter = $_GET['status'] ?? '';

// Handle assign worker
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_worker') {
    $orderId = intval($_POST['order_id'] ?? 0);
    $workerId = intval($_POST['worker_id'] ?? 0);
    if ($orderId && $workerId) {
        $db->prepare("UPDATE orders SET worker_id = ?, order_status = 'assigned' WHERE id = ? AND order_status = 'payment_done'")->execute([$workerId, $orderId]);
        $db->prepare("UPDATE workers SET completed_orders = completed_orders + 1 WHERE id = ?")->execute([$workerId]);
        $_SESSION['flash'][] = ['msg' => 'Worker assigned successfully.', 'type' => 'success'];
    }
    header('Location: orders.php');
    exit;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $orderId = intval($_POST['order_id'] ?? 0);
    $newStatus = sanitize($_POST['order_status'] ?? '');
    $allowed = ['pending', 'payment_done', 'assigned', 'in_progress', 'submitted', 'completed', 'cancelled'];
    if ($orderId && in_array($newStatus, $allowed)) {
        $db->prepare("UPDATE orders SET order_status = ? WHERE id = ?")->execute([$newStatus, $orderId]);
        $orderSt = $db->prepare("SELECT user_id, order_number FROM orders WHERE id = ?");
        $orderSt->execute([$orderId]);
        $orderData = $orderSt->fetch();
        if ($orderData) {
            sendNotification($orderData['user_id'], "Order Status Updated",
                "Your order {$orderData['order_number']} status is now: " . getOrderStatusLabel($newStatus),
                'order', $orderId);
        }
        $_SESSION['flash'][] = ['msg' => 'Order status updated.', 'type' => 'success'];
    }
    header('Location: orders.php');
    exit;
}

$sql = "SELECT o.*, f.title as form_title, f.category, u.name as user_name, u.phone as user_phone, w.name as worker_name FROM orders o JOIN forms f ON o.form_id=f.id JOIN users u ON o.user_id=u.id LEFT JOIN workers w ON o.worker_id=w.id";
$params = [];
if ($statusFilter && $statusFilter !== 'all') {
    $sql .= " WHERE o.order_status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY o.created_at DESC";
$orders = $db->prepare($sql);
$orders->execute($params);
$orders = $orders->fetchAll();

$workers = $db->query("SELECT * FROM workers WHERE is_active = 1")->fetchAll();
$pageTitle = 'Manage Orders — Admin';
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
      <h2>Orders</h2>
      <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
        <?php foreach (['all','pending','payment_done','assigned','in_progress','submitted','completed','cancelled'] as $s): ?>
        <a href="?status=<?= $s ?>" class="btn btn-sm <?= ($statusFilter === $s || (!$statusFilter && $s === 'all')) ? 'btn-primary' : 'btn-outline' ?>"><?= getOrderStatusLabel($s) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="admin-content">
      <div class="card">
        <div class="table-container" style="border:none;padding:0">
          <table>
            <thead>
              <tr><th>Order #</th><th>User</th><th>Form</th><th>Amount</th><th>Worker</th><th>Status</th><th>Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $o): ?>
              <tr>
                <td style="font-family:monospace;font-size:0.8rem;font-weight:600"><?= htmlspecialchars($o['order_number']) ?></td>
                <td style="font-size:0.85rem"><?= htmlspecialchars($o['user_name'] ?? '') ?><br><small style="color:var(--color-text-3)"><?= htmlspecialchars($o['user_phone'] ?? '') ?></small></td>
                <td style="font-size:0.85rem"><?= htmlspecialchars(substr($o['form_title'], 0, 30)) ?>..</td>
                <td style="font-weight:600">₹<?= number_format($o['total_amount'], 0) ?></td>
                <td style="font-size:0.85rem"><?= htmlspecialchars($o['worker_name'] ?? '-') ?></td>
                <td><span class="status-badge status-<?= $o['order_status'] ?>"><?= getOrderStatusLabel($o['order_status']) ?></span></td>
                <td style="font-size:0.8rem;color:var(--color-text-2)"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                <td>
                  <button class="btn btn-outline btn-sm" onclick="openOrderModal(<?= $o['id'] ?>, '<?= $o['order_status'] ?>', <?= $o['worker_id'] ?? 0 ?>)"><i class="fas fa-edit"></i></button>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($orders)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--color-text-2)">No orders found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Order Action Modal -->
<div class="modal-overlay" id="order-modal">
  <div class="modal" style="max-width:500px">
    <div class="modal-header">
      <h3>Update Order</h3>
      <button class="modal-close" onclick="document.getElementById('order-modal').classList.remove('open')">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="order_id" id="modal-order-id">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Order Status</label>
          <select name="order_status" class="form-control" id="modal-order-status">
            <?php foreach (['pending','payment_done','assigned','in_progress','submitted','completed','cancelled'] as $s): ?>
            <option value="<?= $s ?>"><?= getOrderStatusLabel($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Assign Worker</label>
          <select name="worker_id" class="form-control" id="modal-worker-id">
            <option value="">-- No worker --</option>
            <?php foreach ($workers as $w): ?>
            <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (<?= htmlspecialchars($w['phone']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('order-modal').classList.remove('open')">Cancel</button>
        <button type="submit" name="action" value="update_status" class="btn btn-primary"><i class="fas fa-check"></i> Update Status</button>
        <button type="submit" name="action" value="assign_worker" class="btn btn-success" style="background:var(--color-success)"><i class="fas fa-user-check"></i> Assign Worker</button>
      </div>
    </form>
  </div>
</div>

<script>
function openOrderModal(id, status, workerId) {
    document.getElementById('modal-order-id').value = id;
    document.getElementById('modal-order-status').value = status;
    document.getElementById('modal-worker-id').value = workerId;
    document.getElementById('order-modal').classList.add('open');
}
</script>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
