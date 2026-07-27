<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireWorker();

$db = getDB();
$workerId = $_SESSION['worker_id'];

$stmt = $db->prepare("SELECT ws.*, o.order_number, f.title as form_title FROM worker_submissions ws JOIN orders o ON ws.order_id = o.id JOIN forms f ON o.form_id = f.id WHERE ws.worker_id = ? ORDER BY ws.submitted_at DESC LIMIT 100");
$stmt->execute([$workerId]);
$submissions = $stmt->fetchAll();

$workerSt = $db->prepare("SELECT * FROM workers WHERE id = ?");
$workerSt->execute([$workerId]);
$worker = $workerSt->fetch();
if (!$worker) { logoutWorker(); header('Location: login.php'); exit; }

$pageTitle = 'My Submissions — Worker';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    .admin-sidebar { border-right-color: rgba(20,184,166,0.3); }
    .admin-sidebar-brand .navbar-brand-icon { background: linear-gradient(135deg,#14B8A6,#0D9488) !important; }
    .admin-nav-link.active { color: #14B8A6 !important; border-left-color: #14B8A6 !important; }
  </style>
</head>
<body>
<div class="admin-layout">
  <aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
      <a href="dashboard.php" class="navbar-brand" style="display:inline-flex;gap:0.5rem;font-family:var(--font-display);font-weight:800;font-size:1.1rem">
        <div class="navbar-brand-icon" style="width:34px;height:34px;font-size:0.9rem"><i class="fas fa-bolt"></i></div>
        <span><span class="brand-5">5</span><span class="brand-min">Minute</span><span class="brand-form">Form</span></span>
      </a>
      <div style="font-size:0.7rem;color:var(--color-text-3);margin-top:0.2rem">Worker Panel</div>
    </div>
    <nav class="admin-nav">
      <a href="dashboard.php" class="admin-nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
      <a href="submissions.php" class="admin-nav-link active"><i class="fas fa-history"></i> My Submissions</a>
      <hr style="border-color:var(--color-border);margin:1rem 0">
      <a href="<?= SITE_URL ?>/index.php" class="admin-nav-link" style="color:var(--color-text-3)"><i class="fas fa-globe"></i> View Site</a>
      <a href="dashboard.php?action=logout" class="admin-nav-link" style="color:var(--color-error)"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
  </aside>
  <main class="admin-main">
    <div class="admin-topbar">
      <h2>My Submissions</h2>
      <div style="display:flex;align-items:center;gap:1rem;font-size:0.85rem">
        <span style="color:var(--color-text-2)">👤 <?= htmlspecialchars($worker['name']) ?></span>
      </div>
    </div>
    <div class="admin-content">
      <div class="card">
        <h3 style="font-size:1rem;margin-bottom:1.25rem">Submission History</h3>
        <?php if (empty($submissions)): ?>
        <p style="color:var(--color-text-2);text-align:center;padding:2rem">No submissions yet.</p>
        <?php else: ?>
        <div class="table-container" style="border:none;padding:0">
          <table>
            <thead><tr><th>#</th><th>Order</th><th>Form</th><th>Submission ID</th><th>Notes</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($submissions as $i => $s): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td style="font-family:monospace;font-size:0.8rem;font-weight:600"><?= htmlspecialchars($s['order_number']) ?></td>
                <td style="font-size:0.85rem"><?= htmlspecialchars($s['form_title']) ?></td>
                <td style="font-family:monospace;font-size:0.8rem"><?= htmlspecialchars($s['submission_number'] ?? '-') ?></td>
                <td style="font-size:0.82rem;color:var(--color-text-2)"><?= htmlspecialchars($s['notes'] ?? '-') ?></td>
                <td style="font-size:0.82rem;color:var(--color-text-2)"><?= date('d M Y H:i', strtotime($s['submitted_at'])) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
