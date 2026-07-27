<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isAdminLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$username || !$password) {
        $error = 'Please enter username and password.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM admins WHERE email = ? OR username = ? LIMIT 1");
        $stmt->execute([$username, $username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            loginAdmin($admin['id']);
            $_SESSION['admin_name'] = $admin['name'] ?? 'Admin';
            header('Location: index.php');
            exit;
        }
        $error = 'Invalid credentials.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — fiveminuteform.in</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body { background: radial-gradient(ellipse 60% 60% at 50% 0%, rgba(108,99,255,0.08), transparent); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
    .login-card { width: 100%; max-width: 400px; }
    .admin-logo { text-align: center; margin-bottom: 2rem; }
    .admin-logo h1 { font-size: 1.5rem; font-weight: 800; font-family: var(--font-display); }
    .admin-logo small { color: var(--color-text-3); font-size: 0.8rem; }
  </style>
</head>
<body>
  <div class="login-card">
    <div class="admin-logo">
      <a href="index.php" class="navbar-brand" style="justify-content:center;display:inline-flex;gap:0.6rem;font-size:1.5rem;font-family:var(--font-display);font-weight:800;margin-bottom:0.5rem">
        <div class="navbar-brand-icon" style="width:42px;height:42px;font-size:1.1rem"><i class="fas fa-shield-alt"></i></div>
        <span><span class="brand-5">5</span><span class="brand-min">Minute</span><span class="brand-form">Form</span></span>
      </a>
      <small>Admin Panel</small>
    </div>
    <div class="card" style="padding:2rem">
      <h2 style="font-size:1.2rem;margin-bottom:0.4rem">Admin Login</h2>
      <p style="color:var(--color-text-2);font-size:0.85rem;margin-bottom:1.75rem">Sign in to manage the platform</p>
      <?php if ($error): ?>
      <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Email / Username</label>
          <input type="text" name="username" class="form-control" placeholder="admin@fiveminuteform.in" required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="Enter password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 btn-lg"><i class="fas fa-lock"></i> Sign In</button>
      </form>
      <div style="margin-top:1.5rem;text-align:center;font-size:0.82rem">
        <a href="<?= SITE_URL ?>/index.php" style="color:var(--color-text-2)"><i class="fas fa-arrow-left"></i> Back to Home</a>
      </div>
    </div>
  </div>
</body>
</html>
