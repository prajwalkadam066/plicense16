<?php
/**
 * Email Test Endpoint
 * Test if PHP email system is working
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/email/SimpleMailService.php';

try {
    // Get email address from request
    $toEmail = $_GET['to'] ?? $_POST['to'] ?? null;
    
    if (!$toEmail) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Please provide email address in "to" parameter'
        ]);
        exit;
    }
    
    // Validate email
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Invalid email address format'
        ]);
        exit;
    }
    
    $subject = $_GET['subject'] ?? $_POST['subject'] ?? 'Test Email from LicenseHub';
    $message = $_GET['message'] ?? $_POST['message'] ?? 'This is a test email to verify that the PHP email system is working correctly for all email domains including corporate emails.';
    
    // Send test email
    $emailService = new SimpleMailService();
    $result = $emailService->sendTestEmail($toEmail, $subject, $message);
    
    if ($result['success']) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Test email sent successfully!',
            'sent_to' => $toEmail,
            'timestamp' => date('Y-m-d H:i:s'),
            'note' => 'Check your inbox (and spam folder) for the test email'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $result['error'] ?? 'Failed to send email',
            'details' => $result
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
