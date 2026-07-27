<?php
// ============================================================
// fiveminuteform.in — Utility Functions
// ============================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// ─── OTP Functions ────────────────────────────────────────────

function generateOTP() {
    return str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
}

function sendOTP($phone, $otp) {
    // Check DB setting first, fall back to config constant
    $apiKey = getSetting('fast2sms_key') ?: FAST2SMS_API_KEY;
    
    if ($apiKey === 'YOUR_FAST2SMS_API_KEY') {
        // Development mode — log OTP to file
        $logFile = __DIR__ . '/../otp_dev_log.txt';
        file_put_contents($logFile, date('Y-m-d H:i:s') . " | Phone: $phone | OTP: $otp\n", FILE_APPEND);
        return true;
    }

    // Fast2SMS API call
    $url = "https://www.fast2sms.com/dev/bulkV2";
    $data = [
        'route' => 'otp',
        'variables_values' => $otp,
        'numbers' => $phone,
        'flash' => 0
    ];
    $headers = [
        'authorization: ' . $apiKey,
        'Content-Type: application/json'
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    return isset($result['return']) && $result['return'] === true;
}

function checkOTPRateLimit($phone) {
    $db = getDB();
    // Check last OTP sent time
    $stmt = $db->prepare("SELECT MAX(created_at) as last_otp FROM users WHERE phone = ? AND otp_expires_at IS NOT NULL");
    $stmt->execute([$phone]);
    $row = $stmt->fetch();
    if ($row && $row['last_otp']) {
        $last = strtotime($row['last_otp']);
        if (time() - $last < OTP_RATE_LIMIT_SECONDS) {
            $wait = OTP_RATE_LIMIT_SECONDS - (time() - $last);
            return ['allowed' => false, 'message' => "Please wait {$wait} seconds before requesting another OTP."];
        }
    }
    // Check daily limit from OTP log file
    $logFile = __DIR__ . '/../otp_dev_log.txt';
    if (file_exists($logFile)) {
        $logContent = file_get_contents($logFile);
        $today = date('Y-m-d');
        $count = preg_match_all("/$today.*Phone: $phone.*OTP:/m", $logContent);
        if ($count >= OTP_DAILY_LIMIT) {
            return ['allowed' => false, 'message' => 'Daily OTP limit reached. Please try again tomorrow.'];
        }
    }
    return ['allowed' => true];
}

function saveOTP($phone, $otp) {
    $db = getDB();
    $expires = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));
    
    // Check if user exists
    $stmt = $db->prepare("SELECT id FROM users WHERE phone = ?");
    $stmt->execute([$phone]);
    $user = $stmt->fetch();
    
    if ($user) {
        $stmt = $db->prepare("UPDATE users SET otp = ?, otp_expires_at = ? WHERE phone = ?");
        $stmt->execute([$otp, $expires, $phone]);
    } else {
        $stmt = $db->prepare("INSERT INTO users (phone, otp, otp_expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$phone, $otp, $expires]);
    }
    return true;
}

function verifyOTP($phone, $otp) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM users WHERE phone = ? AND otp = ? AND otp_expires_at > NOW()");
    $stmt->execute([$phone, $otp]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Clear OTP after use
        $db->prepare("UPDATE users SET otp = NULL, otp_expires_at = NULL WHERE phone = ?")->execute([$phone]);
        return $user['id'];
    }
    return false;
}

// ─── Forms Functions ──────────────────────────────────────────

function getFeaturedForms($limit = 6) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM forms WHERE is_active = 1 AND is_featured = 1 ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

