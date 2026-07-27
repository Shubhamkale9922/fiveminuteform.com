<?php
// ============================================================
// fiveminuteform.in — Form Detail Page
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: forms.php'); exit; }

$form = getFormById($id);
if (!$form) { header('Location: forms.php'); exit; }

$waNumber  = getSetting('whatsapp_number') ?: WHATSAPP_NUMBER;
$waFormMsg = $form['whatsapp_message'] ?: "Hello! I want to apply for *{$form['title']}*. Please guide me through the process.";
$days      = $form['last_date'] ? daysLeft($form['last_date']) : null;
$catColor  = getCategoryColor($form['category']);
$catIcon   = getCategoryIcon($form['category']);
$catLabel  = getCategoryLabel($form['category']);
$totalFee  = floatval($form['official_fee']) + floatval($form['system_fee']);
$currentUser = getCurrentUser();

$pageTitle = htmlspecialchars($form['title']) . ' — fiveminuteform.in';
$metaDesc  = htmlspecialchars(substr($form['description'] ?? $form['short_description'] ?? '', 0, 160));

// Handle "Set Alert" (save interest)
if ($_POST['action'] ?? '' === 'set_alert') {
    requireLogin();
    $db = getDB();
    try {
        $stmt = $db->prepare("INSERT IGNORE INTO form_interests (user_id, form_id) VALUES (?,?)");
        $stmt->execute([$_SESSION['user_id'], $id]);
        $_SESSION['flash'][] = ['msg' => 'Alert set! You will be notified when this form opens.', 'type' => 'success'];
    } catch (Exception $e) {}
    header('Location: form-detail.php?id=' . $id);
    exit;
}
?>
<?php include 'includes/header.php'; ?>

<div style="padding-top:80px"></div>

