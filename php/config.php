<?php
// config.php - Updated Database configuration
// Only set headers if this file is not being included
if (!defined('INCLUDED_FROM_OTHER_FILE')) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');

    // Handle preflight OPTIONS request
    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
        exit(0);
    }
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "parkspace_lebanon";

// Create database connection function
function getDBConnection() {
    global $servername, $username, $password, $dbname;
    
    try {
        $pdo = new PDO(
            "mysql:host=$servername;dbname=$dbname;charset=utf8",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        error_log("Database connection failed: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed']);
        exit();
    }
}

// Utility functions for API responses
function sendResponse($data, $code = 200) {
    // Ensure JSON headers and a clean buffer before output
    if (!headers_sent()) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    echo json_encode($data);
    exit();
}

function sendError($message, $code = 400) {
    // Ensure JSON headers and a clean buffer before output
    if (!headers_sent()) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit();
}

// Password hashing functions
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Create the main PDO connection for backward compatibility
try {
    $pdo = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    
    // Ensure the connection is available globally
    if (!isset($GLOBALS['pdo'])) {
        $GLOBALS['pdo'] = $pdo;
    }
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    if (basename($_SERVER['PHP_SELF']) !== 'test_connection.php') {
        if (!defined('INCLUDED_FROM_OTHER_FILE')) {
            echo json_encode(['success' => false, 'message' => 'Database connection failed']);
            exit();
        }
    }
}
?>