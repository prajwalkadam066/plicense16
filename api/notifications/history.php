<?php
/**
 * Email Notification History API Endpoint
 * GET: Retrieve email notification history
 */

// Load environment variables
require_once __DIR__ . '/../load_env.php';

// Start output buffering
ob_start();

// Disable displaying errors to prevent HTML output
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Set CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
header('Access-Control-Max-Age: 86400');
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Database connection
    $host = getenv('MYSQL_HOST');
    $port = getenv('MYSQL_PORT') ?: '3306';
    $dbname = getenv('MYSQL_DATABASE');
    $username = getenv('MYSQL_USER');
    $password = getenv('MYSQL_PASSWORD');
    
    // Validate credentials
    if (!$host || !$dbname || !$username || !$password) {
        throw new Exception('Database credentials not found. Please check your .env file.');
    }

    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get limit from query parameter
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        $limit = min($limit, 500); // Max 500 records
        
        // Check if email_notifications table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'email_notifications'");
        if ($stmt->rowCount() === 0) {
            // Table doesn't exist, create it with correct schema
            $createTableSQL = "
                CREATE TABLE IF NOT EXISTS email_notifications (
                    id INT(11) PRIMARY KEY AUTO_INCREMENT,
                    license_id VARCHAR(36) NOT NULL,
                    notification_type VARCHAR(50) DEFAULT 'expiration',
                    email_status VARCHAR(50) DEFAULT 'sent',
                    email_subject VARCHAR(255),
                    email_body TEXT,
                    email_sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_email_notifications_license_id (license_id),
                    INDEX idx_email_notifications_sent_at (email_sent_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ";
            $pdo->exec($createTableSQL);
        }

        // Fetch email notification history with correct column names
        $sql = "SELECT 
                    en.id,
                    en.license_id,
                    en.notification_type,
                    en.email_status,
                    en.email_subject,
                    en.email_sent_at,
                    lp.tool_name,
                    lp.expiration_date,
                    c.name as client_name,
                    c.email as client_email
                FROM email_notifications en
                LEFT JOIN license_purchases lp ON en.license_id = lp.id
                LEFT JOIN clients c ON lp.client_id = c.id
                ORDER BY en.email_sent_at DESC
                LIMIT :limit";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $history = $stmt->fetchAll();

        // Format the history data
        $formattedHistory = array_map(function($record) {
            return [
                'id' => $record['id'],
                'license_id' => $record['license_id'],
                'tool_name' => $record['tool_name'] ?? 'Unknown',
                'client_name' => $record['client_name'] ?? 'Unknown',
                'recipient_email' => $record['client_email'] ?? 'N/A',
                'subject' => $record['email_subject'] ?? 'License Expiration Notification',
                'sent_at' => $record['email_sent_at'],
                'status' => $record['email_status'] ?? 'sent',
                'notification_type' => $record['notification_type'] ?? 'expiration',
                'expiration_date' => $record['expiration_date']
            ];
        }, $history);

        echo json_encode([
            'success' => true,
            'data' => $formattedHistory,
            'count' => count($formattedHistory),
            'message' => 'Email history retrieved successfully'
        ]);

    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    }

} catch (PDOException $e) {
    error_log("Email History API Database Error: " . $e->getMessage());
    ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    error_log("Email History API Error: " . $e->getMessage());
    ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

// Flush output buffer
ob_end_flush();
?>
