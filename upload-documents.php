<?php
// ============================================================
// fiveminuteform.in — Document Upload Page
// ============================================================
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$db = getDB();
$orderNumber = sanitize($_GET['order'] ?? '');
$order = null;

if ($orderNumber) {
    $stmt = $db->prepare("SELECT o.*, f.title as form_title, f.required_documents FROM orders o JOIN forms f ON o.form_id = f.id WHERE o.order_number = ? AND o.user_id = ?");
    $stmt->execute([$orderNumber, $_SESSION['user_id']]);
    $order = $stmt->fetch();
}

// Get existing documents
if ($order) {
    $docsStmt = $db->prepare("SELECT * FROM documents WHERE user_id = ? AND order_id = ? ORDER BY uploaded_at DESC");
    $docsStmt->execute([$_SESSION['user_id'], $order['id']]);
} else {
    $docsStmt = $db->prepare("SELECT * FROM documents WHERE user_id = ? ORDER BY uploaded_at DESC");
    $docsStmt->execute([$_SESSION['user_id']]);
}
$existingDocs = $docsStmt->fetchAll();

$success = $error = '';

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $docType = sanitize($_POST['doc_type'] ?? '');
    if (!$docType) { $error = 'Please specify the document type.'; }
    elseif (empty($_FILES['document']['name'])) { $error = 'Please select a file to upload.'; }
    else {
        $result = uploadFile($_FILES['document'], 'documents');
        if (isset($result['error'])) {
            $error = $result['error'];
        } else {
            $stmt = $db->prepare("INSERT INTO documents (user_id, order_id, doc_type, original_name, file_path, file_size) VALUES (?,?,?,?,?,?)");
            $stmt->execute([
                $_SESSION['user_id'],
                $order['id'] ?? null,
                $docType,
                $_FILES['document']['name'],
                $result['path'],
                $_FILES['document']['size']
            ]);
            $success = 'Document uploaded successfully!';
            // Refresh docs list
            if ($order) {
                $docsStmt->execute([$_SESSION['user_id'], $order['id']]);
            } else {
                $docsStmt->execute([$_SESSION['user_id']]);
            }
            $existingDocs = $docsStmt->fetchAll();
        }
    }
}

$pageTitle = 'Upload Documents — fiveminuteform.in';

$docTypes = [
    'Aadhaar Card', 'PAN Card', '10th Marksheet', '12th Marksheet',
    'Graduation Certificate', 'Caste Certificate', 'Domicile Certificate',
    'Passport Photo', 'Signature', 'Bank Passbook', 'Medical Certificate',
    'Character Certificate', 'Land Record', 'Income Certificate', 'Other'
];

$requiredDocs = $order ? array_filter(explode(',', $order['required_documents'] ?? '')) : [];
?>
<?php include 'includes/header.php'; ?>

<div style="padding-top:80px"></div>

