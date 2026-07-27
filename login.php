<?php
// ============================================================
// fiveminuteform.in — Login Page (OTP-based)
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (isLoggedIn()) { header('Location: dashboard.php'); exit; }

$pageTitle = 'Login — fiveminuteform.in';
$redirect  = sanitize($_GET['redirect'] ?? 'dashboard.php');
$error     = '';
$success   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = preg_replace('/\D/', '', trim($_POST['phone'] ?? ''));
    if (strlen($phone) !== 10) {
        $error = 'Please enter a valid 10-digit mobile number.';
    } else {
        $rateCheck = checkOTPRateLimit($phone);
        if (!$rateCheck['allowed']) {
            $error = $rateCheck['message'];
        } else {
            $otp = generateOTP();
            saveOTP($phone, $otp);
            $sent = sendOTP($phone, $otp);
            if ($sent) {
                $_SESSION['otp_phone']    = $phone;
                $_SESSION['otp_redirect'] = $redirect;
                header('Location: verify-otp.php');
                exit;
            } else {
                $error = 'Failed to send OTP. Please try again.';
            }
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:6rem 1rem 2rem;background:radial-gradient(ellipse 60% 60% at 50% 0%, rgba(108,99,255,0.08), transparent)">
  <div style="width:100%;max-width:440px">

    <!-- Logo -->
    <div style="text-align:center;margin-bottom:2.5rem">
      <a href="index.php" class="navbar-brand" style="justify-content:center;display:flex;gap:0.6rem;font-size:1.5rem;font-family:var(--font-display);font-weight:800;margin-bottom:0.5rem">
        <div class="navbar-brand-icon" style="width:42px;height:42px;font-size:1.1rem"><i class="fas fa-bolt"></i></div>
        <span><span class="brand-5">5</span><span class="brand-min">Minute</span><span class="brand-form">Form</span></span>
      </a>
      <p style="color:var(--color-text-2);font-size:0.9rem">Login or create your account with OTP</p>
    </div>

    <!-- Login Card -->
    <div class="card" style="padding:2rem">
      <h2 style="font-size:1.3rem;margin-bottom:0.4rem">Enter Mobile Number</h2>
      <p style="color:var(--color-text-2);font-size:0.85rem;margin-bottom:1.75rem">
        We'll send a 6-digit OTP to verify your identity
      </p>

      <?php if ($error): ?>
      <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" id="login-form">
        <div class="form-group">
          <label class="form-label" for="phone">📱 Mobile Number</label>
          <div style="display:flex;gap:0">
            <div style="display:flex;align-items:center;background:var(--color-bg-card);border:1.5px solid var(--color-border);border-right:none;border-radius:var(--radius-md) 0 0 var(--radius-md);padding:0.75rem 1rem;color:var(--color-text-2);font-size:0.9rem;white-space:nowrap">
              🇮🇳 +91
            </div>
            <input type="tel" id="phone" name="phone" class="form-control" 
                   style="border-radius:0 var(--radius-md) var(--radius-md) 0;border-left:none"
                   placeholder="9876543210" maxlength="10" pattern="[6-9][0-9]{9}"
                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                   required autofocus>
          </div>
          <div style="font-size:0.75rem;color:var(--color-text-3);margin-top:0.4rem">
            Enter 10-digit mobile number. OTP will be sent via SMS.
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 btn-lg" id="send-otp-btn">
          <i class="fas fa-paper-plane"></i> Send OTP
        </button>
      </form>

      <div class="divider" style="margin:1.5rem 0"></div>

      <div style="text-align:center">
        <p style="font-size:0.82rem;color:var(--color-text-2)">
          Not sure? 
          <a href="https://wa.me/<?= getSetting('whatsapp_number') ?: WHATSAPP_NUMBER ?>?text=Hello! I need help." 
             target="_blank" style="color:#25D366;font-weight:600">
            <i class="fab fa-whatsapp"></i> Chat with us on WhatsApp
          </a>
        </p>
      </div>
    </div>

    <!-- Trust Badges -->
    <div style="display:flex;gap:1.5rem;justify-content:center;margin-top:1.5rem;flex-wrap:wrap">
      <div style="display:flex;align-items:center;gap:0.4rem;font-size:0.78rem;color:var(--color-text-3)">
        <i class="fas fa-lock" style="color:var(--color-success)"></i> 100% Secure
      </div>
      <div style="display:flex;align-items:center;gap:0.4rem;font-size:0.78rem;color:var(--color-text-3)">
        <i class="fas fa-shield-alt" style="color:var(--color-primary)"></i> Privacy Protected
      </div>
      <div style="display:flex;align-items:center;gap:0.4rem;font-size:0.78rem;color:var(--color-text-3)">
        <i class="fas fa-check-circle" style="color:var(--color-accent)"></i> No Password Needed
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('login-form').addEventListener('submit', function() {
    const btn = document.getElementById('send-otp-btn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending OTP...';
    btn.disabled = true;
});
// Only allow numeric input for phone
document.getElementById('phone').addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '').slice(0, 10);
});
</script>

<?php include 'includes/footer.php'; ?>
