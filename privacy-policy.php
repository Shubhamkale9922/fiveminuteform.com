<?php
$pageTitle = 'Privacy Policy — fiveminuteform.in';
$metaDesc  = 'Privacy Policy for 5MinuteForm. Learn how we collect, use, and protect your personal information.';
include 'includes/header.php';
?>
<div style="padding-top:80px"></div>
<section class="section-sm">
  <div class="container" style="max-width:800px">
    <h1 style="margin-bottom:2rem">Privacy Policy</h1>
    <p style="color:var(--color-text-2);margin-bottom:2rem">Last updated: <?= date('d M Y') ?></p>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">1. Information We Collect</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">We collect information you provide directly: name, phone number, email address, city, state, and documents you upload for form filling purposes (Aadhaar Card, PAN Card, marksheets, photographs, etc.). We also automatically collect certain technical information when you visit our website including IP address, browser type, and device information.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">2. How We Use Your Information</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">We use your information to: process your form filling requests, communicate order status updates, send OTPs for authentication, provide customer support via WhatsApp and email, improve our services, and comply with legal obligations. Your uploaded documents are used exclusively for filling and submitting the requested forms on official portals.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">3. Data Sharing</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">We do not sell your personal information. Your documents may be shared with government portals as required for form submission. We use third-party services (Razorpay for payments, Fast2SMS for OTP delivery) which have their own privacy policies. Your data is processed within India.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">4. Data Security</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">We implement industry-standard security measures including SSL encryption, secure server infrastructure, and restricted access to personal data. However, no method of electronic storage is 100% secure. We retain your data only as long as necessary to provide services and comply with legal obligations.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">5. Your Rights</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">You have the right to access, correct, or delete your personal data. You can request deletion by contacting us on WhatsApp or email. You can stop using our services at any time. Your documents will be permanently deleted 90 days after order completion unless required otherwise by law.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">6. Contact Us</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">For privacy-related queries, contact us at <a href="https://wa.me/<?= getSetting('whatsapp_number') ?: WHATSAPP_NUMBER ?>" style="color:var(--color-primary)">WhatsApp</a> or email: privacy@fiveminuteform.in</p>
    </div>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
