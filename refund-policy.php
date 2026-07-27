<?php
$pageTitle = 'Refund & Cancellation Policy — fiveminuteform.in';
$metaDesc  = 'Refund and cancellation policy for 5MinuteForm form filling services. Understand when refunds are applicable.';
include 'includes/header.php';
?>
<div style="padding-top:80px"></div>
<section class="section-sm">
  <div class="container" style="max-width:800px">
    <h1 style="margin-bottom:2rem">Refund & Cancellation Policy</h1>
    <p style="color:var(--color-text-2);margin-bottom:2rem">Last updated: <?= date('d M Y') ?></p>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">1. Service Fee Refunds</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">Our service fee covers the work of filling and submitting your form. Full refund of the service fee is available only before work has started on your order. Once our workers begin processing your form, the service fee becomes non-refundable.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">2. Government Fee Refunds</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">Government/official fees are paid directly to the respective departments on your behalf. These fees are non-refundable as they are submitted to government portals at the time of application. We provide receipts for all government fees paid.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">3. Cancellation Window</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">Orders can be cancelled within 30 minutes of payment if no work has begun. To cancel, contact us immediately on WhatsApp with your order number. Orders already assigned to workers or in progress cannot be cancelled.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">4. Refund Processing</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">Approved refunds are processed within 5-7 business days. Refunds are credited back to the original payment method. We will notify you via WhatsApp and email once the refund is initiated.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">5. Disputes</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">If you believe a refund is warranted outside this policy, please contact us on WhatsApp. We review disputes on a case-by-case basis and strive to resolve all issues fairly.</p>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:0.75rem">6. Contact for Refunds</h3>
      <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">For all refund and cancellation requests: <a href="https://wa.me/<?= getSetting('whatsapp_number') ?: WHATSAPP_NUMBER ?>" style="color:var(--color-primary)">WhatsApp Support</a> or email: refunds@fiveminuteform.in. Please include your order number in all communications.</p>
    </div>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
