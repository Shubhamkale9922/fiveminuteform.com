<?php
// AJAX document upload endpoint
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file']['name'])) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit;
}

$docType = sanitize($_POST['doc_type'] ?? 'Other');
$orderId = intval($_POST['order_id'] ?? 0);

$result = uploadFile($_FILES['file'], 'documents');

if (isset($result['error'])) {
    echo json_encode(['success' => false, 'message' => $result['error']]);
    exit;
}

$db = getDB();
$stmt = $db->prepare("INSERT INTO documents (user_id, order_id, doc_type, original_name, file_path, file_size) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->execute([
    $_SESSION['user_id'],
    $orderId ?: null,
    $docType,
    $_FILES['file']['name'],
    $result['path'],
    $_FILES['file']['size']
]);

echo json_encode([
    'success' => true,
    'message' => 'File uploaded successfully',
    'file' => [
        'id' => $db->lastInsertId(),
        'name' => $_FILES['file']['name'],
        'path' => $result['path'],
        'url' => SITE_URL . '/' . $result['path'],
        'doc_type' => $docType,
        'size' => $_FILES['file']['size']
    ]
]);