function getAllForms($category = null, $search = null, $page = 1, $perPage = 12) {
    $db = getDB();
    $offset = ($page - 1) * $perPage;
    $params = [];
    $where = ["f.is_active = 1"];
    
    if ($category && $category !== 'all') {
        $where[] = "f.category = ?";
        $params[] = $category;
    }
    if ($search) {
        $where[] = "(f.title LIKE ? OR f.tags LIKE ? OR f.short_description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $whereSQL = implode(' AND ', $where);
    $stmt = $db->prepare("SELECT * FROM forms f WHERE $whereSQL ORDER BY f.is_featured DESC, f.created_at DESC LIMIT ? OFFSET ?");
    $params[] = $perPage;
    $params[] = $offset;
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getFormById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM forms WHERE id = ? AND is_active = 1");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getTotalFormsCount($category = null, $search = null) {
    $db = getDB();
    $params = [];
    $where = ["is_active = 1"];
    if ($category && $category !== 'all') { $where[] = "category = ?"; $params[] = $category; }
    if ($search) { $where[] = "(title LIKE ? OR tags LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
    $stmt = $db->prepare("SELECT COUNT(*) FROM forms WHERE " . implode(' AND ', $where));
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

// ─── Order Functions ──────────────────────────────────────────

function generateOrderNumber() {
    return '5MF' . strtoupper(substr(md5(uniqid()), 0, 8));
}

function createOrder($userId, $formId, $slotId, $priorityDays, $officialFee, $systemFee) {
    $db = getDB();
    $orderNumber = generateOrderNumber();
    $total = $officialFee + $systemFee;
    
    $stmt = $db->prepare("INSERT INTO orders (order_number, user_id, form_id, slot_id, priority_days, official_fee, system_fee, total_amount) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$orderNumber, $userId, $formId, $slotId, $priorityDays, $officialFee, $systemFee, $total]);
    return $db->lastInsertId();
}

function getUserOrders($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT o.*, f.title as form_title, f.thumbnail, f.category FROM orders o JOIN forms f ON o.form_id = f.id WHERE o.user_id = ? ORDER BY o.created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// ─── Notification Functions ───────────────────────────────────

function sendNotification($userId, $title, $message, $type = 'general', $refId = null) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, reference_id) VALUES (?,?,?,?,?)");
    $stmt->execute([$userId, $title, $message, $type, $refId]);
}

function getUserNotifications($userId, $unreadOnly = false) {
    $db = getDB();
    $sql = "SELECT * FROM notifications WHERE user_id = ?";
    if ($unreadOnly) $sql .= " AND is_read = 0";
    $sql .= " ORDER BY created_at DESC LIMIT 20";
    $stmt = $db->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function getUnreadNotificationCount($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

// ─── Helper Functions ─────────────────────────────────────────

function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

function formatDate($date) {
    if (!$date) return 'N/A';
    return date('d M Y', strtotime($date));
}

function daysLeft($lastDate) {
    if (!$lastDate) return null;
    $now = new DateTime();
    $end = new DateTime($lastDate);
    $diff = $now->diff($end);
    if ($diff->invert) return -$diff->days;
    return $diff->days;
}

function getWhatsAppLink($phone, $message) {
    return 'https://wa.me/' . $phone . '?text=' . urlencode($message);
}

function getCategoryIcon($category) {
    $icons = [
        'government' => 'fa-landmark',
        'private'    => 'fa-building',
        'local'      => 'fa-map-marker-alt',
        'bank'       => 'fa-university',
        'railway'    => 'fa-train',
        'defence'    => 'fa-shield-alt',
        'education'  => 'fa-graduation-cap',
    ];
    return $icons[$category] ?? 'fa-file-alt';
}

function getCategoryLabel($category) {
    $labels = [
        'government' => 'Government',
        'private'    => 'Private',
        'local'      => 'Local',
        'bank'       => 'Banking',
        'railway'    => 'Railway',
        'defence'    => 'Defence',
        'education'  => 'Education',
    ];
    return $labels[$category] ?? ucfirst($category);
}

function getCategoryColor($category) {
    $colors = [
        'government' => '#6C63FF',
        'private'    => '#FF6B35',
        'local'      => '#10B981',
        'bank'       => '#F59E0B',
        'railway'    => '#3B82F6',
        'defence'    => '#EF4444',
        'education'  => '#8B5CF6',
    ];
    return $colors[$category] ?? '#6C63FF';
}

function getOrderStatusLabel($status) {
    $labels = [
        'pending'      => 'Pending',
        'payment_done' => 'Payment Received',
        'assigned'     => 'Assigned to Worker',
        'in_progress'  => 'In Progress',
        'submitted'    => 'Form Submitted',
        'completed'    => 'Completed',
        'cancelled'    => 'Cancelled',
    ];
    return $labels[$status] ?? ucfirst($status);
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function getSetting($key) {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : null;
}

function uploadFile($file, $subDir = 'documents') {
    $uploadDir = UPLOAD_DIR . $subDir . '/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_FILE_TYPES)) {
        return ['error' => 'Invalid file type. Allowed: ' . implode(', ', ALLOWED_FILE_TYPES)];
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['error' => 'File too large. Max: 5MB'];
    }
    
    $filename = uniqid('doc_') . '.' . $ext;
    $destination = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['path' => 'uploads/' . $subDir . '/' . $filename, 'name' => $filename];
    }
    return ['error' => 'Upload failed'];
}

function getAdminStats() {
    $db = getDB();
    return [
        'total_forms'   => $db->query("SELECT COUNT(*) FROM forms WHERE is_active=1")->fetchColumn(),
        'total_users'   => $db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'total_orders'  => $db->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
        'total_revenue' => $db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid'")->fetchColumn(),
        'pending_orders'=> $db->query("SELECT COUNT(*) FROM orders WHERE order_status='payment_done'")->fetchColumn(),
        'total_workers' => $db->query("SELECT COUNT(*) FROM workers WHERE is_active=1")->fetchColumn(),
    ];
}