<section class="section-sm">
  <div class="container">
    <!-- Header -->
    <div style="margin-bottom:2rem">
      <h1 style="font-size:1.5rem;margin-bottom:0.4rem"><i class="fas fa-cloud-upload-alt" style="color:var(--color-accent)"></i> Upload Documents</h1>
      <?php if ($order): ?>
      <p style="color:var(--color-text-2)">Uploading for: <strong><?= htmlspecialchars($order['form_title']) ?></strong> (<?= htmlspecialchars($order['order_number']) ?>)</p>
      <?php else: ?>
      <p style="color:var(--color-text-2)">Upload and manage your documents securely in your document vault</p>
      <?php endif; ?>
    </div>

    <div style="display:grid;grid-template-columns:1fr 350px;gap:2rem;align-items:start">
      <!-- Upload Form -->
      <div>
        <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <div class="card mb-3">
          <h3 style="font-size:1rem;margin-bottom:1.25rem">Upload New Document</h3>
          <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
              <label class="form-label">Document Type *</label>
              <select name="doc_type" class="form-control" required>
                <option value="">-- Select Document Type --</option>
                <?php foreach ($docTypes as $dt): ?>
                <option value="<?= $dt ?>" <?= !empty($requiredDocs) && in_array(trim($dt), array_map('trim', $requiredDocs)) ? '' : '' ?>>
                  <?= $dt ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">File *</label>
              <div class="upload-area" id="upload-drop-area">
                <input type="file" name="document" id="doc-upload-input" accept=".jpg,.jpeg,.png,.pdf,.webp">
                <i class="fas fa-cloud-upload-alt"></i>
                <p>Click to browse or drag & drop your file here</p>
                <p style="font-size:0.75rem;color:var(--color-text-3);margin-top:0.5rem">Supports: JPG, PNG, PDF, WEBP · Max: 5MB</p>
              </div>
            </div>

            <button type="submit" class="btn btn-primary w-100">
              <i class="fas fa-upload"></i> Upload Document
            </button>
          </form>
        </div>

        <!-- Uploaded Documents -->
        <div class="card">
          <h3 style="font-size:1rem;margin-bottom:1.25rem">📁 Uploaded Documents</h3>
          <?php if (empty($existingDocs)): ?>
          <div style="text-align:center;padding:2rem;color:var(--color-text-2)">
            <i class="fas fa-folder-open" style="font-size:2rem;display:block;margin-bottom:0.75rem"></i>
            No documents uploaded yet
          </div>
          <?php else: ?>
          <div style="display:flex;flex-direction:column;gap:0.75rem">
            <?php foreach ($existingDocs as $doc): ?>
            <div style="display:flex;align-items:center;gap:1rem;padding:0.75rem;background:var(--color-bg-2);border-radius:var(--radius-sm)">
              <div style="width:40px;height:40px;border-radius:8px;background:rgba(108,99,255,0.15);color:var(--color-primary);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i class="fas <?= pathinfo($doc['file_path'], PATHINFO_EXTENSION) === 'pdf' ? 'fa-file-pdf' : 'fa-file-image' ?>"></i>
              </div>
              <div style="flex:1;min-width:0">
                <div style="font-weight:600;font-size:0.85rem"><?= htmlspecialchars($doc['doc_type']) ?></div>
                <div style="font-size:0.75rem;color:var(--color-text-2);overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($doc['original_name'] ?? 'document') ?></div>
                <div style="font-size:0.7rem;color:var(--color-text-3)"><?= date('d M Y', strtotime($doc['uploaded_at'])) ?> · <?= $doc['file_size'] ? round($doc['file_size']/1024, 1) . ' KB' : '' ?></div>
              </div>
              <div style="display:flex;align-items:center;gap:0.5rem">
                <?php if ($doc['is_verified']): ?>
                <span style="color:var(--color-success);font-size:0.75rem"><i class="fas fa-check-circle"></i> Verified</span>
                <?php endif; ?>
                <a href="<?= SITE_URL . '/' . htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-outline btn-sm btn-icon" title="View">
                  <i class="fas fa-eye"></i>
                </a>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Sidebar -->
      <div>
        <!-- Required Docs Checklist -->
        <?php if (!empty($requiredDocs)): ?>
        <div class="card mb-3" style="border-color:rgba(245,158,11,0.3)">
          <h3 style="font-size:0.95rem;margin-bottom:1rem;color:var(--color-warning)"><i class="fas fa-list-check"></i> Required Documents</h3>
          <div style="display:flex;flex-direction:column;gap:0.5rem">
            <?php 
            $uploadedTypes = array_column($existingDocs, 'doc_type');
            foreach ($requiredDocs as $req): 
              $req = trim($req);
              $uploaded = in_array($req, $uploadedTypes);
            ?>
            <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.85rem;color:<?= $uploaded ? 'var(--color-success)' : 'var(--color-text-2)' ?>">
              <i class="fas <?= $uploaded ? 'fa-check-circle' : 'fa-circle' ?>" style="<?= $uploaded ? '' : 'opacity:0.4' ?>"></i>
              <?= htmlspecialchars($req) ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Tips -->
        <div class="card" style="border-color:rgba(59,130,246,0.2)">
          <h3 style="font-size:0.9rem;margin-bottom:1rem;color:var(--color-info)"><i class="fas fa-lightbulb"></i> Upload Tips</h3>
          <ul style="display:flex;flex-direction:column;gap:0.5rem;font-size:0.82rem;color:var(--color-text-2)">
            <li><i class="fas fa-check" style="color:var(--color-success);margin-right:0.4rem"></i> Ensure documents are clear and readable</li>
            <li><i class="fas fa-check" style="color:var(--color-success);margin-right:0.4rem"></i> Upload color scans (not black & white)</li>
            <li><i class="fas fa-check" style="color:var(--color-success);margin-right:0.4rem"></i> All 4 corners of documents must be visible</li>
            <li><i class="fas fa-check" style="color:var(--color-success);margin-right:0.4rem"></i> PDF format preferred for multi-page docs</li>
            <li><i class="fas fa-check" style="color:var(--color-success);margin-right:0.4rem"></i> Max file size: 5MB per document</li>
          </ul>
        </div>

        <?php if ($order): ?>
        <a href="payment-success.php?order=<?= $order['order_number'] ?>" class="btn btn-outline w-100 mt-3">
          <i class="fas fa-arrow-left"></i> Back to Order
        </a>
        <?php else: ?>
        <a href="dashboard.php" class="btn btn-outline w-100 mt-3">
          <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<style>
@media (max-width: 900px) {
  section .container > div[style*="grid-template-columns:1fr 350px"] { grid-template-columns: 1fr !important; }
}
</style>

<?php include 'includes/footer.php'; ?>
