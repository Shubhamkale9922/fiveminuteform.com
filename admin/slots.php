<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$error = $success = '';

// Handle delete
if ($_GET['action'] === 'delete' && ($id = intval($_GET['id'] ?? 0))) {
    $db->prepare("DELETE FROM slots WHERE id = ?")->execute([$id]);
    $_SESSION['flash'][] = ['msg' => 'Slot deleted.', 'type' => 'success'];
    header('Location: slots.php');
    exit;
}

// Handle toggle availability
if ($_GET['action'] === 'toggle' && ($id = intval($_GET['id'] ?? 0))) {
    $db->prepare("UPDATE slots SET is_available = NOT is_available WHERE id = ?")->execute([$id]);
    header('Location: slots.php');
    exit;
}

// Handle generate slots (bulk create for next 30 days)
if ($_GET['action'] === 'generate') {
    $times = [
        ['09:00:00', 'Morning Slot 9AM'],
        ['10:00:00', 'Morning Slot 10AM'],
        ['11:00:00', 'Morning Slot 11AM'],
        ['14:00:00', 'Afternoon Slot 2PM'],
        ['15:00:00', 'Afternoon Slot 3PM'],
    ];
    $count = 0;
    for ($d = 1; $d <= 30; $d++) {
        $date = date('Y-m-d', strtotime("+$d days"));
        foreach ($times as [$time, $label]) {
            $stmt = $db->prepare("INSERT IGNORE INTO slots (slot_date, slot_time, slot_label, max_capacity) VALUES (?, ?, ?, 10)");
            $stmt->execute([$date, $time, $label]);
            if ($stmt->rowCount()) $count++;
        }
    }
    $_SESSION['flash'][] = ['msg' => "Generated $count new slots for next 30 days.", 'type' => 'success'];
    header('Location: slots.php');
    exit;
}

// Handle add/edit slot
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slotDate = sanitize($_POST['slot_date'] ?? '');
    $slotTime = sanitize($_POST['slot_time'] ?? '');
    $slotLabel = sanitize($_POST['slot_label'] ?? '');
    $maxCapacity = intval($_POST['max_capacity'] ?? 10);
    $editId = intval($_POST['edit_id'] ?? 0);

    if (!$slotDate || !$slotTime) {
        $error = 'Date and time are required.';
    } else {
        try {
            if ($editId) {
                $stmt = $db->prepare("UPDATE slots SET slot_date=?, slot_time=?, slot_label=?, max_capacity=? WHERE id=?");
                $stmt->execute([$slotDate, $slotTime, $slotLabel, $maxCapacity, $editId]);
                $success = 'Slot updated.';
            } else {
                $stmt = $db->prepare("INSERT INTO slots (slot_date, slot_time, slot_label, max_capacity) VALUES (?,?,?,?)");
                $stmt->execute([$slotDate, $slotTime, $slotLabel, $maxCapacity]);
                $success = 'Slot created.';
            }
            if ($success) {
                $_SESSION['flash'][] = ['msg' => $success, 'type' => 'success'];
                header('Location: slots.php');
                exit;
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Get edit data
$editSlot = null;
if (($editId = intval($_GET['edit'] ?? 0))) {
    $stmt = $db->prepare("SELECT * FROM slots WHERE id = ?");
    $stmt->execute([$editId]);
    $editSlot = $stmt->fetch();
}

// Get all slots
$slots = $db->query("SELECT * FROM slots ORDER BY slot_date DESC, slot_time DESC LIMIT 100")->fetchAll();

$pageTitle = 'Manage Slots — Admin';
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
      <h2>Manage Slots</h2>
      <div style="display:flex;gap:0.5rem">
        <a href="?action=generate" class="btn btn-success btn-sm" style="background:var(--color-success);color:#fff" onclick="return confirm('Generate slots for next 30 days?')">
          <i class="fas fa-magic"></i> Auto Generate
        </a>
        <button class="btn btn-primary btn-sm" onclick="document.getElementById('slot-modal').classList.add('open')">
          <i class="fas fa-plus"></i> Add Slot
        </button>
      </div>
    </div>
    <div class="admin-content">
      <div class="card">
        <div class="table-container" style="border:none;padding:0">
          <table>
            <thead>
              <tr><th>Date</th><th>Time</th><th>Label</th><th>Capacity</th><th>Booked</th><th>Available</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($slots as $s): 
                $available = $s['max_capacity'] - $s['booked_count'];
              ?>
              <tr>
                <td><?= formatDate($s['slot_date']) ?></td>
                <td><?= date('h:i A', strtotime($s['slot_time'])) ?></td>
                <td><?= htmlspecialchars($s['slot_label'] ?? '-') ?></td>
                <td><?= $s['max_capacity'] ?></td>
                <td><?= $s['booked_count'] ?></td>
                <td>
                  <span style="color:<?= $available > 0 ? 'var(--color-success)' : 'var(--color-error)' ?>;font-weight:600">
                    <?= $available ?>
                  </span>
                </td>
                <td>
                  <a href="?edit=<?= $s['id'] ?>" class="btn btn-outline btn-sm btn-icon"><i class="fas fa-edit"></i></a>
                  <a href="?action=toggle&id=<?= $s['id'] ?>" class="btn btn-outline btn-sm btn-icon" style="color:<?= $s['is_available'] ? 'var(--color-success)' : 'var(--color-error)' ?>">
                    <i class="fas <?= $s['is_available'] ? 'fa-eye' : 'fa-eye-slash' ?>"></i>
                  </a>
                  <a href="?action=delete&id=<?= $s['id'] ?>" class="btn btn-outline btn-sm btn-icon" onclick="return confirm('Delete?')" style="color:var(--color-error)"><i class="fas fa-trash"></i></a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($slots)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--color-text-2)">No slots. Click "Auto Generate" or "Add Slot" to create one.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Add/Edit Slot Modal -->
<div class="modal-overlay" id="slot-modal">
  <div class="modal" style="max-width:500px">
    <div class="modal-header">
      <h3><?= $editSlot ? 'Edit Slot' : 'Add New Slot' ?></h3>
      <button class="modal-close" onclick="document.getElementById('slot-modal').classList.remove('open')">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="edit_id" value="<?= $editSlot['id'] ?? 0 ?>">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Date *</label>
          <input type="date" name="slot_date" class="form-control" value="<?= htmlspecialchars($editSlot['slot_date'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Time *</label>
          <input type="time" name="slot_time" class="form-control" value="<?= htmlspecialchars($editSlot['slot_time'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Label</label>
          <input type="text" name="slot_label" class="form-control" value="<?= htmlspecialchars($editSlot['slot_label'] ?? '') ?>" placeholder="Morning Slot">
        </div>
        <div class="form-group">
          <label class="form-label">Max Capacity</label>
          <input type="number" name="max_capacity" class="form-control" value="<?= intval($editSlot['max_capacity'] ?? 10) ?>" min="1" max="100">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('slot-modal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $editSlot ? 'Update' : 'Create' ?></button>
      </div>
    </form>
  </div>
</div>

<?php if ($editSlot): ?>
<script>document.addEventListener('DOMContentLoaded', () => document.getElementById('slot-modal').classList.add('open'));</script>
<?php endif; ?>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