<section class="section-sm">
  <div class="container">
    <!-- Breadcrumb -->
    <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.82rem;color:var(--color-text-2);margin-bottom:1.5rem">
      <a href="index.php" style="color:var(--color-text-2)">Home</a>
      <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
      <a href="forms.php" style="color:var(--color-text-2)">Forms</a>
      <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
      <span style="color:var(--color-primary)"><?= htmlspecialchars(substr($form['title'], 0, 40)) ?>...</span>
    </div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:2rem;align-items:start">
      <!-- Main Content -->
      <div>
        <!-- Form Header -->
        <div class="card" style="margin-bottom:1.5rem">
          <div style="display:flex;align-items:flex-start;gap:1.25rem;flex-wrap:wrap">
            <div style="width:64px;height:64px;border-radius:16px;background:<?= $catColor ?>22;color:<?= $catColor ?>;display:flex;align-items:center;justify-content:center;font-size:1.75rem;flex-shrink:0">
              <i class="fas <?= $catIcon ?>"></i>
            </div>
            <div style="flex:1">
              <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.5rem">
                <span class="badge badge-<?= $form['category'] ?>"><?= $catLabel ?></span>
                <?php if ($form['is_featured']): ?><span class="badge" style="background:rgba(252,211,77,0.15);color:#FCD34D">⭐ Featured</span><?php endif; ?>
                <?php if ($days !== null && $days <= 7 && $days >= 0): ?>
                  <span class="badge" style="background:rgba(239,68,68,0.15);color:#F87171">⚡ Urgent</span>
                <?php endif; ?>
              </div>
              <h1 style="font-size:1.4rem;margin-bottom:0.5rem"><?= htmlspecialchars($form['title']) ?></h1>
              <p style="color:var(--color-text-2);font-size:0.9rem"><?= htmlspecialchars($form['short_description'] ?? '') ?></p>
            </div>
          </div>

          <!-- Key Dates -->
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-top:1.5rem;padding-top:1.5rem;border-top:1px solid var(--color-border)">
            <?php if ($form['application_start']): ?>
            <div>
              <div style="font-size:0.72rem;color:var(--color-text-3);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.25rem">Start Date</div>
              <div style="font-weight:600;font-size:0.9rem"><i class="fas fa-play-circle" style="color:var(--color-success);margin-right:0.3rem"></i><?= formatDate($form['application_start']) ?></div>
            </div>
            <?php endif; ?>
            <?php if ($form['last_date']): ?>
            <div>
              <div style="font-size:0.72rem;color:var(--color-text-3);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.25rem">Last Date</div>
              <div style="font-weight:600;font-size:0.9rem;color:<?= ($days !== null && $days <= 7 && $days >= 0) ? 'var(--color-error)' : 'inherit' ?>">
                <i class="fas fa-calendar-times" style="margin-right:0.3rem"></i><?= formatDate($form['last_date']) ?>
                <?php if ($days !== null && $days >= 0): ?><span style="font-size:0.75rem;color:var(--color-text-2);font-weight:400"> (<?= $days ?> days left)</span><?php endif; ?>
              </div>
            </div>
            <?php endif; ?>
            <?php if ($form['age_min'] && $form['age_max']): ?>
            <div>
              <div style="font-size:0.72rem;color:var(--color-text-3);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.25rem">Age Limit</div>
              <div style="font-weight:600;font-size:0.9rem"><i class="fas fa-user" style="color:var(--color-primary);margin-right:0.3rem"></i><?= $form['age_min'] ?> - <?= $form['age_max'] ?> Years</div>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Description -->
        <div class="card" style="margin-bottom:1.5rem">
          <h3 style="font-size:1rem;margin-bottom:1rem;display:flex;align-items:center;gap:0.5rem">
            <i class="fas fa-info-circle" style="color:var(--color-primary)"></i> About This Form
          </h3>
          <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">
            <?= nl2br(htmlspecialchars($form['description'] ?? 'No description available.')) ?>
          </p>
        </div>

        <!-- Eligibility -->
        <?php if ($form['eligibility']): ?>
        <div class="card" style="margin-bottom:1.5rem;border-color:rgba(108,99,255,0.2)">
          <h3 style="font-size:1rem;margin-bottom:1rem;display:flex;align-items:center;gap:0.5rem">
            <i class="fas fa-check-circle" style="color:var(--color-success)"></i> Eligibility Criteria
          </h3>
          <p style="color:var(--color-text-2);font-size:0.9rem;line-height:1.8">
            <?= nl2br(htmlspecialchars($form['eligibility'])) ?>
          </p>
        </div>
        <?php endif; ?>

        <!-- Required Documents -->
        <?php if ($form['required_documents']): ?>
        <div class="card" style="margin-bottom:1.5rem;border-color:rgba(245,158,11,0.2)">
          <h3 style="font-size:1rem;margin-bottom:1rem;display:flex;align-items:center;gap:0.5rem">
            <i class="fas fa-folder-open" style="color:var(--color-warning)"></i> Required Documents
          </h3>
          <?php
          $docs = array_filter(explode(',', $form['required_documents']));
          if (count($docs) > 1):
          ?>
          <ul style="color:var(--color-text-2);font-size:0.9rem;padding-left:0;list-style:none">
            <?php foreach ($docs as $doc): ?>
            <li style="display:flex;align-items:center;gap:0.5rem;padding:0.4rem 0;border-bottom:1px solid var(--color-border)">
              <i class="fas fa-file-alt" style="color:var(--color-primary);font-size:0.8rem"></i>
              <?= htmlspecialchars(trim($doc)) ?>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php else: ?>
          <p style="color:var(--color-text-2);font-size:0.9rem"><?= nl2br(htmlspecialchars($form['required_documents'])) ?></p>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Official Website & Form Link -->
        <?php if ($form['official_website'] || $form['form_link']): ?>
        <div class="card" style="margin-bottom:1.5rem;border-color:rgba(59,130,246,0.2)">
          <h3 style="font-size:1rem;margin-bottom:0.75rem;display:flex;align-items:center;gap:0.5rem">
            <i class="fas fa-globe" style="color:var(--color-info)"></i> Official Links
          </h3>
          <?php if ($form['official_website']): ?>
          <div style="margin-bottom:0.5rem">
            <div style="font-size:0.75rem;color:var(--color-text-3);margin-bottom:0.25rem">Official Website</div>
            <a href="<?= htmlspecialchars($form['official_website']) ?>" target="_blank" 
               style="color:var(--color-info);font-size:0.9rem;word-break:break-all">
              <?= htmlspecialchars($form['official_website']) ?> <i class="fas fa-external-link-alt" style="font-size:0.75rem"></i>
            </a>
          </div>
          <?php endif; ?>
          <?php if ($form['form_link']): ?>
          <div>
            <div style="font-size:0.75rem;color:var(--color-text-3);margin-bottom:0.25rem">Direct Application Link</div>
            <a href="<?= htmlspecialchars($form['form_link']) ?>" target="_blank"
               style="color:var(--color-accent);font-size:0.9rem;word-break:break-all">
              <?= htmlspecialchars($form['form_link']) ?> <i class="fas fa-external-link-alt" style="font-size:0.75rem"></i>
            </a>
          </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Sidebar / CTA Panel -->
      <div style="position:sticky;top:90px">
        <!-- Fee Card -->
        <div class="card" style="margin-bottom:1rem;border-color:rgba(108,99,255,0.3)">
          <h3 style="font-size:1rem;margin-bottom:1.25rem;text-align:center">💰 Fee Details</h3>
          <div style="display:flex;flex-direction:column;gap:0.75rem;margin-bottom:1.25rem">
            <div style="display:flex;justify-content:space-between;font-size:0.9rem">
              <span style="color:var(--color-text-2)">Official Govt. Fee</span>
              <span style="font-weight:600">
                <?= floatval($form['official_fee']) == 0 ? '<span style="color:var(--color-success)">FREE</span>' : '₹' . number_format($form['official_fee'], 0) ?>
              </span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:0.9rem">
              <span style="color:var(--color-text-2)">5MinuteForm Fee</span>
              <span style="font-weight:600">₹<?= number_format($form['system_fee'], 0) ?></span>
            </div>
            <div style="height:1px;background:var(--color-border)"></div>
            <div style="display:flex;justify-content:space-between;font-size:1rem">
              <span style="font-weight:700">Total</span>
              <span style="font-weight:800;font-size:1.1rem;color:var(--color-primary)">₹<?= number_format($totalFee, 0) ?></span>
            </div>
          </div>

          <!-- Apply Button -->
          <?php if ($currentUser): ?>
          <a href="booking.php?form=<?= $id ?>" class="btn btn-primary w-100 mb-2">
            <i class="fas fa-paper-plane"></i> Apply Online Now
          </a>
          <?php else: ?>
          <a href="login.php?redirect=<?= urlencode('booking.php?form='.$id) ?>" class="btn btn-primary w-100 mb-2">
            <i class="fas fa-sign-in-alt"></i> Login to Apply
          </a>
          <?php endif; ?>

          <a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode($waFormMsg) ?>" target="_blank" class="btn btn-whatsapp w-100">
            <i class="fab fa-whatsapp"></i> Apply via WhatsApp
          </a>

          <!-- Set Alert -->
          <?php if ($currentUser): ?>
          <form method="POST">
            <input type="hidden" name="action" value="set_alert">
            <button type="submit" class="btn btn-outline w-100 mt-2" style="font-size:0.85rem">
              <i class="fas fa-bell"></i> Set Alert (Notify When Opens)
            </button>
          </form>
          <?php endif; ?>
        </div>

        <!-- Priority Slots Teaser -->
        <div class="card" style="border-color:rgba(16,185,129,0.2);padding:1rem">
          <div style="display:flex;align-items:center;gap:0.6rem;font-size:0.88rem;font-weight:600;margin-bottom:0.75rem">
            <i class="fas fa-bolt" style="color:var(--color-accent)"></i> Priority Slots Available
          </div>
          <p style="font-size:0.8rem;color:var(--color-text-2)">Choose how quickly you want your form submitted — express same-day or standard 5-day service.</p>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;margin-top:0.75rem">
            <div style="text-align:center;padding:0.6rem;background:rgba(239,68,68,0.1);border-radius:8px;border:1px solid rgba(239,68,68,0.2)">
              <div style="font-size:0.7rem;color:#F87171;font-weight:700">SAME DAY</div>
              <div style="font-size:0.8rem;font-weight:600">+₹200</div>
            </div>
            <div style="text-align:center;padding:0.6rem;background:rgba(16,185,129,0.1);border-radius:8px;border:1px solid rgba(16,185,129,0.2)">
              <div style="font-size:0.7rem;color:#34D399;font-weight:700">5 DAYS</div>
              <div style="font-size:0.8rem;font-weight:600">Standard</div>
            </div>
          </div>
        </div>

        <!-- Share -->
        <div class="card" style="padding:1rem;margin-top:1rem">
          <div style="font-size:0.82rem;font-weight:600;margin-bottom:0.6rem;color:var(--color-text-2)">Share this Form</div>
          <div style="display:flex;gap:0.5rem">
            <a href="https://wa.me/?text=<?= urlencode("Check this form: {$form['title']} — " . SITE_URL . '/form-detail.php?id=' . $id) ?>"
               target="_blank" class="btn btn-whatsapp btn-sm" style="flex:1;justify-content:center">
              <i class="fab fa-whatsapp"></i>
            </a>
            <button onclick="navigator.clipboard.writeText('<?= SITE_URL ?>/form-detail.php?id=<?= $id ?>');showToast('Link copied!','success')"
                    class="btn btn-outline btn-sm" style="flex:1">
              <i class="fas fa-copy"></i> Copy Link
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<style>
@media (max-width: 900px) {
  section .container > div[style*="grid-template-columns:1fr 340px"] {
    grid-template-columns: 1fr !important;
  }
  section .container > div > div[style*="sticky"] {
    position: relative !important;
    top: auto !important;
  }
}
</style>

<?php include 'includes/footer.php'; ?>
