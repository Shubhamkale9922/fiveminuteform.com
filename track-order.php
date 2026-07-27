<?php
// ============================================================
// fiveminuteform.in — Track Order Page
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$pageTitle = 'Track Order — fiveminuteform.in';

$orderNumber = sanitize($_GET['order'] ?? '');
$order = null;

if ($orderNumber) {
    $db = getDB();
    $stmt = $db->prepare("SELECT o.*, f.title as form_title, f.category, s.slot_date, s.slot_time, w.name as worker_name, w.phone as worker_phone FROM orders o JOIN forms f ON o.form_id=f.id LEFT JOIN slots s ON o.slot_id=s.id LEFT JOIN workers w ON o.worker_id=w.id WHERE o.order_number=? AND o.user_id=?");
    $stmt->execute([$orderNumber, $_SESSION['user_id']]);
    $order = $stmt->fetch();

    if (!$order) {
        $_SESSION['flash'][] = ['msg' => 'Order not found with number: ' . htmlspecialchars($orderNumber), 'type' => 'error'];
    }
}

$userOrders = getUserOrders($_SESSION['user_id']);
$statuses   = ['pending', 'payment_done', 'assigned', 'in_progress', 'submitted', 'completed'];
?>
<?php include 'includes/header.php'; ?>

<div style="padding-top:80px"></div>

<section class="section-sm">
  <div class="container">
    <h1 style="font-size:1.5rem;margin-bottom:2rem">📦 Track Your Order</h1>

    <!-- Order Search -->
    <div class="card mb-3">
      <form method="GET" style="display:flex;gap:1rem;flex-wrap:wrap">
        <input type="text" name="order" class="form-control" style="flex:1;max-width:360px" 
               placeholder="Enter Order Number (e.g. 5MFABC12345)" 
               value="<?= htmlspecialchars($orderNumber) ?>">
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Track</button>
      </form>
    </div>

    <?php if ($order): ?>
    <!-- Order Status -->
    <div style="display:grid;grid-template-columns:1fr 280px;gap:2rem;margin-bottom:2rem">
      <div class="card">
        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem">
          <div>
            <div style="font-size:0.72rem;color:var(--color-text-3)">Order Number</div>
            <div style="font-weight:700;font-size:1rem;font-family:monospace"><?= htmlspecialchars($order['order_number']) ?></div>
          </div>
          <span class="status-badge status-<?= $order['order_status'] ?>" style="margin-left:auto"><?= getOrderStatusLabel($order['order_status']) ?></span>
        </div>

        <div style="font-size:0.9rem;font-weight:600;margin-bottom:1.5rem;padding:0.75rem;background:var(--color-bg-2);border-radius:var(--radius-sm)">
          <?= htmlspecialchars($order['form_title']) ?>
        </div>

        <!-- Timeline -->
        <div class="timeline">
          <?php
          $timelineSteps = [
            ['payment_done', '💳 Payment Received',   'Your payment has been confirmed and order is in queue'],
            ['assigned',     '👷 Worker Assigned',     'An expert has been assigned to fill your form'],
            ['in_progress',  '⚙️ Form Being Filled',   'Your form is being actively processed'],
            ['submitted',    '📤 Form Submitted',      'Form submitted on the official government portal'],
            ['completed',    '✅ Completed',            'Your application process is complete!'],
          ];
          $currentIdx = array_search($order['order_status'], $statuses);
          foreach ($timelineSteps as [$stepStatus, $stepTitle, $stepDesc]):
            $stepIdx  = array_search($stepStatus, $statuses);
            $isDone   = $order['order_status'] === 'completed' || ($currentIdx >= $stepIdx && $currentIdx > 0);
            $isActive = $order['order_status'] === $stepStatus;
          ?>
          <div class="timeline-item <?= $isDone ? 'done' : ($isActive ? 'active' : '') ?>">
            <div class="timeline-dot"></div>
            <div class="timeline-title" style="color:<?= $isDone ? 'var(--color-text)' : 'var(--color-text-3)' ?>"><?= $stepTitle ?></div>
            <div class="timeline-desc"><?= $stepDesc ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Order Meta -->
      <div>
        <div class="card">
          <h3 style="font-size:0.9rem;margin-bottom:1rem;color:var(--color-text-2)">ORDER DETAILS</h3>
          <div style="display:flex;flex-direction:column;gap:0.9rem;font-size:0.85rem">
            <?php if ($order['slot_date']): ?>
            <div><div style="color:var(--color-text-3);font-size:0.72rem">Slot Booked</div><div style="font-weight:600"><?= formatDate($order['slot_date']) ?> at <?= date('h:i A', strtotime($order['slot_time'])) ?></div></div>
            <?php endif; ?>
            <div><div style="color:var(--color-text-3);font-size:0.72rem">Priority</div><div style="font-weight:600"><?= $order['priority_days'] ?> day delivery</div></div>
            <div><div style="color:var(--color-text-3);font-size:0.72rem">Amount Paid</div><div style="font-weight:700;color:var(--color-primary)">₹<?= number_format($order['total_amount'], 2) ?></div></div>
            <div><div style="color:var(--color-text-3);font-size:0.72rem">Ordered On</div><div style="font-weight:600"><?= formatDate($order['created_at']) ?></div></div>
            <?php if ($order['worker_name']): ?>
            <div><div style="color:var(--color-text-3);font-size:0.72rem">Assigned Worker</div><div style="font-weight:600"><?= htmlspecialchars($order['worker_name']) ?></div></div>
            <?php endif; ?>
          </div>
        </div>

        <a href="https://wa.me/<?= getSetting('whatsapp_number') ?: WHATSAPP_NUMBER ?>?text=<?= urlencode("Hi, I need help with Order #{$order['order_number']}") ?>"
           target="_blank" class="btn btn-whatsapp w-100 mt-2">
          <i class="fab fa-whatsapp"></i> WhatsApp Support
        </a>

        <a href="upload-documents.php?order=<?= $order['order_number'] ?>" class="btn btn-outline w-100 mt-2">
          <i class="fas fa-upload"></i> Upload Documents
        </a>
      </div>
    </div>

    <style>
    @media (max-width: 900px) {
      .container > div[style*="grid-template-columns:1fr 280px"] { grid-template-columns: 1fr !important; }
    }
    </style>
    <?php endif; ?>

    <!-- All Orders List -->
    <?php if (!empty($userOrders)): ?>
    <div class="card">
      <h3 style="font-size:1rem;margin-bottom:1.25rem">All My Orders</h3>
      <div class="table-container" style="border:none;padding:0">
        <table>
          <thead>
            <tr><th>Order #</th><th>Form</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($userOrders as $o): ?>
            <tr>
              <td style="font-family:monospace;font-size:0.8rem;font-weight:600"><?= htmlspecialchars($o['order_number']) ?></td>
              <td style="font-size:0.85rem"><?= htmlspecialchars(substr($o['form_title'], 0, 30)) ?>...</td>
              <td style="font-size:0.8rem;color:var(--color-text-2)"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
              <td style="font-weight:600">₹<?= number_format($o['total_amount'], 0) ?></td>
              <td><span class="status-badge status-<?= $o['order_status'] ?>"><?= getOrderStatusLabel($o['order_status']) ?></span></td>
              <td><a href="track-order.php?order=<?= $o['order_number'] ?>" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i></a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
