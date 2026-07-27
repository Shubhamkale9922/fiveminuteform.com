<?php
require_once 'includes/config.php';
http_response_code(404);
$pageTitle = '404 — Page Not Found';
include 'includes/header.php';
?>
<div style="min-height:80vh;display:flex;align-items:center;justify-content:center;padding:2rem;text-align:center">
  <div style="max-width:500px">
    <div style="font-size:6rem;font-weight:900;background:linear-gradient(135deg,var(--color-primary),var(--color-secondary));-webkit-background-clip:text;-webkit-text-fill-color:transparent;line-height:1;margin-bottom:1rem">404</div>
    <h1 style="font-size:1.5rem;margin-bottom:0.75rem">Page Not Found</h1>
    <p style="color:var(--color-text-2);margin-bottom:2rem">The page you are looking for does not exist or has been moved.</p>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <a href="<?= SITE_URL ?>/index.php" class="btn btn-primary"><i class="fas fa-home"></i> Go Home</a>
      <a href="<?= SITE_URL ?>/forms.php" class="btn btn-outline"><i class="fas fa-file-alt"></i> Browse Forms</a>
      <a href="https://wa.me/<?= getSetting('whatsapp_number') ?: WHATSAPP_NUMBER ?>?text=Hello! I'm seeing a 404 error on your site." target="_blank" class="btn btn-whatsapp"><i class="fab fa-whatsapp"></i> Report Issue</a>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
