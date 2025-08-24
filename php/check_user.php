<?php
/**
 * check_user.php - Check if a user is registered
 * Used by the "Check if you're registered" feature
 */

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Database configuration
$db_host = 'localhost';
$db_name = 'parkspace_lebanon';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Helper functions
function sanitizeStr($str): string {
    return trim(htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'));
}

function validateEmail($email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get email
$email = sanitizeStr($_POST['email'] ?? '');

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email is required']);
    exit;
}

if (!validateEmail($email)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
    exit;
}

// Check if user exists
try {
    $stmt = $pdo->prepare("
        SELECT id, name, email, phone, license_plate, status, active, created_at 
        FROM users 
        WHERE email = ? AND is_deleted = 0 
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        echo json_encode([
            'success' => true,
            'message' => 'User found',
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'license_plate' => $user['license_plate'],
                'status' => $user['status'],
                'active' => $user['active'],
                'registration_date' => $user['created_at']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No account found with this email address']);
    }
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error checking user status']);
    error_log("Check user error: " . $e->getMessage());
    exit;
}
?>
