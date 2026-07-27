<?php
// ============================================================
// Shared Footer Template
// ============================================================
$waNumber = getSetting('whatsapp_number') ?: WHATSAPP_NUMBER;
$waMsg = getSetting('whatsapp_message') ?: 'Hello! I need help with a government form.';
?>

<!-- Footer -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <!-- Brand -->
      <div class="footer-brand">
        <a href="<?= SITE_URL ?>/index.php" class="navbar-brand" style="display:inline-flex;margin-bottom:0.75rem">
          <div class="navbar-brand-icon"><i class="fas fa-bolt"></i></div>
          <span><span class="brand-5">5</span><span class="brand-min">Minute</span><span class="brand-form">Form</span></span>
        </a>
        <p>Your trusted partner for government form filling services. Fast, secure, and reliable.</p>
        <div style="display:flex;gap:0.75rem;margin-top:1rem">
          <a href="https://wa.me/<?= $waNumber ?>" target="_blank" style="color:#25D366;font-size:1.25rem"><i class="fab fa-whatsapp"></i></a>
          <a href="#" style="color:#1877F2;font-size:1.25rem"><i class="fab fa-facebook"></i></a>
          <a href="#" style="color:#E4405F;font-size:1.25rem"><i class="fab fa-instagram"></i></a>
        </div>
      </div>

      <!-- Quick Links -->
      <div class="footer-col">
        <h4>Forms</h4>
        <a href="<?= SITE_URL ?>/forms.php?category=government" class="footer-link">Government Forms</a>
        <a href="<?= SITE_URL ?>/forms.php?category=bank" class="footer-link">Banking Forms</a>
        <a href="<?= SITE_URL ?>/forms.php?category=railway" class="footer-link">Railway Forms</a>
        <a href="<?= SITE_URL ?>/forms.php?category=defence" class="footer-link">Defence Forms</a>
        <a href="<?= SITE_URL ?>/forms.php?category=education" class="footer-link">Education Forms</a>
      </div>

      <!-- Services -->
      <div class="footer-col">
        <h4>Services</h4>
        <a href="<?= SITE_URL ?>/forms.php" class="footer-link">All Forms</a>
        <a href="<?= SITE_URL ?>/booking.php" class="footer-link">Book a Slot</a>
        <a href="<?= SITE_URL ?>/track-order.php" class="footer-link">Track Order</a>
        <a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode($waMsg) ?>" target="_blank" class="footer-link">WhatsApp Support</a>
      </div>

      <!-- Account -->
      <div class="footer-col">
        <h4>Account</h4>
        <a href="<?= SITE_URL ?>/login.php" class="footer-link">Login / Register</a>
        <a href="<?= SITE_URL ?>/dashboard.php" class="footer-link">My Dashboard</a>
        <a href="<?= SITE_URL ?>/upload-documents.php" class="footer-link">Upload Documents</a>
        <a href="<?= SITE_URL ?>/track-order.php" class="footer-link">Track Order</a>
      </div>

      <!-- Support -->
      <div class="footer-col">
        <h4>Support</h4>
        <a href="<?= SITE_URL ?>/about.php" class="footer-link">About Us</a>
        <a href="<?= SITE_URL ?>/contact.php" class="footer-link">Contact Us</a>
        <a href="<?= SITE_URL ?>/faq.php" class="footer-link">FAQ</a>
        <a href="<?= SITE_URL ?>/privacy-policy.php" class="footer-link">Privacy Policy</a>
        <a href="<?= SITE_URL ?>/terms.php" class="footer-link">Terms of Service</a>
        <a href="<?= SITE_URL ?>/refund-policy.php" class="footer-link">Refund Policy</a>
        <a href="<?= SITE_URL ?>/admin/login.php" class="footer-link" style="color:var(--color-text-3)">Admin Panel</a>
        <a href="<?= SITE_URL ?>/worker/login.php" class="footer-link" style="color:var(--color-text-3)">Worker Login</a>
      </div>
    </div>

    <!-- Bottom Bar -->
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> 5MinuteForm.in — All rights reserved</span>
      <span style="display:flex;gap:1rem;flex-wrap:wrap">
        <a href="<?= SITE_URL ?>/privacy-policy.php" style="color:var(--color-text-3);font-size:0.8rem">Privacy</a>
        <a href="<?= SITE_URL ?>/terms.php" style="color:var(--color-text-3);font-size:0.8rem">Terms</a>
        <a href="<?= SITE_URL ?>/refund-policy.php" style="color:var(--color-text-3);font-size:0.8rem">Refunds</a>
        <span>Made with ❤️ in India 🇮🇳</span>
      </span>
    </div>
  </div>
</footer>

<!-- Floating WhatsApp Button -->
<a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode($waMsg) ?>" target="_blank" class="whatsapp-fab" title="Chat on WhatsApp" id="wa-fab">
  <i class="fab fa-whatsapp"></i>
  <span class="whatsapp-fab-tooltip">Chat with us!</span>
</a>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
