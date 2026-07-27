<?php
// ============================================================
// fiveminuteform.in — Configuration
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'fiveminuteform');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Site Config
define('SITE_NAME', '5MinuteForm');
define('SITE_URL', 'http://localhost/fiveminuteform');
define('SITE_TAGLINE', 'Government Forms Made Easy');
define('WHATSAPP_NUMBER', '919876543210');

// OTP Config (Fast2SMS — replace with your key)
define('FAST2SMS_API_KEY', 'YOUR_FAST2SMS_API_KEY');
define('OTP_EXPIRY_MINUTES', 10);

// Razorpay Config (replace with your keys)
define('RAZORPAY_KEY_ID', 'rzp_test_xxxxxxxxxxxxxxxx');
define('RAZORPAY_KEY_SECRET', 'xxxxxxxxxxxxxxxxxxxxxxxx');

// System Fees
define('SYSTEM_FEE_DEFAULT', 150);

// File Upload
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf', 'webp']);

// Session
define('SESSION_TIMEOUT', 3600 * 24); // 24 hours

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Rate Limiting
define('OTP_RATE_LIMIT_SECONDS', 60); // Minimum seconds between OTP requests
define('OTP_DAILY_LIMIT', 10);        // Max OTPs per phone per day

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
