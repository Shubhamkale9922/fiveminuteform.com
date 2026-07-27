<?php
// ============================================================
// fiveminuteform.in — Worker Login
// ============================================================
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (isWorkerLoggedIn()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM workers WHERE (email = ? OR phone = ?) AND is_active = 1");
    $stmt->execute([$email, $email]);
    $worker = $stmt->fetch();

    if ($worker && password_verify($password, $worker['password_hash'])) {
        loginWorker($worker['id']);
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid credentials. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Worker Login — 5MinuteForm</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem;background:radial-gradient(ellipse at 50% 0%, rgba(0,212,170,0.08), transparent)">
  <div style="width:100%;max-width:400px">
    <div style="text-align:center;margin-bottom:2rem">
      <div style="width:56px;height:56px;border-radius:16px;background:linear-gradient(135deg,#00D4AA,#0891B2);display:flex;align-items:center;justify-content:center;font-size:1.4rem;margin:0 auto 1rem">
        👷
      </div>
      <h2 style="font-family:var(--font-display)">Worker Portal</h2>
      <p style="color:var(--color-text-2);font-size:0.88rem">5MinuteForm Worker Login</p>
    </div>

    <div class="card" style="padding:2rem">
      <?php if ($error): ?>
      <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= $error ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="form-group">
          <label class="form-label">Email / Phone</label>
          <input type="text" name="email" class="form-control" placeholder="worker@example.com" required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="••••••••" required>
          <div style="font-size:0.72rem;color:var(--color-text-3);margin-top:0.3rem">Default: Worker@123</div>
        </div>
        <button type="submit" class="btn btn-primary w-100" style="background:linear-gradient(135deg,#00D4AA,#0891B2)">
          <i class="fas fa-sign-in-alt"></i> Login to Worker Panel
        </button>
      </form>
    </div>

    <div style="text-align:center;margin-top:1rem">
      <a href="<?= SITE_URL ?>/index.php" style="color:var(--color-text-2);font-size:0.85rem">← Back to Website</a>
    </div>
  </div>
</div>
</body>
</html>
