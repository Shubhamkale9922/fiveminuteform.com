<?php
// Email sending helper using PHP's built-in mail() or SMTP
// For production, configure SMTP settings

function sendEmail($to, $subject, $message, $from = null) {
    $from = $from ?: 'noreply@fiveminuteform.in';
    $siteName = defined('SITE_NAME') ? SITE_NAME : '5MinuteForm';

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: $siteName <$from>\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    $htmlBody = "<!DOCTYPE html><html><head><style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg,#6C63FF,#FF6B35); color: #fff; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .body { padding: 20px; background: #f9f9f9; border: 1px solid #ddd; }
        .footer { text-align: center; padding: 15px; font-size: 12px; color: #999; }
    </style></head><body>
    <div class='container'>
        <div class='header'><h2>$siteName</h2></div>
        <div class='body'>$message</div>
        <div class='footer'>&copy; " . date('Y') . " $siteName. All rights reserved.</div>
    </div></body></html>";

    return mail($to, $subject, $htmlBody, $headers);
}

function sendOrderConfirmationEmail($to, $name, $orderNumber, $formTitle, $amount) {
    $subject = "Order Confirmed - #$orderNumber";
    $message = "<h3>Hi $name,</h3>
    <p>Your order has been confirmed!</p>
    <table style='width:100%;border-collapse:collapse;margin:15px 0'>
        <tr><td style='padding:8px;border:1px solid #ddd;font-weight:bold'>Order Number</td><td style='padding:8px;border:1px solid #ddd'>$orderNumber</td></tr>
        <tr><td style='padding:8px;border:1px solid #ddd;font-weight:bold'>Form</td><td style='padding:8px;border:1px solid #ddd'>$formTitle</td></tr>
        <tr><td style='padding:8px;border:1px solid #ddd;font-weight:bold'>Amount Paid</td><td style='padding:8px;border:1px solid #ddd'>₹$amount</td></tr>
    </table>
    <p>Track your order: <a href='" . SITE_URL . "/track-order.php?order=$orderNumber'>" . SITE_URL . "/track-order.php?order=$orderNumber</a></p>
    <p>Thank you for choosing 5MinuteForm!</p>";
    return sendEmail($to, $subject, $message);
}

function sendOTPEmail($to, $otp) {
    $subject = "Your OTP for 5MinuteForm Login";
    $message = "<h3>Your OTP</h3>
    <p style='font-size:24px;font-weight:bold;text-align:center;letter-spacing:8px;color:#6C63FF'>$otp</p>
    <p>This OTP is valid for 10 minutes. If you did not request this, please ignore.</p>";
    return sendEmail($to, $subject, $message);
}
