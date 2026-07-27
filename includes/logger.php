<?php
// Simple logging utility

define('LOG_DIR', __DIR__ . '/../logs/');

function initLogger() {
    if (!is_dir(LOG_DIR)) {
        mkdir(LOG_DIR, 0755, true);
        file_put_contents(LOG_DIR . '.htaccess', 'Deny from all');
    }
}

function writeLog($message, $type = 'info') {
    initLogger();
    $logFile = LOG_DIR . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $line = "[$timestamp] [$type] $message" . PHP_EOL;
    file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

function logError($message, $context = []) {
    $ctx = !empty($context) ? ' | ' . json_encode($context) : '';
    writeLog($message . $ctx, 'ERROR');
}

function logInfo($message) {
    writeLog($message, 'INFO');
}

function logPayment($orderNumber, $paymentId, $status, $amount) {
    writeLog("PAYMENT: Order=$orderNumber, PaymentID=$paymentId, Status=$status, Amount=$amount", 'PAYMENT');
}

function logAuth($phone, $action) {
    writeLog("AUTH: Phone=$phone, Action=$action", 'AUTH');
}
