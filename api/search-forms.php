<?php
// ============================================================
// fiveminuteform.in — API: Search Forms (AJAX)
// ============================================================
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$category = sanitize($_GET['category'] ?? 'all');
$search   = sanitize($_GET['search'] ?? '');
$page     = max(1, intval($_GET['page'] ?? 1));
$perPage  = 12;

$forms = getAllForms($category === 'all' ? null : $category, $search ?: null, $page, $perPage);
$total = getTotalFormsCount($category === 'all' ? null : $category, $search ?: null);
$waNumber = getSetting('whatsapp_number') ?: WHATSAPP_NUMBER;

// Enrich forms data
$enriched = array_map(function($form) use ($waNumber) {
    $days = daysLeft($form['last_date']);
    $waMsg = $form['whatsapp_message'] ?: "Hello! I want to apply for *{$form['title']}*. Please guide me.";
    return array_merge($form, [
        'days_left'    => $days,
        'last_date_fmt'=> formatDate($form['last_date']),
        'cat_icon'     => getCategoryIcon($form['category']),
        'cat_label'    => getCategoryLabel($form['category']),
        'cat_color'    => getCategoryColor($form['category']),
        'whatsapp_link'=> 'https://wa.me/' . $waNumber . '?text=' . urlencode($waMsg),
    ]);
}, $forms);

echo json_encode([
    'forms'    => $enriched,
    'total'    => (int)$total,
    'page'     => $page,
    'per_page' => $perPage,
    'pages'    => ceil($total / $perPage),
]);
