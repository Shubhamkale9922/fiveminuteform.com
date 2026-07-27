<?php
// ============================================================
// fiveminuteform.in — Hero Landing Page
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$pageTitle = 'fiveminuteform.in — Government Forms Made Easy in 5 Minutes';
$metaDesc  = 'Fill government forms online in 5 minutes! SSC, UPSC, Railway, Bank, Army forms. Expert assistance, secure document upload. WhatsApp support available 24/7.';

$featuredForms = getFeaturedForms(6);
$waNumber = getSetting('whatsapp_number') ?: WHATSAPP_NUMBER;
$waMsg    = getSetting('whatsapp_message') ?: 'Hello! I want to fill a government form. Please help me.';
?>
<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero">
  <div class="hero-bg">
    <div class="hero-bg-orb hero-bg-orb-1"></div>
    <div class="hero-bg-orb hero-bg-orb-2"></div>
    <div class="hero-grid"></div>
  </div>

  <div class="container" style="width:100%">
    <div class="hero-content">
      <!-- Badge -->
      <div class="hero-badge">
        <span class="hero-badge-dot"></span>
        🇮🇳 India's Fastest Form Filling Service
      </div>

      <!-- Headline -->
      <h1>
        Fill Any Government Form<br>
        <span class="gradient-text">In Just 5 Minutes</span>
      </h1>

      <p>Search any government, bank, railway or defence form. Upload documents, pay the fee, and our experts fill & submit it for you — fast and secure.</p>

      <!-- Search Bar -->
      <form id="hero-search-form">
        <div class="hero-search">
          <i class="fas fa-search" style="padding-left:1rem;color:var(--color-text-3)"></i>
          <input type="text" id="hero-search-input" placeholder="Search SSC, UPSC, Railway, Bank forms..." autocomplete="off">
          <button type="submit" class="btn btn-primary">Search</button>
        </div>
      </form>

      <!-- Popular Tags -->
      <div style="display:flex;gap:0.5rem;flex-wrap:wrap;justify-content:center;margin-bottom:2rem">
        <?php
        $popularTags = ['SSC CGL','UPSC 2025','Railway NTPC','SBI PO','Army Agniveer','IBPS Clerk'];
        foreach ($popularTags as $tag):
        ?>
        <a href="forms.php?search=<?= urlencode($tag) ?>" style="padding:0.3rem 0.75rem;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:9999px;font-size:0.78rem;color:var(--color-text-2);transition:all 0.2s"
           onmouseover="this.style.borderColor='var(--color-primary)';this.style.color='var(--color-primary-l)'"
           onmouseout="this.style.borderColor='rgba(255,255,255,0.1)';this.style.color='var(--color-text-2)'">
          <?= $tag ?>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- CTA Buttons -->
      <div class="hero-actions">
        <a href="forms.php" class="btn btn-primary btn-lg">
          <i class="fas fa-file-alt"></i> Browse All Forms
        </a>
        <a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode($waMsg) ?>" target="_blank" class="btn btn-whatsapp btn-lg">
          <i class="fab fa-whatsapp"></i> Chat on WhatsApp
        </a>
      </div>

      <!-- Stats -->
      <div class="hero-stats">
        <div class="hero-stat">
          <div class="hero-stat-number" data-count="5000" data-suffix="+">0+</div>
          <div class="hero-stat-label">Forms Submitted</div>
        </div>
        <div class="hero-stat">
          <div class="hero-stat-number" data-count="200" data-suffix="+">0+</div>
          <div class="hero-stat-label">Forms Listed</div>
        </div>
        <div class="hero-stat">
          <div class="hero-stat-number" data-count="98" data-suffix="%">0%</div>
          <div class="hero-stat-label">Success Rate</div>
        </div>
        <div class="hero-stat">
          <div class="hero-stat-number" data-count="24" data-suffix="/7">0/7</div>
          <div class="hero-stat-label">Support Available</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="section" style="background:var(--color-bg-2)">
  <div class="container">
    <div class="section-title">
      <h2>How It <span class="gradient-text">Works</span></h2>
      <p>Fill any government form in 3 simple steps — no hassle, no confusion</p>
    </div>

    <div class="steps-grid">
      <div class="step-card">
        <div class="step-number">1</div>
        <h3>Search & Select Form</h3>
        <p>Browse or search from 200+ government, bank, railway and defence forms. See eligibility, fees, and required documents.</p>
      </div>
      <div class="step-card">
        <div class="step-number">2</div>
        <h3>Upload Documents</h3>
        <p>Create your account, upload documents securely, choose your priority slot and pay the small service fee.</p>
      </div>
      <div class="step-card">
        <div class="step-number">3</div>
        <h3>We Fill & Submit</h3>
        <p>Our expert workers fill and submit the form on the official portal. You get real-time updates and confirmation.</p>
      </div>
      <div class="step-card" style="position:relative;border-color:rgba(37,211,102,0.3)">
        <div style="position:absolute;top:1rem;right:1rem;font-size:0.7rem;background:rgba(37,211,102,0.15);color:#34D399;padding:0.2rem 0.6rem;border-radius:9999px;font-weight:700">INSTANT</div>
        <div class="step-number" style="background:linear-gradient(135deg,#25D366,#128C7E)">💬</div>
        <h3>Or — WhatsApp Us!</h3>
        <p>Not sure about the process? Just WhatsApp us with your form details. We'll guide you personally, right now.</p>
      </div>
    </div>
  </div>
