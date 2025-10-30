<?php
/**
 * Check Expiring Licenses Endpoint
 * Manually trigger email sending for expiring licenses
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../email/SimpleMailService.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    $emailService = new SimpleMailService();
    $results = $emailService->sendDailyNotifications();
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Email check completed successfully',
        'emails_sent' => $results['sent'],
        'emails_failed' => $results['failed'],
        'total_processed' => $results['total'],
        'details' => $results['details'],
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    error_log("Check Expiring Licenses Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
