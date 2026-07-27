<?php
$pageTitle = 'FAQ — fiveminuteform.in';
$metaDesc  = 'Frequently asked questions about 5MinuteForm form filling service. Learn how it works, pricing, documents, and more.';
include 'includes/header.php';

$faqs = [
  'How does 5MinuteForm work?' => 'You search and select a form from our listing, create an account with your phone number (OTP verification), upload required documents, choose a priority slot (same day/2 days/5 days), pay the service fee, and our expert workers fill and submit the form on the official portal. You get real-time updates throughout the process.',
  'What types of forms do you support?' => 'We support a wide range of forms including government (SSC, UPSC), banking (SBI PO, IBPS Clerk), railway (RRB NTPC), defence (Army Agniveer), education (scholarships), local (driving license, domicile), and private sector forms.',
  'How much does it cost?' => 'Our service fee starts at ₹100 per form. Government/official fees are additional and vary by form (typically ₹0-₹850). You can see the full fee breakdown on each form\'s detail page before proceeding. Same-day delivery costs an additional ₹200, and 2-day delivery costs an additional ₹100.',
  'Is this a government website?' => 'No. 5MinuteForm.in is a private service provider that helps users fill and submit forms on official government portals. We are not affiliated with any government department or agency. The official government portal links are always provided on each form\'s detail page.',
  'Is my data safe?' => 'Absolutely. We use SSL encryption, secure servers, and strict access controls. Your documents are used only for filling your selected form and are permanently deleted 90 days after order completion. We never share your data with third parties except as required for form submission.',
  'What documents do I need?' => 'Required documents vary by form and are listed on each form\'s detail page. Commonly required documents include: Aadhaar Card, 10th/12th marksheets, graduation certificate, passport-size photo, signature scan, caste certificate (if applicable), and address proof.',
  'How do I pay?' => 'We accept all major payment methods through Razorpay: UPI (Google Pay, PhonePe, Paytm), credit/debit cards, net banking, and wallets. You can also pay via WhatsApp for manual processing. All payments are 256-bit SSL encrypted.',
  'How long does it take?' => 'You can choose your delivery speed: Same Day (₹200 extra) — submitted within 24 hours, 2 Days (₹100 extra) — submitted within 48 hours, or Standard (5 Days) — submitted within 5 business days. The clock starts after all documents are uploaded.',
  'Can I track my order?' => 'Yes! You can track your order in real-time from your dashboard or the Track Order page. You will see each stage: Payment Received → Worker Assigned → Form Being Filled → Form Submitted → Completed. You also get WhatsApp and in-app notifications at each stage.',
  'What if I make a mistake in my application?' => 'If you notice an error before your form is submitted, contact us immediately on WhatsApp and we will correct it. Once the form is submitted on the official portal, changes may not be possible as per the department\'s rules.',
  'Do you guarantee form approval?' => 'We guarantee accurate form filling and timely submission on the official portal. However, final approval/rejection depends on the respective government department\'s verification process and eligibility criteria. We cannot guarantee approval.',
  'Can I get a refund?' => 'Full refund of the service fee is available if we have not started work on your form. Once work begins, the service fee is non-refundable. Government fees paid to official portals are non-refundable. See our refund policy for details.',
  'How do I contact support?' => 'The fastest way is via WhatsApp — click the WhatsApp button anywhere on our site. You can also use the contact form on our Contact Us page, or email us at support@fiveminuteform.in. We are available 24/7.',
  'Can I use your service from any city?' => 'Yes! Our service is available across India. Since everything is done online, you can use 5MinuteForm from any city, town, or village. All you need is internet access and your documents in digital format.',
  'What if the form I need is not listed?' => 'Contact us on WhatsApp with the form details. We will add it to our system and help you fill it. Our team is constantly adding new forms based on user requests.',
];

$waNumber = getSetting('whatsapp_number') ?: WHATSAPP_NUMBER;
$waMsg    = getSetting('whatsapp_message') ?: 'Hello! I have a question about your service.';
?>
<div style="padding-top:80px"></div>
<section class="section-sm">
  <div class="container" style="max-width:800px">
    <div style="text-align:center;margin-bottom:2.5rem">
      <h1 style="margin-bottom:0.75rem">Frequently Asked <span class="gradient-text">Questions</span></h1>
      <p style="color:var(--color-text-2)">Everything you need to know about 5MinuteForm</p>
    </div>

    <?php $count = 0; foreach ($faqs as $question => $answer): $count++; ?>
    <div class="card" style="margin-bottom:1rem;cursor:pointer" onclick="this.querySelector('.faq-answer').style.display=this.querySelector('.faq-answer').style.display==='block'?'none':'block';this.querySelector('.faq-toggle').classList.toggle('fa-chevron-down');this.querySelector('.faq-toggle').classList.toggle('fa-chevron-up')">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem">
        <h3 style="font-size:0.95rem;margin:0"><?= $question ?></h3>
        <i class="fas fa-chevron-down faq-toggle" style="color:var(--color-primary);flex-shrink:0;transition:transform 0.3s"></i>
      </div>
      <div class="faq-answer" style="display:none;margin-top:1rem;padding-top:1rem;border-top:1px solid var(--color-border)">
        <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.7"><?= $answer ?></p>
      </div>
    </div>
    <?php endforeach; ?>

    <div class="card" style="border-color:rgba(37,211,102,0.3);margin-top:2rem;text-align:center">
      <h3 style="margin-bottom:0.75rem">Still have questions?</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;margin-bottom:1rem">We are just a WhatsApp message away. Our team is available 24/7 to answer any questions.</p>
      <a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode($waMsg) ?>" target="_blank" class="btn btn-whatsapp"><i class="fab fa-whatsapp"></i> Ask on WhatsApp</a>
    </div>
  </div>
</section>
<script>
document.querySelectorAll('.card[onclick]').forEach(c => { c.style.cursor = 'pointer'; });
</script>
<?php include 'includes/footer.php'; ?>