</section>

<!-- Featured Forms -->
<?php if ($featuredForms): ?>
<section class="section">
  <div class="container">
    <div class="section-title">
      <h2>🔥 Featured <span class="gradient-text">Forms</span></h2>
      <p>Most popular and latest government forms — apply now before deadline!</p>
    </div>

    <div class="forms-grid">
      <?php foreach ($featuredForms as $form):
        $days = daysLeft($form['last_date']);
        $isUrgent = $days !== null && $days <= 7 && $days >= 0;
        $catColor = getCategoryColor($form['category']);
        $catIcon  = getCategoryIcon($form['category']);
        $catLabel = getCategoryLabel($form['category']);
        $waFormMsg = $form['whatsapp_message'] ?: "Hello! I want to apply for *{$form['title']}*. Please help.";
      ?>
      <div class="form-card" onclick="window.location.href='form-detail.php?id=<?= $form['id'] ?>'" style="cursor:pointer">
        <div class="form-card-header">
          <div class="form-card-icon" style="background:<?= $catColor ?>22;color:<?= $catColor ?>">
            <i class="fas <?= $catIcon ?>"></i>
          </div>
          <div style="flex:1">
            <span class="badge badge-<?= $form['category'] ?>"><?= $catLabel ?></span>
          </div>
          <?php if ($form['is_featured']): ?><span style="font-size:0.75rem;color:#FCD34D">⭐</span><?php endif; ?>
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
            <a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode($waFormMsg) ?>" target="_blank"
               class="btn btn-whatsapp btn-sm" onclick="event.stopPropagation()">
              <i class="fab fa-whatsapp"></i>
            </a>
            <a href="form-detail.php?id=<?= $form['id'] ?>" class="btn btn-primary btn-sm" onclick="event.stopPropagation()">
              Apply
            </a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="text-align:center;margin-top:2rem">
      <a href="forms.php" class="btn btn-outline btn-lg">
        <i class="fas fa-th-large"></i> View All Forms
      </a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Categories Section -->
<section class="section" style="background:var(--color-bg-2)">
  <div class="container">
    <div class="section-title">
      <h2>Browse by <span class="gradient-text">Category</span></h2>
      <p>Find the right form from government, banking, railway, defence and more</p>
    </div>

    <div class="steps-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr))">
      <?php
      $categories = [
        ['government', 'Government', 'fa-landmark', '#6C63FF'],
        ['bank',       'Banking',    'fa-university','#F59E0B'],
        ['railway',    'Railway',    'fa-train',     '#3B82F6'],
        ['defence',    'Defence',    'fa-shield-alt','#EF4444'],
        ['education',  'Education',  'fa-graduation-cap','#8B5CF6'],
        ['local',      'Local/State','fa-map-marker-alt','#10B981'],
        ['private',    'Private',    'fa-building',  '#FF6B35'],
      ];
      foreach ($categories as [$cat, $label, $icon, $color]):
      ?>
      <a href="forms.php?category=<?= $cat ?>" class="step-card" style="text-decoration:none;padding:1.5rem 1rem">
        <div style="width:52px;height:52px;border-radius:16px;background:<?= $color ?>22;color:<?= $color ?>;display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 1rem">
          <i class="fas <?= $icon ?>"></i>
        </div>
        <h3 style="font-size:0.9rem;margin-bottom:0"><?= $label ?></h3>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- WhatsApp CTA Section -->
