<?php
// Cron Job: Send form opening alerts to interested users
// Run daily: 0 8 * * * php /path/to/cron/send-alerts.php
// Or via web: https://site.com/cron/send-alerts.php?key=your-secret-key

$secretKey = 'YOUR_CRON_SECRET_KEY';
if (php_sapi_name() !== 'cli') {
    if (($_GET['key'] ?? '') !== $secretKey) {
        die('Unauthorized');
    }
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();
$log = [];

// Find forms that have opened today (application_start <= today and not notified)
$stmt = $db->query("
    SELECT fi.id as interest_id, fi.user_id, fi.form_id, f.title as form_title
    FROM form_interests fi
    JOIN forms f ON fi.form_id = f.id
    WHERE f.application_start <= CURDATE() 
    AND f.is_active = 1
    AND fi.notified = 0
");

$interests = $stmt->fetchAll();
$notified = 0;

foreach ($interests as $interest) {
    sendNotification(
        $interest['user_id'],
        "📢 Form Now Open: {$interest['form_title']}",
        "The form '{$interest['form_title']}' is now open for applications! Visit our website to apply: " . SITE_URL . '/form-detail.php?id=' . $interest['form_id'],
        'alert',
        $interest['form_id']
    );

    // Mark as notified
    $db->prepare("UPDATE form_interests SET notified = 1 WHERE id = ?")->execute([$interest['interest_id']]);
    $notified++;
}

$log[] = "Sent $notified form opening alerts";

echo implode("\n", $log);
