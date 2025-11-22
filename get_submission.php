<?php
/**
 * Get single submission details (AJAX endpoint)
 */

header('Content-Type: application/json');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'your_database_username');
define('DB_PASS', 'your_database_password');
define('DB_NAME', 'ma_umiya_engineering');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID required']);
    exit;
}

$id = intval($_GET['id']);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception('Connection failed');
    }
    
    $conn->set_charset('utf8mb4');
    
    $stmt = $conn->prepare("
        SELECT cs.*, s.service_name 
        FROM contact_submissions cs 
        LEFT JOIN services s ON cs.service = s.service_code 
        WHERE cs.id = ?
    ");
    
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode([
            'success' => true,
            'submission' => $row
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Submission not found'
        ]);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>