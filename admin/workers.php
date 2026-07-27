<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$error = $success = '';
$editWorker = null;

// Handle delete
if ($_GET['action'] === 'delete' && ($id = intval($_GET['id'] ?? 0))) {
    $db->prepare("DELETE FROM workers WHERE id = ?")->execute([$id]);
    $_SESSION['flash'][] = ['msg' => 'Worker deleted.', 'type' => 'success'];
    header('Location: workers.php');
    exit;
}

// Toggle active
if ($_GET['action'] === 'toggle_active' && ($id = intval($_GET['id'] ?? 0))) {
    $db->prepare("UPDATE workers SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
    header('Location: workers.php');
    exit;
}

// Load for edit
if (($id = intval($_GET['edit'] ?? 0))) {
    $stmt = $db->prepare("SELECT * FROM workers WHERE id = ?");
    $stmt->execute([$id]);
    $editWorker = $stmt->fetch();
}

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $phone = preg_replace('/\D/', '', trim($_POST['phone'] ?? ''));
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$name || !$phone) {
        $error = 'Name and phone are required.';
    } else {
        try {
            if ($editWorker) {
                $sql = "UPDATE workers SET name = ?, phone = ?, email = ?" . ($password ? ", password = ?" : "") . " WHERE id = ?";
                $params = [$name, $phone, $email];
                if ($password) $params[] = password_hash($password, PASSWORD_DEFAULT);
                $params[] = $editWorker['id'];
                $db->prepare($sql)->execute($params);
                $success = 'Worker updated.';
            } else {
                if (!$password) { $error = 'Password is required for new workers.'; }
                else {
                    $db->prepare("INSERT INTO workers (name, phone, email, password) VALUES (?,?,?,?)")
                       ->execute([$name, $phone, $email, password_hash($password, PASSWORD_DEFAULT)]);
                    $success = 'Worker created.';
                }
            }
            if ($success) {
                $_SESSION['flash'][] = ['msg' => $success, 'type' => 'success'];
                header('Location: workers.php');
                exit;
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

$workers = $db->query("SELECT * FROM workers ORDER BY created_at DESC")->fetchAll();
$pageTitle = 'Manage Workers — Admin';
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
      <h2>Workers</h2>
      <button class="btn btn-primary btn-sm" onclick="document.getElementById('worker-modal').classList.add('open')"><i class="fas fa-plus"></i> Add Worker</button>
    </div>
    <div class="admin-content">
      <div class="card">
        <div class="table-container" style="border:none;padding:0">
          <table>
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Completed</th><th>Active</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($workers as $w): ?>
              <tr>
                <td style="font-weight:600"><?= htmlspecialchars($w['name']) ?></td>
                <td><?= htmlspecialchars($w['phone']) ?></td>
                <td style="font-size:0.85rem"><?= htmlspecialchars($w['email'] ?? '-') ?></td>
                <td><?= intval($w['completed_orders']) ?></td>
                <td><a href="?action=toggle_active&id=<?= $w['id'] ?>" style="color:<?= $w['is_active'] ? 'var(--color-success)' : 'var(--color-error)' ?>"><i class="fas <?= $w['is_active'] ? 'fa-check-circle' : 'fa-times-circle' ?>"></i></a></td>
                <td>
                  <a href="?edit=<?= $w['id'] ?>" class="btn btn-outline btn-sm btn-icon"><i class="fas fa-edit"></i></a>
                  <a href="?action=delete&id=<?= $w['id'] ?>" class="btn btn-outline btn-sm btn-icon" onclick="return confirm('Delete?')" style="color:var(--color-error)"><i class="fas fa-trash"></i></a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($workers)): ?>
              <tr><td colspan="6" style="text-align:center;color:var(--color-text-2)">No workers yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<div class="modal-overlay" id="worker-modal">
  <div class="modal" style="max-width:500px">
    <div class="modal-header">
      <h3><?= $editWorker ? 'Edit Worker' : 'Add Worker' ?></h3>
      <button class="modal-close" onclick="document.getElementById('worker-modal').classList.remove('open')">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Name *</label>
          <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editWorker['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone *</label>
          <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($editWorker['phone'] ?? '') ?>" maxlength="10" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editWorker['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Password <?= $editWorker ? '(leave blank to keep current)' : '*' ?></label>
          <input type="password" name="password" class="form-control" <?= $editWorker ? '' : 'required' ?>>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('worker-modal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $editWorker ? 'Update' : 'Create' ?></button>
      </div>
    </form>
  </div>
</div>

<?php if ($editWorker): ?>
<script>document.addEventListener('DOMContentLoaded', () => document.getElementById('worker-modal').classList.add('open'));</script>
<?php endif; ?>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
