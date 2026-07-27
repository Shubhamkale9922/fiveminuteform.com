<?php
// ============================================================
// fiveminuteform.in — All Forms Listing Page
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$pageTitle = 'All Forms — fiveminuteform.in';
$metaDesc  = 'Browse 200+ government, bank, railway, defence and education forms. Filter by category, check eligibility and apply online.';

$category = sanitize($_GET['category'] ?? 'all');
$search   = sanitize($_GET['search'] ?? '');
$page     = max(1, intval($_GET['page'] ?? 1));
$perPage  = 12;

$forms = getAllForms($category === 'all' ? null : $category, $search ?: null, $page, $perPage);
$total = getTotalFormsCount($category === 'all' ? null : $category, $search ?: null);
$totalPages = ceil($total / $perPage);

$waNumber = getSetting('whatsapp_number') ?: WHATSAPP_NUMBER;
?>
<?php include 'includes/header.php'; ?>

<!-- Page Hero -->
<div class="page-hero">
  <div class="container">
    <h1>All <span class="gradient-text">Forms</span></h1>
    <p>Browse <?= $total ?> government, banking, railway, defence and more forms</p>
  </div>
</div>

<!-- Main Content -->
<section class="section-sm">
  <div class="container">

    <!-- Filter Bar -->
    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:2rem">
      <!-- Category Filter -->
      <div class="tab-row" style="flex:1">
        <?php
        $cats = [
          ['all', 'All Forms', 'fa-th'],
          ['government', 'Government', 'fa-landmark'],
          ['bank', 'Banking', 'fa-university'],
          ['railway', 'Railway', 'fa-train'],
          ['defence', 'Defence', 'fa-shield-alt'],
          ['education', 'Education', 'fa-graduation-cap'],
          ['local', 'Local', 'fa-map-marker-alt'],
          ['private', 'Private', 'fa-building'],
        ];
        foreach ($cats as [$val, $label, $icon]):
        ?>
        <button class="filter-btn <?= $category === $val ? 'active' : '' ?>" 
                data-category="<?= $val ?>"
                onclick="window.location.href='forms.php?category=<?= $val ?>&search=<?= urlencode($search) ?>'">
          <i class="fas <?= $icon ?>"></i> <?= $label ?>
        </button>
        <?php endforeach; ?>
      </div>

      <!-- Search -->
      <form method="GET" action="forms.php">
        <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
        <div class="search-bar">
          <input type="text" name="search" id="forms-search" placeholder="Search forms..." 
                 value="<?= htmlspecialchars($search) ?>">
          <button type="submit"><i class="fas fa-search"></i></button>
        </div>
      </form>
    </div>

    <?php if ($search): ?>
    <div class="alert alert-info" style="margin-bottom:1.5rem">
      <i class="fas fa-info-circle"></i>
      Showing results for "<strong><?= htmlspecialchars($search) ?></strong>" — <?= $total ?> form(s) found
      <a href="forms.php?category=<?= $category ?>" style="margin-left:0.5rem;color:var(--color-primary)">Clear search</a>
    </div>
    <?php endif; ?>

    <!-- Forms Grid -->
    <?php if (empty($forms)): ?>
    <div style="text-align:center;padding:4rem 1rem">
      <i class="fas fa-search" style="font-size:3.5rem;color:var(--color-primary);margin-bottom:1rem;display:block"></i>
      <h3>No forms found</h3>
      <p style="color:var(--color-text-2);margin-top:0.5rem">Try a different category or search term</p>
      <a href="forms.php" class="btn btn-primary mt-2">View All Forms</a>
    </div>
    <?php else: ?>
    <div class="forms-grid">
      <?php foreach ($forms as $form):
        $days = daysLeft($form['last_date']);
        $isUrgent = $days !== null && $days <= 7 && $days >= 0;
        $catColor = getCategoryColor($form['category']);
        $catIcon  = getCategoryIcon($form['category']);
        $catLabel = getCategoryLabel($form['category']);
        $waFormMsg = $form['whatsapp_message'] ?: "Hello! I want to apply for *{$form['title']}*. Please guide me.";
      ?>
      <div class="form-card" onclick="window.location.href='form-detail.php?id=<?= $form['id'] ?>'" style="cursor:pointer">
        <div class="form-card-header">
          <div class="form-card-icon" style="background:<?= $catColor ?>22;color:<?= $catColor ?>">
            <i class="fas <?= $catIcon ?>"></i>
          </div>
          <div style="flex:1">
            <span class="badge badge-<?= $form['category'] ?>"><?= $catLabel ?></span>
          </div>
          <?php if ($form['is_featured']): ?>
            <span style="font-size:0.7rem;color:#FCD34D">⭐ Featured</span>
          <?php endif; ?>
        </div>

        <div class="form-card-body">
          <div class="form-card-title"><?= htmlspecialchars($form['title']) ?></div>
          <div class="form-card-desc"><?= htmlspecialchars($form['short_description'] ?? '') ?></div>
          <div class="form-card-meta">
            <?php if ($form['last_date']): ?>
            <div class="form-card-meta-item">
              <i class="fas fa-calendar-alt"></i>
              Last: <?= formatDate($form['last_date']) ?>
            </div>
            <?php endif; ?>
            <?php if ($isUrgent): ?>
              <span style="color:var(--color-error);font-size:0.72rem;font-weight:700">⚡ <?= $days ?> days left</span>
            <?php elseif ($days !== null && $days < 0): ?>
              <span style="color:var(--color-text-3);font-size:0.72rem">Deadline passed</span>
            <?php endif; ?>
            <?php if ($form['age_min'] && $form['age_max']): ?>
            <div class="form-card-meta-item">
              <i class="fas fa-user"></i> Age: <?= $form['age_min'] ?>-<?= $form['age_max'] ?>yr
            </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-card-footer">
          <div>
            <div style="font-size:0.72rem;color:var(--color-text-3)">Govt Fee</div>
            <div style="font-weight:700">
              <?= floatval($form['official_fee']) == 0 ? '<span style="color:var(--color-success)">FREE</span>' : '₹' . number_format($form['official_fee'], 0) ?>
            </div>
          </div>
          <div style="display:flex;gap:0.5rem">
            <a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode($waFormMsg) ?>"
               target="_blank" class="btn btn-whatsapp btn-sm" onclick="event.stopPropagation()" title="Chat on WhatsApp">
              <i class="fab fa-whatsapp"></i>
            </a>
            <a href="form-detail.php?id=<?= $form['id'] ?>" class="btn btn-primary btn-sm" onclick="event.stopPropagation()">
              Details
            </a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a href="forms.php?category=<?= $category ?>&search=<?= urlencode($search) ?>&page=<?= $page-1 ?>" class="page-btn">
          <i class="fas fa-chevron-left"></i>
        </a>
      <?php endif; ?>

      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="forms.php?category=<?= $category ?>&search=<?= urlencode($search) ?>&page=<?= $i ?>" 
           class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>

      <?php if ($page < $totalPages): ?>
        <a href="forms.php?category=<?= $category ?>&search=<?= urlencode($search) ?>&page=<?= $page+1 ?>" class="page-btn">
          <i class="fas fa-chevron-right"></i>
        </a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php endif; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
