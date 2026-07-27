<?php
// ============================================================
// fiveminuteform.in — Booking & Slot Selection Page
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();

$formId = intval($_GET['form'] ?? 0);
if (!$formId) { header('Location: forms.php'); exit; }

$form = getFormById($formId);
if (!$form) { header('Location: forms.php'); exit; }

$user  = getCurrentUser();
$db    = getDB();
$error = '';

// Load available slots (next 14 days)
$slots = $db->query("SELECT * FROM slots WHERE slot_date >= CURDATE() AND slot_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY) AND is_available = 1 ORDER BY slot_date, slot_time")->fetchAll();

// Group slots by date
$slotsByDate = [];
foreach ($slots as $slot) {
    $slotsByDate[$slot['slot_date']][] = $slot;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slotId      = intval($_POST['slot_id'] ?? 0);
    $priorityDays= intval($_POST['priority_days'] ?? 5);
    $userNotes   = sanitize($_POST['notes'] ?? '');

    if (!$slotId) { $error = 'Please select a time slot.'; }
    else {
        // Check slot availability
        $slotCheck = $db->prepare("SELECT * FROM slots WHERE id = ? AND booked_count < max_capacity AND is_available = 1");
        $slotCheck->execute([$slotId]);
        $selectedSlot = $slotCheck->fetch();

        if (!$selectedSlot) {
            $error = 'Selected slot is full or unavailable. Please choose another.';
        } else {
            $officialFee = floatval($form['official_fee']);
            $systemFee   = floatval($form['system_fee']);
            $urgencyFee  = $priorityDays <= 1 ? 200 : ($priorityDays <= 2 ? 100 : 0);
            $total       = $officialFee + $systemFee + $urgencyFee;

            // Create order
            $orderNumber = generateOrderNumber();
            $stmt = $db->prepare("INSERT INTO orders (order_number, user_id, form_id, slot_id, priority_days, official_fee, system_fee, total_amount, user_notes) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$orderNumber, $_SESSION['user_id'], $formId, $slotId, $priorityDays, $officialFee, $systemFee + $urgencyFee, $total, $userNotes]);
            $orderId = $db->lastInsertId();

            // Update slot booked count
            $db->prepare("UPDATE slots SET booked_count = booked_count + 1 WHERE id = ?")->execute([$slotId]);

            header('Location: payment.php?order=' . $orderNumber);
            exit;
        }
    }
}

$pageTitle = 'Book Slot — fiveminuteform.in';
$totalFee  = floatval($form['official_fee']) + floatval($form['system_fee']);
?>
<?php include 'includes/header.php'; ?>

<div style="padding-top:80px"></div>

<section class="section-sm">
  <div class="container-sm">
    <!-- Progress Steps -->
    <div style="display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:2.5rem">
      <?php foreach ([['1','Select Form'],['2','Book Slot'],['3','Pay & Confirm']] as $i => [$num,$label]): ?>
      <div style="display:flex;align-items:center">
        <div style="display:flex;flex-direction:column;align-items:center">
          <div style="width:36px;height:36px;border-radius:50%;background:<?= $i < 1 ? 'linear-gradient(135deg,var(--color-primary),var(--color-secondary))' : ($i === 1 ? 'linear-gradient(135deg,var(--color-primary),var(--color-secondary))' : 'var(--color-bg-card)') ?>;border:2px solid <?= $i < 2 ? 'var(--color-primary)' : 'var(--color-border)' ?>;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;color:#fff">
            <?= $i < 1 ? '<i class="fas fa-check"></i>' : $num ?>
          </div>
          <div style="font-size:0.72rem;margin-top:0.3rem;color:<?= $i <= 1 ? 'var(--color-primary-l)' : 'var(--color-text-3)' ?>;white-space:nowrap"><?= $label ?></div>
        </div>
        <?php if ($i < 2): ?>
        <div style="width:80px;height:2px;background:<?= $i < 1 ? 'var(--color-primary)' : 'var(--color-border)' ?>;margin:0 0.5rem;margin-bottom:1.2rem"></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <h1 style="font-size:1.5rem;margin-bottom:0.4rem">Book Your Slot</h1>
    <p style="color:var(--color-text-2);margin-bottom:2rem;font-size:0.9rem">
      Booking for: <strong><?= htmlspecialchars($form['title']) ?></strong>
    </p>

    <?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="booking-form">
      <input type="hidden" name="slot_id" id="selected-slot-id" value="">
      <input type="hidden" name="priority_days" id="priority-days" value="5">
      <input type="hidden" id="official-fee" value="<?= $form['official_fee'] ?>">
      <input type="hidden" id="system-fee" value="<?= $form['system_fee'] ?>">
      <input type="hidden" id="total-amount-hidden" name="total_amount" value="<?= $totalFee ?>">

      <div style="display:grid;grid-template-columns:1fr 300px;gap:2rem;align-items:start">
        <!-- Left -->
        <div>
          <!-- Priority Selection -->
          <div class="card mb-3">
            <h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fas fa-bolt" style="color:var(--color-secondary)"></i> Select Priority</h3>
            <div class="priority-grid">
              <div class="priority-option" data-days="1" onclick="this.closest('form').querySelector('#priority-days').value=1;document.querySelectorAll('.priority-option').forEach(o=>o.classList.remove('selected'));this.classList.add('selected');updateOrderTotal()">
                <div class="priority-days">Same Day</div>
                <div class="priority-label">Express</div>
                <div class="priority-extra">+₹200</div>
              </div>
              <div class="priority-option" data-days="2" onclick="this.closest('form').querySelector('#priority-days').value=2;document.querySelectorAll('.priority-option').forEach(o=>o.classList.remove('selected'));this.classList.add('selected');updateOrderTotal()">
                <div class="priority-days">2 Days</div>
                <div class="priority-label">Fast</div>
                <div class="priority-extra">+₹100</div>
              </div>
              <div class="priority-option selected" data-days="5" onclick="this.closest('form').querySelector('#priority-days').value=5;document.querySelectorAll('.priority-option').forEach(o=>o.classList.remove('selected'));this.classList.add('selected');updateOrderTotal()">
                <div class="priority-days">5 Days</div>
                <div class="priority-label">Standard</div>
                <div class="priority-extra" style="color:var(--color-success)">No extra fee</div>
              </div>
            </div>
          </div>

          <!-- Slot Selection -->
          <div class="card mb-3">
            <h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fas fa-calendar-check" style="color:var(--color-primary)"></i> Select Time Slot</h3>
            <?php if (empty($slotsByDate)): ?>
            <div style="text-align:center;padding:2rem;color:var(--color-text-2)">
              <i class="fas fa-calendar-times" style="font-size:2rem;display:block;margin-bottom:0.75rem;color:var(--color-error)"></i>
              No slots available right now. Please contact us on WhatsApp.
            </div>
            <?php else: ?>
            <?php foreach ($slotsByDate as $date => $daySlots): ?>
            <div style="margin-bottom:1.5rem">
              <div style="font-size:0.8rem;font-weight:700;color:var(--color-text-2);text-transform:uppercase;letter-spacing:0.06em;margin-bottom:0.6rem">
                <?= date('l, d M Y', strtotime($date)) ?>
              </div>
              <div class="slots-grid">
                <?php foreach ($daySlots as $slot):
                  $isFull = $slot['booked_count'] >= $slot['max_capacity'];
                  $avail  = $slot['max_capacity'] - $slot['booked_count'];
                ?>
                <div class="slot-card <?= $isFull ? 'slot-full' : '' ?>" 
                     data-slot-id="<?= $slot['id'] ?>"
                     <?php if (!$isFull): ?>
                     onclick="document.getElementById('selected-slot-id').value='<?= $slot['id'] ?>';document.querySelectorAll('.slot-card').forEach(c=>c.classList.remove('selected'));this.classList.add('selected')"
                     <?php endif; ?>>
                  <div class="slot-time"><?= date('h:i A', strtotime($slot['slot_time'])) ?></div>
                  <div class="slot-date"><?= htmlspecialchars($slot['slot_label'] ?? '') ?></div>
                  <div class="slot-avail" style="color:<?= $isFull ? 'var(--color-error)' : 'var(--color-success)' ?>">
                    <?= $isFull ? 'Full' : $avail . ' seats left' ?>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <!-- Notes -->
          <div class="card mb-3">
            <h3 style="font-size:1rem;margin-bottom:0.75rem"><i class="fas fa-sticky-note" style="color:var(--color-warning)"></i> Additional Notes (Optional)</h3>
            <textarea name="notes" class="form-control" placeholder="Any special requirements or instructions..."></textarea>
          </div>
        </div>

        <!-- Order Summary Sidebar -->
        <div style="position:sticky;top:90px">
          <div class="card">
            <h3 style="font-size:1rem;margin-bottom:1.25rem;text-align:center">📋 Order Summary</h3>

            <div style="background:var(--color-bg-2);border-radius:var(--radius-md);padding:0.75rem;margin-bottom:1rem;font-size:0.85rem">
              <strong><?= htmlspecialchars(substr($form['title'], 0, 50)) ?><?= strlen($form['title']) > 50 ? '...' : '' ?></strong>
            </div>

            <div style="display:flex;flex-direction:column;gap:0.65rem;margin-bottom:1.25rem">
              <div style="display:flex;justify-content:space-between;font-size:0.87rem">
                <span style="color:var(--color-text-2)">Government Fee</span>
                <span><?= floatval($form['official_fee']) == 0 ? '<span style="color:var(--color-success)">FREE</span>' : '₹' . number_format($form['official_fee'], 0) ?></span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:0.87rem">
                <span style="color:var(--color-text-2)">Service Fee</span>
                <span>₹<?= number_format($form['system_fee'], 0) ?></span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:0.87rem">
                <span style="color:var(--color-text-2)">Priority Charge</span>
                <span id="urgency-fee-display">₹0</span>
              </div>
              <div style="height:1px;background:var(--color-border)"></div>
              <div style="display:flex;justify-content:space-between;font-size:1rem;font-weight:700">
                <span>Total</span>
                <span id="total-amount-display" style="color:var(--color-primary)">₹<?= number_format($totalFee, 0) ?></span>
              </div>
            </div>

            <div id="selected-slot-display" style="background:rgba(108,99,255,0.1);border:1px solid rgba(108,99,255,0.2);border-radius:var(--radius-sm);padding:0.65rem;font-size:0.82rem;margin-bottom:1rem;color:var(--color-text-2)">
              <i class="fas fa-calendar"></i> No slot selected yet
            </div>

            <button type="submit" class="btn btn-primary w-100" onclick="return validateBooking()">
              <i class="fas fa-arrow-right"></i> Proceed to Payment
            </button>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>

<style>
@media (max-width: 900px) {
  section .container-sm form > div[style*="grid-template-columns:1fr 300px"] {
    grid-template-columns: 1fr !important;
  }
}
</style>

<script>
function validateBooking() {
    const slotId = document.getElementById('selected-slot-id').value;
    if (!slotId) {
        showToast('Please select a time slot first!', 'error');
        return false;
    }
    return true;
}

function formatSlotDate(dateStr) {
    const d = new Date(dateStr + 'T00:00:00');
    return d.toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
}

// Update slot display text when selected
document.addEventListener('click', function(e) {
    const card = e.target.closest('.slot-card:not(.slot-full)');
    if (card) {
        const time = card.querySelector('.slot-time').textContent;
        const dateBlock = card.closest('[style*="margin-bottom:1.5rem"]');
        const dateText = dateBlock ? dateBlock.querySelector('div[style*="text-transform:uppercase"]')?.textContent?.trim() : '';
        const display = document.getElementById('selected-slot-display');
        if (display) display.innerHTML = `<i class="fas fa-check-circle" style="color:var(--color-success)"></i> <strong>${time}</strong> — ${dateText}`;
    }
});
</script>

<?php include 'includes/footer.php'; ?>
