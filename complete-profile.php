<?php
// ============================================================
// fiveminuteform.in — Complete Profile (after first OTP login)
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$redirect = sanitize($_GET['redirect'] ?? 'dashboard.php');
$user     = getCurrentUser();
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $city  = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');

    if (empty($name)) {
        $error = 'Name is required.';
    } else {
        $db = getDB();
        $profilePhoto = null;
        if (!empty($_FILES['profile_photo']['name'])) {
            $uploadResult = uploadFile($_FILES['profile_photo'], 'profiles');
            if (!isset($uploadResult['error'])) {
                $profilePhoto = $uploadResult['path'];
            }
        }
        if ($profilePhoto) {
            $stmt = $db->prepare("UPDATE users SET name=?, email=?, city=?, state=?, profile_photo=? WHERE id=?");
            $stmt->execute([$name, $email, $city, $state, $profilePhoto, $_SESSION['user_id']]);
        } else {
            $stmt = $db->prepare("UPDATE users SET name=?, email=?, city=?, state=? WHERE id=?");
            $stmt->execute([$name, $email, $city, $state, $_SESSION['user_id']]);
        }
        $_SESSION['flash'][] = ['msg' => 'Welcome to 5MinuteForm, ' . $name . '! 🎉', 'type' => 'success'];
        header('Location: ' . $redirect);
        exit;
    }
}

$pageTitle = 'Complete Profile — fiveminuteform.in';
?>
<?php include 'includes/header.php'; ?>

<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:6rem 1rem 2rem">
  <div style="width:100%;max-width:480px">
    <div class="card" style="padding:2rem">
      <div style="text-align:center;margin-bottom:2rem">
        <div style="font-size:2.5rem;margin-bottom:0.75rem">👋</div>
        <h2 style="font-size:1.3rem">Welcome to 5MinuteForm!</h2>
        <p style="color:var(--color-text-2);font-size:0.88rem">Just a few details to complete your profile</p>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <div class="form-group" style="text-align:center">
          <label class="form-label">Profile Photo (Optional)</label>
          <div style="display:flex;flex-direction:column;align-items:center;gap:0.5rem">
            <?php if (!empty($user['profile_photo'])): ?>
            <img src="<?= SITE_URL . '/' . htmlspecialchars($user['profile_photo']) ?>" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid var(--color-primary)">
            <?php else: ?>
            <div style="width:80px;height:80px;border-radius:50%;background:var(--color-bg-card);border:2px dashed var(--color-border);display:flex;align-items:center;justify-content:center;font-size:2rem;color:var(--color-text-3)">📷</div>
            <?php endif; ?>
            <input type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.webp" style="font-size:0.82rem;max-width:200px">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control" placeholder="Rahul Sharma"
                 value="<?= htmlspecialchars($user['name'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="rahul@example.com"
                 value="<?= htmlspecialchars($user['email'] ?? '') ?>">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
          <div class="form-group">
            <label class="form-label">City</label>
            <input type="text" name="city" class="form-control" placeholder="Mumbai"
                   value="<?= htmlspecialchars($user['city'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">State</label>
            <input type="text" name="state" class="form-control" placeholder="Maharashtra"
                   value="<?= htmlspecialchars($user['state'] ?? '') ?>">
          </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 btn-lg">
          <i class="fas fa-check"></i> Complete Profile
        </button>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
