<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$error = $success = '';
$editForm = null;

// Handle delete
if ($_GET['action'] === 'delete' && ($id = intval($_GET['id'] ?? 0))) {
    $stmt = $db->prepare("DELETE FROM forms WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['flash'][] = ['msg' => 'Form deleted successfully.', 'type' => 'success'];
    header('Location: forms.php');
    exit;
}

// Handle toggle featured
if ($_GET['action'] === 'toggle_featured' && ($id = intval($_GET['id'] ?? 0))) {
    $stmt = $db->prepare("UPDATE forms SET is_featured = NOT is_featured WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: forms.php');
    exit;
}

// Handle toggle active
if ($_GET['action'] === 'toggle_active' && ($id = intval($_GET['id'] ?? 0))) {
    $stmt = $db->prepare("UPDATE forms SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: forms.php');
    exit;
}

// Load form for editing
if (($id = intval($_GET['edit'] ?? 0))) {
    $stmt = $db->prepare("SELECT * FROM forms WHERE id = ?");
    $stmt->execute([$id]);
    $editForm = $stmt->fetch();
}

// Handle save / update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'title', 'short_description', 'description', 'category', 'eligibility',
        'required_documents', 'tags', 'official_website', 'form_link', 'whatsapp_message',
        'application_start', 'last_date', 'age_min', 'age_max', 'official_fee', 'system_fee'
    ];
    $data = [];
    foreach ($fields as $f) {
        $data[$f] = sanitize($_POST[$f] ?? '');
    }
    $data['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
    $data['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $data['age_min'] = intval($data['age_min'] ?: 0);
    $data['age_max'] = intval($data['age_max'] ?: 0);
    $data['official_fee'] = floatval($data['official_fee'] ?: 0);
    $data['system_fee'] = floatval($data['system_fee'] ?: 0);

    // Handle thumbnail upload
    if (!empty($_FILES['thumbnail']['name'])) {
        $thumbResult = uploadFile($_FILES['thumbnail'], 'forms');
        if (!isset($thumbResult['error'])) {
            $data['thumbnail'] = $thumbResult['path'];
        }
    } elseif ($editForm && !empty($editForm['thumbnail'])) {
        $data['thumbnail'] = $editForm['thumbnail'];
    }

    if (empty($data['title'])) {
        $error = 'Form title is required.';
    } else {
        try {
            if ($editForm) {
                $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
                $data['id'] = $editForm['id'];
                $stmt = $db->prepare("UPDATE forms SET $sets WHERE id = :id");
                $stmt->execute($data);
                $success = 'Form updated successfully!';
            } else {
                $stmt = $db->prepare("INSERT INTO forms (" . implode(',', array_keys($data)) . ") VALUES (" . implode(',', array_fill(0, count($data), '?')) . ")");
                $stmt->execute(array_values($data));
                $success = 'Form created successfully!';
            }
            if ($success) {
                $_SESSION['flash'][] = ['msg' => $success, 'type' => 'success'];
                header('Location: forms.php');
                exit;
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

$forms = $db->query("SELECT * FROM forms ORDER BY created_at DESC")->fetchAll();
$categories = ['government', 'private', 'local', 'bank', 'railway', 'defence', 'education'];
$pageTitle = 'Manage Forms — Admin';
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
      <h2><?= $editForm ? 'Edit Form' : 'Manage Forms' ?></h2>
      <button class="btn btn-primary btn-sm" onclick="document.getElementById('form-modal').classList.add('open')">
        <i class="fas fa-plus"></i> Add Form
      </button>
    </div>
    <div class="admin-content">
      <?php if ($success): ?>
      <div class="alert alert-success"><?= $success ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-error"><?= $error ?></div>
      <?php endif; ?>

      <div class="card">
        <div class="table-container" style="border:none;padding:0">
          <table>
            <thead>
              <tr><th>Title</th><th>Category</th><th>Fee</th><th>Featured</th><th>Active</th><th>Last Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($forms as $f): ?>
              <tr>
                <td style="font-weight:600;font-size:0.85rem"><?= htmlspecialchars($f['title']) ?></td>
                <td><span class="badge badge-<?= $f['category'] ?>"><?= getCategoryLabel($f['category']) ?></span></td>
                <td>₹<?= number_format($f['official_fee'] + $f['system_fee'], 0) ?></td>
                <td><a href="?action=toggle_featured&id=<?= $f['id'] ?>" style="color:<?= $f['is_featured'] ? '#FCD34D' : 'var(--color-text-3)' ?>"><i class="fas fa-star"></i></a></td>
                <td><a href="?action=toggle_active&id=<?= $f['id'] ?>" style="color:<?= $f['is_active'] ? 'var(--color-success)' : 'var(--color-error)' ?>"><i class="fas <?= $f['is_active'] ? 'fa-check-circle' : 'fa-times-circle' ?>"></i></a></td>
                <td style="font-size:0.8rem"><?= $f['last_date'] ? formatDate($f['last_date']) : 'No deadline' ?></td>
                <td>
                  <a href="?edit=<?= $f['id'] ?>" class="btn btn-outline btn-sm btn-icon"><i class="fas fa-edit"></i></a>
                  <a href="?action=delete&id=<?= $f['id'] ?>" class="btn btn-outline btn-sm btn-icon" onclick="return confirm('Delete this form?')" style="color:var(--color-error)"><i class="fas fa-trash"></i></a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($forms)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--color-text-2)">No forms yet. Click "Add Form" to create one.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Add/Edit Form Modal -->
<div class="modal-overlay" id="form-modal">
  <div class="modal" style="max-width:700px">
    <div class="modal-header">
      <h3><?= $editForm ? 'Edit Form' : 'Add New Form' ?></h3>
      <button class="modal-close" onclick="document.getElementById('form-modal').classList.remove('open')">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Title *</label>
          <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editForm['title'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Short Description</label>
          <input type="text" name="short_description" class="form-control" value="<?= htmlspecialchars($editForm['short_description'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($editForm['description'] ?? '') ?></textarea>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category" class="form-control">
              <?php foreach ($categories as $c): ?>
              <option value="<?= $c ?>" <?= ($editForm['category'] ?? '') === $c ? 'selected' : '' ?>><?= getCategoryLabel($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Tags (comma separated)</label>
            <input type="text" name="tags" class="form-control" value="<?= htmlspecialchars($editForm['tags'] ?? '') ?>" placeholder="ssc, cgl, 2026">
          </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem">
          <div class="form-group">
            <label class="form-label">Start Date</label>
            <input type="date" name="application_start" class="form-control" value="<?= htmlspecialchars($editForm['application_start'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Last Date</label>
            <input type="date" name="last_date" class="form-control" value="<?= htmlspecialchars($editForm['last_date'] ?? '') ?>">
          </div>
            <div class="form-group">
              <label class="form-label">Official Website</label>
              <input type="url" name="official_website" class="form-control" value="<?= htmlspecialchars($editForm['official_website'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Form Link (Direct Application URL)</label>
              <input type="url" name="form_link" class="form-control" value="<?= htmlspecialchars($editForm['form_link'] ?? '') ?>" placeholder="https://example.com/apply">
            </div>
          </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem">
          <div class="form-group">
            <label class="form-label">Min Age</label>
            <input type="number" name="age_min" class="form-control" value="<?= intval($editForm['age_min'] ?? 0) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Max Age</label>
            <input type="number" name="age_max" class="form-control" value="<?= intval($editForm['age_max'] ?? 0) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">WhatsApp Message</label>
            <input type="text" name="whatsapp_message" class="form-control" value="<?= htmlspecialchars($editForm['whatsapp_message'] ?? '') ?>">
          </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
          <div class="form-group">
            <label class="form-label">Official Fee (₹)</label>
            <input type="number" step="0.01" name="official_fee" class="form-control" value="<?= floatval($editForm['official_fee'] ?? 0) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Service Fee (₹)</label>
            <input type="number" step="0.01" name="system_fee" class="form-control" value="<?= floatval($editForm['system_fee'] ?? 0) ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Eligibility Criteria</label>
          <textarea name="eligibility" class="form-control" rows="3"><?= htmlspecialchars($editForm['eligibility'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Required Documents (comma separated)</label>
          <textarea name="required_documents" class="form-control" rows="2"><?= htmlspecialchars($editForm['required_documents'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Thumbnail Image</label>
          <input type="file" name="thumbnail" accept=".jpg,.jpeg,.png,.webp" class="form-control" style="padding:0.5rem">
          <?php if (!empty($editForm['thumbnail'])): ?>
          <div style="margin-top:0.5rem;display:flex;align-items:center;gap:0.5rem">
            <img src="<?= SITE_URL . '/' . htmlspecialchars($editForm['thumbnail']) ?>" style="width:60px;height:40px;object-fit:cover;border-radius:6px" alt="Thumbnail">
            <span style="font-size:0.78rem;color:var(--color-text-3)">Current thumbnail (upload new to replace)</span>
          </div>
          <?php endif; ?>
        </div>
        <div style="display:flex;gap:1.5rem">
          <label><input type="checkbox" name="is_featured" value="1" <?= ($editForm['is_featured'] ?? 0) ? 'checked' : '' ?>> Featured</label>
          <label><input type="checkbox" name="is_active" value="1" <?= ($editForm['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('form-modal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $editForm ? 'Update Form' : 'Create Form' ?></button>
      </div>
    </form>
  </div>
</div>

<?php if ($editForm): ?>
<script>document.addEventListener('DOMContentLoaded', () => document.getElementById('form-modal').classList.add('open'));</script>
<?php endif; ?>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