<section class="section">
  <div class="container">
    <div class="whatsapp-section">
      <div style="font-size:3rem;margin-bottom:1rem">💬</div>
      <h2>Not Sure Which Form? <span style="color:#25D366">Ask on WhatsApp!</span></h2>
      <p>Our experts are available 24/7. Just tell us what you need — job, license, scholarship, scheme — and we'll find & fill the right form for you.</p>
      <a href="https://wa.me/<?= $waNumber ?>?text=<?= urlencode('Hello! I need help finding and filling a government form. Can you guide me?') ?>" 
         target="_blank" class="btn btn-whatsapp btn-lg">
        <i class="fab fa-whatsapp"></i> Start WhatsApp Chat
      </a>
      <div style="margin-top:1.5rem;display:flex;gap:2rem;justify-content:center;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.85rem;color:var(--color-text-2)">
          <i class="fas fa-check-circle" style="color:#25D366"></i> Free consultation
        </div>
        <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.85rem;color:var(--color-text-2)">
          <i class="fas fa-check-circle" style="color:#25D366"></i> Hindi & English support
        </div>
        <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.85rem;color:var(--color-text-2)">
          <i class="fas fa-check-circle" style="color:#25D366"></i> Instant reply
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
  <div class="container">
    <div class="stats-grid">
      <div class="text-center">
        <div class="stat-number gradient-text" data-count="5000" data-suffix="+">5000+</div>
        <div class="stat-label">Forms Submitted</div>
      </div>
      <div class="text-center">
        <div class="stat-number gradient-text" data-count="200" data-suffix="+">200+</div>
        <div class="stat-label">Forms Listed</div>
      </div>
      <div class="text-center">
        <div class="stat-number gradient-text" data-count="50" data-suffix="+">50+</div>
        <div class="stat-label">Expert Workers</div>
      </div>
      <div class="text-center">
        <div class="stat-number gradient-text" data-count="98" data-suffix="%">98%</div>
        <div class="stat-label">Success Rate</div>
      </div>
      <div class="text-center">
        <div class="stat-number gradient-text" data-count="10000" data-suffix="+">10000+</div>
        <div class="stat-label">Happy Users</div>
      </div>
    </div>
  </div>
</section>

<!-- Testimonials -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <h2>What Our <span class="gradient-text">Users Say</span></h2>
      <p>Thousands of students and job seekers trust 5MinuteForm</p>
    </div>
    <div class="steps-grid" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
      <?php
      $testimonials = [
        ['Rahul Sharma', 'SSC CGL Applied', 'Excellent service! They filled my SSC CGL form in minutes and guided me through every step. Highly recommended!', 5, 'RS'],
        ['Priya Patel',  'SBI PO Applied',  'I was confused about the bank form process. The WhatsApp support was instant and so helpful. Got my form submitted in time!', 5, 'PP'],
        ['Amit Kumar',   'Army Agniveer',   'Shukriya bhai! Maine WhatsApp kiya aur 10 minutes mein mera form submit ho gaya. Bahut acchi service hai.', 5, 'AK'],
      ];
      foreach ($testimonials as [$name, $subtitle, $review, $stars, $initials]):
      ?>
      <div class="card">
        <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1rem">
          <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--color-primary),var(--color-secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.9rem;flex-shrink:0">
            <?= $initials ?>
          </div>
          <div>
            <div style="font-weight:700;font-size:0.9rem"><?= $name ?></div>
            <div style="font-size:0.75rem;color:var(--color-text-2)"><?= $subtitle ?></div>
          </div>
          <div style="margin-left:auto;color:#FCD34D;font-size:0.8rem"><?= str_repeat('★', $stars) ?></div>
        </div>
        <p style="font-size:0.87rem;color:var(--color-text-2);font-style:italic">"<?= $review ?>"</p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Final CTA -->
<section class="section" style="background:var(--color-bg-2)">
  <div class="container" style="text-align:center">
    <h2 style="margin-bottom:1rem">Ready to <span class="gradient-text">Get Started?</span></h2>
    <p style="color:var(--color-text-2);max-width:480px;margin:0 auto 2rem">Join thousands of people who have successfully submitted their government forms through 5MinuteForm.</p>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <a href="<?= isLoggedIn() ? 'dashboard.php' : 'login.php' ?>" class="btn btn-primary btn-lg">
        <i class="fas fa-rocket"></i> <?= isLoggedIn() ? 'Go to Dashboard' : 'Create Free Account' ?>
      </a>
      <a href="forms.php" class="btn btn-outline btn-lg">
        <i class="fas fa-search"></i> Browse Forms
      </a>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
