<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();

// Handle verify/unverify
if ($_GET['action'] === 'verify' && ($id = intval($_GET['id'] ?? 0))) {
    $db->prepare("UPDATE documents SET is_verified = 1 WHERE id = ?")->execute([$id]);
    $_SESSION['flash'][] = ['msg' => 'Document verified.', 'type' => 'success'];
    header('Location: documents.php');
    exit;
}
if ($_GET['action'] === 'unverify' && ($id = intval($_GET['id'] ?? 0))) {
    $db->prepare("UPDATE documents SET is_verified = 0 WHERE id = ?")->execute([$id]);
    $_SESSION['flash'][] = ['msg' => 'Document unverified.', 'type' => 'success'];
    header('Location: documents.php');
    exit;
}
if ($_GET['action'] === 'delete' && ($id = intval($_GET['id'] ?? 0))) {
    $stmt = $db->prepare("SELECT file_path FROM documents WHERE id = ?");
    $stmt->execute([$id]);
    $doc = $stmt->fetch();
    if ($doc && file_exists(__DIR__ . '/../' . $doc['file_path'])) {
        unlink(__DIR__ . '/../' . $doc['file_path']);
    }
    $db->prepare("DELETE FROM documents WHERE id = ?")->execute([$id]);
    $_SESSION['flash'][] = ['msg' => 'Document deleted.', 'type' => 'success'];
    header('Location: documents.php');
    exit;
}

// Filter
$filter = $_GET['filter'] ?? 'all';
$sql = "SELECT d.*, u.name as user_name, u.phone as user_phone, o.order_number FROM documents d JOIN users u ON d.user_id = u.id LEFT JOIN orders o ON d.order_id = o.id";
if ($filter === 'verified') $sql .= " WHERE d.is_verified = 1";
elseif ($filter === 'unverified') $sql .= " WHERE d.is_verified = 0";
elseif ($filter === 'with_order') $sql .= " WHERE d.order_id IS NOT NULL";
$sql .= " ORDER BY d.uploaded_at DESC LIMIT 100";
$documents = $db->query($sql)->fetchAll();

$pageTitle = 'Documents — Admin';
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
      <h2>User Documents</h2>
      <div style="display:flex;gap:0.5rem">
        <a href="?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?>">All</a>
        <a href="?filter=unverified" class="btn btn-sm <?= $filter === 'unverified' ? 'btn-primary' : 'btn-outline' ?>">Unverified</a>
        <a href="?filter=verified" class="btn btn-sm <?= $filter === 'verified' ? 'btn-primary' : 'btn-outline' ?>">Verified</a>
      </div>
    </div>
    <div class="admin-content">
      <div class="card">
        <div class="table-container" style="border:none;padding:0">
          <table>
            <thead>
              <tr><th>User</th><th>Doc Type</th><th>File</th><th>Order</th><th>Uploaded</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($documents as $d): ?>
              <tr>
                <td style="font-size:0.85rem"><?= htmlspecialchars($d['user_name'] ?? '') ?><br><small style="color:var(--color-text-3)"><?= htmlspecialchars($d['user_phone'] ?? '') ?></small></td>
                <td><?= htmlspecialchars($d['doc_type']) ?></td>
                <td>
                  <a href="<?= SITE_URL . '/' . htmlspecialchars($d['file_path']) ?>" target="_blank" class="btn btn-outline btn-sm">
                    <i class="fas fa-eye"></i> View
                  </a>
                </td>
                <td style="font-size:0.8rem;font-family:monospace"><?= htmlspecialchars($d['order_number'] ?? '-') ?></td>
                <td style="font-size:0.8rem;color:var(--color-text-2)"><?= date('d M Y', strtotime($d['uploaded_at'])) ?></td>
                <td>
                  <?php if ($d['is_verified']): ?>
                  <span style="color:var(--color-success);font-weight:600">✓ Verified</span>
                  <?php else: ?>
                  <span style="color:var(--color-warning);font-weight:600">⏳ Pending</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!$d['is_verified']): ?>
                  <a href="?action=verify&id=<?= $d['id'] ?>" class="btn btn-sm" style="background:var(--color-success);color:#fff">Verify</a>
                  <?php else: ?>
                  <a href="?action=unverify&id=<?= $d['id'] ?>" class="btn btn-outline btn-sm">Unverify</a>
                  <?php endif; ?>
                  <a href="?action=delete&id=<?= $d['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Delete document?')" style="color:var(--color-error)"><i class="fas fa-trash"></i></a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($documents)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--color-text-2)">No documents found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
