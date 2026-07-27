<?php
// ============================================================
// fiveminuteform.in — Payment Success & Order Tracking Page
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$orderNumber = sanitize($_GET['order'] ?? '');

$db = getDB();
$stmt = $db->prepare("SELECT o.*, f.title as form_title, f.category, f.thumbnail, s.slot_date, s.slot_time, w.name as worker_name FROM orders o JOIN forms f ON o.form_id = f.id LEFT JOIN slots s ON o.slot_id = s.id LEFT JOIN workers w ON o.worker_id = w.id WHERE o.order_number = ? AND o.user_id = ?");
$stmt->execute([$orderNumber, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) { header('Location: dashboard.php'); exit; }

$pageTitle = 'Order Confirmed — fiveminuteform.in';

// Define timeline steps based on order status
$statuses = ['pending', 'payment_done', 'assigned', 'in_progress', 'submitted', 'completed'];
$currentStatusIdx = array_search($order['order_status'], $statuses);

$timelineSteps = [
    ['payment_done', '💳 Payment Received',      'Your payment has been confirmed'],
    ['assigned',     '👷 Worker Assigned',        'An expert worker has been assigned to your order'],
    ['in_progress',  '⚙️ Form Being Filled',      'Your form is currently being filled'],
    ['submitted',    '📤 Form Submitted',         'Your form has been submitted on the official portal'],
    ['completed',    '✅ Order Completed',         'All done! Your application is complete'],
];
?>
<?php include 'includes/header.php'; ?>

<div style="padding-top:80px"></div>

<section class="section-sm">
  <div class="container-sm">

    <?php if ($order['payment_status'] === 'paid'): ?>
    <!-- Success Banner -->
    <div style="text-align:center;margin-bottom:2rem;padding:2.5rem;background:linear-gradient(135deg,rgba(16,185,129,0.1),rgba(0,212,170,0.05));border:1px solid rgba(16,185,129,0.2);border-radius:var(--radius-xl)">
      <div style="width:72px;height:72px;border-radius:50%;background:var(--color-success);display:flex;align-items:center;justify-content:center;font-size:2rem;margin:0 auto 1rem;animation:float 3s ease infinite">
        ✓
      </div>
      <h1 style="font-size:1.75rem;margin-bottom:0.5rem">Payment <span class="gradient-text">Confirmed!</span></h1>
      <p style="color:var(--color-text-2)">Order <strong style="color:var(--color-text)"><?= htmlspecialchars($order['order_number']) ?></strong> has been placed successfully.</p>
      <p style="color:var(--color-text-2);font-size:0.88rem;margin-top:0.5rem">Our team will start working on your form immediately.</p>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 300px;gap:2rem">
      <!-- Order Timeline -->
      <div>
        <div class="card">
          <h3 style="font-size:1rem;margin-bottom:1.5rem"><i class="fas fa-map-marker-alt" style="color:var(--color-primary)"></i> Order Progress</h3>
          <div class="timeline">
            <?php foreach ($timelineSteps as [$stepStatus, $stepTitle, $stepDesc]):
              $stepIdx  = array_search($stepStatus, $statuses);
              $isDone   = $currentStatusIdx !== false && $currentStatusIdx >= $stepIdx || $order['order_status'] === 'completed';
              $isActive = $order['order_status'] === $stepStatus;
              $class    = $isDone ? 'done' : ($isActive ? 'active' : '');
            ?>
            <div class="timeline-item <?= $class ?>">
              <div class="timeline-dot"></div>
              <div class="timeline-title" style="color:<?= $isDone ? 'var(--color-text)' : 'var(--color-text-3)' ?>"><?= $stepTitle ?></div>
              <div class="timeline-desc"><?= $stepDesc ?></div>
            </div>
            <?php endforeach; ?>
          </div>

          <?php if ($order['order_status'] === 'completed'): ?>
          <div class="alert alert-success mt-2">
            <i class="fas fa-check-circle"></i>
            Your form has been successfully submitted! Share your experience.
          </div>
          <?php endif; ?>
        </div>

        <!-- Upload Documents -->
        <div class="card mt-3">
          <h3 style="font-size:1rem;margin-bottom:0.75rem"><i class="fas fa-cloud-upload-alt" style="color:var(--color-accent)"></i> Upload Documents for This Order</h3>
          <p style="color:var(--color-text-2);font-size:0.85rem;margin-bottom:1rem">Upload your required documents so our team can fill the form accurately.</p>
          <a href="upload-documents.php?order=<?= $order['order_number'] ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-upload"></i> Upload Documents
          </a>
        </div>
      </div>

      <!-- Order Details -->
      <div>
        <div class="card">
          <h3 style="font-size:1rem;margin-bottom:1.25rem">📋 Order Details</h3>

          <div style="display:flex;flex-direction:column;gap:0.85rem">
            <div>
              <div style="font-size:0.72rem;color:var(--color-text-3);margin-bottom:0.2rem">Order Number</div>
              <div style="font-weight:700;font-family:monospace"><?= htmlspecialchars($order['order_number']) ?></div>
            </div>
            <div>
              <div style="font-size:0.72rem;color:var(--color-text-3);margin-bottom:0.2rem">Form</div>
              <div style="font-weight:600;font-size:0.88rem"><?= htmlspecialchars($order['form_title']) ?></div>
            </div>
            <div>
              <div style="font-size:0.72rem;color:var(--color-text-3);margin-bottom:0.2rem">Status</div>
              <span class="status-badge status-<?= $order['order_status'] ?>"><?= getOrderStatusLabel($order['order_status']) ?></span>
            </div>
            <?php if ($order['slot_date']): ?>
            <div>
              <div style="font-size:0.72rem;color:var(--color-text-3);margin-bottom:0.2rem">Slot</div>
              <div style="font-size:0.88rem"><?= formatDate($order['slot_date']) ?> at <?= date('h:i A', strtotime($order['slot_time'])) ?></div>
            </div>
            <?php endif; ?>
            <div>
              <div style="font-size:0.72rem;color:var(--color-text-3);margin-bottom:0.2rem">Priority</div>
              <div style="font-size:0.88rem"><?= $order['priority_days'] ?> day<?= $order['priority_days'] > 1 ? 's' : '' ?></div>
            </div>
            <?php if ($order['worker_name']): ?>
            <div>
              <div style="font-size:0.72rem;color:var(--color-text-3);margin-bottom:0.2rem">Assigned Worker</div>
              <div style="font-size:0.88rem"><?= htmlspecialchars($order['worker_name']) ?></div>
            </div>
            <?php endif; ?>
            <div style="padding-top:0.5rem;border-top:1px solid var(--color-border)">
              <div style="font-size:0.72rem;color:var(--color-text-3);margin-bottom:0.2rem">Amount Paid</div>
              <div style="font-weight:800;font-size:1.1rem;color:var(--color-primary)">₹<?= number_format($order['total_amount'], 2) ?></div>
            </div>
          </div>
        </div>

        <div style="margin-top:1rem;display:flex;flex-direction:column;gap:0.75rem">
          <a href="dashboard.php" class="btn btn-outline w-100">
            <i class="fas fa-th-large"></i> Back to Dashboard
          </a>
          <a href="https://wa.me/<?= getSetting('whatsapp_number') ?: WHATSAPP_NUMBER ?>?text=<?= urlencode("Hello! I have a query about Order #{$order['order_number']}") ?>" 
             target="_blank" class="btn btn-whatsapp w-100">
            <i class="fab fa-whatsapp"></i> WhatsApp Support
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<style>
@media (max-width: 900px) {
  section .container-sm > div[style*="grid-template-columns:1fr 300px"] { grid-template-columns: 1fr !important; }
}
</style>

<?php include 'includes/footer.php'; ?>
