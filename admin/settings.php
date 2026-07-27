<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$error = $success = '';

$settingKeys = [
    'site_name' => 'Site Name',
    'site_tagline' => 'Site Tagline',
    'whatsapp_number' => 'WhatsApp Number',
    'whatsapp_message' => 'Default WhatsApp Message',
    'system_fee_default' => 'Default Service Fee (₹)',
    'razorpay_key_id' => 'Razorpay Key ID',
    'razorpay_key_secret' => 'Razorpay Key Secret',
    'fast2sms_key' => 'Fast2SMS API Key',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($settingKeys as $key => $label) {
        $value = sanitize($_POST[$key] ?? '');
        try {
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([$key, $value]);
        } catch (Exception $e) {}
    }
    $success = 'Settings saved successfully!';
}

// Load current values
$settings = [];
$stmt = $db->query("SELECT * FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$pageTitle = 'Settings — Admin';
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
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <h2>Settings</h2>
    </div>
    <div class="admin-content">
      <?php if ($success): ?>
      <div class="alert alert-success"><?= $success ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-error"><?= $error ?></div>
      <?php endif; ?>

      <div class="card" style="max-width:600px">
        <form method="POST">
          <?php foreach ($settingKeys as $key => $label): ?>
          <div class="form-group">
            <label class="form-label"><?= $label ?></label>
            <?php if (in_array($key, ['whatsapp_message'])): ?>
            <textarea name="<?= $key ?>" class="form-control" rows="2"><?= htmlspecialchars($settings[$key] ?? '') ?></textarea>
            <?php else: ?>
            <input type="<?= str_contains($label, 'Secret') ? 'password' : 'text' ?>" name="<?= $key ?>" class="form-control" value="<?= htmlspecialchars($settings[$key] ?? '') ?>">
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
          <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
        </form>
      </div>

      <div class="card" style="max-width:600px;margin-top:2rem">
        <h3 style="font-size:1rem;margin-bottom:1rem">Database Info</h3>
        <div style="font-size:0.85rem;color:var(--color-text-2)">
          <p>Database: <?= DB_NAME ?></p>
          <p>Host: <?= DB_HOST ?></p>
          <p style="margin-top:0.5rem;font-size:0.8rem">
            <i class="fas fa-info-circle"></i> 
            To update SMS/Razorpay credentials, edit <code>includes/config.php</code> directly or use the settings above.
          </p>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
