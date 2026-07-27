<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$pageTitle = 'Contact Us — fiveminuteform.in';
$metaDesc  = 'Get in touch with 5MinuteForm. WhatsApp support, email, or visit us. We are here to help 24/7.';
$waNumber = getSetting('whatsapp_number') ?: WHATSAPP_NUMBER;
$waMsg    = getSetting('whatsapp_message') ?: 'Hello! I need help with a government form.';
$success  = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = sanitize($_POST['name'] ?? '');
    $email   = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    if (!$name || !$email || !$message) {
        $error = 'Name, email and message are required.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (NULL, ?, ?, 'general')");
        $stmt->execute(["Contact Form: $subject", "From: $name ($email)\n$message"]);
        $success = 'Thank you! We have received your message and will get back to you shortly.';
    }
}
include 'includes/header.php';
?>
<div style="padding-top:80px"></div>
<section class="section-sm">
  <div class="container" style="max-width:800px">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;align-items:start">
      <div>
        <h1 style="margin-bottom:0.5rem">Contact Us</h1>
        <p style="color:var(--color-text-2);margin-bottom:2rem">We are available 24/7 to help you with form filling, orders, and support.</p>

        <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" class="card">
          <div class="form-group">
            <label class="form-label">Your Name *</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address *</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Subject</label>
            <input type="text" name="subject" class="form-control" placeholder="How can we help?">
          </div>
          <div class="form-group">
            <label class="form-label">Message *</label>
            <textarea name="message" class="form-control" rows="5" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary w-100"><i class="fas fa-paper-plane"></i> Send Message</button>
        </form>
      </div>

      <div>
        <div class="card" style="margin-bottom:1rem">
          <h3 style="margin-bottom:1rem">Quick Contact</h3>
          <div style="display:flex;flex-direction:column;gap:1.25rem">
            <div style="display:flex;align-items:center;gap:1rem">
              <div style="width:44px;height:44px;border-radius:12px;background:rgba(37,211,102,0.15);display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0"><i class="fab fa-whatsapp" style="color:#25D366"></i></div>
              <div>
                <div style="font-weight:600;font-size:0.9rem">WhatsApp</div>
                <a href="https://wa.me/<?= $waNumber ?>" target="_blank" style="font-size:0.85rem;color:var(--color-primary)">+91 <?= $waNumber ?></a>
              </div>
            </div>
            <div style="display:flex;align-items:center;gap:1rem">
              <div style="width:44px;height:44px;border-radius:12px;background:rgba(59,130,246,0.15);display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0"><i class="fas fa-envelope" style="color:#3B82F6"></i></div>
              <div>
                <div style="font-weight:600;font-size:0.9rem">Email</div>
                <div style="font-size:0.85rem;color:var(--color-text-2)">support@fiveminuteform.in</div>
              </div>
            </div>
            <div style="display:flex;align-items:center;gap:1rem">
              <div style="width:44px;height:44px;border-radius:12px;background:rgba(255,107,53,0.15);display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0"><i class="fas fa-clock" style="color:#FF6B35"></i></div>
              <div>
                <div style="font-weight:600;font-size:0.9rem">Hours</div>
                <div style="font-size:0.85rem;color:var(--color-text-2)">24/7 — We are always available</div>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <h3 style="margin-bottom:0.75rem">Prefer WhatsApp?</h3>
          <p style="color:var(--color-text-2);font-size:0.85rem;margin-bottom:1rem">Most users get instant help on WhatsApp. Tap the button below to start chatting.</p>
          <a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode($waMsg) ?>" target="_blank" class="btn btn-whatsapp w-100">
            <i class="fab fa-whatsapp"></i> Chat on WhatsApp
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
<style>
@media (max-width:768px) {
  section .container > div[style*="grid-template-columns:1fr 1fr"] { grid-template-columns:1fr !important; }
}
</style>
<?php include 'includes/footer.php'; ?>
