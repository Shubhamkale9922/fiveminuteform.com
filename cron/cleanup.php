<?php
// Cron Job: Cleanup expired data
// Run daily: 0 3 * * * php /path/to/cron/cleanup.php
// Or access via web with auth key: https://site.com/cron/cleanup.php?key=your-secret-key

$secretKey = 'YOUR_CRON_SECRET_KEY'; // Change this in production
if (php_sapi_name() !== 'cli') {
    if (($_GET['key'] ?? '') !== $secretKey) {
        die('Unauthorized');
    }
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$db = getDB();
$log = [];

// 1. Clean expired OTPs (older than 1 hour)
$stmt = $db->exec("UPDATE users SET otp = NULL, otp_expires_at = NULL WHERE otp_expires_at < NOW() - INTERVAL 1 HOUR");
$log[] = "Cleaned expired OTPs";

// 2. Delete old dev OTP log (keep last 7 days)
$logFile = __DIR__ . '/../otp_dev_log.txt';
if (file_exists($logFile)) {
    $lines = file($logFile);
    $recent = [];
    $cutoff = strtotime('-7 days');
    foreach ($lines as $line) {
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $line, $m)) {
            if (strtotime($m[1]) >= $cutoff) $recent[] = $line;
        }
    }
    file_put_contents($logFile, implode('', $recent));
    $log[] = "Trimmed OTP log to last 7 days";
}

// 3. Cancel abandoned orders (payment pending > 24 hours)
$stmt = $db->prepare("UPDATE orders SET order_status = 'cancelled' WHERE payment_status = 'pending' AND created_at < NOW() - INTERVAL 24 HOUR");
$stmt->execute();
$log[] = "Cancelled {$stmt->rowCount()} abandoned orders";

// 4. Clean up old temp uploads (none currently, placeholder)
$log[] = "No temp uploads to clean";

echo implode("\n", $log);
