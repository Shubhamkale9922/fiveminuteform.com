<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$formId = intval($_GET['form_id'] ?? 0);
$days = min(intval($_GET['days'] ?? 14), 30);

$db = getDB();
$stmt = $db->prepare("SELECT * FROM slots WHERE slot_date >= CURDATE() AND slot_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) AND is_available = 1 ORDER BY slot_date, slot_time");
$stmt->execute([$days]);
$slots = $stmt->fetchAll();

$slotsByDate = [];
foreach ($slots as $slot) {
    $date = $slot['slot_date'];
    if (!isset($slotsByDate[$date])) $slotsByDate[$date] = [];
    $slotsByDate[$date][] = [
        'id' => $slot['id'],
        'date' => $slot['slot_date'],
        'time' => $slot['slot_time'],
        'time_formatted' => date('h:i A', strtotime($slot['slot_time'])),
        'label' => $slot['slot_label'],
        'max_capacity' => $slot['max_capacity'],
        'booked_count' => $slot['booked_count'],
        'available' => $slot['max_capacity'] - $slot['booked_count'],
        'is_full' => $slot['booked_count'] >= $slot['max_capacity']
    ];
}

echo json_encode([
    'success' => true,
    'slots_by_date' => $slotsByDate,
    'total_slots' => count($slots)
]);
