<?php
// ============================================================
// fiveminuteform.in — Payment Page (Razorpay)
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();

$orderNumber = sanitize($_GET['order'] ?? '');
if (!$orderNumber) { header('Location: dashboard.php'); exit; }

$db = getDB();
$stmt = $db->prepare("SELECT o.*, f.title as form_title, f.category FROM orders o JOIN forms f ON o.form_id = f.id WHERE o.order_number = ? AND o.user_id = ?");
$stmt->execute([$orderNumber, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) { header('Location: dashboard.php'); exit; }
if ($order['payment_status'] === 'paid') { header('Location: payment-success.php?order=' . $orderNumber); exit; }

$user    = getCurrentUser();
$rzpKey  = getSetting('razorpay_key_id') ?: RAZORPAY_KEY_ID;
$pageTitle = 'Payment — fiveminuteform.in';

// Handle payment success callback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['razorpay_payment_id'])) {
    $paymentId  = sanitize($_POST['razorpay_payment_id']);
    $rOrderId   = sanitize($_POST['razorpay_order_id'] ?? '');
    $signature  = sanitize($_POST['razorpay_signature'] ?? '');

    // Verify Razorpay signature
    $secret = getSetting('razorpay_key_secret') ?: RAZORPAY_KEY_SECRET;
    $expectedSignature = hash_hmac('sha256', $rOrderId . '|' . $paymentId, $secret);
    $verified = hash_equals($expectedSignature, $signature);

    if (!$verified && strpos($rzpKey, 'test') === false && strpos($rzpKey, 'demo') === false && $rzpKey !== RAZORPAY_KEY_ID) {
        // Signature verification failed for production keys
        $error = 'Payment verification failed. Please contact support.';
    } else {
        $stmt2 = $db->prepare("UPDATE orders SET payment_status='paid', payment_id=?, order_status='payment_done', payment_at=NOW() WHERE order_number=? AND user_id=?");
        $stmt2->execute([$paymentId, $orderNumber, $_SESSION['user_id']]);
        sendNotification($_SESSION['user_id'], 'Payment Received! 🎉', 
            "Your payment of ₹{$order['total_amount']} for {$order['form_title']} has been received. Order #{$orderNumber} is now in queue.", 
            'order', $order['id']);
        header('Location: payment-success.php?order=' . $orderNumber);
        exit;
    }
}

// Handle "Mark as Paid" for demo/offline testing
if (($order['payment_status'] ?? 'pending') !== 'paid' && ($_GET['demo_pay'] ?? '') === '1') {
    $demoPayId = 'DEMO_' . strtoupper(substr(md5(uniqid()), 0, 12));
    $stmt2 = $db->prepare("UPDATE orders SET payment_status='paid', payment_id=?, order_status='payment_done', payment_at=NOW() WHERE order_number=?");
    $stmt2->execute([$demoPayId, $orderNumber]);
    sendNotification($_SESSION['user_id'], 'Payment Received! 🎉',
        "Payment confirmed for {$order['form_title']}. Order #{$orderNumber}.", 'order', $order['id']);
    header('Location: payment-success.php?order=' . $orderNumber);
    exit;
}
?>
<?php include 'includes/header.php'; ?>

<div style="padding-top:80px"></div>

