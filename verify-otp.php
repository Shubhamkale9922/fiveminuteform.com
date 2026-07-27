<?php
// ============================================================
// fiveminuteform.in — OTP Verification Page
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (isLoggedIn()) { header('Location: dashboard.php'); exit; }
if (empty($_SESSION['otp_phone'])) { header('Location: login.php'); exit; }

$phone    = $_SESSION['otp_phone'];
$redirect = $_SESSION['otp_redirect'] ?? 'dashboard.php';
$error    = '';

// Handle Resend OTP
if ($_GET['action'] ?? '' === 'resend') {
    $rateCheck = checkOTPRateLimit($phone);
    if (!$rateCheck['allowed']) {
        $_SESSION['flash'][] = ['msg' => $rateCheck['message'], 'type' => 'error'];
    } else {
        $otp  = generateOTP();
        saveOTP($phone, $otp);
        $sent = sendOTP($phone, $otp);
        $_SESSION['flash'][] = [
            'msg'  => $sent ? 'New OTP sent successfully!' : 'Failed to resend OTP.',
            'type' => $sent ? 'success' : 'error'
        ];
    }
    header('Location: verify-otp.php');
    exit;
}

// Handle OTP Verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otpArr  = $_POST['otp_digits'] ?? [];
    $otpStr  = is_array($otpArr) ? implode('', $otpArr) : $otpArr;
    $otp     = preg_replace('/\D/', '', trim($otpStr));
    $manualOtp = preg_replace('/\D/', '', trim($_POST['otp_value'] ?? ''));
    $finalOtp = $otp ?: $manualOtp;

    if (strlen($finalOtp) !== 6) {
        $error = 'Please enter the complete 6-digit OTP.';
    } else {
        $userId = verifyOTP($phone, $finalOtp);
        if ($userId) {
            loginUser($userId);
            unset($_SESSION['otp_phone'], $_SESSION['otp_redirect']);

            // Check if profile complete
            $db = getDB();
            $stmt = $db->prepare("SELECT name FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (empty($user['name'])) {
                header('Location: complete-profile.php?redirect=' . urlencode($redirect));
            } else {
                header('Location: ' . $redirect);
            }
            exit;
        } else {
            $error = 'Invalid or expired OTP. Please try again.';
        }
    }
}

$pageTitle = 'Verify OTP — fiveminuteform.in';
$maskedPhone = '******' . substr($phone, -4);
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
    </div>

    <div class="card" style="padding:2rem;text-align:center">
      <!-- Icon -->
      <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,rgba(108,99,255,0.2),rgba(255,107,53,0.2));border:2px solid rgba(108,99,255,0.3);display:flex;align-items:center;justify-content:center;font-size:2rem;margin:0 auto 1.5rem;animation:float 3s ease infinite">
        📱
      </div>

      <h2 style="font-size:1.3rem;margin-bottom:0.5rem">Verify Your Number</h2>
      <p style="color:var(--color-text-2);font-size:0.88rem;margin-bottom:0.25rem">
        We sent a 6-digit OTP to
      </p>
      <p style="font-weight:700;font-size:1rem;margin-bottom:0.5rem">
        +91 <?= htmlspecialchars($maskedPhone) ?>
        <a href="login.php" style="font-size:0.8rem;color:var(--color-primary);font-weight:400;margin-left:0.4rem">(Change)</a>
      </p>

      <?php
      <?php
      $devOtp = '';
      if ((getSetting('fast2sms_key') ?: FAST2SMS_API_KEY) === 'YOUR_FAST2SMS_API_KEY'):
        $logFile = __DIR__ . '/otp_dev_log.txt';
        if (file_exists($logFile)) {
            $logContent = file_get_contents($logFile);
            $pattern = '/.*Phone: ' . preg_quote($phone, '/') . '.*OTP: (\d{6}).*/m';
            if (preg_match_all($pattern, $logContent, $matches)) {
                $devOtp = end($matches[1]);
            }
        }
      endif;
      ?>
      <?php if ($devOtp): ?>
      <div class="alert alert-info" style="text-align:left;margin-bottom:1rem">
        <i class="fas fa-flask"></i> <strong>Dev Mode:</strong> OTP is <strong><?= $devOtp ?></strong>
      </div>
      <?php endif; ?>

      <?php if ($error): ?>
      <div class="alert alert-error" style="text-align:left"><i class="fas fa-times-circle"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <!-- OTP Form -->
      <form method="POST" id="otp-form">
        <div class="otp-inputs">
          <?php for ($i = 0; $i < 6; $i++): ?>
          <input type="text" class="otp-digit" name="otp_digits[]" maxlength="1" 
                 pattern="[0-9]" inputmode="numeric" autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>">
          <?php endfor; ?>
        </div>
        <input type="hidden" id="otp-value" name="otp_value">
        <button type="submit" class="btn btn-primary w-100 btn-lg" id="verify-btn">
          <i class="fas fa-check-circle"></i> Verify OTP
        </button>
      </form>

      <!-- Resend -->
      <div style="margin-top:1.5rem;font-size:0.85rem;color:var(--color-text-2)">
        Didn't receive the OTP?
        <a href="verify-otp.php?action=resend" style="color:var(--color-primary);font-weight:600" id="resend-btn">
          Resend OTP
        </a>
      </div>

      <!-- Timer -->
      <div id="resend-timer" style="font-size:0.8rem;color:var(--color-text-3);margin-top:0.5rem"></div>
    </div>
  </div>
</div>

<script>
// Resend timer (30 seconds)
let timer = 30;
const timerEl = document.getElementById('resend-timer');
const resendBtn = document.getElementById('resend-btn');

if (resendBtn) {
    resendBtn.style.pointerEvents = 'none';
    resendBtn.style.opacity = '0.4';
    timerEl.textContent = `Wait ${timer}s to resend`;

    const interval = setInterval(() => {
        timer--;
        timerEl.textContent = timer > 0 ? `Wait ${timer}s to resend` : '';
        if (timer <= 0) {
            clearInterval(interval);
            resendBtn.style.pointerEvents = 'auto';
            resendBtn.style.opacity = '1';
        }
    }, 1000);
}

// Auto submit on complete
document.querySelectorAll('.otp-digit').forEach((input, i, arr) => {
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !input.value && i > 0) arr[i-1].focus();
    });
    input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/g, '');
        if (input.value && i < arr.length - 1) arr[i+1].focus();
        document.getElementById('otp-value').value = Array.from(arr).map(d => d.value).join('');
        if (Array.from(arr).every(d => d.value)) {
            document.getElementById('verify-btn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
            document.getElementById('otp-form').submit();
        }
    });
    input.addEventListener('paste', (e) => {
        e.preventDefault();
        const paste = e.clipboardData.getData('text').replace(/\D/g,'').slice(0,6);
        paste.split('').forEach((c, idx) => { if (arr[idx]) arr[idx].value = c; });
        document.getElementById('otp-value').value = paste;
        if (paste.length === 6) document.getElementById('otp-form').submit();
    });
});
</script>

<?php include 'includes/footer.php'; ?>
