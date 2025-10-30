<?php
/**
 * Email Notification Helper Functions
 * License Management System - PHP Backend
 * Adapted for License Expiration Notifications
 */

/**
 * Send email notification using PHP mail()
 *
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $message HTML email content
 * @param string $cc Optional CC email address
 * @return bool True if email was sent successfully, false otherwise
 */
function sendEmailNotification($to, $subject, $message, $cc = null) {
    // Check if we're in development mode (no sendmail configured)
    $isDevelopment = getenv('APP_ENV') === 'development' || 
                     (!getenv('APP_ENV') && PHP_OS_FAMILY === 'Windows');
    
    if ($isDevelopment) {
        // In development, just log the email instead of actually sending
        error_log("DEV MODE: Would send email to: $to");
        error_log("DEV MODE: Subject: $subject");
        return true; // Return success in dev mode
    }
    
    $fromEmail = "noreply@cybaemtech.net";
    $fromName = "LicenseHub Enterprise";
    $replyTo = "accounts@cybaemtech.net";
    
    $headers = "From: {$fromName} <{$fromEmail}>\r\n";
    $headers .= "Reply-To: {$replyTo}\r\n";
    $headers .= "Return-Path: {$fromEmail}\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Content-Transfer-Encoding: 8bit\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $headers .= "X-Priority: 3\r\n";
    $headers .= "Message-ID: <" . time() . "." . md5($to . $subject) . "@cybaemtech.net>\r\n";
    $headers .= "Date: " . date('r') . "\r\n";
    
    if ($cc) {
        $headers .= "Cc: " . $cc . "\r\n";
    }
    
    $additionalParams = "-f{$fromEmail}";
    
    // Suppress warnings on mail() in case sendmail is not configured
    $mailSent = @mail($to, $subject, $message, $headers, $additionalParams);
   
    if (!$mailSent) {
        error_log("Failed to send email notification to: $to");
        return false;
    }
   
    error_log("Email notification sent successfully to: $to");
    return true;
}

/**
 * Generate HTML email template with consistent styling
 *
 * @param string $title Email title
 * @param string $content Email content/body
 * @param string $footer Optional footer text
 * @return string HTML email template
 */
function generateEmailTemplate($title, $content, $footer = "") {
    $template = "
    <html>
      <body style='background:linear-gradient(135deg,#e0e7ff 0%,#f8fafc 100%);margin:0;padding:0;font-family:Segoe UI,Arial,sans-serif;'>
        <div style='max-width:600px;margin:48px auto;background:#fff;border-radius:16px;box-shadow:0 8px 32px #c7d2fe;padding:48px 32px;text-align:center;'>
          <div style='width:72px;height:72px;margin:0 auto 32px;background:linear-gradient(135deg,#3b82f6 0%,#2563eb 100%);border-radius:16px;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 16px #93c5fd;'>
            <span style='font-size:36px;'>🔐</span>
          </div>
          <h1 style='color:#2563eb;margin-bottom:18px;font-size:2rem;'>$title</h1>
          <div style='color:#334155;font-size:18px;margin-bottom:32px;line-height:1.6;text-align:left;'>
            $content
          </div>
          <div style='margin-top:36px;padding-top:24px;border-top:1px solid #e2e8f0;'>
            <p style='color:#64748b;font-size:15px;margin-bottom:0;'>
              $footer<br><br>
              Thanks,<br>
              <span style='color:#2563eb;font-weight:bold;'>LicenseHub Team</span>
            </p>
          </div>
          <hr style='margin:40px 0 24px 0;border:none;border-top:1px solid #cbd5e1;'/>
          <p style='color:#94a3b8;font-size:13px;'>
            &copy; 2025 LicenseHub Enterprise. All rights reserved.
          </p>
        </div>
      </body>
    </html>
    ";
   
    return $template;
}

/**
 * Get priority badge color
 *
 * @param string $priority License priority level
 * @return string Color hex code
 */
function getPriorityColor($priority) {
    switch (strtolower($priority)) {
        case 'critical':
        case 'high':
            return '#ef4444';
        case 'medium':
            return '#f59e0b';
        case 'low':
        default:
            return '#3b82f6';
    }
}

