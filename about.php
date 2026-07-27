<?php
$pageTitle = 'About Us — fiveminuteform.in';
$metaDesc  = 'Learn about 5MinuteForm — India\'s fastest government form filling service. Our mission, team, and story.';
include 'includes/header.php';
?>
<div style="padding-top:80px"></div>
<section class="section-sm">
  <div class="container" style="max-width:800px">
    <div style="text-align:center;margin-bottom:3rem">
      <h1 style="margin-bottom:0.75rem">About <span class="gradient-text">5MinuteForm</span></h1>
      <p style="color:var(--color-text-2);font-size:1.05rem">India's fastest and most trusted government form filling service</p>
    </div>

    <div class="card" style="margin-bottom:2rem">
      <h3 style="margin-bottom:0.75rem">Our Story</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">5MinuteForm was born from a simple observation: millions of Indians struggle with government form filling processes. Complex portals, confusing requirements, and technical jargon make simple tasks take hours or days. We decided to change that. Our platform connects users with trained workers who fill and submit forms on official portals — accurately, quickly, and affordably.</p>
    </div>

    <div class="card" style="margin-bottom:2rem">
      <h3 style="margin-bottom:0.75rem">Our Mission</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">To make government form filling accessible to every Indian. Whether you are a student applying for SSC CGL, a farmer registering for PM Kisan, or a job seeker applying for Railway NTPC — we ensure your application is submitted correctly and on time.</p>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.5rem;margin-bottom:2rem">
      <div class="card" style="text-align:center;padding:2rem 1rem">
        <div style="font-size:2.5rem;margin-bottom:0.75rem">🎯</div>
        <h4 style="font-size:0.95rem;margin-bottom:0.5rem">5000+ Forms</h4>
        <p style="color:var(--color-text-2);font-size:0.82rem">Successfully submitted across all categories</p>
      </div>
      <div class="card" style="text-align:center;padding:2rem 1rem">
        <div style="font-size:2.5rem;margin-bottom:0.75rem">👨‍💼</div>
        <h4 style="font-size:0.95rem;margin-bottom:0.5rem">50+ Experts</h4>
        <p style="color:var(--color-text-2);font-size:0.82rem">Trained workers filling forms daily</p>
      </div>
      <div class="card" style="text-align:center;padding:2rem 1rem">
        <div style="font-size:2.5rem;margin-bottom:0.75rem">💬</div>
        <h4 style="font-size:0.95rem;margin-bottom:0.5rem">24/7 Support</h4>
        <p style="color:var(--color-text-2);font-size:0.82rem">Always available via WhatsApp</p>
      </div>
    </div>

    <div class="card" style="border-color:rgba(37,211,102,0.3);background:rgba(37,211,102,0.03)">
      <h3 style="margin-bottom:0.75rem;display:flex;align-items:center;gap:0.5rem"><i class="fab fa-whatsapp" style="color:#25D366"></i> Start Your Journey</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;margin-bottom:1rem">Ready to submit your form? Browse our forms list or chat with us on WhatsApp. We are here to help.</p>
      <div style="display:flex;gap:1rem;flex-wrap:wrap">
        <a href="forms.php" class="btn btn-primary"><i class="fas fa-file-alt"></i> Browse Forms</a>
        <a href="https://wa.me/<?= getSetting('whatsapp_number') ?: WHATSAPP_NUMBER ?>?text=Hello! I want to know more about 5MinuteForm." target="_blank" class="btn btn-whatsapp"><i class="fab fa-whatsapp"></i> Chat with Us</a>
      </div>
    </div>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
