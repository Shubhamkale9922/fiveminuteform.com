<?php
// ============================================================
// fiveminuteform.in — Auth Helpers
// ============================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── User Auth ───────────────────────────────────────────────

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function loginUser($userId) {
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_role'] = 'user';
    $_SESSION['login_time'] = time();
}

function logoutUser() {
    unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['login_time']);
    session_destroy();
}

// ─── Admin Auth ───────────────────────────────────────────────

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
}

function loginAdmin($adminId) {
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['user_role'] = 'admin';
    $_SESSION['login_time'] = time();
}

function logoutAdmin() {
    unset($_SESSION['admin_id'], $_SESSION['user_role']);
    session_destroy();
}

// ─── Worker Auth ───────────────────────────────────────────────

function isWorkerLoggedIn() {
    return isset($_SESSION['worker_id']) && !empty($_SESSION['worker_id']);
}

function requireWorker() {
    if (!isWorkerLoggedIn()) {
        header('Location: ' . SITE_URL . '/worker/login.php');
        exit;
    }
}

function loginWorker($workerId) {
    $_SESSION['worker_id'] = $workerId;
    $_SESSION['user_role'] = 'worker';
    $_SESSION['login_time'] = time();
}

function logoutWorker() {
    unset($_SESSION['worker_id'], $_SESSION['user_role']);
    session_destroy();
}