/**
 * Get status badge color
 *
 * @param string $status License status
 * @return string Color hex code
 */
function getStatusColor($status) {
    switch (strtolower($status)) {
        case 'active':
            return '#22c55e';
        case 'expired':
            return '#ef4444';
        case 'expiring_soon':
        case 'expiring soon':
            return '#f59e0b';
        case 'inactive':
            return '#6b7280';
        default:
            return '#3b82f6';
    }
}

/**
 * Send license expiration notification
 *
 * @param array $licenseData License data
 * @param int $daysUntilExpiry Days until license expires
 * @param string $clientEmail Client email address
 * @param string $adminEmail Admin email address for CC
 * @return bool True if email was sent successfully
 */
function sendLicenseExpirationNotification($licenseData, $daysUntilExpiry, $clientEmail, $adminEmail = 'accounts@cybaemtech.net') {
    $toolName = htmlspecialchars($licenseData['tool_name'] ?? 'Software License');
    $clientName = htmlspecialchars($licenseData['client_name'] ?? 'Valued Customer');
    $expiryDate = htmlspecialchars($licenseData['expiration_date'] ?? 'N/A');
    $licenseKey = htmlspecialchars($licenseData['license_key'] ?? 'N/A');
    $vendorName = htmlspecialchars($licenseData['vendor_name'] ?? 'N/A');
    
    // Determine urgency level
    $urgencyIcon = '';
    $urgencyColor = '';
    $urgencyText = '';
    
    if ($daysUntilExpiry <= 0) {
        $urgencyIcon = '🚨';
        $urgencyColor = '#ef4444';
        $urgencyText = 'EXPIRED';
    } elseif ($daysUntilExpiry <= 7) {
        $urgencyIcon = '⚠️';
        $urgencyColor = '#f59e0b';
        $urgencyText = 'URGENT - ' . $daysUntilExpiry . ' Days Remaining';
    } elseif ($daysUntilExpiry <= 30) {
        $urgencyIcon = '📅';
        $urgencyColor = '#3b82f6';
        $urgencyText = $daysUntilExpiry . ' Days Until Expiry';
    } else {
        $urgencyIcon = '📋';
        $urgencyColor = '#22c55e';
        $urgencyText = $daysUntilExpiry . ' Days Until Expiry';
    }
    
    $title = $urgencyIcon . ' License Expiration Notice';
    
    $content = "
    <div style='background: linear-gradient(135deg, {$urgencyColor}15 0%, {$urgencyColor}05 100%); padding: 24px; border-radius: 12px; margin-bottom: 24px; border-left: 4px solid {$urgencyColor};'>
        <h2 style='color: {$urgencyColor}; margin: 0 0 12px 0; font-size: 1.5rem;'>
            {$urgencyIcon} {$urgencyText}
        </h2>
        <p style='color: #64748b; margin: 0; font-size: 16px;'>This is a reminder that your software license will expire soon. Please take action to renew it.</p>
    </div>
    
    <div style='text-align: center; margin-bottom: 24px;'>
        <p style='color: #334155; font-size: 18px; margin-bottom: 16px;'>
            Hello <strong style='color: #2563eb;'>{$clientName}</strong>,
        </p>
        <p style='color: #64748b; font-size: 16px; line-height: 1.6;'>
            We want to notify you that your license for <strong>{$toolName}</strong> is approaching its expiration date.
        </p>
    </div>
    
    <div style='background: #f8fafc; padding: 20px; border-radius: 8px; margin-bottom: 24px; border: 2px solid #e2e8f0;'>
        <h3 style='color: #334155; margin: 0 0 16px 0; font-size: 1.2rem; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;'>📋 License Details:</h3>
        <table style='width: 100%; border-collapse: collapse;'>
            <tr>
                <td style='padding: 8px 0; font-weight: 600; color: #475569; width: 160px;'>Software Name:</td>
                <td style='padding: 8px 0; color: #1e293b; font-weight: 600;'>{$toolName}</td>
            </tr>
            <tr>
                <td style='padding: 8px 0; font-weight: 600; color: #475569;'>Expiry Date:</td>
                <td style='padding: 8px 0; color: #ef4444; font-weight: 600;'>{$expiryDate}</td>
            </tr>
            <tr>
                <td style='padding: 8px 0; font-weight: 600; color: #475569;'>Days Remaining:</td>
                <td style='padding: 8px 0; color: {$urgencyColor}; font-weight: 600; font-size: 18px;'>{$daysUntilExpiry} days</td>
            </tr>
            <tr>
                <td style='padding: 8px 0; font-weight: 600; color: #475569;'>License Key:</td>
                <td style='padding: 8px 0; color: #1e293b; font-family: monospace; font-size: 14px;'>{$licenseKey}</td>
            </tr>
            <tr>
                <td style='padding: 8px 0; font-weight: 600; color: #475569;'>Vendor:</td>
                <td style='padding: 8px 0; color: #1e293b;'>{$vendorName}</td>
            </tr>
        </table>
    </div>
    
    <div style='background: #fef3c7; padding: 20px; border-radius: 8px; border-left: 4px solid #f59e0b; margin-bottom: 24px;'>
        <h4 style='color: #92400e; margin: 0 0 12px 0; font-size: 1.1rem;'>⏰ Action Required:</h4>
        <ul style='color: #78350f; margin: 0; padding-left: 20px; font-size: 15px; line-height: 1.8;'>
            <li>Contact your account manager to renew this license</li>
            <li>Ensure uninterrupted access to your software</li>
            <li>Avoid service disruptions by renewing before the expiry date</li>
        </ul>
    </div>
    
    <div style='background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); padding: 20px; border-radius: 8px; text-align: center;'>
        <h3 style='color: white; margin: 0 0 12px 0; font-size: 1.2rem;'>📞 Need Help?</h3>
        <p style='color: rgba(255,255,255,0.9); margin: 0; font-size: 15px;'>
            Contact us at <strong>accounts@cybaemtech.net</strong><br>
            Or reach out to your dedicated account manager
        </p>
    </div>
    ";
    
    $footer = "This is an automated notification from our License Management System. Please ensure you renew your license before the expiration date to avoid service interruptions.";
    
    $message = generateEmailTemplate($title, $content, $footer);
    $subject = "🔔 License Expiration Alert: {$toolName} - {$daysUntilExpiry} Days Remaining";
    
    // If already expired, change subject
    if ($daysUntilExpiry <= 0) {
        $subject = "🚨 URGENT: License Expired - {$toolName}";
    }
    
    return sendEmailNotification($clientEmail, $subject, $message, $adminEmail);
}