<section class="section-sm">
  <div class="container-sm">
    <!-- Progress -->
    <div style="display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:2.5rem">
      <?php foreach ([['✓','Select Form'],['✓','Book Slot'],['3','Pay & Confirm']] as $i => [$num,$label]): ?>
      <div style="display:flex;align-items:center">
        <div style="display:flex;flex-direction:column;align-items:center">
          <div style="width:36px;height:36px;border-radius:50%;background:<?= $i < 2 ? 'linear-gradient(135deg,var(--color-success),#059669)' : 'linear-gradient(135deg,var(--color-primary),var(--color-secondary))' ?>;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;color:#fff">
            <?= $num ?>
          </div>
          <div style="font-size:0.72rem;margin-top:0.3rem;color:<?= $i === 2 ? 'var(--color-primary-l)' : 'var(--color-success)' ?>;white-space:nowrap"><?= $label ?></div>
        </div>
        <?php if ($i < 2): ?>
        <div style="width:80px;height:2px;background:var(--color-success);margin:0 0.5rem;margin-bottom:1.2rem"></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <h1 style="font-size:1.5rem;margin-bottom:2rem">Complete Payment</h1>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:2rem">
      <!-- Payment Methods -->
      <div>
        <div class="card mb-3">
          <h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fas fa-credit-card" style="color:var(--color-primary)"></i> Payment Options</h3>

          <!-- Razorpay Button -->
          <?php if (!str_contains($rzpKey, 'xxxxxxx')): ?>
          <button type="button" onclick="initiateRazorpay()" class="btn btn-primary w-100 btn-lg mb-2">
            <i class="fas fa-lock"></i> Pay ₹<?= number_format($order['total_amount'], 0) ?> Securely
          </button>
          <?php endif; ?>

          <!-- Demo Pay (for testing) -->
          <a href="?order=<?= $orderNumber ?>&demo_pay=1" 
             onclick="return confirm('This will simulate a payment for testing. Continue?')"
             class="btn btn-outline w-100 mb-2">
            <i class="fas fa-vial"></i> Demo Pay (Testing Only)
          </a>

          <!-- WhatsApp Pay -->
          <div style="text-align:center;margin:1rem 0;font-size:0.82rem;color:var(--color-text-2)">— OR —</div>
          <a href="https://wa.me/<?= getSetting('whatsapp_number') ?: WHATSAPP_NUMBER ?>?text=<?= urlencode("I want to pay for Order #{$orderNumber} — Amount: ₹{$order['total_amount']} for {$order['form_title']}") ?>"
             target="_blank" class="btn btn-whatsapp w-100">
            <i class="fab fa-whatsapp"></i> Pay via WhatsApp (Manual)
          </a>

          <div style="margin-top:1.5rem;padding:1rem;background:rgba(59,130,246,0.05);border:1px solid rgba(59,130,246,0.15);border-radius:var(--radius-md)">
            <div style="font-size:0.8rem;color:var(--color-text-2);display:flex;align-items:center;gap:0.5rem;margin-bottom:0.4rem">
              <i class="fas fa-shield-alt" style="color:var(--color-info)"></i>
              <strong>Secure Payment</strong>
            </div>
            <div style="font-size:0.78rem;color:var(--color-text-3)">
              Your payment is protected by Razorpay's 256-bit SSL encryption. We never store your card details.
            </div>
          </div>
        </div>
      </div>

      <!-- Order Summary -->
      <div>
        <div class="card">
          <h3 style="font-size:1rem;margin-bottom:1.25rem">📋 Order Summary</h3>

          <div style="background:var(--color-bg-2);border-radius:var(--radius-md);padding:0.75rem;margin-bottom:1rem">
            <div style="font-size:0.72rem;color:var(--color-text-2);margin-bottom:0.25rem">Order Number</div>
            <div style="font-weight:700;font-size:0.9rem"><?= htmlspecialchars($order['order_number']) ?></div>
          </div>

          <div style="font-size:0.85rem;font-weight:600;margin-bottom:0.75rem">
            <?= htmlspecialchars($order['form_title']) ?>
          </div>

          <div style="display:flex;flex-direction:column;gap:0.6rem;margin-bottom:1.25rem">
            <div style="display:flex;justify-content:space-between;font-size:0.85rem">
              <span style="color:var(--color-text-2)">Official Fee</span>
              <span><?= floatval($order['official_fee']) == 0 ? 'FREE' : '₹' . number_format($order['official_fee'], 0) ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:0.85rem">
              <span style="color:var(--color-text-2)">Service Fee</span>
              <span>₹<?= number_format($order['system_fee'], 0) ?></span>
            </div>
            <div style="height:1px;background:var(--color-border)"></div>
            <div style="display:flex;justify-content:space-between;font-size:1rem;font-weight:700">
              <span>Total</span>
              <span style="color:var(--color-primary)">₹<?= number_format($order['total_amount'], 2) ?></span>
            </div>
          </div>

          <div style="font-size:0.78rem;color:var(--color-text-3);text-align:center">
            <i class="fas fa-info-circle"></i>
            Priority: <?= $order['priority_days'] ?> day<?= $order['priority_days'] > 1 ? 's' : '' ?> delivery
          </div>
        </div>
      </div>
    </div>

    <!-- Payment Form (hidden, submitted after Razorpay) -->
    <form method="POST" id="payment-form" style="display:none">
      <input type="hidden" id="payment-id" name="razorpay_payment_id">
      <input type="hidden" id="payment-order-id" name="razorpay_order_id">
      <input type="hidden" id="payment-signature" name="razorpay_signature">
    </form>
  </div>
</section>

<style>
@media (max-width: 900px) {
  section .container-sm > div[style*="grid-template-columns:1fr 320px"] { grid-template-columns: 1fr !important; }
}
</style>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function initiateRazorpay() {
    initRazorpay({
        key: '<?= htmlspecialchars($rzpKey) ?>',
        amount: <?= floatval($order['total_amount']) * 100 ?>,
        description: '<?= addslashes(substr($order['form_title'], 0, 50)) ?>',
        razorpay_order_id: '',
        user_name: '<?= addslashes($user['name'] ?? '') ?>',
        user_phone: '<?= htmlspecialchars($user['phone']) ?>'
    });
}
</script>

<?php include 'includes/footer.php'; ?>
