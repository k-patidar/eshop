<?php
/**
 * Contact Form Handler for Ma Umiya Engineering Devguradiya
 * Handles form submissions and stores in MySQL database
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'your_database_username');
define('DB_PASS', 'your_database_password');
define('DB_NAME', 'ma_umiya_engineering');

// Enable error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'error_log.txt');

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Function to sanitize input
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to validate phone number (Indian format)
function validate_phone($phone) {
    return preg_match('/^[6-9]\d{9}$/', $phone);
}

// Function to validate email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get POST data
    $name = isset($_POST['name']) ? sanitize_input($_POST['name']) : '';
    $phone = isset($_POST['phone']) ? sanitize_input($_POST['phone']) : '';
    $email = isset($_POST['email']) ? sanitize_input($_POST['email']) : '';
    $service = isset($_POST['service']) ? sanitize_input($_POST['service']) : '';
    $message = isset($_POST['message']) ? sanitize_input($_POST['message']) : '';
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if (empty($phone)) {
        $errors[] = 'Phone number is required';
    } elseif (!validate_phone($phone)) {
        $errors[] = 'Invalid phone number format';
    }
    
    if (!empty($email) && !validate_email($email)) {
        $errors[] = 'Invalid email format';
    }
    
    if (empty($service)) {
        $errors[] = 'Service selection is required';
    }
    
    if (empty($message)) {
        $errors[] = 'Message is required';
    }
    
    // If validation fails
    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $errors
        ]);
        exit;
    }
    
    // Connect to database
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Check connection
        if ($conn->connect_error) {
            throw new Exception('Database connection failed: ' . $conn->connect_error);
        }
        
        // Set charset
        $conn->set_charset('utf8mb4');
        
        // Prepare SQL statement
        $stmt = $conn->prepare("INSERT INTO contact_submissions (name, phone, email, service, message, ip_address, user_agent, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        
        // Get client info
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        
        // Bind parameters
        $stmt->bind_param('sssssss', $name, $phone, $email, $service, $message, $ip_address, $user_agent);
        
        // Execute statement
        if ($stmt->execute()) {
            $submission_id = $stmt->insert_id;
            
            // Send email notification (optional)
            send_email_notification($name, $phone, $email, $service, $message);
            
            // Success response
            echo json_encode([
                'success' => true,
                'message' => 'Your inquiry has been submitted successfully!',
                'submission_id' => $submission_id,
                'whatsapp_url' => generate_whatsapp_url($name, $phone, $service, $message)
            ]);
        } else {
            throw new Exception('Execute failed: ' . $stmt->error);
        }
        
        // Close statement and connection
        $stmt->close();
        $conn->close();
        
    } catch (Exception $e) {
        error_log('Database error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'An error occurred. Please try again or contact us directly at 9329058942.',
            'error' => $e->getMessage()
        ]);
    }
    
} else {
    // Invalid request method
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

// Function to send email notification
function send_email_notification($name, $phone, $email, $service, $message) {
    $to = 'your-email@example.com'; // Change this to your email
    $subject = 'New Contact Form Submission - Ma Umiya Engineering';
    
    $email_message = "New contact form submission:\n\n";
    $email_message .= "Name: $name\n";
    $email_message .= "Phone: $phone\n";
    $email_message .= "Email: $email\n";
    $email_message .= "Service: $service\n";
    $email_message .= "Message: $message\n";
    $email_message .= "\nSubmitted at: " . date('Y-m-d H:i:s');
    
    $headers = "From: noreply@maumiyaengineering.com\r\n";
    $headers .= "Reply-To: $email\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    mail($to, $subject, $email_message, $headers);
}

// Function to generate WhatsApp URL
function generate_whatsapp_url($name, $phone, $service, $message) {
    $whatsapp_message = "Hi! I'm $name. I need help with $service. $message. Please contact me at $phone.";
    return 'https://wa.me/919329058942?text=' . urlencode($whatsapp_message);
}
?>