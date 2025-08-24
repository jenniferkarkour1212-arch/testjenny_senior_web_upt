<?php
declare(strict_types=1);
session_start([
    'cookie_httponly' => true,
    'cookie_secure' => true,      // Must be true if you run HTTPS
    'cookie_samesite' => 'Strict'
]);

header('Content-Type: application/json');

require_once 'db_connection.php'; // PDO connection instance $pdo

const MAX_FAILED_ATTEMPTS = 5;
const ATTEMPT_WINDOW = 300;    // 5 minutes
const SESSION_TIMEOUT = 900;   // 15 minutes inactivity

function respond(int $code, array $payload): void {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function log_error(string $msg): void {
    error_log("[login.php] " . $msg);
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['success' => false, 'message' => 'Method Not Allowed']);
}

// CSRF token validation
$postedToken = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
    respond(400, ['success' => false, 'message' => 'Invalid CSRF token']);
}

// Input validation and sanitization
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$password = $_POST['password'] ?? '';

if (!$email || empty($password)) {
    respond(400, ['success' => false, 'message' => 'Invalid input']);
}

// Initialize failed login attempts container
if (!isset($_SESSION['failed_logins'])) {
    $_SESSION['failed_logins'] = [];
}

$now = time();

// Check rate limit for this email
if (isset($_SESSION['failed_logins'][$email])) {
    $attempt = $_SESSION['failed_logins'][$email];
    if ($attempt['count'] >= MAX_FAILED_ATTEMPTS && ($now - $attempt['last_time']) < ATTEMPT_WINDOW) {
        respond(429, ['success' => false, 'message' => 'Too many login attempts. Please try again later.']);
    }
    if (($now - $attempt['last_time']) > ATTEMPT_WINDOW) {
        // Reset after window passes
        $_SESSION['failed_logins'][$email] = ['count' => 0, 'last_time' => $now];
    }
} else {
    $_SESSION['failed_logins'][$email] = ['count' => 0, 'last_time' => $now];
}

try {
    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = :email AND is_active = 1 LIMIT 1");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        // Invalid credentials
        $_SESSION['failed_logins'][$email]['count']++;
        $_SESSION['failed_logins'][$email]['last_time'] = $now;

        respond(401, ['success' => false, 'message' => 'Invalid email or password']);
    }

    // Successful login: reset failed attempts for email
    unset($_SESSION['failed_logins'][$email]);

    // Regenerate session ID to avoid fixation attacks
    session_regenerate_id(true);

    // Generate or regenerate CSRF token on login
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Store user data and last activity in session
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'last_activity' => $now
    ];

    // Update last_login timestamp
    $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
    $updateStmt->execute(['id' => $user['id']]);

    respond(200, [
        'success' => true,
        'message' => 'Login successful',
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'csrf_token' => $_SESSION['csrf_token']
        ]
    ]);
} catch (Exception $ex) {
    log_error($ex->getMessage());
    respond(500, ['success' => false, 'message' => 'Server error. Please try again later.']);
}
?>