/**
 * Send test email
 *
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $testMessage Test message content
 * @return bool True if email was sent successfully
 */
function sendTestEmail($to, $subject, $testMessage) {
    $title = "Test Email from LicenseHub";
    
    $content = "
    <div style='background: linear-gradient(135deg, #22c55e15 0%, #22c55e05 100%); padding: 24px; border-radius: 12px; margin-bottom: 24px; border-left: 4px solid #22c55e;'>
        <h2 style='color: #22c55e; margin: 0 0 12px 0; font-size: 1.5rem;'>
            ✅ Email System Test
        </h2>
        <p style='color: #64748b; margin: 0; font-size: 16px;'>This is a test email to verify that the email system is working correctly.</p>
    </div>
    
    <div style='background: #f8fafc; padding: 20px; border-radius: 8px; margin-bottom: 24px;'>
        <h3 style='color: #334155; margin: 0 0 16px 0; font-size: 1.2rem;'>Test Message:</h3>
        <p style='color: #1e293b; font-size: 16px; line-height: 1.6;'>{$testMessage}</p>
    </div>
    
    <div style='background: #e0f2fe; padding: 16px; border-radius: 8px; border-left: 4px solid #0ea5e9;'>
        <p style='color: #075985; font-size: 14px; margin: 0;'>
            <strong>✅ Success!</strong> If you're reading this, the email system is working perfectly!
        </p>
    </div>
    ";
    
    $footer = "This is a test email sent from the LicenseHub Enterprise email system.";
    
    $message = generateEmailTemplate($title, $content, $footer);
    
    return sendEmailNotification($to, $subject, $message);
}
